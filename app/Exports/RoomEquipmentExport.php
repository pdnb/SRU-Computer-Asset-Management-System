<?php

namespace App\Exports;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Builder;

class RoomEquipmentExport extends EquipmentExport
{
    /**
     * @param  list<int>  $roomIds
     */
    public function __construct(
        public array $roomIds,
        public bool $includeUnassigned = true,
    ) {
        parent::__construct();
    }

    public function query(): Builder
    {
        $query = Equipment::query()->with(['room.building', 'location.building']);

        if ($this->roomIds === []) {
            return $this->includeUnassigned
                ? $query->whereNull('room_id')->orderBy('asset_code')
                : $query->whereRaw('0 = 1');
        }

        $query->where(function (Builder $builder): void {
            $builder->whereIn('room_id', $this->roomIds);

            if ($this->includeUnassigned) {
                $builder->orWhereNull('room_id');
            }
        });

        return $query->orderBy('asset_code');
    }
}
