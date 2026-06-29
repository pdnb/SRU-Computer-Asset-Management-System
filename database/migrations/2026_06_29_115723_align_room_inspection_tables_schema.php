<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->alignRoomInspections();
        $this->alignRoomInspectionItemAssets();
        $this->dropLegacyTables();
    }

    public function down(): void
    {
        // Irreversible alignment from legacy QR-audit schema to condition-check schema.
    }

    private function alignRoomInspections(): void
    {
        if (! Schema::hasTable('room_inspections')) {
            return;
        }

        Schema::table('room_inspections', function (Blueprint $table) {
            if (! Schema::hasColumn('room_inspections', 'cancelled_by')) {
                $table->foreignId('cancelled_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('room_inspections', 'cancel_reason')) {
                $table->text('cancel_reason')->nullable()->after('cancelled_by');
            }
        });

        if (Schema::hasColumn('room_inspections', 'gap_reason') && Schema::hasColumn('room_inspections', 'cancel_reason')) {
            DB::table('room_inspections')
                ->whereNotNull('gap_reason')
                ->whereNull('cancel_reason')
                ->update(['cancel_reason' => DB::raw('gap_reason')]);
        }

        if (Schema::hasColumn('room_inspections', 'gap_reason')) {
            Schema::table('room_inspections', function (Blueprint $table) {
                $table->dropColumn('gap_reason');
            });
        }
    }

    private function alignRoomInspectionItemAssets(): void
    {
        if (! Schema::hasTable('room_inspection_item_assets')) {
            return;
        }

        if (Schema::hasColumn('room_inspection_item_assets', 'expected_asset_id') && ! Schema::hasColumn('room_inspection_item_assets', 'asset_id')) {
            Schema::table('room_inspection_item_assets', function (Blueprint $table) {
                $table->foreignId('asset_id')->nullable()->after('slot')->constrained()->nullOnDelete();
            });

            DB::table('room_inspection_item_assets')->update([
                'asset_id' => DB::raw('expected_asset_id'),
            ]);

            Schema::table('room_inspection_item_assets', function (Blueprint $table) {
                $table->dropForeign(['expected_asset_id']);
                $table->dropColumn('expected_asset_id');
            });
        }

        if (Schema::hasColumn('room_inspection_item_assets', 'scanned_asset_id')) {
            Schema::table('room_inspection_item_assets', function (Blueprint $table) {
                $table->dropForeign(['scanned_asset_id']);
                $table->dropColumn('scanned_asset_id');
            });
        }

        if (Schema::hasColumn('room_inspection_item_assets', 'status_mismatch')) {
            Schema::table('room_inspection_item_assets', function (Blueprint $table) {
                $table->dropColumn('status_mismatch');
            });
        }

        if (Schema::hasColumn('room_inspection_item_assets', 'notes') && ! Schema::hasColumn('room_inspection_item_assets', 'note')) {
            Schema::table('room_inspection_item_assets', function (Blueprint $table) {
                $table->text('note')->nullable()->after('outcome');
            });

            DB::table('room_inspection_item_assets')->update([
                'note' => DB::raw('notes'),
            ]);

            Schema::table('room_inspection_item_assets', function (Blueprint $table) {
                $table->dropColumn('notes');
            });
        }

        Schema::table('room_inspection_item_assets', function (Blueprint $table) {
            if (! Schema::hasColumn('room_inspection_item_assets', 'repair_ticket_id')) {
                $table->foreignId('repair_ticket_id')->nullable()->after('note')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('room_inspection_item_assets', 'followup_status')) {
                $table->string('followup_status', 20)->nullable()->after('repair_ticket_id');
            }

            if (! Schema::hasColumn('room_inspection_item_assets', 'resolved_by')) {
                $table->foreignId('resolved_by')->nullable()->after('followup_status')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('room_inspection_item_assets', 'resolved_at')) {
                $table->timestamp('resolved_at')->nullable()->after('resolved_by');
            }

            if (! Schema::hasColumn('room_inspection_item_assets', 'resolution_notes')) {
                $table->text('resolution_notes')->nullable()->after('resolved_at');
            }
        });
    }

    private function dropLegacyTables(): void
    {
        Schema::dropIfExists('inspection_discrepancies');
        Schema::dropIfExists('room_inspection_item_revisions');
    }
};
