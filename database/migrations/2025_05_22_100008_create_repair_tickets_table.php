<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 30)->unique();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('desk_id')->nullable()->constrained()->nullOnDelete()->comment('โต๊ะที่แจ้งเสีย (ถ้ามี)');
            $table->string('status', 20)->default('reported')->comment('reported|in_progress|completed|cancelled');
            $table->string('source', 30)->default('public_desk_qr')->comment('public_desk_qr|staff|admin');
            $table->text('symptom');
            $table->string('reporter_name', 100)->nullable();
            $table->string('reporter_contact', 100)->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reported_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
            $table->index(['status', 'reported_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_tickets');
    }
};
