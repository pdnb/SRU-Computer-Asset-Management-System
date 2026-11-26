<?php

/**
 * บันทึกผล "ปกติ" ให้โต๊ะที่เหลือของรอบตรวจ (ใช้ระหว่างจับภาพ เพื่อไม่ต้องคลิกทีละโต๊ะ)
 * DB_DATABASE=sru_asset_tracking_manual php check-remaining-desks.php <inspectionId>
 */

use App\Enums\RoomInspectionItemStatus;
use App\Models\RoomInspection;
use App\Models\User;
use App\Services\CompleteInspectionDesk;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDatabaseName() !== 'sru_asset_tracking_manual') {
    fwrite(STDERR, "refusing: not the manual demo database\n");
    exit(1);
}

$inspection = RoomInspection::query()->findOrFail((int) $argv[1]);
$staff = User::query()->where('email', 'staff@sru.local')->firstOrFail();

foreach ($inspection->items()->where('status', '!=', RoomInspectionItemStatus::Checked)->with('assets')->get() as $item) {
    $results = $item->assets
        ->filter(fn ($asset) => $asset->isApplicable())
        ->mapWithKeys(fn ($asset) => [$asset->slot->value => ['outcome' => 'ok']])
        ->all();

    CompleteInspectionDesk::record($item, $results, $staff);
}
echo "remaining desks checked\n";
