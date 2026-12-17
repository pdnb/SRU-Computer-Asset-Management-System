<?php

namespace App\Filament\Resources\RoomInspections\Tables;

use App\Enums\RoomInspectionStatus;
use App\Models\RoomInspection;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RoomInspectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('room.name')
                    ->label('ห้อง')
                    ->description(fn (RoomInspection $record): string => $record->room->building->name ?? '—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('inspector.name')
                    ->label('ผู้ตรวจ')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn (RoomInspectionStatus $state): string => $state->label())
                    ->color(fn (RoomInspectionStatus $state): string => match ($state) {
                        RoomInspectionStatus::InProgress => 'info',
                        RoomInspectionStatus::Completed => 'success',
                        RoomInspectionStatus::Cancelled => 'gray',
                    }),
                TextColumn::make('progress')
                    ->label('ความคืบหน้า')
                    ->getStateUsing(fn (RoomInspection $record): string => $record->progressLabel()),
                TextColumn::make('started_at')
                    ->label('เริ่มเมื่อ')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->label('ปิดรอบเมื่อ')
                    ->dateTime('d M Y H:i')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->defaultSort('started_at', 'desc')
            ->filters([
                SelectFilter::make('room_id')
                    ->label('ห้อง')
                    ->relationship('room', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('inspector_id')
                    ->label('ผู้ตรวจ')
                    ->relationship('inspector', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('สถานะ')
                    ->options(collect(RoomInspectionStatus::cases())
                        ->mapWithKeys(fn (RoomInspectionStatus $s) => [$s->value => $s->label()])
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make()->label('ดูรายละเอียด'),
            ]);
    }
}
