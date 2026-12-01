<?php

namespace App\Exports;

use App\Models\Asset;
use App\Models\Desk;
use App\Services\QrCodeGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * @implements WithMapping<Asset>
 */
class RoomAssetsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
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
        return 'ครุภัณฑ์คอมพิวเตอร์';
    }

    public function query(): Builder
    {
        $query = Asset::query()
            ->with(['deskAsCase.room.building', 'deskAsMonitor.room.building']);

        if ($this->includeUnassigned) {
            $query->where(function (Builder $builder): void {
                $builder->where(function (Builder $unassigned): void {
                    $unassigned->whereDoesntHave('deskAsCase')
                        ->whereDoesntHave('deskAsMonitor');
                });

                if ($this->roomIds !== []) {
                    $builder->orWhereHas('deskAsCase', fn (Builder $desk) => $desk->whereIn('room_id', $this->roomIds))
                        ->orWhereHas('deskAsMonitor', fn (Builder $desk) => $desk->whereIn('room_id', $this->roomIds));
                }
            });
        } elseif ($this->roomIds === []) {
            $query->whereRaw('0 = 1');
        } else {
            $query->where(function (Builder $builder): void {
                $builder->whereHas('deskAsCase', fn (Builder $desk) => $desk->whereIn('room_id', $this->roomIds))
                    ->orWhereHas('deskAsMonitor', fn (Builder $desk) => $desk->whereIn('room_id', $this->roomIds));
            });
        }

        return $query->orderBy('asset_code');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'รหัสครุภัณฑ์',
            'ประเภท',
            'ยี่ห้อ',
            'รุ่น',
            'หมายเลขเครื่อง',
            'สถานะ',
            'สถานะ MIS',
            'อาคาร',
            'รหัสห้อง',
            'ชื่อห้อง',
            'โต๊ะ',
            'บทบาทบนโต๊ะ',
            'หมายเหตุ',
            'ลิงก์สาธารณะ',
        ];
    }

    /**
     * @param  Asset  $row
     * @return list<string|null>
     */
    public function map($row): array
    {
        $row->loadMissing(['deskAsCase.room.building', 'deskAsMonitor.room.building']);

        $desk = $row->deskAsCase ?? $row->deskAsMonitor;
        $role = $this->deskRole($row, $desk);

        return [
            $row->asset_code,
            $row->type?->label(),
            $row->brand,
            $row->model,
            $row->serial_number,
            $row->status?->label(),
            $row->mis_status,
            $desk?->room?->building?->name,
            $desk?->room?->code,
            $desk?->room?->name,
            $desk?->displayLabel() ?? 'ยังไม่ผูกโต๊ะ',
            $role,
            $row->notes,
            $row->qr_token ? QrCodeGenerator::assetUrl($row->qr_token) : '',
        ];
    }

    private function deskRole(Asset $asset, ?Desk $desk): string
    {
        if ($desk === null) {
            return '';
        }

        if ($desk->case_asset_id === $asset->id) {
            return 'เคส';
        }

        if ($desk->monitor_asset_id === $asset->id) {
            return 'จอ';
        }

        return '';
    }

    /**
     * @return Collection<int, list<string|null>>
     */
    public function collectionRows(): Collection
    {
        return $this->query()->get()->map(fn (Asset $asset): array => $this->map($asset));
    }
}
