<?php

namespace App\Filament\Resources\RepairTickets\Tables;

use App\Enums\RepairTicketStatus;
use App\Models\RepairTicket;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RepairTicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ticket_no')
                    ->label('หมายเลขใบงาน')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('asset.asset_code')
                    ->label('รหัสครุภัณฑ์')
                    ->searchable(),
                TextColumn::make('asset.type')
                    ->label('ประเภท')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—'),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn (RepairTicketStatus $state): string => $state->label())
                    ->color(fn (RepairTicketStatus $state): string => match ($state) {
                        RepairTicketStatus::Reported   => 'warning',
                        RepairTicketStatus::InProgress => 'info',
                        RepairTicketStatus::Completed  => 'success',
                        RepairTicketStatus::Cancelled  => 'gray',
                    }),
                TextColumn::make('symptom')
                    ->label('อาการ')
                    ->limit(60)
                    ->tooltip(fn ($state) => $state),
                TextColumn::make('desk')
                    ->label('โต๊ะที่แจ้ง')
                    ->getStateUsing(fn (RepairTicket $record): string => $record->desk
                        ? $record->desk->locationLabel()
                        : '—'
                    ),
                TextColumn::make('source')
                    ->label('แหล่งที่มา')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reporter_name')
                    ->label('ผู้แจ้ง')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('assignee.name')
                    ->label('ช่างผู้รับผิดชอบ')
                    ->placeholder('—'),
                TextColumn::make('reported_at')
                    ->label('แจ้งเมื่อ')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('reported_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('สถานะ')
                    ->options([
                        RepairTicketStatus::Reported->value   => RepairTicketStatus::Reported->label(),
                        RepairTicketStatus::InProgress->value => RepairTicketStatus::InProgress->label(),
                        RepairTicketStatus::Completed->value  => RepairTicketStatus::Completed->label(),
                        RepairTicketStatus::Cancelled->value  => RepairTicketStatus::Cancelled->label(),
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('จัดการ'),
            ]);
    }
}
