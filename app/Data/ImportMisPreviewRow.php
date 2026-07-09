<?php

namespace App\Data;

use App\Enums\AssetType;
use App\Enums\ImportMisPreviewAction;

readonly class ImportMisPreviewRow
{
    public function __construct(
        public int|string $assetid,
        public ?string $assetcode,
        public ?string $assetname,
        public ?AssetType $type,
        public ?string $mapped_asset_code,
        public ?string $brand,
        public ?string $model,
        public ?string $serial_number,
        public ?string $mis_status,
        public ImportMisPreviewAction $action,
        public ?string $reason = null,
    ) {}

    /**
     * @return array{
     *     assetid: int|string,
     *     assetcode: ?string,
     *     assetname: ?string,
     *     type: ?string,
     *     mapped_asset_code: ?string,
     *     brand: ?string,
     *     model: ?string,
     *     serial_number: ?string,
     *     mis_status: ?string,
     *     action: string,
     *     reason: ?string,
     * }
     */
    public function toArray(): array
    {
        return [
            'assetid' => $this->assetid,
            'assetcode' => $this->assetcode,
            'assetname' => $this->assetname,
            'type' => $this->type?->value,
            'mapped_asset_code' => $this->mapped_asset_code,
            'brand' => $this->brand,
            'model' => $this->model,
            'serial_number' => $this->serial_number,
            'mis_status' => $this->mis_status,
            'action' => $this->action->value,
            'reason' => $this->reason,
        ];
    }
}
