<?php

namespace App\Filament\Resources\Desks\Tables;

use App\Filament\Actions\PrintDeskQrBulkAction;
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
    public static function configure(Table $table, bool $isRelationManager = false): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['room.building', 'caseAsset', 'monitorAsset']))
            ->columns([
                TextColumn::make('desk_number')
                    ->label('โต๊ะ')
                    ->formatStateUsing(fn (Desk $record): string => $record->displayLabel())
                    ->sortable(),
                TextColumn::make('asset_code')
                    ->label('รหัสครุภัณฑ์')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('caseAsset.asset_code')
                    ->label('เคส')
                    ->placeholder('—')
                    ->description(fn (Desk $record) => $record->caseAsset?->status->label()),
                TextColumn::make('monitorAsset.asset_code')
                    ->label('หน้าจอ')
                    ->placeholder('—')
                    ->description(fn (Desk $record) => $record->monitorAsset?->status->label()),
                TextColumn::make('room.name')
                    ->label('ห้อง')
                    ->sortable()
                    ->searchable()
                    ->hidden($isRelationManager),
                TextColumn::make('room.building.name')
                    ->label('อาคาร')
                    ->sortable()
                    ->hidden($isRelationManager),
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
                    ->boolean()
                    ->alignCenter(),
            ])
            ->defaultSort('id')
            ->filters([
                SelectFilter::make('room_id')
                    ->label('ห้อง')
                    ->relationship('room', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('เปิดใช้งาน'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    PrintDeskQrBulkAction::makeInstant(),
                    PrintDeskQrBulkAction::makeWithOptions(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
