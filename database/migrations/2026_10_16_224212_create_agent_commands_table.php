<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_device_id')->constrained()->cascadeOnDelete()->comment('เครื่องที่รับคำสั่งไปทำ (Wake-on-LAN = เครื่องตัวกลาง)');
            $table->foreignId('target_device_id')->nullable()->constrained('agent_devices')->cascadeOnDelete()->comment('เครื่องที่ถูกปลุก (เฉพาะคำสั่ง wake)');
            $table->string('type', 20);
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('result')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['agent_device_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_commands');
    }
};
