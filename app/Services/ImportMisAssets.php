<?php

namespace App\Services;

use App\Data\ImportMisPreviewRow;
use App\Data\MisAssetSplitConfig;
use App\Data\MisImportFilters;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\ImportMisPreviewAction;
use App\Models\Asset;
use App\Models\MisAsset;
use App\Support\MisAssetStatus;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class ImportMisAssets
{
    public function __construct(
        private ?MisFieldMapper $fieldMapper = null,
    ) {}

    private function fieldMapper(): MisFieldMapper
    {
        return $this->fieldMapper ??= MisFieldMapper::fromConfig();
    }

    // ------------------------------------------------------------------
    // Public API
    // ------------------------------------------------------------------

    public function preview(MisImportFilters $filters, MisAssetSplitConfig $split): ImportMisAssetsPreview
    {
        if (! $filters->hasAnyFilter()) {
            return ImportMisAssetsPreview::empty(no_filter: true);
        }

        /** @var list<ImportMisPreviewRow> $rows */
        $rows = [];
        $sourceRowsCount = 0;

        try {
            MisAsset::forImport($filters)->chunkById(
                config('mis_import.chunk_size', 200),
                function ($misRows) use ($split, $filters, &$rows, &$sourceRowsCount) {
                    $existingByKey = $this->indexExistingAssets($misRows);

                    foreach ($misRows as $row) {
                        $sourceRowsCount++;
                        array_push(
                            $rows,
                            ...$this->buildPreviewEntries($row, $split, $filters, $existingByKey),
                        );
                    }
                },
                'assetid',
            );
        } catch (\Exception $e) {
            return ImportMisAssetsPreview::empty(connection_error: $e->getMessage());
        }

        return ImportMisAssetsPreview::fromRows($rows, $sourceRowsCount);
    }

    public function import(MisImportFilters $filters, MisAssetSplitConfig $split): ImportMisAssetsResult
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $caseCreated = 0;
        $monitorCreated = 0;
        $errors = [];

        try {
            MisAsset::forImport($filters)->chunkById(
                config('mis_import.chunk_size', 200),
                function ($rows) use ($split, $filters, &$created, &$updated, &$skipped, &$caseCreated, &$monitorCreated, &$errors) {
                    foreach ($rows as $row) {
                        [$targets] = $this->resolveTargets($row, $split);

                        if (empty($targets)) {
                            $skipped++;

                            continue;
                        }

                        foreach ($targets as $type) {
                            // ข้ามถ้า update_existing = false และมีอยู่แล้ว
                            if (! $filters->update_existing) {
                                $exists = Asset::withTrashed()
                                    ->where('mis_asset_id', $row->assetid)
                                    ->where('type', $type)
                                    ->exists();

                                if ($exists) {
                                    $skipped++;

                                    continue;
                                }
                            }

                            try {
                                $assetCode = $this->resolveAssetCode($row, $type, $split);

                                if ($assetCode === null) {
                                    $errors[] = "assetid {$row->assetid}: assetcode ว่าง ข้าม";
                                    $skipped++;

                                    continue;
                                }

                                $existing = Asset::withTrashed()
                                    ->where('mis_asset_id', $row->assetid)
                                    ->where('type', $type)
                                    ->first();

                                $isUpdate = $existing !== null;
                                $fields = $this->mapFields($row, $type, $assetCode, $filters, $isUpdate);

                                if ($existing) {
                                    $existing->fill($fields)->save();
                                    $updated++;
                                } else {
                                    Asset::create(array_merge($fields, [
                                        'mis_asset_id' => $row->assetid,
                                        'type' => $type,
                                    ]));
                                    $created++;

                                    match ($type) {
                                        AssetType::CaseUnit => $caseCreated++,
                                        AssetType::Monitor => $monitorCreated++,
                                    };
                                }
                            } catch (QueryException $e) {
                                // unique constraint ชน asset_code + type ที่ไม่มี mis_asset_id เดิม
                                $errors[] = "assetid {$row->assetid} ({$type->value}): {$e->getMessage()}";
                                $skipped++;
                            }
                        }
                    }
                },
                'assetid',
            );
        } catch (\Exception $e) {
            $errors[] = 'Connection error: '.$e->getMessage();
        }

        return new ImportMisAssetsResult(
            created: $created,
            updated: $updated,
            skipped: $skipped,
            case_created: $caseCreated,
            monitor_created: $monitorCreated,
            errors: $errors,
        );
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    /**
     * คืน [targets[], reason_string] โดย targets = AssetType[]
     */
    private function resolveTargets(MisAsset $row, MisAssetSplitConfig $split): array
    {
        return match ($split->mode) {
            'single' => [[$split->single_type], ''],
            'pair' => $this->resolveTargetsPair($row),
            default => $this->resolveTargetsByRules($row, $split),
        };
    }

    private function resolveTargetsPair(MisAsset $row): array
    {
        $code = $this->fieldMapper()->resolve($row, 'asset_code');

        if ($code === null || $code === '') {
            return [[], 'assetcode ว่าง'];
        }

        return [[AssetType::CaseUnit, AssetType::Monitor], ''];
    }

    private function resolveTargetsByRules(MisAsset $row, MisAssetSplitConfig $split): array
    {
        $groupId = (string) $row->materialgroupid;
        $inCase = in_array($groupId, array_map('strval', $split->case_materialgroupids));
        $inMonitor = in_array($groupId, array_map('strval', $split->monitor_materialgroupids));

        if ($inCase && $inMonitor) {
            return [[], 'materialgroupid เข้าได้ทั้งสองกลุ่ม (ambiguous)'];
        }

        if ($inCase) {
            return [[AssetType::CaseUnit], ''];
        }

        if ($inMonitor) {
            return [[AssetType::Monitor], ''];
        }

        // keyword fallback
        $searchText = mb_strtolower(implode(' ', array_filter([
            (string) $row->assetname,
            (string) $row->spec,
            (string) $row->materialname,
        ])));

        $matchCase = $this->matchesKeywords($searchText, $split->case_keywords);
        $matchMonitor = $this->matchesKeywords($searchText, $split->monitor_keywords);

        if ($matchCase && $matchMonitor) {
            return [[], 'keyword เข้าได้ทั้งสองประเภท (ambiguous)'];
        }

        if ($matchMonitor) {
            return [[AssetType::Monitor], ''];
        }

        if ($matchCase) {
            return [[AssetType::CaseUnit], ''];
        }

        // unmatched policy
        return match ($split->unmatched_policy) {
            'case' => [[AssetType::CaseUnit], ''],
            'monitor' => [[AssetType::Monitor], ''],
            default => [[], 'ไม่ตรงกฎใดๆ'],
        };
    }

    private function matchesKeywords(string $text, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if (str_contains($text, mb_strtolower($kw))) {
                return true;
            }
        }

        return false;
    }

    private function resolveAssetCode(MisAsset $row, AssetType $type, MisAssetSplitConfig $split): ?string
    {
        $code = $this->fieldMapper()->resolve($row, 'asset_code');

        if ($code === null || $code === '') {
            return null;
        }

        $code = (string) $code;

        // โหมด pair: ต่อ suffix ถ้า unique constraint ชน
        if ($split->mode === 'pair') {
            $suffix = match ($type) {
                AssetType::CaseUnit => $split->pair_asset_code_suffix['case'] ?? '-C',
                AssetType::Monitor => $split->pair_asset_code_suffix['monitor'] ?? '-M',
            };

            $withSuffix = $code.$suffix;
            $conflictBase = Asset::withTrashed()
                ->where('asset_code', $code)
                ->where('type', $type)
                ->whereNull('mis_asset_id')
                ->exists();

            return $conflictBase ? $withSuffix : $code;
        }

        return $code;
    }

    private function mapFields(
        MisAsset $row,
        AssetType $type,
        string $assetCode,
        MisImportFilters $filters,
        bool $isUpdate = false,
    ): array {
        $mapper = $this->fieldMapper();

        $fields = [
            'asset_code' => $assetCode,
            'brand' => $mapper->resolve($row, 'brand'),
            'model' => $mapper->resolve($row, 'model'),
            'serial_number' => $mapper->resolve($row, 'serial_number'),
            'notes' => $mapper->resolve($row, 'notes'),
            'registered_at' => $mapper->resolve($row, 'registered_at'),
            'mis_status' => MisAssetStatus::normalize($row->assetstatus),
        ];

        if (! $isUpdate) {
            $fields['status'] = $filters->default_status;
            $fields['disposed_at'] = $filters->default_status === AssetStatus::Disposed
                ? now()
                : null;
            $fields['qr_token'] = (string) Str::uuid();
        }

        return $fields;
    }

    /**
     * @param  array<string, Asset>  $existingByKey
     * @return list<ImportMisPreviewRow>
     */
    private function buildPreviewEntries(
        MisAsset $row,
        MisAssetSplitConfig $split,
        MisImportFilters $filters,
        array $existingByKey,
    ): array {
        [$targets, $reason] = $this->resolveTargets($row, $split);

        if ($targets === []) {
            return [
                new ImportMisPreviewRow(
                    assetid: $row->assetid,
                    assetcode: $row->assetcode,
                    assetname: $row->assetname,
                    type: null,
                    mapped_asset_code: null,
                    brand: null,
                    model: null,
                    serial_number: null,
                    mis_status: MisAssetStatus::normalize($row->assetstatus),
                    action: ImportMisPreviewAction::Skip,
                    reason: $reason,
                ),
            ];
        }

        $entries = [];

        foreach ($targets as $type) {
            $existing = $existingByKey[$this->existingAssetKey($row->assetid, $type)] ?? null;

            if (! $filters->update_existing && $existing !== null) {
                $entries[] = $this->makePreviewRow(
                    $row,
                    $type,
                    mappedAssetCode: null,
                    action: ImportMisPreviewAction::Skip,
                    reason: 'มีอยู่แล้ว — ไม่อัปเดต',
                );

                continue;
            }

            $assetCode = $this->resolveAssetCode($row, $type, $split);

            if ($assetCode === null) {
                $entries[] = $this->makePreviewRow(
                    $row,
                    $type,
                    mappedAssetCode: null,
                    action: ImportMisPreviewAction::Skip,
                    reason: 'assetcode ว่าง',
                );

                continue;
            }

            $isUpdate = $existing !== null;
            $fields = $this->mapFields($row, $type, $assetCode, $filters, $isUpdate);

            $entries[] = $this->makePreviewRow(
                $row,
                $type,
                mappedAssetCode: $assetCode,
                action: $isUpdate ? ImportMisPreviewAction::Update : ImportMisPreviewAction::Create,
                reason: null,
                brand: $fields['brand'],
                model: $fields['model'],
                serialNumber: $fields['serial_number'],
                misStatus: $fields['mis_status'],
            );
        }

        return $entries;
    }

    private function makePreviewRow(
        MisAsset $row,
        AssetType $type,
        ?string $mappedAssetCode,
        ImportMisPreviewAction $action,
        ?string $reason,
        ?string $brand = null,
        ?string $model = null,
        ?string $serialNumber = null,
        ?string $misStatus = null,
    ): ImportMisPreviewRow {
        return new ImportMisPreviewRow(
            assetid: $row->assetid,
            assetcode: $row->assetcode,
            assetname: $row->assetname,
            type: $type,
            mapped_asset_code: $mappedAssetCode,
            brand: $brand,
            model: $model,
            serial_number: $serialNumber,
            mis_status: $misStatus ?? MisAssetStatus::normalize($row->assetstatus),
            action: $action,
            reason: $reason,
        );
    }

    /**
     * @return array<string, Asset>
     */
    private function indexExistingAssets(iterable $misRows): array
    {
        $ids = [];

        foreach ($misRows as $row) {
            if ($row->assetid !== null && $row->assetid !== '') {
                $ids[(string) $row->assetid] = $row->assetid;
            }
        }

        if ($ids === []) {
            return [];
        }

        return Asset::withTrashed()
            ->whereIn('mis_asset_id', array_values($ids))
            ->get()
            ->keyBy(fn (Asset $asset): string => $this->existingAssetKey($asset->mis_asset_id, $asset->type))
            ->all();
    }

    private function existingAssetKey(int|string $misAssetId, AssetType $type): string
    {
        return $misAssetId.'|'.$type->value;
    }
}
