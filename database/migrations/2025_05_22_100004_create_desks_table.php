<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('desk_number')->comment('0=ผู้สอน, 1..N=ผู้เรียน');
            $table->string('label', 100)->nullable()->comment('ป้ายกำกับเสริม เช่น แถวหน้า');
            $table->foreignId('case_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignId('monitor_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->uuid('qr_token')->unique()->comment('โทเคนสำหรับ /d/{token}');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['room_id', 'desk_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desks');
    }
};
