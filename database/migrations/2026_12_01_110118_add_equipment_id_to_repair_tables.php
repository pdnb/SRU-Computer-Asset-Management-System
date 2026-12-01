<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_tickets', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->change();
            $table->foreignId('equipment_id')->nullable()->after('asset_id')->constrained('equipment')->cascadeOnDelete();
            $table->index(['equipment_id', 'status']);
        });

        Schema::table('repair_histories', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->change();
            $table->foreignId('equipment_id')->nullable()->after('asset_id')->constrained('equipment')->cascadeOnDelete();
            $table->index(['equipment_id', 'repaired_at']);
        });
    }

    public function down(): void
    {
        Schema::table('repair_histories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('equipment_id');
        });

        Schema::table('repair_tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('equipment_id');
        });
    }
};
