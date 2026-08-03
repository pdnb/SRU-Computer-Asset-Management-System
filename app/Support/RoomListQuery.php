<?php

namespace App\Support;

use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class RoomListQuery
{
    /**
     * Build a Room query matching the Rooms table filters.
     *
     * Accepts flat query params (`building_id`, `is_active`, `trashed`) or
     * Filament nested table filter state (`building_id.value`, etc.).
     *
     * @param  array<string, mixed>  $filters
     */
    public static function query(array $filters = []): Builder
    {
        $buildingId = self::scalarFilterValue($filters, 'building_id');
        $isActive = self::scalarFilterValue($filters, 'is_active');
        $trashed = self::scalarFilterValue($filters, 'trashed');

        $query = Room::query();

        match ($trashed) {
            'with' => $query->withTrashed(),
            'only' => $query->onlyTrashed(),
            default => null,
        };

        if (filled($buildingId)) {
            $query->where('building_id', (int) $buildingId);
        }

        if ($isActive === true || $isActive === 1 || $isActive === '1') {
            $query->where('is_active', true);
        } elseif ($isActive === false || $isActive === 0 || $isActive === '0') {
            $query->where('is_active', false);
        }

        return $query;
    }

    /**
     * @return list<int>
     */
    public static function roomIds(array $filters = []): array
    {
        return self::query($filters)->orderBy('id')->pluck('id')->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function filtersFromRequest(Request $request): array
    {
        return [
            'building_id' => $request->input('building_id'),
            'is_active' => $request->input('is_active'),
            'trashed' => $request->input('trashed'),
        ];
    }

    /**
     * Flatten Filament tableFilters state into export query params.
     *
     * @param  array<string, mixed>|null  $tableFilters
     * @return array<string, mixed>
     */
    public static function filtersFromTableState(?array $tableFilters): array
    {
        $tableFilters ??= [];

        return [
            'building_id' => self::scalarFilterValue($tableFilters, 'building_id'),
            'is_active' => self::scalarFilterValue($tableFilters, 'is_active'),
            'trashed' => self::scalarFilterValue($tableFilters, 'trashed'),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private static function scalarFilterValue(array $filters, string $key): mixed
    {
        if (! array_key_exists($key, $filters)) {
            return null;
        }

        $value = $filters[$key];

        if (is_array($value)) {
            return $value['value'] ?? null;
        }

        return $value;
    }
}
