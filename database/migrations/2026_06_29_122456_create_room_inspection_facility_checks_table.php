<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('room_inspection_facility_checks')) {
            Schema::dropIfExists('room_inspection_facility_checks');
        }

        Schema::create('room_inspection_facility_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_inspection_id')->constrained()->cascadeOnDelete();
            $table->string('facility', 40);
            $table->string('outcome', 30)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('followup_status', 20)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->unique(['room_inspection_id', 'facility'], 'insp_facility_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_inspection_facility_checks');
    }
};
