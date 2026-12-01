<?php

namespace App\Filament\Widgets;

use App\Enums\RepairTicketStatus;
use App\Filament\Resources\RepairTickets\RepairTicketResource;
use App\Models\RepairTicket;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class OpenRepairTicketsTable extends TableWidget
{
    protected static ?int $sort = 6;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => RepairTicket::query()
                ->open()
                ->with(['asset', 'equipment', 'desk.room.building', 'assignee'])
                ->orderByDesc('reported_at')
                ->limit(10))
            ->heading('ใบงานซ่อมที่เปิดอยู่')
            ->description('ใบงานล่าสุดที่ยังไม่ปิด')
            ->emptyStateHeading('ไม่มีใบงานซ่อมเปิดอยู่')
            ->emptyStateDescription('ทุกใบงานซ่อมได้รับการดำเนินการแล้ว')
            ->columns([
                TextColumn::make('ticket_no')
                    ->label('เลขที่')
                    ->searchable(),
                TextColumn::make('subject_code')
                    ->label('ครุภัณฑ์')
                    ->placeholder('—'),
                TextColumn::make('desk')
                    ->label('โต๊ะ')
                    ->getStateUsing(fn (RepairTicket $record): string => $record->desk
                        ? $record->desk->locationLabel()
                        : '—'),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn (RepairTicketStatus $state): string => $state->label())
                    ->color(fn (RepairTicketStatus $state): string => match ($state) {
                        RepairTicketStatus::Reported => 'warning',
                        RepairTicketStatus::InProgress => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('reported_at')
                    ->label('แจ้งเมื่อ')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->paginated(false)
            ->headerActions([
                Action::make('viewAll')
                    ->label('ดูทั้งหมด')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(RepairTicketResource::getUrl())
                    ->color('gray'),
            ]);
    }
}
