<?php

/**
 * ข้อมูลจำลองสำหรับจับภาพคู่มือ — รันกับฐานข้อมูลจำลองเท่านั้น
 * DB_DATABASE=sru_asset_tracking_manual php scripts/manual-screenshots/demo-data.php
 */

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\RepairTicketSource;
use App\Models\Asset;
use App\Models\Room;
use App\Models\User;
use App\Services\CompleteRepairTicket;
use App\Services\CreateRepairTicket;
use App\Services\MoveAsset;
use App\Services\StartRepairTicket;
use App\Services\UpdateAssetStatus;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDatabaseName() !== 'sru_asset_tracking_manual') {
    fwrite(STDERR, "refusing: not the manual demo database\n");
    exit(1);
}
mt_srand(2569);

$staff = User::where('email', 'staff@sru.local')->firstOrFail();
$desk = fn (string $room, int $number) => Room::where('code', $room)->firstOrFail()->desks()->where('desk_number', $number)->firstOrFail();

// ใบงานซ่อมในสถานะต่าง ๆ
$samples = [
    ['COM1', 9, 'monitorAsset', 'จอกะพริบเป็นระยะ', 'completed', 'เปลี่ยนสายสัญญาณภาพ', 'สาย HDMI 1.5 ม.', 120],
    ['COM1', 14, 'caseAsset', 'เปิดเครื่องไม่ติด', 'in_progress'],
    ['COM1', 23, 'caseAsset', 'เครื่องรีสตาร์ตเองบ่อย', 'reported'],
    ['COM2', 3, 'monitorAsset', 'หน้าจอมีเส้นแนวตั้ง', 'reported'],
    ['COM2', 17, 'caseAsset', 'พอร์ต USB ด้านหน้าใช้ไม่ได้', 'completed', 'เปลี่ยนแผงพอร์ต USB', 'ชุดสาย USB หน้าเคส', 250],
    ['COM3', 8, 'caseAsset', 'ระบบปฏิบัติการบูตไม่ขึ้น', 'in_progress'],
];
foreach ($samples as $index => $sample) {
    [$room, $number, $slot, $symptom, $state] = $sample;
    $target = $desk($room, $number);
    $ticket = CreateRepairTicket::create(asset: $target->{$slot}, symptom: $symptom, source: RepairTicketSource::Staff, desk: $target, reportedBy: $staff->id);
    $ticket->update(['reported_at' => now()->subDays(12 - $index * 2)]);
    if ($state !== 'reported') {
        StartRepairTicket::start($ticket->fresh());
    }
    if ($state === 'completed') {
        CompleteRepairTicket::complete($ticket->fresh(), $sample[5], $sample[6], (float) $sample[7], AssetStatus::InService, $staff->id);
    }
}
UpdateAssetStatus::update($desk('COM2', 30)->monitorAsset, AssetStatus::AwaitingDisposal);

// ครุภัณฑ์สำรองในคลัง และประวัติการย้าย
Asset::factory()->create([
    'asset_code' => 'DEMO-SPARE-0001', 'type' => AssetType::Monitor, 'brand' => 'Dell', 'model' => 'P2419H',
    'serial_number' => 'DEMO-SN-0001', 'status' => AssetStatus::Spare,
]);
$moved = $desk('COM3', 20)->monitorAsset;
if ($moved) {
    MoveAsset::move($moved, null, 'ถอดเก็บเข้าคลังเพื่อรอตรวจสภาพ', $staff);
    MoveAsset::move($moved, $desk('COM3', 20), 'ตรวจแล้วใช้งานได้ นำกลับเข้าโต๊ะเดิม', $staff);
}

// คิวอนุมัติ (ยังไม่มีหน้าจอยื่นคำขอ จึงสร้างตัวอย่างโดยตรง)
DB::table('movement_requests')->insert([
    'asset_id' => $desk('COM2', 5)->monitor_asset_id, 'from_desk_id' => $desk('COM2', 5)->id, 'to_desk_id' => null,
    'reason' => 'ขอย้ายเข้าคลังเพื่อใช้เป็นเครื่องสำรอง', 'status' => 'pending', 'requested_by' => $staff->id,
    'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2),
]);
DB::table('disposal_requests')->insert([
    'asset_id' => $desk('COM2', 30)->monitor_asset_id, 'reason' => 'จอเสียหายเกินซ่อม ค่าซ่อมไม่คุ้มค่า', 'status' => 'pending',
    'requested_by' => $staff->id, 'created_at' => now()->subDay(), 'updated_at' => now()->subDay(),
]);

// เครื่องที่ติดตั้ง Agent (ข้อมูลสมมุติทั้งหมด, IP ช่วง TEST-NET)
$software = [
    ['Microsoft Office LTSC 2021', '16.0', 'Microsoft Corporation'], ['Google Chrome', '141.0', 'Google LLC'],
    ['Visual Studio Code', '1.104', 'Microsoft Corporation'], ['Python 3.13', '3.13.7', 'Python Software Foundation'],
    ['7-Zip', '25.01', 'Igor Pavlov'], ['XAMPP', '8.2.12', 'Bitnami'],
];
$apps = ['chrome.exe' => 'Google Chrome', 'code.exe' => 'Visual Studio Code', 'winword.exe' => 'Microsoft Word', 'excel.exe' => 'Microsoft Excel', 'python.exe' => 'Python'];
foreach (range(1, 8) as $number) {
    $target = $desk('COM1', $number);
    $online = $number <= 6;
    $deviceId = DB::table('agent_devices')->insertGetId([
        'asset_id' => $target->case_asset_id, 'asset_code_reported' => $target->caseAsset->asset_code, 'token_hash' => hash('sha256', "demo-{$number}"),
        'hostname' => sprintf('DEMO-COM1-%02d', $number), 'bios_serial' => $target->caseAsset->serial_number,
        'manufacturer' => 'Dell Inc.', 'model' => 'OptiPlex 3060', 'cpu' => 'Intel(R) Core(TM) i5-8500 CPU @ 3.00GHz', 'ram_mb' => 8192,
        'os_name' => 'Microsoft Windows 11 Education', 'os_version' => '10.0.26100',
        'mac_addresses' => json_encode([sprintf('02:00:5E:00:01:%02X', $number)]), 'ip_addresses' => json_encode(['192.0.2.'.(10 + $number)]),
        'disks' => json_encode([]), 'monitors' => json_encode([]), 'agent_version' => '1.2.0',
        'logged_in_user' => $online && $number % 2 ? 'student' : null,
        // เครื่อง "ออนไลน์" ตั้งเวลาล่วงหน้าเพื่อให้สถานะคงที่ตลอดการจับภาพ
        'last_seen_at' => $online ? now()->addDay() : now()->subDays(3), 'last_heartbeat_at' => $online ? now() : now()->subDays(3),
        'specs_updated_at' => now(), 'software_updated_at' => now(), 'created_at' => now()->subDays(30), 'updated_at' => now(),
    ]);
    foreach (range(0, 23) as $hoursAgo) {
        DB::table('agent_metrics')->insert([
            'agent_device_id' => $deviceId, 'cpu_percent' => mt_rand(5, 60), 'ram_percent' => mt_rand(35, 75), 'disk_free_percent' => 48,
            'uptime_seconds' => 3600 * (24 - $hoursAgo), 'session_state' => 'active',
            'recorded_at' => $online ? now()->subHours($hoursAgo) : now()->subDays(3)->subHours($hoursAgo),
        ]);
    }
    foreach ($software as [$name, $version, $publisher]) {
        DB::table('agent_software')->insert(['agent_device_id' => $deviceId, 'name' => $name, 'version' => $version, 'publisher' => $publisher, 'install_date' => now()->subMonths(5)]);
    }
    foreach (range(1, 30) as $daysAgo) {
        $day = now()->subDays($daysAgo)->startOfDay();
        if ($day->isWeekend()) {
            continue;
        }
        foreach (range(8, 17) as $hour) {
            $inUse = $hour === 12 ? mt_rand(0, 10) : max(0, mt_rand(5, 60) - $number * 3);
            $at = $day->copy()->setHour($hour);
            DB::table('agent_usage_hourly')->insert([
                'agent_device_id' => $deviceId, 'room_id' => $target->room_id, 'hour' => $at,
                'powered_minutes' => min(60, $inUse + mt_rand(5, 20)), 'in_use_minutes' => $inUse, 'cpu_avg' => mt_rand(8, 45), 'samples' => 12,
            ]);
            if ($inUse > 5) {
                $key = array_keys($apps)[mt_rand(0, count($apps) - 1)];
                DB::table('agent_app_usage_hourly')->insert(['agent_device_id' => $deviceId, 'room_id' => $target->room_id, 'hour' => $at, 'app_key' => $key, 'app_name' => $apps[$key], 'minutes' => $inUse]);
            }
        }
    }
}
echo "demo data ready\n";
