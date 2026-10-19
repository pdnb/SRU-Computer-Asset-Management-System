<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_device_id')->constrained()->cascadeOnDelete();
            $table->decimal('cpu_percent', 5, 2)->nullable();
            $table->decimal('ram_percent', 5, 2)->nullable();
            $table->decimal('disk_free_percent', 5, 2)->nullable()->comment('พื้นที่ว่างต่ำสุดในบรรดาไดรฟ์');
            $table->unsignedBigInteger('uptime_seconds')->nullable();
            $table->timestamp('recorded_at');

            $table->index(['agent_device_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_metrics');
    }
};
