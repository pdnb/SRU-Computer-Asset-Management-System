<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Models\RepairHistory;
use App\Models\RepairTicket;
use Illuminate\Support\Facades\DB;

class CompleteRepairTicket
{
    public static function complete(
        RepairTicket $ticket,
        string $actionsTaken,
        ?string $partsUsed,
        ?float $cost,
        AssetStatus $statusAfter,
        int $repairedBy,
    ): RepairHistory {
        return DB::transaction(function () use ($ticket, $actionsTaken, $partsUsed, $cost, $statusAfter, $repairedBy) {
            $history = RepairHistory::create([
                'repair_ticket_id' => $ticket->id,
                'asset_id' => $ticket->asset_id,
                'equipment_id' => $ticket->equipment_id,
                'symptom' => $ticket->symptom,
                'actions_taken' => $actionsTaken,
                'parts_used' => $partsUsed ?: null,
                'cost' => $cost,
                'status_after' => $statusAfter,
                'repaired_by' => $repairedBy,
                'repaired_at' => now(),
            ]);

            $ticket->update([
                'status' => RepairTicketStatus::Completed,
                'completed_at' => now(),
            ]);

            UpdateAssetStatus::update($ticket->asset ?? $ticket->equipment, $statusAfter);

            return $history;
        });
    }
}
