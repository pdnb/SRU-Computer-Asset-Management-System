<?php

namespace App\Exports;

use App\Models\RoomInspection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * @implements WithMapping<RoomInspection>
 */
class RoomInspectionsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private ?Builder $inspectionQuery = null) {}

    public function title(): string
    {
        return 'ประวัติตรวจเช็คห้อง';
    }

    public function query(): Builder
    {
        return ($this->inspectionQuery ?? RoomInspection::query()->orderByDesc('started_at'))
            ->with(['room.building', 'inspector']);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'อาคาร',
            'รหัสห้อง',
            'ห้อง',
            'ผู้ตรวจ',
            'สถานะ',
            'ความคืบหน้า (โต๊ะ)',
            'ความคืบหน้า (สิ่งอำนวยความสะดวก)',
            'เริ่มเมื่อ',
            'ปิดรอบเมื่อ',
            'หมายเหตุ',
        ];
    }

    /**
     * @param  RoomInspection  $row
     * @return list<string|null>
     */
    public function map($row): array
    {
        return [
            $row->room?->building?->name,
            $row->room?->code,
            $row->room?->name,
            $row->inspector?->name,
            $row->status->label(),
            $row->progressLabel(),
            $row->facilityProgressLabel(),
            $row->started_at?->format('Y-m-d H:i'),
            $row->completed_at?->format('Y-m-d H:i'),
            $row->notes,
        ];
    }

    /**
     * @return Collection<int, list<string|null>>
     */
    public function collectionRows(): Collection
    {
        return $this->query()->get()->map(fn (RoomInspection $inspection): array => $this->map($inspection));
    }
}
