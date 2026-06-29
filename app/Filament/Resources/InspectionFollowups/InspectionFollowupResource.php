<?php

namespace App\Filament\Resources\InspectionFollowups;

use App\Filament\Resources\InspectionFollowups\Pages\ListFacilityInspectionFollowups;
use App\Filament\Resources\InspectionFollowups\Pages\ListInspectionFollowups;
use App\Filament\Resources\InspectionFollowups\Tables\InspectionFollowupsTable;
use App\Models\RoomInspectionFacilityCheck;
use App\Models\RoomInspectionItemAsset;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class InspectionFollowupResource extends Resource
{
    protected static ?string $model = RoomInspectionItemAsset::class;

    protected static ?string $navigationLabel = 'ติดตามการตรวจ';

    protected static ?string $modelLabel = 'รายการติดตาม';

    protected static ?string $pluralModelLabel = 'ติดตามการตรวจ';

    protected static string|UnitEnum|null $navigationGroup = 'รายงาน';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $slug = 'inspection-followups';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('outcome', 'missing')
            ->with([
                'asset',
                'item.desk.room.building',
                'item.inspection',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return InspectionFollowupsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInspectionFollowups::route('/'),
            'facilities' => ListFacilityInspectionFollowups::route('/facilities'),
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

    public static function getNavigationBadge(): ?string
    {
        $count = RoomInspectionItemAsset::openFollowups()->count()
            + RoomInspectionFacilityCheck::openFollowups()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }
}
