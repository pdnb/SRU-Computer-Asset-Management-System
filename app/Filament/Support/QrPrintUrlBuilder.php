<?php

namespace App\Filament\Support;

use App\Models\Asset;
use App\Models\Desk;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Collection;

class QrPrintUrlBuilder
{
    /**
     * @param  Collection<int, Asset>  $records
     * @param  array<string, mixed>|null  $options
     */
    public static function forAssets(Collection $records, ?array $options = null): string
    {
        return route('qr.print.assets', array_merge(
            ['ids' => $records->pluck('id')->implode(',')],
            self::queryParams($options),
        ));
    }

    /**
     * @param  Collection<int, Equipment>  $records
     * @param  array<string, mixed>|null  $options
     */
    public static function forEquipmentList(Collection $records, ?array $options = null): string
    {
        return route('qr.print.equipment.list', array_merge(
            ['ids' => $records->pluck('id')->implode(',')],
            self::queryParams($options),
        ));
    }

    /**
     * @param  array<string, mixed>|null  $options
     */
    public static function forEquipment(int $equipmentId, ?array $options = null): string
    {
        return route('qr.print.equipment', array_merge(
            ['equipment' => $equipmentId],
            self::queryParams($options),
        ));
    }

    /**
     * @param  array<string, mixed>|null  $options
     */
    public static function forRoomEquipment(int $roomId, ?array $options = null): string
    {
        return route('qr.print.equipment.list', array_merge(
            ['room' => $roomId],
            self::queryParams($options),
        ));
    }

    /**
     * @param  array<string, mixed>|null  $options
     */
    public static function forLocationEquipment(int $locationId, ?array $options = null): string
    {
        return route('qr.print.equipment.list', array_merge(
            ['location' => $locationId],
            self::queryParams($options),
        ));
    }

    /**
     * @param  Collection<int, Desk>  $records
     * @param  array<string, mixed>|null  $options
     */
    public static function forDesks(Collection $records, ?array $options = null): string
    {
        return route('qr.print.desks', array_merge(
            ['ids' => $records->pluck('id')->implode(',')],
            self::queryParams($options),
        ));
    }

    /**
     * @param  array<string, mixed>|null  $options
     */
    public static function forAsset(int $assetId, ?array $options = null): string
    {
        return route('qr.print.asset', array_merge(
            ['asset' => $assetId],
            self::queryParams($options),
        ));
    }

    /**
     * @param  array<string, mixed>|null  $options
     */
    public static function forDesk(int $deskId, ?array $options = null): string
    {
        return route('qr.print.desk', array_merge(
            ['desk' => $deskId],
            self::queryParams($options),
        ));
    }

    /**
     * @param  array<string, mixed>|null  $options
     */
    public static function forRoomAssets(int $roomId, ?array $options = null): string
    {
        return route('qr.print.assets', array_merge(
            ['room' => $roomId],
            self::queryParams($options),
        ));
    }

    /**
     * @param  array<string, mixed>|null  $options
     */
    public static function forRoomDesks(int $roomId, ?array $options = null): string
    {
        return route('qr.print.desks', array_merge(
            ['room' => $roomId],
            self::queryParams($options),
        ));
    }

    /**
     * @param  array<string, mixed>|null  $options
     * @return array<string, int|float|string>
     */
    public static function queryParams(?array $options): array
    {
        if ($options === null) {
            return [];
        }

        $params = [];

        if (isset($options['columns']) && $options['columns'] !== '') {
            $params['columns'] = max(1, (int) $options['columns']);
        }

        if (isset($options['rows']) && $options['rows'] !== '') {
            $params['rows'] = max(0, (int) $options['rows']);
        }

        if (isset($options['margin']) && $options['margin'] !== '') {
            $params['margin'] = max(0, (float) $options['margin']);
        }

        if (isset($options['gap']) && $options['gap'] !== '') {
            $params['gap'] = max(0, (float) $options['gap']);
        }

        if (! empty($options['orientation'])) {
            $params['orientation'] = (string) $options['orientation'];
        }

        if (! empty($options['paper'])) {
            $params['paper'] = (string) $options['paper'];
        }

        return $params;
    }
}
