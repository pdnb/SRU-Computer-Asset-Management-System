<?php

namespace App\Services;

use App\Data\ImportMisPreviewRow;
use App\Data\MisImportFilters;
use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Enums\ImportMisPreviewAction;
use App\Models\Equipment;
use App\Models\MisAsset;
use App\Support\MisAssetStatus;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class ImportMisEquipment
{
    public function __construct(
        private ?MisFieldMapper $fieldMapper = null,
    ) {}

    private function fieldMapper(): MisFieldMapper
    {
        return $this->fieldMapper ??= MisFieldMapper::fromConfig();
    }

    public function preview(MisImportFilters $filters): ImportMisEquipmentPreview
    {
        if (! $filters->hasAnyFilter()) {
            return ImportMisEquipmentPreview::empty(no_filter: true);
        }

        /** @var list<ImportMisPreviewRow> $rows */
        $rows = [];
        $sourceRowsCount = 0;

        try {
            MisAsset::forImport($filters)->chunkById(
                config('mis_import.chunk_size', 200),
                function ($misRows) use ($filters, &$rows, &$sourceRowsCount) {
                    $existingIds = $this->existingMisIds($misRows);

                    foreach ($misRows as $row) {
                        $sourceRowsCount++;
                        $rows[] = $this->buildPreviewRow($row, $filters, isset($existingIds[(string) $row->assetid]));
                    }
                },
                'assetid',
            );
        } catch (\Exception $e) {
            return ImportMisEquipmentPreview::empty(connection_error: $e->getMessage());
        }

        return ImportMisEquipmentPreview::fromRows($rows, $sourceRowsCount);
    }

    public function import(MisImportFilters $filters, EquipmentCategory $category, ?int $roomId = null, ?int $locationId = null): ImportMisEquipmentResult
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        try {
            MisAsset::forImport($filters)->chunkById(
                config('mis_import.chunk_size', 200),
                function ($rows) use ($filters, $category, $roomId, $locationId, &$created, &$updated, &$skipped, &$errors) {
                    foreach ($rows as $row) {
                        $existing = Equipment::withTrashed()
                            ->where('mis_asset_id', $row->assetid)
                            ->first();

                        if ($existing !== null && ! $filters->update_existing) {
                            $skipped++;

                            continue;
                        }

                        $assetCode = $this->fieldMapper()->resolve($row, 'asset_code');

                        if ($assetCode === null || $assetCode === '') {
                            $errors[] = "assetid {$row->assetid}: assetcode ว่าง ข้าม";
                            $skipped++;

                            continue;
                        }

                        try {
                            $fields = $this->mapFields($row, (string) $assetCode, $filters, $existing !== null);

                            if ($existing) {
                                if ($roomId !== null || $locationId !== null) {
                                    $fields['room_id'] = $roomId;
                                    $fields['location_id'] = $locationId;
                                }

                                $existing->fill($fields)->save();
                                $updated++;
                            } else {
                                Equipment::create(array_merge($fields, [
                                    'mis_asset_id' => $row->assetid,
                                    'category' => $category,
                                    'room_id' => $roomId,
                                    'location_id' => $locationId,
                                ]));
                                $created++;
                            }
                        } catch (QueryException $e) {
                            $errors[] = "assetid {$row->assetid}: {$e->getMessage()}";
                            $skipped++;
                        }
                    }
                },
                'assetid',
            );
        } catch (\Exception $e) {
            $errors[] = 'Connection error: '.$e->getMessage();
        }

        return new ImportMisEquipmentResult($created, $updated, $skipped, $errors);
    }

    /**
     * @return array<string, mixed>
     */
    private function mapFields(MisAsset $row, string $assetCode, MisImportFilters $filters, bool $isUpdate): array
    {
        $mapper = $this->fieldMapper();

        $fields = [
            'asset_code' => $assetCode,
            'name' => $this->resolveName($row, $assetCode),
            'brand' => $mapper->resolve($row, 'brand'),
            'model' => $mapper->resolve($row, 'model'),
            'serial_number' => $mapper->resolve($row, 'serial_number'),
            'notes' => $mapper->resolve($row, 'notes'),
            'registered_at' => $mapper->resolve($row, 'registered_at'),
            'mis_status' => MisAssetStatus::normalize($row->assetstatus),
        ];

        if (! $isUpdate) {
            $fields['status'] = $filters->default_status;
            $fields['disposed_at'] = $filters->default_status === AssetStatus::Disposed ? now() : null;
            $fields['qr_token'] = (string) Str::uuid();
        }

        return $fields;
    }

    private function resolveName(MisAsset $row, string $fallback): string
    {
        $name = trim((string) $row->assetname);

        return $name !== '' ? Str::limit($name, 250, '') : $fallback;
    }

    private function buildPreviewRow(MisAsset $row, MisImportFilters $filters, bool $exists): ImportMisPreviewRow
    {
        $assetCode = $this->fieldMapper()->resolve($row, 'asset_code');
        $misStatus = MisAssetStatus::normalize($row->assetstatus);

        if ($assetCode === null || $assetCode === '') {
            return $this->makeRow($row, null, ImportMisPreviewAction::Skip, 'assetcode ว่าง', $misStatus);
        }

        if ($exists && ! $filters->update_existing) {
            return $this->makeRow($row, null, ImportMisPreviewAction::Skip, 'มีอยู่แล้ว — ไม่อัปเดต', $misStatus);
        }

        return $this->makeRow(
            $row,
            (string) $assetCode,
            $exists ? ImportMisPreviewAction::Update : ImportMisPreviewAction::Create,
            null,
            $misStatus,
            $this->fieldMapper()->resolve($row, 'brand'),
            $this->fieldMapper()->resolve($row, 'model'),
            $this->fieldMapper()->resolve($row, 'serial_number'),
        );
    }

    private function makeRow(
        MisAsset $row,
        ?string $mappedAssetCode,
        ImportMisPreviewAction $action,
        ?string $reason,
        ?string $misStatus,
        ?string $brand = null,
        ?string $model = null,
        ?string $serialNumber = null,
    ): ImportMisPreviewRow {
        return new ImportMisPreviewRow(
            assetid: $row->assetid,
            assetcode: $row->assetcode,
            assetname: $row->assetname,
            type: null,
            mapped_asset_code: $mappedAssetCode,
            brand: $brand,
            model: $model,
            serial_number: $serialNumber,
            mis_status: $misStatus,
            action: $action,
            reason: $reason,
        );
    }

    /**
     * @return array<string, true>
     */
    private function existingMisIds(iterable $misRows): array
    {
        $ids = [];

        foreach ($misRows as $row) {
            if ($row->assetid !== null && $row->assetid !== '') {
                $ids[] = $row->assetid;
            }
        }

        if ($ids === []) {
            return [];
        }

        return Equipment::withTrashed()
            ->whereIn('mis_asset_id', $ids)
            ->pluck('mis_asset_id')
            ->mapWithKeys(fn ($id): array => [(string) $id => true])
            ->all();
    }
}
