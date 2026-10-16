<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('asset_code_reported', 100)->nullable()->comment('รหัสครุภัณฑ์ที่กรอกตอนติดตั้ง agent');
            $table->string('token_hash', 64)->unique()->comment('sha256 ของ token ประจำเครื่อง');
            $table->string('hostname')->nullable();
            $table->string('bios_serial')->nullable()->index();
            $table->string('manufacturer')->nullable();
            $table->string('model')->nullable();
            $table->string('cpu')->nullable();
            $table->unsignedInteger('ram_mb')->nullable();
            $table->string('os_name')->nullable();
            $table->string('os_version')->nullable();
            $table->json('mac_addresses')->nullable();
            $table->json('ip_addresses')->nullable();
            $table->json('disks')->nullable();
            $table->json('monitors')->nullable();
            $table->string('agent_version', 30)->nullable();
            $table->string('logged_in_user')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamp('specs_updated_at')->nullable();
            $table->timestamp('software_updated_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_devices');
    }
};
