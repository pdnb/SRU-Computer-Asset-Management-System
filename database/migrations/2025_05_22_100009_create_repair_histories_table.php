<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->text('symptom');
            $table->text('actions_taken')->nullable()->comment('สิ่งที่แก้ไข');
            $table->text('parts_used')->nullable()->comment('อุปกรณ์/อะไหล่ที่ใช้');
            $table->decimal('cost', 12, 2)->nullable();
            $table->string('status_after', 30)->comment('สถานะครุภัณฑ์หลังซ่อม');
            $table->foreignId('repaired_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('repaired_at');
            $table->timestamps();

            $table->index(['asset_id', 'repaired_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_histories');
    }
};
