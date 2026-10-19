<?php

namespace App\Filament\Resources\AgentDevices\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SoftwareRelationManager extends RelationManager
{
    protected static string $relationship = 'software';

    protected static ?string $title = 'ซอฟต์แวร์ที่ติดตั้ง';

    protected static ?string $modelLabel = 'ซอฟต์แวร์';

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
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('ชื่อโปรแกรม')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('version')
                    ->label('เวอร์ชัน')
                    ->placeholder('—'),
                TextColumn::make('publisher')
                    ->label('ผู้พัฒนา')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('install_date')
                    ->label('วันที่ติดตั้ง')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('—'),
            ]);
    }
}
