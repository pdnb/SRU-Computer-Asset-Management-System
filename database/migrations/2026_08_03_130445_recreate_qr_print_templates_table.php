<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('qr_print_templates')) {
            return;
        }

        Schema::create('qr_print_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->boolean('is_default')->default(false);
            $table->decimal('label_width_mm', 8, 2);
            $table->decimal('label_height_mm', 8, 2);
            $table->json('layout');
            $table->string('sheet_paper', 16)->default('a4');
            $table->string('sheet_orientation', 16)->default('landscape');
            $table->unsignedTinyInteger('sheet_columns')->default(4);
            $table->unsignedTinyInteger('sheet_rows')->default(0);
            $table->decimal('sheet_margin_mm', 8, 2)->default(10);
            $table->decimal('sheet_gap_mm', 8, 2)->default(5);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_print_templates');
    }
};
