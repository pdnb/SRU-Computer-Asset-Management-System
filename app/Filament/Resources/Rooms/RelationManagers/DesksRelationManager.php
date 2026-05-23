<?php

namespace App\Filament\Resources\Rooms\RelationManagers;

use App\Filament\Resources\Desks\Schemas\DeskForm;
use App\Filament\Resources\Desks\Tables\DesksTable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DesksRelationManager extends RelationManager
{
    protected static string $relationship = 'desks';

    protected static ?string $title = 'โต๊ะ';

    protected static ?string $modelLabel = 'โต๊ะ';

    public function form(Schema $schema): Schema
    {
        return DeskForm::configure($schema, forRoomRelation: true);
    }

    public function table(Table $table): Table
    {
        return DesksTable::configure($table, true)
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
                ->withoutGlobalScopes([
                    SoftDeletingScope::class,
                ]));
    }
}
