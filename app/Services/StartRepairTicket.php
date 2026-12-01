<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Models\RepairTicket;
use Illuminate\Support\Facades\DB;

class StartRepairTicket
{
    public static function start(RepairTicket $ticket): void
    {
        DB::transaction(function () use ($ticket) {
            $ticket->update([
                'status' => RepairTicketStatus::InProgress,
                'started_at' => now(),
            ]);

            ($ticket->asset ?? $ticket->equipment)->update(['status' => AssetStatus::Repairing]);
        });
    }
}
