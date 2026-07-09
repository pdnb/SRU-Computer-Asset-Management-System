<?php

namespace App\Services;

use App\Data\ImportMisPreviewRow;
use App\Enums\AssetType;
use App\Enums\ImportMisPreviewAction;
use App\Support\MisAssetStatus;

readonly class ImportMisAssetsPreview
{
    /**
     * @param  list<ImportMisPreviewRow>  $rows
     */
    public function __construct(
        public int $source_rows_count,
        public int $create_count,
        public int $update_count,
        public int $skip_count,
        public int $case_count,
        public int $monitor_count,
        public int $case_create_count,
        public int $case_update_count,
        public int $monitor_create_count,
        public int $monitor_update_count,
        public array $rows = [],
        public ?string $connection_error = null,
        public bool $no_filter = false,
    ) {}

    public static function empty(?string $connection_error = null, bool $no_filter = false): self
    {
        return new self(
            source_rows_count: 0,
            create_count: 0,
            update_count: 0,
            skip_count: 0,
            case_count: 0,
            monitor_count: 0,
            case_create_count: 0,
            case_update_count: 0,
            monitor_create_count: 0,
            monitor_update_count: 0,
            connection_error: $connection_error,
            no_filter: $no_filter,
        );
    }

    /**
     * @param  list<ImportMisPreviewRow>  $rows
     */
    public static function fromRows(array $rows, int $sourceRowsCount): self
    {
        $createCount = 0;
        $updateCount = 0;
        $skipCount = 0;
        $caseCount = 0;
        $monitorCount = 0;
        $caseCreate = 0;
        $caseUpdate = 0;
        $monitorCreate = 0;
        $monitorUpdate = 0;

        foreach ($rows as $row) {
            match ($row->action) {
                ImportMisPreviewAction::Create => $createCount++,
                ImportMisPreviewAction::Update => $updateCount++,
                ImportMisPreviewAction::Skip => $skipCount++,
            };

            if ($row->type === AssetType::CaseUnit) {
                $caseCount++;
                match ($row->action) {
                    ImportMisPreviewAction::Create => $caseCreate++,
                    ImportMisPreviewAction::Update => $caseUpdate++,
                    default => null,
                };
            }

            if ($row->type === AssetType::Monitor) {
                $monitorCount++;
                match ($row->action) {
                    ImportMisPreviewAction::Create => $monitorCreate++,
                    ImportMisPreviewAction::Update => $monitorUpdate++,
                    default => null,
                };
            }
        }

        return new self(
            source_rows_count: $sourceRowsCount,
            create_count: $createCount,
            update_count: $updateCount,
            skip_count: $skipCount,
            case_count: $caseCount,
            monitor_count: $monitorCount,
            case_create_count: $caseCreate,
            case_update_count: $caseUpdate,
            monitor_create_count: $monitorCreate,
            monitor_update_count: $monitorUpdate,
            rows: $rows,
        );
    }

    /** @return list<array<string, mixed>> */
    public function rowsAsArrays(): array
    {
        return array_map(fn (ImportMisPreviewRow $row): array => $row->toArray(), $this->rows);
    }

    public function hasError(): bool
    {
        return $this->connection_error !== null;
    }

    public function summaryText(): string
    {
        if ($this->no_filter) {
            return 'กรุณาระบุตัวกรองอย่างน้อย 1 ตัว (รหัสครุภัณฑ์, คลังพัสดุ, กลุ่มวัสดุ, ช่วงวันรับ หรือสถานะ) ก่อนดูตัวอย่าง';
        }

        if ($this->hasError()) {
            return 'ไม่สามารถเชื่อมต่อฐานข้อมูล PROMIS';
        }

        return "PROMIS {$this->source_rows_count} แถว → "
            ."สร้าง {$this->create_count}, อัปเดต {$this->update_count}, ข้าม {$this->skip_count} "
            ."(เคส {$this->case_count}, จอ {$this->monitor_count})";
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

        $html .= '<p class="font-medium text-gray-700">'
            ."PROMIS <strong>{$this->source_rows_count}</strong> แถว → "
            ."สร้าง <strong class=\"text-green-600\">{$this->create_count}</strong>, "
            ."อัปเดต <strong class=\"text-amber-600\">{$this->update_count}</strong>, "
            ."ข้าม <strong class=\"text-gray-400\">{$this->skip_count}</strong><br>"
            ."เคส {$this->case_count} (สร้าง {$this->case_create_count}, อัปเดต {$this->case_update_count}) · "
            ."จอ {$this->monitor_count} (สร้าง {$this->monitor_create_count}, อัปเดต {$this->monitor_update_count})"
            .'</p>';

        if ($this->rows !== []) {
            $html .= self::previewTable($this->rows);
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * @param  list<ImportMisPreviewRow>  $rows
     */
    private static function previewTable(array $rows): string
    {
        $html = '<div class="max-h-96 overflow-y-auto">'
            .'<table class="w-full text-xs border-collapse">'
            .'<thead><tr class="bg-gray-100 text-left sticky top-0">'
            .'<th class="px-2 py-1 border border-gray-200">รหัส MIS</th>'
            .'<th class="px-2 py-1 border border-gray-200">รหัสที่ map</th>'
            .'<th class="px-2 py-1 border border-gray-200">ชื่อ</th>'
            .'<th class="px-2 py-1 border border-gray-200">ประเภท</th>'
            .'<th class="px-2 py-1 border border-gray-200">brand</th>'
            .'<th class="px-2 py-1 border border-gray-200">model</th>'
            .'<th class="px-2 py-1 border border-gray-200">สถานะ MIS</th>'
            .'<th class="px-2 py-1 border border-gray-200">การทำ</th>'
            .'<th class="px-2 py-1 border border-gray-200">เหตุผล</th>'
            .'</tr></thead><tbody>';

        foreach ($rows as $row) {
            $actionLabel = $row->action->label();
            $typeLabel = $row->type?->label() ?? '—';
            $actionClass = match ($row->action) {
                ImportMisPreviewAction::Create => 'text-green-600',
                ImportMisPreviewAction::Update => 'text-amber-600',
                ImportMisPreviewAction::Skip => 'text-gray-500',
            };

            $html .= '<tr class="odd:bg-white even:bg-gray-50">'
                .'<td class="px-2 py-1 border border-gray-200 font-mono">'.e((string) $row->assetcode).'</td>'
                .'<td class="px-2 py-1 border border-gray-200 font-mono">'.e((string) ($row->mapped_asset_code ?? '—')).'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.e((string) $row->assetname).'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.$typeLabel.'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.e((string) ($row->brand ?? '—')).'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.e((string) ($row->model ?? '—')).'</td>'
                .'<td class="px-2 py-1 border border-gray-200">'.e(MisAssetStatus::label($row->mis_status) ?? '—').'</td>'
                .'<td class="px-2 py-1 border border-gray-200 '.$actionClass.'">'.e($actionLabel).'</td>'
                .'<td class="px-2 py-1 border border-gray-200 text-red-500">'.e((string) ($row->reason ?? '')).'</td>'
                .'</tr>';
        }

        $html .= '</tbody></table></div>';

        return $html;
    }
}
