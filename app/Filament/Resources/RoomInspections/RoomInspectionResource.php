<?php

namespace App\Filament\Resources\RoomInspections;

use App\Filament\Resources\RoomInspections\Pages\ListRoomInspections;
use App\Filament\Resources\RoomInspections\Pages\ViewRoomInspection;
use App\Filament\Resources\RoomInspections\Tables\RoomInspectionsTable;
use App\Models\RoomInspection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RoomInspectionResource extends Resource
{
    protected static ?string $model = RoomInspection::class;

    protected static ?string $navigationLabel = 'ประวัติตรวจเช็คห้อง';

    protected static ?string $modelLabel = 'รอบตรวจเช็คห้อง';

    protected static ?string $pluralModelLabel = 'ประวัติตรวจเช็คห้อง';

    protected static string|UnitEnum|null $navigationGroup = 'รายงาน';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $slug = 'room-inspections';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return RoomInspectionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoomInspections::route('/'),
            'view' => ViewRoomInspection::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
