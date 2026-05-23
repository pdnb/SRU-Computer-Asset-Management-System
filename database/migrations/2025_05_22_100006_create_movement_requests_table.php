<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movement_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_desk_id')->nullable()->constrained('desks')->nullOnDelete();
            $table->foreignId('to_desk_id')->nullable()->constrained('desks')->nullOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('pending')->comment('pending|approved|rejected');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::table('asset_movements', function (Blueprint $table) {
            $table->foreign('movement_request_id')
                ->references('id')
                ->on('movement_requests')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('asset_movements', function (Blueprint $table) {
            $table->dropForeign(['movement_request_id']);
            $table->dropColumn('movement_request_id');
        });

        Schema::dropIfExists('movement_requests');
    }
};
