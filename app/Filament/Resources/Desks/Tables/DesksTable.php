<?php

namespace App\Filament\Resources\Desks\Tables;

use App\Models\Desk;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class DesksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['room.building', 'caseAsset', 'monitorAsset']))
            ->columns([
                TextColumn::make('room.building.code')
                    ->label('อาคาร')
                    ->sortable(),
                TextColumn::make('room.code')
                    ->label('ห้อง')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('desk_number')
                    ->label('โต๊ะ')
                    ->formatStateUsing(fn (Desk $record): string => $record->displayLabel())
                    ->sortable(),
                TextColumn::make('caseAsset.asset_code')
                    ->label('เคส')
                    ->placeholder('—')
                    ->description(fn (Desk $record) => $record->caseAsset?->status->label()),
                TextColumn::make('monitorAsset.asset_code')
                    ->label('หน้าจอ')
                    ->placeholder('—')
                    ->description(fn (Desk $record) => $record->monitorAsset?->status->label()),
                TextColumn::make('status_summary')
                    ->label('สถานะรวม')
                    ->badge()
                    ->getStateUsing(fn (Desk $record): string => match ($record->aggregateTrafficLightColor()) {
                        'green' => 'พร้อมใช้',
                        'yellow' => 'มีปัญหา',
                        'red' => 'วิกฤต',
                        default => 'ว่าง/ไม่ครบ',
                    })
                    ->color(fn (Desk $record): string => match ($record->aggregateTrafficLightColor()) {
                        'green' => 'success',
                        'yellow' => 'warning',
                        'red' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->boolean(),
            ])
            ->defaultSort('room_id')
            ->filters([
                SelectFilter::make('room_id')
                    ->label('ห้อง')
                    ->relationship('room', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('สถานะ'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
