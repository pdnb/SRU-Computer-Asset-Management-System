<?php

namespace App\Filament\Resources\Rooms\Schemas;

use App\Enums\UserRole;
use App\Models\Room;
use App\Models\User;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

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
            self::inspectorSelect(),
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

    /**
     * ตัวเลือกผู้รับผิดชอบตรวจห้อง ใช้ร่วมกันทั้งฟอร์มห้องและ bulk action
     */
    public static function inspectorSelect(bool $required = false): Select
    {
        $select = Select::make('inspector_id')
            ->label('ผู้รับผิดชอบตรวจห้อง')
            ->placeholder('ยังไม่กำหนด')
            ->options(fn (?Room $record): array => self::inspectorOptions($record))
            ->rule(fn (?Room $record): Exists => self::inspectorRule($record))
            ->searchable()
            ->native(false)
            ->helperText('ผู้รับผิดชอบตรวจห้องนี้เป็นประจำ — ไม่จำกัดสิทธิ์การตรวจของเจ้าหน้าที่ท่านอื่น');

        return $required ? $select->required() : $select;
    }

    /**
     * รายชื่อผู้ที่มอบหมายได้: แอดมิน/เจ้าหน้าที่ที่ใช้งานอยู่ หรือคนเดิมที่ผูกกับห้องนี้
     *
     * @return array<int, string>
     */
    private static function inspectorOptions(?Room $record): array
    {
        return User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Staff->value])
            ->where(function (Builder $query) use ($record): void {
                $query->where('is_active', true);

                if ($record?->inspector_id !== null) {
                    $query->orWhere('users.id', $record->inspector_id);
                }
            })
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (User $user): array => [
                $user->id => $user->is_active ? $user->name : "{$user->name} (ระงับ)",
            ])
            ->all();
    }

    /**
     * กติกาฝั่งเซิร์ฟเวอร์ให้ตรงกับรายชื่อที่เลือกได้
     */
    private static function inspectorRule(?Room $record): Exists
    {
        return Rule::exists('users', 'id')
            ->whereIn('role', [UserRole::Admin->value, UserRole::Staff->value])
            ->where(function (QueryBuilder $query) use ($record): void {
                $query->where('is_active', true);

                if ($record?->inspector_id !== null) {
                    $query->orWhere('users.id', $record->inspector_id);
                }
            });
    }
}
