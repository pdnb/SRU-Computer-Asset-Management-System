<?php

namespace App\Services;

use App\Data\MisAssetSplitConfig;
use App\Data\MisImportFilters;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Models\Asset;
use App\Models\MisAsset;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class ImportMisAssets
{
    // ------------------------------------------------------------------
    // Public API
    // ------------------------------------------------------------------

    public function preview(MisImportFilters $filters, MisAssetSplitConfig $split): ImportMisAssetsPreview
    {
        if (! $filters->hasAnyFilter()) {
            return new ImportMisAssetsPreview(
                rows_matched: 0,
                case_count: 0,
                monitor_count: 0,
                skipped_count: 0,
                skipped_samples: [],
                no_filter: true,
            );
        }

        $caseCount = 0;
        $monitorCount = 0;
        $skippedCount = 0;
        $caseSamples = [];
        $monitorSamples = [];
        $skippedSamples = [];

        try {
            MisAsset::forImport($filters)->chunkById(
                config('mis_import.chunk_size', 200),
                function ($rows) use ($split, &$caseCount, &$monitorCount, &$skippedCount, &$caseSamples, &$monitorSamples, &$skippedSamples) {
                    foreach ($rows as $row) {
                        [$targets, $reason] = $this->resolveTargets($row, $split);

                        foreach ($targets as $type) {
                            if ($type === AssetType::CaseUnit) {
                                $caseCount++;
                                if (count($caseSamples) < 5) {
                                    $caseSamples[] = $this->sampleRow($row);
                                }
                            } else {
                                $monitorCount++;
                                if (count($monitorSamples) < 5) {
                                    $monitorSamples[] = $this->sampleRow($row);
                                }
                            }
                        }

                        if (empty($targets)) {
                            $skippedCount++;
                            if (count($skippedSamples) < 5) {
                                $skippedSamples[] = [
                                    'assetid' => $row->assetid,
                                    'assetcode' => $row->assetcode,
                                    'assetname' => $row->assetname,
                                    'reason' => $reason,
                                ];
                            }
                        }
                    }
                },
                'assetid',
            );
        } catch (\Exception $e) {
            return new ImportMisAssetsPreview(
                rows_matched: 0,
                case_count: 0,
                monitor_count: 0,
                skipped_count: 0,
                connection_error: $e->getMessage(),
            );
        }

        return new ImportMisAssetsPreview(
            rows_matched: $caseCount + $monitorCount + $skippedCount,
            case_count: $caseCount,
            monitor_count: $monitorCount,
            skipped_count: $skippedCount,
            case_samples: $caseSamples,
            monitor_samples: $monitorSamples,
            skipped_samples: $skippedSamples,
        );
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

                                $fields = $this->mapFields($row, $type, $assetCode, $filters);

                                if ($existing) {
                                    // ไม่ overwrite qr_token ของ record เดิม
                                    unset($fields['qr_token']);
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
        if (empty(trim((string) $row->assetcode))) {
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
        $codeColumn = config('mis_import.asset_code_column', 'assetcode');
        $fallback = config('mis_import.asset_code_fallback', 'assetcodeold1');

        $code = trim((string) ($row->$codeColumn ?? ''));

        if ($code === '') {
            $code = trim((string) ($row->$fallback ?? ''));
        }

        if ($code === '') {
            return null;
        }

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

    private function mapFields(MisAsset $row, AssetType $type, string $assetCode, MisImportFilters $filters): array
    {
        $registeredAt = ! empty($row->receivedate)
            ? Carbon::parse($row->receivedate)
            : null;

        $notesParts = array_filter([
            $row->assetname ? 'ชื่อ: '.(string) $row->assetname : null,
            $row->location_t ? 'สถานที่: '.(string) $row->location_t : null,
            $row->remark ? 'หมายเหตุ: '.(string) $row->remark : null,
        ]);
        $notes = $notesParts ? implode(' | ', $notesParts) : null;

        return [
            'asset_code' => $assetCode,
            'brand' => $this->extractBrand($row),
            'model' => $this->extractModel($row),
            'serial_number' => null,
            'status' => $filters->default_status,
            'notes' => $notes,
            'registered_at' => $registeredAt,
            'disposed_at' => $filters->default_status === AssetStatus::Disposed
                ? now()
                : null,
            'qr_token' => (string) Str::uuid(),
        ];
    }

    private function sampleRow(MisAsset $row): array
    {
        return [
            'assetid' => $row->assetid,
            'assetcode' => $row->assetcode,
            'assetname' => $row->assetname,
            'brand' => $this->extractBrand($row) ?? '',
            'model' => $this->extractModel($row) ?? '',
        ];
    }

    private function extractBrand(MisAsset $row): ?string
    {
        $name = trim((string) ($row->materialname ?? ''));

        return $name !== '' ? $name : null;
    }

    private function extractModel(MisAsset $row): ?string
    {
        $spec = trim((string) ($row->spec ?? ''));
        if ($spec !== '') {
            return $spec;
        }

        $name = trim((string) ($row->assetname ?? ''));

        return $name !== '' ? $name : null;
    }
}

// ------------------------------------------------------------------
// Value objects (result + preview)
// ------------------------------------------------------------------

readonly class ImportMisAssetsPreview
{
    public function __construct(
        public int $rows_matched,
        public int $case_count,
        public int $monitor_count,
        public int $skipped_count,
        /** @var array<array{assetid:mixed, assetcode:mixed, assetname:mixed, brand:mixed, model:mixed}> */
        public array $case_samples = [],
        /** @var array<array{assetid:mixed, assetcode:mixed, assetname:mixed, brand:mixed, model:mixed}> */
        public array $monitor_samples = [],
        /** @var array<array{assetid:mixed, assetcode:mixed, assetname:mixed, reason:string}> */
        public array $skipped_samples = [],
        public ?string $connection_error = null,
        public bool $no_filter = false,
    ) {}

    public function hasError(): bool
    {
        return $this->connection_error !== null;
    }

    public function summaryText(): string
    {
        if ($this->no_filter) {
            return 'กรุณาระบุตัวกรองอย่างน้อย 1 ตัว (รหัสครุภัณฑ์, หน่วยงาน, กลุ่มวัสดุ, ช่วงวันรับ หรือสถานะ) ก่อนดูตัวอย่าง';
        }

        if ($this->hasError()) {
            return 'ไม่สามารถเชื่อมต่อฐานข้อมูล PROMIS';
        }

        return "พบ {$this->rows_matched} แถว → เคส {$this->case_count}, จอ {$this->monitor_count}, ข้าม {$this->skipped_count}";
    }

    public function toHtml(): string
    {
        if ($this->no_filter) {
            return '<p class="text-sm text-gray-500 italic">'
                .'กรุณาระบุตัวกรองอย่างน้อย 1 ตัว เพื่อดูตัวอย่างข้อมูล</p>';
        }

        if ($this->hasError()) {
            return '<p class="text-sm text-red-600">⚠ '
                .e($this->connection_error).'</p>';
        }

        $html = '<div class="space-y-4 text-sm">';

        // ── สรุปจำนวน ──────────────────────────────────────────────────────
        $html .= '<p class="font-medium text-gray-700">'
            ."พบ <strong>{$this->rows_matched}</strong> แถว → "
            ."เคส <strong class=\"text-blue-600\">{$this->case_count}</strong>, "
            ."จอ <strong class=\"text-indigo-600\">{$this->monitor_count}</strong>, "
            ."ข้าม <strong class=\"text-gray-400\">{$this->skipped_count}</strong></p>";

        /*
        // ── ตัวอย่างเคส ────────────────────────────────────────────────────
        if (! empty($this->case_samples)) {
            $html .= self::sampleTable('ตัวอย่างเคส (5 รายการแรก)', $this->case_samples, 'blue');
        }

        // ── ตัวอย่างจอ ─────────────────────────────────────────────────────
        if (! empty($this->monitor_samples)) {
            $html .= self::sampleTable('ตัวอย่างหน้าจอ (5 รายการแรก)', $this->monitor_samples, 'indigo');
        }

        // ── ตัวอย่างที่ข้าม ────────────────────────────────────────────────
        if (! empty($this->skipped_samples)) {
            $html .= self::skippedTable($this->skipped_samples);
        }
        */

        $html .= '</div>';

        return $html;
    }

    private static function sampleTable(string $title, array $rows, string $color): string
    {
        $html = "<div><p class=\"font-medium text-{$color}-700 mb-1\">{$title}</p>"
            .'<table class="w-full text-xs border-collapse">'
            .'<thead><tr class="bg-gray-100 text-left">'
            .'<th class="px-2 py-1 border border-gray-200">รหัส</th>'
            .'<th class="px-2 py-1 border border-gray-200">ชื่อ</th>'
            .'<th class="px-2 py-1 border border-gray-200">ยี่ห้อ</th>'
            .'<th class="px-2 py-1 border border-gray-200">รุ่น/สเปก</th>'
            .'</tr></thead><tbody>';

        foreach ($rows as $r) {
            $html .= '<tr class="odd:bg-white even:bg-gray-50">'
                .'<td class="px-2 py-1 border border-gray-200 font-mono">'.e((string) $r['assetcode']).'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.e((string) $r['assetname']).'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.e((string) $r['brand']).'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.e((string) $r['model']).'</td>'
                .'</tr>';
        }

        $html .= '</tbody></table></div>';

        return $html;
    }

    private static function skippedTable(array $rows): string
    {
        $html = '<div><p class="font-medium text-gray-500 mb-1">ตัวอย่างแถวที่ข้าม (5 รายการแรก)</p>'
            .'<table class="w-full text-xs border-collapse">'
            .'<thead><tr class="bg-gray-100 text-left">'
            .'<th class="px-2 py-1 border border-gray-200">รหัส</th>'
            .'<th class="px-2 py-1 border border-gray-200">ชื่อ</th>'
            .'<th class="px-2 py-1 border border-gray-200">เหตุผล</th>'
            .'</tr></thead><tbody>';

        foreach ($rows as $r) {
            $html .= '<tr class="odd:bg-white even:bg-gray-50">'
                .'<td class="px-2 py-1 border border-gray-200 font-mono">'.e((string) $r['assetcode']).'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.e((string) $r['assetname']).'</td>'
                .'<td class="px-2 py-1 border border-gray-200 text-red-500">'.e((string) $r['reason']).'</td>'
                .'</tr>';
        }

        $html .= '</tbody></table></div>';

        return $html;
    }
}

readonly class ImportMisAssetsResult
{
    public function __construct(
        public int $created,
        public int $updated,
        public int $skipped,
        public int $case_created,
        public int $monitor_created,
        public array $errors = [],
    ) {}

    public function successMessage(): string
    {
        return "นำเข้าสำเร็จ: สร้าง {$this->created} (เคส {$this->case_created}, จอ {$this->monitor_created}), อัปเดต {$this->updated}, ข้าม {$this->skipped}";
    }
}
