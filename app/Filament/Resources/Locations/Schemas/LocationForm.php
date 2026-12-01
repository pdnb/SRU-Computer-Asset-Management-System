<?php

namespace App\Filament\Resources\Locations\Schemas;

use App\Enums\LocationType;
use App\Filament\Support\EnumOptions;
use App\Models\Building;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อมูลสถานที่')
                    ->schema([
                        Select::make('building_id')
                            ->label('อาคาร')
                            ->options(fn (): array => Building::query()
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (Building $building): array => [$building->id => "{$building->code} — {$building->name}"])
                                ->all())
                            ->searchable()
                            ->placeholder('— ไม่ระบุอาคาร —')
                            ->native(false),
                        Select::make('type')
                            ->label('ประเภท')
                            ->options(EnumOptions::for(LocationType::class))
                            ->default(LocationType::Other->value)
                            ->required()
                            ->native(false),
                        TextInput::make('code')
                            ->label('รหัสสถานที่')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        TextInput::make('name')
                            ->label('ชื่อสถานที่')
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
