<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('room_inspections')) {
            return;
        }

        Schema::create('room_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inspector_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 30)->default('in_progress');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status']);
        });

        Schema::create('room_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_inspection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('desk_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['room_inspection_id', 'desk_id']);
        });

        Schema::create('room_inspection_item_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_inspection_item_id')->constrained()->cascadeOnDelete();
            $table->string('slot', 20);
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('outcome', 30)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('repair_ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->string('followup_status', 20)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->unique(['room_inspection_item_id', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_inspection_item_assets');
        Schema::dropIfExists('room_inspection_items');
        Schema::dropIfExists('room_inspections');
    }
};
