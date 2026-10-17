<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_metrics', function (Blueprint $table) {
            $table->string('session_state', 10)->nullable()->after('uptime_seconds')->comment('none / active / locked');
        });

        Schema::table('agent_devices', function (Blueprint $table) {
            $table->timestamp('last_heartbeat_at')->nullable()->after('last_seen_at')->comment('ใช้คำนวณนาทีใช้งานระหว่าง heartbeat');
        });
    }

    public function down(): void
    {
        Schema::table('agent_devices', function (Blueprint $table) {
            $table->dropColumn('last_heartbeat_at');
        });

        Schema::table('agent_metrics', function (Blueprint $table) {
            $table->dropColumn('session_state');
        });
    }
};
