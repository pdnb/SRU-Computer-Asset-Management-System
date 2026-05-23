<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema, bool $forBuildingRelation = false): Schema
    {
        $fields = [
            TextInput::make('code')
                ->label('รหัสห้อง')
                ->required()
                ->maxLength(50)
                ->unique(
                    table: 'rooms',
                    column: 'code',
                    ignoreRecord: true,
                    modifyRuleUsing: function ($rule, $get) {
                        return $rule->where('building_id', $get('building_id'));
                    },
                ),
            TextInput::make('name')
                ->label('ชื่อห้อง')
                ->required()
                ->maxLength(255),
            TextInput::make('student_desk_count')
                ->label('จำนวนโต๊ะผู้เรียน (1–N)')
                ->helperText('ระบบจะสร้างโต๊ะ 0 (ผู้สอน) ถึง N อัตโนมัติเมื่อบันทึก')
                ->required()
                ->numeric()
                ->minValue(0)
                ->default(0),
            Textarea::make('description')
                ->label('รายละเอียด')
                ->rows(3)
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label('เปิดใช้งาน')
                ->default(true),
        ];

        if ($forBuildingRelation) {
            array_unshift($fields, Hidden::make('building_id')
                ->default(fn (RelationManager $livewire): int => $livewire->getOwnerRecord()->getKey()));
        } else {
            array_unshift($fields, Select::make('building_id')
                ->label('อาคาร')
                ->relationship('building', 'name')
                ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->code} — {$record->name}")
                ->searchable(['code', 'name'])
                ->preload()
                ->required());
        }

        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อมูลห้องเรียน')
                    ->schema($fields)
                    ->columns(2),
            ]);
    }
}
