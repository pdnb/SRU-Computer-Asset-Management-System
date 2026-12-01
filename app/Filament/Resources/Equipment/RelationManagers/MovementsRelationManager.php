<?php

namespace App\Filament\Resources\Equipment\RelationManagers;

use App\Models\EquipmentMovement;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'การย้ายตำแหน่ง';

    protected static ?string $modelLabel = 'การย้าย';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['fromRoom', 'toRoom', 'fromLocation', 'toLocation', 'mover']))
            ->recordTitleAttribute('id')
            ->defaultSort('moved_at', 'desc')
            ->columns([
                TextColumn::make('moved_at')
                    ->label('วันที่ย้าย')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('from_place')
                    ->label('จาก')
                    ->getStateUsing(fn (EquipmentMovement $record): string => $record->fromPlaceLabel()),
                TextColumn::make('to_place')
                    ->label('ไปยัง')
                    ->getStateUsing(fn (EquipmentMovement $record): string => $record->toPlaceLabel()),
                TextColumn::make('reason')
                    ->label('เหตุผล')
                    ->limit(60)
                    ->tooltip(fn ($state) => $state)
                    ->placeholder('—'),
                TextColumn::make('mover.name')
                    ->label('ผู้ย้าย')
                    ->default('—'),
            ]);
    }
}
