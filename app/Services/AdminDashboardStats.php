<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Models\Asset;
use App\Models\DisposalRequest;
use App\Models\MovementRequest;
use App\Models\RepairTicket;
use App\Models\Room;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminDashboardStats
{
    /**
     * @return array{green: int, yellow: int, red: int, gray: int, total: int, readinessPercent: float}
     */
    public static function campusDeskCounts(): array
    {
        return (new DeskReadinessReportService)->deskCounts();
    }

    /**
     * @return array<string, int>
     */
    public static function assetStatusCounts(): array
    {
        $counts = array_fill_keys(
            array_column(AssetStatus::cases(), 'value'),
            0,
        );

        Asset::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->each(function (int $total, string $status) use (&$counts): void {
                $counts[$status] = $total;
            });

        return $counts;
    }

    public static function openRepairTicketCount(): int
    {
        return RepairTicket::query()->open()->count();
    }

    public static function pendingApprovalCount(): int
    {
        return MovementRequest::query()->pending()->count()
            + DisposalRequest::query()->pending()->count();
    }

    public static function unassignedSpareCount(): int
    {
        return Asset::query()
            ->where('status', AssetStatus::Spare)
            ->availableForAssignment()
            ->count();
    }

    /**
     * @return array{labels: list<string>, opened: list<int>, completed: list<int>}
     */
    public static function repairTrend(int $months = 6): array
    {
        $labels = [];
        $opened = [];
        $completed = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = now()->subMonths($i)->startOfMonth();
            $labels[] = $month->translatedFormat('M Y');

            $opened[] = RepairTicket::query()
                ->whereBetween('reported_at', [
                    $month->copy()->startOfMonth(),
                    $month->copy()->endOfMonth(),
                ])
                ->count();

            $completed[] = RepairTicket::query()
                ->where('status', RepairTicketStatus::Completed)
                ->whereBetween('completed_at', [
                    $month->copy()->startOfMonth(),
                    $month->copy()->endOfMonth(),
                ])
                ->count();
        }

        return compact('labels', 'opened', 'completed');
    }

    /**
     * @return Collection<int, Room>
     */
    public static function roomsNeedingAttention(int $limit = 10): Collection
    {
        return (new DeskReadinessReportService)->rooms()
            ->filter(fn (Room $room): bool => $room->attention_score > 0)
            ->take($limit)
            ->values();
    }
}
