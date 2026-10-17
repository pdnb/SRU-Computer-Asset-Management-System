<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_usage_hourly', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete()->comment('ห้องที่เครื่องอยู่ ณ ชั่วโมงนั้น');
            $table->dateTime('hour')->comment('ต้นชั่วโมง');
            $table->unsignedSmallInteger('powered_minutes')->default(0)->comment('นาทีที่เครื่องเปิดอยู่');
            $table->unsignedSmallInteger('in_use_minutes')->default(0)->comment('นาทีที่มีผู้ใช้ล็อกอินและหน้าจอไม่ล็อก');
            $table->decimal('cpu_avg', 5, 2)->nullable();
            $table->unsignedSmallInteger('samples')->default(0);

            $table->unique(['agent_device_id', 'hour']);
            $table->index(['room_id', 'hour']);
            $table->index('hour');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_usage_hourly');
    }
};
