<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketSource;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\Equipment;
use App\Models\RepairTicket;
use Illuminate\Support\Facades\DB;

class CreateRepairTicket
{
    /**
     * Create a repair ticket for the given asset or equipment.
     *
     * Returns the new RepairTicket, or null if a duplicate open ticket already exists.
     */
    public static function create(
        Asset|Equipment $asset,
        string $symptom,
        RepairTicketSource $source,
        ?Desk $desk = null,
        ?string $reporterName = null,
        ?string $reporterContact = null,
        ?int $reportedBy = null,
    ): ?RepairTicket {
        // Guard against duplicate open tickets for the same asset
        if ($asset->openRepairTickets()->exists()) {
            return null;
        }

        return DB::transaction(function () use ($asset, $symptom, $source, $desk, $reporterName, $reporterContact, $reportedBy) {
            $ticketNo = self::generateTicketNo();

            $ticket = RepairTicket::create([
                'ticket_no' => $ticketNo,
                'asset_id' => $asset instanceof Asset ? $asset->id : null,
                'equipment_id' => $asset instanceof Equipment ? $asset->id : null,
                'desk_id' => $desk?->id,
                'status' => 'reported',
                'source' => $source->value,
                'symptom' => $symptom,
                'reporter_name' => $reporterName,
                'reporter_contact' => $reporterContact,
                'reported_by' => $reportedBy,
                'reported_at' => now(),
            ]);

            // Auto-transition asset to "damaged" if it was in service
            if ($asset->status === AssetStatus::InService) {
                $asset->update(['status' => AssetStatus::Damaged]);
            }

            return $ticket;
        });
    }

    private static function generateTicketNo(): string
    {
        $date = now()->format('Ymd');
        $prefix = "RT-{$date}-";

        $last = RepairTicket::where('ticket_no', 'like', $prefix.'%')
            ->orderByDesc('ticket_no')
            ->value('ticket_no');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
