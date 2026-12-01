<?php

namespace Database\Seeders;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\LocationType;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Desk;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoAssetTrackingSeeder extends Seeder
{
    /** @var list<string> */
    private const ROOM_FILES = [
        'com1_stations.php',
        'com2_stations.php',
        'com3_stations.php',
        'com4_stations.php',
        'com5_stations.php',
        'com6_stations.php',
        'com7_stations.php',
        'com8_stations.php',
        'com9_stations.php',
        'com10_stations.php',
        'com11_stations.php',
        'lab2_stations.php',
        'multi_stations.php',
        'banburi_stations.php',
    ];

    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@sru.local')->first();
        $staff = User::query()->where('email', 'staff@sru.local')->first();

        if (! $admin || ! $staff) {
            $this->command?->warn('Run UserSeeder first (admin@sru.local, staff@sru.local).');

            return;
        }

        $building = Building::query()->updateOrCreate(
            ['code' => 'DIPANGKORN'],
            [
                'name' => 'อาคารทีปังกรรัศมีโชติ',
                'description' => 'ข้อมูลจาก Excel ข้อมูลคอมห้องเรียนอาคารทีปังกร_2-2568',
                'is_active' => true,
            ]
        );

        foreach (self::ROOM_FILES as $index => $file) {
            $path = database_path('data/rooms/'.$file);

            if (! is_file($path)) {
                $this->command?->warn("Skip missing room data: {$file}");

                continue;
            }

            /** @var array{room: array<string, mixed>, stations: list<array<string, mixed>>} $data */
            $data = require $path;
            $this->seedRoom($building, $data, $index + 1);
            $this->command?->info("Seeded {$data['room']['code']} ({$data['room']['name']})");
        }

        $this->seedLocations($building);
    }

    private function seedLocations(Building $building): void
    {
        $locations = [
            ['code' => 'SERVER-1', 'name' => 'ห้อง Server', 'type' => LocationType::ServerRoom, 'building_id' => $building->id],
            ['code' => 'OFFICE-1', 'name' => 'สำนักงานศูนย์คอมพิวเตอร์', 'type' => LocationType::Office, 'building_id' => $building->id],
            ['code' => 'CORRIDOR-1', 'name' => 'ทางเดินชั้น 1', 'type' => LocationType::Corridor, 'building_id' => $building->id],
        ];

        foreach ($locations as $location) {
            Location::query()->updateOrCreate(
                ['code' => $location['code']],
                $location + ['is_active' => true],
            );
        }
    }

    /**
     * @param  array{room: array<string, mixed>, stations: list<array<string, mixed>>}  $data
     */
    private function seedRoom(Building $building, array $data, int $ordering): void
    {
        $meta = $data['room'];
        $model = $meta['model'] ?? null;

        $room = Room::query()->updateOrCreate(
            [
                'building_id' => $building->id,
                'code' => $meta['code'],
            ],
            [
                'name' => $meta['name'],
                'student_desk_count' => (int) $meta['student_desk_count'],
                'description' => $model ? trim((string) $model) : '',
                'is_active' => true,
                'ordering' => $ordering,
            ]
        );

        $seededDeskNumbers = [];

        foreach ($data['stations'] as $s) {
            $deskNumber = (int) $s['desk'];
            $seededDeskNumbers[] = $deskNumber;

            $desk = Desk::query()->firstOrNew([
                'room_id' => $room->id,
                'desk_number' => $deskNumber,
            ]);

            $desk->fill([
                'label' => $deskNumber === 0 ? 'โต๊ะผู้สอน' : null,
                'is_active' => true,
            ]);

            if (! $desk->exists && empty($desk->qr_token)) {
                $desk->qr_token = (string) Str::uuid();
            }

            $desk->save();

            $monitorId = null;
            $caseId = null;

            if (! empty($s['monitor_serial'])) {
                $isMismatch = ($s['sheet_status'] ?? 'normal') === 'mismatch';
                $monitor = $this->upsertAsset(
                    assetCode: (string) $s['monitor_serial'],
                    type: AssetType::Monitor,
                    brand: $s['monitor_brand'] ?? null,
                    model: $this->assetModel($s['monitor_brand'] ?? null, $model),
                    serialNumber: (string) $s['monitor_serial'],
                    status: $this->resolveStatus($s['monitor_notes'] ?? null),
                    notes: $this->buildNotes($s['monitor_notes'] ?? null, $isMismatch),
                );
                $monitorId = $monitor->id;
            }

            if (! empty($s['case_serial'])) {
                $isMismatch = ($s['sheet_status'] ?? 'normal') === 'mismatch';
                $case = $this->upsertAsset(
                    assetCode: (string) $s['case_serial'],
                    type: AssetType::CaseUnit,
                    brand: $s['case_brand'] ?? null,
                    model: $this->assetModel($s['case_brand'] ?? null, $model),
                    serialNumber: (string) $s['case_serial'],
                    status: $this->resolveStatus($s['case_notes'] ?? null),
                    notes: $this->buildNotes($s['case_notes'] ?? null, $isMismatch),
                );
                $caseId = $case->id;
            }

            $desk->update([
                'monitor_asset_id' => $monitorId,
                'case_asset_id' => $caseId,
            ]);
        }

        $room->desks()
            ->whereNotIn('desk_number', $seededDeskNumbers)
            ->delete();
    }

    private function assetModel(?string $brand, ?string $roomModel): string
    {
        if ($roomModel) {
            return trim($roomModel);
        }

        return $brand ?? 'Generic';
    }

    private function buildNotes(?string $rawNote, bool $isMismatch): ?string
    {
        $parts = array_filter([
            $rawNote,
            $isMismatch ? 'ครุภัณฑ์ไม่ตรง' : null,
        ]);

        return $parts ? implode(' — ', $parts) : null;
    }

    private function resolveStatus(?string $notes): AssetStatus
    {
        if ($notes !== null && str_contains($notes, 'เสีย')) {
            return AssetStatus::Damaged;
        }

        return AssetStatus::InService;
    }

    private function upsertAsset(
        string $assetCode,
        AssetType $type,
        ?string $brand,
        string $model,
        ?string $serialNumber,
        AssetStatus $status,
        ?string $notes,
    ): Asset {
        $asset = Asset::query()->firstOrNew(['asset_code' => $assetCode, 'type' => $type]);

        $asset->fill([
            'type' => $type,
            'brand' => $brand,
            'model' => $model,
            'serial_number' => $serialNumber,
            'status' => $status,
            'notes' => $notes,
            'registered_at' => now()->subMonths(6),
        ]);

        if (! $asset->exists && empty($asset->qr_token)) {
            $asset->qr_token = (string) Str::uuid();
        }

        $asset->save();

        return $asset;
    }
}
