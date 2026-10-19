<?php

namespace App\Services;

use App\Models\AgentDevice;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * สร้างข้อมูลผังห้องสำหรับมุมมอง 3 มิติ (ใช้ผังเดียวกับ RoomDeskGridLayout)
 */
class RoomScene3dBuilder
{
    /**
     * @return array{
     *     columns: int,
     *     desks: list<array{
     *         id: int,
     *         number: int,
     *         label: string,
     *         isInstructor: bool,
     *         row: int,
     *         col: int,
     *         color: string,
     *         url: string,
     *         case: array{assetCode: string, statusLabel: string, color: string}|null,
     *         monitor: array{assetCode: string, statusLabel: string, color: string}|null,
     *         online: bool|null,
     *         device?: array{hostname: string|null, ip: string|null, loggedInUser: string|null, lastSeenHuman: string|null},
     *     }>,
     * }
     */
    public static function build(Room $room, ?User $viewer = null): array
    {
        $layout = RoomDeskGridLayout::forRoom($room);
        $canSeeDevice = (bool) $viewer?->canRepairAssets();

        $desks = [];

        if ($layout['instructor']) {
            $desks[] = [$layout['instructor'], 0, 0];
        }

        $layout['students']->values()->each(function (Desk $desk, int $index) use (&$desks) {
            $desks[] = [
                $desk,
                intdiv($index, RoomDeskGridLayout::STUDENT_COLUMNS) + 1,
                $index % RoomDeskGridLayout::STUDENT_COLUMNS,
            ];
        });

        (new EloquentCollection(array_column($desks, 0)))->loadMissing('caseAsset.agentDevice');

        return [
            'columns' => RoomDeskGridLayout::STUDENT_COLUMNS,
            'desks' => array_map(
                fn (array $entry): array => self::deskData($entry[0], $entry[1], $entry[2], $canSeeDevice),
                $desks,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function deskData(Desk $desk, int $row, int $col, bool $canSeeDevice): array
    {
        $agentDevice = $desk->caseAsset?->agentDevice;
        $activeDevice = $agentDevice && ! $agentDevice->isRevoked() ? $agentDevice : null;

        $data = [
            'id' => $desk->id,
            'number' => $desk->desk_number,
            'label' => $desk->displayLabel(),
            'isInstructor' => $desk->isInstructorDesk(),
            'row' => $row,
            'col' => $col,
            'color' => $desk->aggregateTrafficLightColor(),
            'url' => route('qr.desk', $desk->qr_token),
            'case' => self::assetData($desk->caseAsset),
            'monitor' => self::assetData($desk->monitorAsset),
            'online' => $activeDevice?->isOnline(),
        ];

        if ($canSeeDevice && $activeDevice) {
            $data['device'] = self::deviceData($activeDevice);
        }

        return $data;
    }

    /**
     * @return array{assetCode: string, statusLabel: string, color: string}|null
     */
    private static function assetData(?Asset $asset): ?array
    {
        if (! $asset) {
            return null;
        }

        return [
            'assetCode' => $asset->asset_code,
            'statusLabel' => $asset->status->label(),
            'color' => $asset->status->trafficLightColor(),
        ];
    }

    /**
     * @return array{hostname: string|null, ip: string|null, loggedInUser: string|null, lastSeenHuman: string|null}
     */
    private static function deviceData(AgentDevice $device): array
    {
        return [
            'hostname' => $device->hostname,
            'ip' => collect($device->ip_addresses ?? [])->first(),
            'loggedInUser' => $device->logged_in_user,
            'lastSeenHuman' => $device->last_seen_at?->diffForHumans(),
        ];
    }
}
