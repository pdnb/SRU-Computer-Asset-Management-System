<?php

namespace App\Support;

use App\Models\Building;
use App\Models\Location;
use App\Models\Room;

/**
 * ตัวเลือกตำแหน่งครุภัณฑ์แบบรวม: ห้องเรียน (room:{id}), สถานที่อื่นๆ (location:{id}) และคลัง (storage)
 */
class EquipmentPlaceOptions
{
    public const STORAGE = 'storage';

    public const STORAGE_LABEL = 'คลัง / ไม่ระบุ';

    public const NO_BUILDING_GROUP = 'ไม่ระบุอาคาร';

    /**
     * @return array<string, array<string, string>>
     */
    public static function options(): array
    {
        $groups = [self::STORAGE_LABEL => [self::STORAGE => self::STORAGE_LABEL]];

        $buildings = Building::query()
            ->with([
                'rooms' => fn ($query) => $query->where('is_active', true),
                'locations' => fn ($query) => $query->where('is_active', true)->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        foreach ($buildings as $building) {
            $entries = [];

            foreach ($building->rooms as $room) {
                $entries["room:{$room->id}"] = "{$room->code} — {$room->name}";
            }

            foreach ($building->locations as $location) {
                $entries["location:{$location->id}"] = self::locationLabel($location);
            }

            if ($entries !== []) {
                $groups["{$building->code} — {$building->name}"] = $entries;
            }
        }

        $orphanLocations = Location::query()
            ->whereNull('building_id')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        if ($orphanLocations->isNotEmpty()) {
            $groups[self::NO_BUILDING_GROUP] = $orphanLocations
                ->mapWithKeys(fn (Location $location): array => ["location:{$location->id}" => self::locationLabel($location)])
                ->all();
        }

        return $groups;
    }

    /**
     * @return array<string, string>
     */
    public static function flatOptions(): array
    {
        $flat = [];

        foreach (self::options() as $entries) {
            $flat += $entries;
        }

        return $flat;
    }

    /**
     * แปลงคีย์ตำแหน่งเป็นคู่ room_id / location_id (คลังหรือคีย์ไม่ถูกต้อง = null ทั้งคู่)
     *
     * @return array{room_id: ?int, location_id: ?int}
     */
    public static function resolve(?string $key): array
    {
        $resolved = ['room_id' => null, 'location_id' => null];

        if ($key === null || ! str_contains($key, ':')) {
            return $resolved;
        }

        [$type, $id] = explode(':', $key, 2);

        if (! ctype_digit($id) || (int) $id <= 0) {
            return $resolved;
        }

        return match ($type) {
            'room' => ['room_id' => (int) $id, 'location_id' => null],
            'location' => ['room_id' => null, 'location_id' => (int) $id],
            default => $resolved,
        };
    }

    /**
     * ค้นหาโมเดลปลายทางจากคีย์ตำแหน่ง; null เมื่อเป็นคลังหรือไม่พบ
     */
    public static function find(?string $key): Room|Location|null
    {
        $resolved = self::resolve($key);

        if ($resolved['room_id'] !== null) {
            return Room::query()->find($resolved['room_id']);
        }

        if ($resolved['location_id'] !== null) {
            return Location::query()->find($resolved['location_id']);
        }

        return null;
    }

    /**
     * แปลงฟิลด์เสมือน `place` ในข้อมูลฟอร์มเป็น room_id / location_id
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyToFormData(array $data): array
    {
        if (! array_key_exists('place', $data)) {
            return $data;
        }

        $resolved = self::resolve(is_string($data['place']) ? $data['place'] : null);
        unset($data['place']);

        return array_merge($data, $resolved);
    }

    public static function keyFor(?int $roomId, ?int $locationId): string
    {
        return match (true) {
            $roomId !== null => "room:{$roomId}",
            $locationId !== null => "location:{$locationId}",
            default => self::STORAGE,
        };
    }

    public static function locationLabel(Location $location): string
    {
        return "{$location->code} — {$location->name} ({$location->type->label()})";
    }
}
