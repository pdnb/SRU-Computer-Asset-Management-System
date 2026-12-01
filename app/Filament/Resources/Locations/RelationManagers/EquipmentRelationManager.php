<?php

namespace App\Filament\Resources\Locations\RelationManagers;

use App\Filament\Resources\Equipment\Schemas\EquipmentForm;
use App\Filament\Resources\Equipment\Tables\EquipmentTable;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EquipmentRelationManager extends RelationManager
{
    protected static string $relationship = 'equipment';

    protected static ?string $title = 'ครุภัณฑ์อื่นๆ';

    protected static ?string $modelLabel = 'ครุภัณฑ์อื่นๆ';

    public function form(Schema $schema): Schema
    {
        return EquipmentForm::configure($schema, forLocationRelation: true);
    }

    public function table(Table $table): Table
    {
        return EquipmentTable::configure($table, inRoom: true)
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['room.building', 'location.building'])
                ->withoutGlobalScopes([
                    SoftDeletingScope::class,
                ]));
    }
}
