<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Asset;
use App\Models\Desk;
use App\Models\Room;

echo 'Rooms: ' . Room::count() . PHP_EOL;
echo 'Desks: ' . Desk::count() . PHP_EOL;
echo 'Assets: ' . Asset::count() . PHP_EOL;

Room::query()->withCount('desks')->orderBy('code')->get()->each(function (Room $room) {
    echo "{$room->code}: {$room->desks_count} desks — {$room->name}" . PHP_EOL;
});
