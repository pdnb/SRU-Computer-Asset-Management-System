<?php

namespace App\Exports;

use App\Models\Desk;
use App\Services\QrCodeGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<Desk>
 */
class RoomDesksExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  list<int>  $roomIds
     */
    public function __construct(public array $roomIds) {}

    public function query(): Builder
    {
        return Desk::query()
            ->with(['room.building', 'caseAsset', 'monitorAsset'])
            ->when(
                $this->roomIds === [],
                fn (Builder $query) => $query->whereRaw('0 = 1'),
                fn (Builder $query) => $query->whereIn('room_id', $this->roomIds),
            )
            ->orderBy('room_id')
            ->orderBy('desk_number');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'อาคาร',
            'รหัสห้อง',
            'ชื่อห้อง',
            'เลขโต๊ะ',
            'ป้ายโต๊ะ',
            'รหัสครุภัณฑ์',
            'เปิดใช้งาน',
            'สถานะรวมโต๊ะ',
            'รหัสเคส',
            'สถานะเคส',
            'รหัสจอ',
            'สถานะจอ',
            'ลิงก์สาธารณะ',
        ];
    }

    /**
     * @param  Desk  $row
     * @return list<string|int|null>
     */
    public function map($row): array
    {
        $row->loadMissing(['room.building', 'caseAsset', 'monitorAsset']);

        return [
            $row->room?->building?->name,
            $row->room?->code,
            $row->room?->name,
            $row->desk_number,
            $row->displayLabel(),
            $row->asset_code,
            $row->is_active ? 'ใช่' : 'ไม่',
            self::trafficLightLabel($row->aggregateTrafficLightColor()),
            $row->caseAsset?->asset_code,
            $row->caseAsset?->status?->label(),
            $row->monitorAsset?->asset_code,
            $row->monitorAsset?->status?->label(),
            $row->qr_token ? QrCodeGenerator::deskUrl($row->qr_token) : '',
        ];
    }

    public static function trafficLightLabel(string $color): string
    {
        return match ($color) {
            'green' => 'พร้อมใช้งาน',
            'yellow' => 'มีปัญหา / รอซ่อม',
            'red' => 'วิกฤต',
            default => 'ว่างหรือยังไม่ครบอุปกรณ์',
        };
    }

    /**
     * @return Collection<int, list<string|int|null>>
     */
    public function collectionRows(): Collection
    {
        return $this->query()->get()->map(fn (Desk $desk): array => $this->map($desk));
    }
}
