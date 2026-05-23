<?php

namespace App\Filament\Resources\Desks;

use App\Filament\Resources\Desks\Pages\CreateDesk;
use App\Filament\Resources\Desks\Pages\EditDesk;
use App\Filament\Resources\Desks\Pages\ListDesks;
use App\Filament\Resources\Desks\Schemas\DeskForm;
use App\Filament\Resources\Desks\Tables\DesksTable;
use App\Models\Desk;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class DeskResource extends Resource
{
    protected static ?string $model = Desk::class;

    protected static ?string $navigationLabel = 'โต๊ะ';

    protected static ?string $modelLabel = 'โต๊ะ';

    protected static ?string $pluralModelLabel = 'โต๊ะ';

    protected static string|UnitEnum|null $navigationGroup = 'โครงสร้างสถานที่';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return DeskForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DesksTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['label', 'desk_number'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDesks::route('/'),
            'create' => CreateDesk::route('/create'),
            'edit' => EditDesk::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
