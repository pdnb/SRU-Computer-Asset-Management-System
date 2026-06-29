<?php

namespace App\Filament\Resources\InspectionFollowups\Tables;

use App\Enums\InspectionFollowupStatus;
use App\Models\RoomInspectionItemAsset;
use App\Services\ResolveInspectionFollowup;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InspectionFollowupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('item.inspection.room.name')
                    ->label('ห้อง')
                    ->description(fn (RoomInspectionItemAsset $record): string => $record->item->desk->room->building->name ?? '—'),
                TextColumn::make('item.desk')
                    ->label('โต๊ะ')
                    ->getStateUsing(fn (RoomInspectionItemAsset $record): string => $record->item->desk->displayLabel()),
                TextColumn::make('slot')
                    ->label('ช่อง')
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—'),
                TextColumn::make('asset.asset_code')
                    ->label('ครุภัณฑ์')
                    ->placeholder('—'),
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
                TextColumn::make('created_at')
                    ->label('แจ้งเมื่อ')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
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
                    ->visible(fn (RoomInspectionItemAsset $record): bool => $record->followup_status === InspectionFollowupStatus::Open)
                    ->modalHeading('ปิดรายการติดตาม')
                    ->schema([
                        Textarea::make('resolution_notes')
                            ->label('บันทึกการจัดการ')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (RoomInspectionItemAsset $record, array $data): void {
                        ResolveInspectionFollowup::resolveAsset(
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
