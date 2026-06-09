<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedSmallInteger('ordering')
                ->default(0)
                ->after('is_active')
                ->comment('ลำดับการแสดงผลภายในอาคาร');
        });

        $buildingIds = DB::table('rooms')
            ->select('building_id')
            ->distinct()
            ->pluck('building_id');

        foreach ($buildingIds as $buildingId) {
            $roomIds = DB::table('rooms')
                ->where('building_id', $buildingId)
                ->orderBy('code')
                ->pluck('id');

            foreach ($roomIds as $index => $roomId) {
                DB::table('rooms')
                    ->where('id', $roomId)
                    ->update(['ordering' => $index + 1]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('ordering');
        });
    }
};
