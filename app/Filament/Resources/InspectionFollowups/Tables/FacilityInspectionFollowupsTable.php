<?php

namespace App\Filament\Resources\InspectionFollowups\Tables;

use App\Enums\InspectionFollowupStatus;
use App\Models\RoomInspectionFacilityCheck;
use App\Services\ResolveInspectionFollowup;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FacilityInspectionFollowupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('inspection.room.name')
                    ->label('ห้อง')
                    ->description(fn (RoomInspectionFacilityCheck $record): string => $record->inspection->room->building->name ?? '—'),
                TextColumn::make('facility')
                    ->label('รายการ')
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—'),
                TextColumn::make('outcome')
                    ->label('ผล')
                    ->formatStateUsing(fn (RoomInspectionFacilityCheck $record): string => $record->outcomeLabel()),
                TextColumn::make('note')
                    ->label('หมายเหตุ')
                    ->limit(50)
                    ->tooltip(fn ($state) => $state),
                TextColumn::make('followup_status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn (?InspectionFollowupStatus $state): string => $state?->label() ?? '—')
                    ->color(fn (?InspectionFollowupStatus $state): string => match ($state) {
                        InspectionFollowupStatus::Open => 'danger',
                        InspectionFollowupStatus::Resolved => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('checked_at')
                    ->label('แจ้งเมื่อ')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('checked_at', 'desc')
            ->filters([
                SelectFilter::make('followup_status')
                    ->label('สถานะ')
                    ->options(collect(InspectionFollowupStatus::cases())
                        ->mapWithKeys(fn (InspectionFollowupStatus $s) => [$s->value => $s->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('จัดการแล้ว')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (RoomInspectionFacilityCheck $record): bool => $record->followup_status === InspectionFollowupStatus::Open)
                    ->modalHeading('ปิดรายการติดตาม')
                    ->schema([
                        Textarea::make('resolution_notes')
                            ->label('บันทึกการจัดการ')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (RoomInspectionFacilityCheck $record, array $data): void {
                        ResolveInspectionFollowup::resolveFacility(
                            $record,
                            auth()->user(),
                            $data['resolution_notes'],
                        );

                        Notification::make()
                            ->title('ปิดรายการติดตามแล้ว')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
