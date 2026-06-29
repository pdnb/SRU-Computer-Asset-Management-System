<?php

namespace App\Filament\Resources\InspectionFollowups;

use App\Filament\Resources\InspectionFollowups\Pages\ListFacilityInspectionFollowups;
use App\Filament\Resources\InspectionFollowups\Tables\FacilityInspectionFollowupsTable;
use App\Models\RoomInspectionFacilityCheck;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class FacilityInspectionFollowupResource extends Resource
{
    protected static ?string $model = RoomInspectionFacilityCheck::class;

    protected static ?string $navigationLabel = 'สิ่งอำนวยความสะดวก';

    protected static ?string $modelLabel = 'รายการติดตามสิ่งอำนวยความสะดวก';

    protected static ?string $pluralModelLabel = 'ติดตามสิ่งอำนวยความสะดวก';

    protected static string|UnitEnum|null $navigationGroup = 'รายงาน';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $slug = 'inspection-followups-facilities';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->openFollowups()
            ->with([
                'inspection.room.building',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return FacilityInspectionFollowupsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFacilityInspectionFollowups::route('/'),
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

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
