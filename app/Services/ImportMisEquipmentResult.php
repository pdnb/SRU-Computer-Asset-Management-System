<?php

namespace App\Services;

readonly class ImportMisEquipmentResult
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $skipped,
        public array $errors = [],
    ) {}

    public function successMessage(): string
    {
        return "นำเข้าสำเร็จ: สร้าง {$this->created}, อัปเดต {$this->updated}, ข้าม {$this->skipped}";
    }
}
