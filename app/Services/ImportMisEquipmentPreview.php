<?php

namespace App\Services;

use App\Data\ImportMisPreviewRow;
use App\Enums\ImportMisPreviewAction;

readonly class ImportMisEquipmentPreview
{
    /**
     * @param  list<ImportMisPreviewRow>  $rows
     */
    public function __construct(
        public int $source_rows_count,
        public int $create_count,
        public int $update_count,
        public int $skip_count,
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
            connection_error: $connection_error,
            no_filter: $no_filter,
        );
    }

    /**
     * @param  list<ImportMisPreviewRow>  $rows
     */
    public static function fromRows(array $rows, int $sourceRowsCount): self
    {
        $create = 0;
        $update = 0;
        $skip = 0;

        foreach ($rows as $row) {
            match ($row->action) {
                ImportMisPreviewAction::Create => $create++,
                ImportMisPreviewAction::Update => $update++,
                ImportMisPreviewAction::Skip => $skip++,
            };
        }

        return new self($sourceRowsCount, $create, $update, $skip, $rows);
    }

    public function hasError(): bool
    {
        return $this->connection_error !== null;
    }

    public function summaryText(): string
    {
        if ($this->no_filter) {
            return 'กรุณาระบุตัวกรองอย่างน้อย 1 ตัว ก่อนดูตัวอย่าง';
        }

        if ($this->hasError()) {
            return 'ไม่สามารถเชื่อมต่อฐานข้อมูล PROMIS';
        }

        return "PROMIS {$this->source_rows_count} แถว → "
            ."สร้าง {$this->create_count}, อัปเดต {$this->update_count}, ข้าม {$this->skip_count}";
    }
}
