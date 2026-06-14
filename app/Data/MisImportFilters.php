<?php

namespace App\Data;

use App\Enums\AssetStatus;

readonly class MisImportFilters
{
    public function __construct(
        /** กรอง materialgroupid (หลายรายการ) */
        public array $materialgroupids = [],
        /** กรอง slcode (คลังพัสดุ) */
        public ?string $slcode = null,
        /** receivedate ตั้งแต่ */
        public ?string $received_from = null,
        /** receivedate ถึง */
        public ?string $received_to = null,
        /** ค้น assetcode แบบ LIKE */
        public ?string $assetcode = null,
        /** กรอง assetstatus ใน PROMIS */
        public ?string $assetstatus = null,
        /** สถานะที่จะกำหนดให้ครุภัณฑ์ที่นำเข้า (กำหนดเองได้) */
        public AssetStatus $default_status = AssetStatus::InService,
        /** อัปเดต record ที่มีอยู่แล้ว (ถ้า false = ข้าม record ที่มี mis_asset_id แล้ว) */
        public bool $update_existing = true,
    ) {}

    /** ต้องมีตัวกรองอย่างน้อย 1 ตัวก่อน query PROMIS */
    public function hasAnyFilter(): bool
    {
        return ! empty($this->materialgroupids)
            || ($this->slcode !== null && $this->slcode !== '')
            || $this->received_from !== null
            || $this->received_to !== null
            || ($this->assetcode !== null && $this->assetcode !== '')
            || $this->assetstatus !== null;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            materialgroupids: (array) ($data['materialgroupids'] ?? []),
            slcode: filled($data['slcode'] ?? null) ? (string) $data['slcode'] : null,
            received_from: $data['received_from'] ?? null,
            received_to: $data['received_to'] ?? null,
            assetcode: $data['assetcode'] ?? null,
            assetstatus: $data['assetstatus'] ?? null,
            default_status: AssetStatus::tryFrom($data['default_status'] ?? '') ?? AssetStatus::InService,
            update_existing: (bool) ($data['update_existing'] ?? true),
        );
    }
}
