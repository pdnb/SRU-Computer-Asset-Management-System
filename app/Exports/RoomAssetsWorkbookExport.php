<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RoomAssetsWorkbookExport implements WithMultipleSheets
{
    /**
     * @param  list<int>  $roomIds
     */
    public function __construct(
        public array $roomIds,
        public bool $includeUnassigned = true,
    ) {}

    /**
     * @return list<RoomAssetsExport|RoomEquipmentExport>
     */
    public function sheets(): array
    {
        return [
            new RoomAssetsExport($this->roomIds, $this->includeUnassigned),
            new RoomEquipmentExport($this->roomIds, $this->includeUnassigned),
        ];
    }
}
