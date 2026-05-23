<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->unsignedBigInteger('mis_asset_id')
                ->nullable()
                ->after('id')
                ->comment('assetid จาก PROMIS Oracle — ใช้ upsert คู่กับ type');

            // unique (mis_asset_id, type) รองรับโหมด pair ที่แถวเดียว PROMIS → เคส + จอ
            $table->unique(['mis_asset_id', 'type'], 'assets_mis_asset_id_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropUnique('assets_mis_asset_id_type_unique');
            $table->dropColumn('mis_asset_id');
        });
    }
};
