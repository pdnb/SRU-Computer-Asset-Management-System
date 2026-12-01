<?php

namespace App\Filament\Resources\Locations\Tables;

use App\Enums\LocationType;
use App\Filament\Support\EnumOptions;
use App\Models\Building;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('building'))
            ->columns([
                TextColumn::make('code')
                    ->label('รหัส')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('ชื่อสถานที่')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('ประเภท')
                    ->badge()
                    ->formatStateUsing(fn (LocationType $state): string => $state->label())
                    ->color(fn (LocationType $state): string => $state->color()),
                TextColumn::make('building.name')
                    ->label('อาคาร')
                    ->placeholder('—'),
                TextColumn::make('equipment_count')
                    ->label('จำนวนครุภัณฑ์')
                    ->counts('equipment')
                    ->sortable()
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('updated_at')
                    ->label('แก้ไขล่าสุด')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('code')
            ->filters([
                SelectFilter::make('type')
                    ->label('ประเภท')
                    ->options(EnumOptions::for(LocationType::class)),
                SelectFilter::make('building_id')
                    ->label('อาคาร')
                    ->options(fn (): array => Building::query()
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(fn (Building $building): array => [$building->id => "{$building->code} — {$building->name}"])
                        ->all())
                    ->searchable(),
                TernaryFilter::make('is_active')
                    ->label('เปิดใช้งาน'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
