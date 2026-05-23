<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_desk_id')->nullable()->constrained('desks')->nullOnDelete();
            $table->foreignId('to_desk_id')->nullable()->constrained('desks')->nullOnDelete();
            $table->text('reason');
            $table->foreignId('moved_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('movement_request_id')->nullable();
            $table->timestamp('moved_at');
            $table->timestamps();

            $table->index(['asset_id', 'moved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_movements');
    }
};
