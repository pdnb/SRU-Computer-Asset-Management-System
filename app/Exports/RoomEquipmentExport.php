<?php

namespace App\Exports;

use App\Models\Equipment;
use App\Services\QrCodeGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * @implements WithMapping<Equipment>
 */
class RoomEquipmentExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    /**
     * @param  list<int>  $roomIds
     */
    public function __construct(
        public array $roomIds,
        public bool $includeUnassigned = true,
    ) {}

    public function title(): string
    {
        return 'ครุภัณฑ์อื่นๆ';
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

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'รหัสครุภัณฑ์',
            'หมวดหมู่',
            'ชื่อ',
            'ยี่ห้อ',
            'รุ่น',
            'หมายเลขเครื่อง',
            'อาคาร',
            'รหัสห้อง/สถานที่',
            'ชื่อห้อง/สถานที่',
            'ตำแหน่งย่อย',
            'IP Address',
            'สถานะ',
            'ลิงก์สาธารณะ',
        ];
    }

    /**
     * @param  Equipment  $row
     * @return list<string|null>
     */
    public function map($row): array
    {
        $row->loadMissing(['room.building', 'location.building']);

        return [
            $row->asset_code,
            $row->category?->label(),
            $row->name,
            $row->brand,
            $row->model,
            $row->serial_number,
            ($row->room ?? $row->location)?->building?->name,
            ($row->room ?? $row->location)?->code,
            ($row->room ?? $row->location)?->name,
            $row->location_note,
            $row->ip_address,
            $row->status?->label(),
            $row->qr_token ? QrCodeGenerator::equipmentUrl($row->qr_token) : '',
        ];
    }

    /**
     * @return Collection<int, list<string|null>>
     */
    public function collectionRows(): Collection
    {
        return $this->query()->get()->map(fn (Equipment $equipment): array => $this->map($equipment));
    }
}
