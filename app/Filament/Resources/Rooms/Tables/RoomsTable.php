<?php

namespace App\Filament\Resources\Rooms\Tables;

use App\Filament\Resources\Rooms\RoomResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('รหัสห้อง')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('ชื่อห้อง')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student_desk_count')
                    ->label('โต๊ะผู้เรียน')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
                TextColumn::make('desks_count')
                    ->label('โต๊ะทั้งหมด')
                    ->counts('desks')
                    ->sortable()
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
                TextColumn::make('building.name')
                    ->label('อาคาร')
                    ->sortable()
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->defaultSort('ordering')
            ->filters([
                SelectFilter::make('building_id')
                    ->label('อาคาร')
                    ->relationship('building', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('เปิดใช้งาน'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('dashboard')
                    ->label('แดชบอร์ด')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->color('primary')
                    ->url(fn ($record) => RoomResource::getUrl('dashboard', ['record' => $record])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->reorderable('ordering');
    }
}
