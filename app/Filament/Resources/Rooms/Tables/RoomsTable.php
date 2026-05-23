<?php

namespace App\Filament\Resources\Rooms\Tables;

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

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('building.code')
                    ->label('อาคาร')
                    ->sortable()
                    ->searchable(),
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
                    ->sortable(),
                TextColumn::make('desks_count')
                    ->label('โต๊ะในระบบ')
                    ->counts('desks')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->boolean(),
            ])
            ->defaultSort('building.code')
            ->filters([
                SelectFilter::make('building_id')
                    ->label('อาคาร')
                    ->relationship('building', 'name')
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
