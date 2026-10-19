<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_app_usage_hourly', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('hour');
            $table->string('app_key', 150)->comment('ชื่อไฟล์ exe ตัวพิมพ์เล็ก');
            $table->string('app_name');
            $table->unsignedSmallInteger('minutes')->default(0);

            $table->unique(['agent_device_id', 'hour', 'app_key']);
            $table->index(['hour', 'app_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_app_usage_hourly');
    }
};
