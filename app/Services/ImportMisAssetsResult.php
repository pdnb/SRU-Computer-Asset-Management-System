<?php

namespace App\Services;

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
