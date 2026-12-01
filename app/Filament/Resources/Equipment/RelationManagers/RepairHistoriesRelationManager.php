<?php

namespace App\Filament\Resources\Equipment\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RepairHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'repairHistories';

    protected static ?string $title = 'ประวัติการซ่อม';

    protected static ?string $modelLabel = 'การซ่อม';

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
            ->defaultSort('repaired_at', 'desc')
            ->columns([
                TextColumn::make('repaired_at')
                    ->label('วันที่ซ่อม')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('symptom')
                    ->label('อาการ')
                    ->limit(60)
                    ->tooltip(fn ($state) => $state),
                TextColumn::make('actions_taken')
                    ->label('สิ่งที่แก้ไข')
                    ->limit(60)
                    ->tooltip(fn ($state) => $state)
                    ->placeholder('—'),
                TextColumn::make('parts_used')
                    ->label('อะไหล่')
                    ->placeholder('—')
                    ->limit(40),
                TextColumn::make('cost')
                    ->label('ค่าใช้จ่าย (บาท)')
                    ->money('THB', locale: 'th')
                    ->placeholder('—'),
                TextColumn::make('status_after')
                    ->label('สถานะหลังซ่อม')
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—')
                    ->badge(),
                TextColumn::make('technician.name')
                    ->label('ช่างซ่อม')
                    ->default('—'),
            ]);
    }
}
