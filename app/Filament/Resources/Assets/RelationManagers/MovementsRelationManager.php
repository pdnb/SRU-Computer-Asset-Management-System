<?php

namespace App\Filament\Resources\Assets\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'ประวัติการย้ายตำแหน่ง';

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
            ->recordTitleAttribute('id')
            ->defaultSort('moved_at', 'desc')
            ->columns([
                TextColumn::make('moved_at')
                    ->label('วันที่ย้าย')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('fromDesk.room.building.code')
                    ->label('จาก (อาคาร)')
                    ->default('—')
                    ->placeholder('คลัง'),
                TextColumn::make('fromDesk')
                    ->label('จาก (โต๊ะ)')
                    ->formatStateUsing(fn ($state, $record) => $record->fromDesk
                        ? "{$record->fromDesk->room->code} — {$record->fromDesk->displayLabel()}"
                        : 'คลัง'
                    ),
                TextColumn::make('toDesk')
                    ->label('ไปยัง')
                    ->formatStateUsing(fn ($state, $record) => $record->toDesk
                        ? $record->toDesk->locationLabel()
                        : 'คลัง'
                    ),
                TextColumn::make('reason')
                    ->label('เหตุผล')
                    ->limit(60)
                    ->tooltip(fn ($state) => $state),
                TextColumn::make('mover.name')
                    ->label('ผู้ย้าย')
                    ->default('—'),
            ]);
    }
}
