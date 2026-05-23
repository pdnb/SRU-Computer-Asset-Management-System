<?php

namespace App\Filament\Resources\Buildings\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BuildingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อมูลอาคาร')
                    ->schema([
                        TextInput::make('code')
                            ->label('รหัสอาคาร')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        TextInput::make('name')
                            ->label('ชื่ออาคาร')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('รายละเอียด')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('เปิดใช้งาน')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }
}
