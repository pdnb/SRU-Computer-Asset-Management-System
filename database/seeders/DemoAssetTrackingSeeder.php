<?php

namespace Database\Seeders;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Desk;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoAssetTrackingSeeder extends Seeder
{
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
                'name'        => 'อาคารทีปังกรรัศมีโชติ',
                'description' => '',
                'is_active'   => true,
            ]
        );

        $this->seedCom1Room($building);
    }

    private function seedCom1Room(Building $building): void
    {
        $room = Room::query()->updateOrCreate(
            [
                'building_id' => $building->id,
                'code'        => 'COM1',
            ],
            [
                'name'               => 'คอมพิวเตอร์ 1',
                'student_desk_count' => 42,
                'description'        => 'OptiPlex 3060 — ข้อมูลจากแผนผังห้องปฏิบัติการ',
                'is_active'          => true,
            ]
        );

        $stations = require database_path('data/com1_stations.php');

        foreach ($stations as $s) {
            $deskNumber = $s['desk'];

            $desk = Desk::query()->firstOrNew([
                'room_id'     => $room->id,
                'desk_number' => $deskNumber,
            ]);

            $desk->fill([
                'label'     => $deskNumber === 0 ? 'โต๊ะผู้สอน' : null,
                'is_active' => true,
            ]);

            if (! $desk->exists && empty($desk->qr_token)) {
                $desk->qr_token = (string) Str::uuid();
            }

            $desk->save();

            $isMismatch = $s['sheet_status'] === 'mismatch';

            $monitorNotes = $this->buildNotes($s['monitor_notes'], $isMismatch);
            $caseNotes    = $this->buildNotes($s['case_notes'], $isMismatch);

            $monitorStatus = $this->resolveStatus($s['monitor_notes']);
            $caseStatus    = $this->resolveStatus($s['case_notes']);

            $monitor = $this->upsertAsset(
                assetCode:    $s['monitor_serial'],
                type:         AssetType::Monitor,
                brand:        $s['monitor_brand'],
                model:        $s['monitor_brand'] ?? 'Generic',
                serialNumber: $s['monitor_serial'],
                status:       $monitorStatus,
                notes:        $monitorNotes,
            );

            $case = $this->upsertAsset(
                assetCode:    $s['case_serial'],
                type:         AssetType::CaseUnit,
                brand:        $s['case_brand'],
                model:        'OptiPlex 3060',
                serialNumber: $s['case_serial'],
                status:       $caseStatus,
                notes:        $caseNotes,
            );

            $desk->update([
                'monitor_asset_id' => $monitor->id,
                'case_asset_id'    => $case->id,
            ]);
        }
    }

    /**
     * สร้าง notes สำหรับ asset โดยรวมหมายเหตุแผนผัง + ป้าย "ครุภัณฑ์ไม่ตรง" เมื่อโต๊ะสีส้ม
     */
    private function buildNotes(?string $rawNote, bool $isMismatch): ?string
    {
        $parts = array_filter([
            $rawNote,
            $isMismatch ? 'ครุภัณฑ์ไม่ตรง' : null,
        ]);

        return $parts ? implode(' — ', $parts) : null;
    }

    /**
     * แปลงหมายเหตุ "เสีย" → AssetStatus::Damaged, อื่นๆ → InService
     */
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
            'type'          => $type,
            'brand'         => $brand,
            'model'         => $model,
            'serial_number' => $serialNumber,
            'status'        => $status,
            'notes'         => $notes,
            'registered_at' => now()->subMonths(6),
        ]);

        if (! $asset->exists && empty($asset->qr_token)) {
            $asset->qr_token = (string) Str::uuid();
        }

        $asset->save();

        return $asset;
    }
}
