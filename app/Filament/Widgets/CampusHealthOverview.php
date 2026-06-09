<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ApprovalQueue\ApprovalQueueResource;
use App\Filament\Resources\Assets\AssetResource;
use App\Filament\Resources\RepairTickets\RepairTicketResource;
use App\Services\AdminDashboardStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CampusHealthOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $deskCounts = AdminDashboardStats::campusDeskCounts();

        return [
            Stat::make('อัตราโต๊ะพร้อมใช้', $deskCounts['readinessPercent'].'%')
                ->description("{$deskCounts['green']} จาก {$deskCounts['total']} โต๊ะ")
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->icon(Heroicon::OutlinedSignal),

            Stat::make('โต๊ะมีปัญหา', (string) $deskCounts['yellow'])
                ->description('ชำรุดหรือกำลังซ่อม')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color('warning')
                ->icon(Heroicon::OutlinedExclamationTriangle),

            Stat::make('โต๊ะวิกฤต', (string) $deskCounts['red'])
                ->description('ไม่ครบหรือจำหน่ายแล้ว')
                ->descriptionIcon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->icon(Heroicon::OutlinedXCircle),

            Stat::make('ใบงานซ่อมเปิดอยู่', (string) AdminDashboardStats::openRepairTicketCount())
                ->description('รอดำเนินการ')
                ->descriptionIcon(Heroicon::OutlinedWrenchScrewdriver)
                ->color('info')
                ->icon(Heroicon::OutlinedWrenchScrewdriver)
                ->url(RepairTicketResource::getUrl()),

            Stat::make('รออนุมัติ', (string) AdminDashboardStats::pendingApprovalCount())
                ->description('ย้ายตำแหน่ง / จำหน่าย')
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color('warning')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->url(ApprovalQueueResource::getUrl()),

            Stat::make('ครุภัณฑ์สำรองว่าง', (string) AdminDashboardStats::unassignedSpareCount())
                ->description('ยังไม่ผูกกับโต๊ะ')
                ->descriptionIcon(Heroicon::OutlinedArchiveBox)
                ->color('gray')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->url(AssetResource::getUrl()),
        ];
    }
}
