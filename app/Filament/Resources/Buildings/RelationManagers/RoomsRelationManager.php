<?php

namespace App\Filament\Resources\Buildings\RelationManagers;

use App\Filament\Resources\Rooms\Schemas\RoomForm;
use App\Services\SyncRoomDesks;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RoomsRelationManager extends RelationManager
{
    protected static string $relationship = 'rooms';

    protected static ?string $title = 'ห้องเรียน';

    protected static ?string $modelLabel = 'ห้องเรียน';

    public function form(Schema $schema): Schema
    {
        return RoomForm::configure($schema, forBuildingRelation: true);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('code')
                    ->label('รหัส')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('ชื่อห้อง')
                    ->searchable(),
                TextColumn::make('student_desk_count')
                    ->label('โต๊ะผู้เรียน')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
                TextColumn::make('desks_count')
                    ->label('โต๊ะทั้งหมด')
                    ->counts('desks')
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
                TextColumn::make('inspector.name')
                    ->label('ผู้รับผิดชอบตรวจห้อง')
                    ->placeholder('ยังไม่กำหนด'),
                IconColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->defaultSort('ordering')
            ->reorderable('ordering')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('เปิดใช้งาน'),
                TrashedFilter::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(fn ($record) => SyncRoomDesks::sync($record)),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(fn ($record) => SyncRoomDesks::sync($record)),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withoutGlobalScopes([
                    SoftDeletingScope::class,
                ]));
    }
}
