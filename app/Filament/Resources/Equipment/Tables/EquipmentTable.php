<?php

namespace App\Filament\Resources\Equipment\Tables;

use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Filament\Actions\PrintEquipmentQrBulkAction;
use App\Filament\Support\EnumOptions;
use App\Models\Equipment;
use App\Support\EquipmentPlaceOptions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EquipmentTable
{
    public static function configure(Table $table, bool $inRoom = false): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['room.building', 'location.building']))
            ->columns([
                TextColumn::make('asset_code')
                    ->label('รหัส')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('หมวดหมู่')
                    ->badge()
                    ->formatStateUsing(fn (EquipmentCategory $state): string => $state->label())
                    ->color(fn (EquipmentCategory $state): string => $state->color()),
                TextColumn::make('name')
                    ->label('ชื่อ')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('brand_model')
                    ->label('ยี่ห้อ / รุ่น')
                    ->getStateUsing(fn (Equipment $record): string => trim("{$record->brand} {$record->model}") ?: '—')
                    ->toggleable(),
                TextColumn::make('place')
                    ->label('ตำแหน่ง')
                    ->getStateUsing(fn (Equipment $record): string => $record->placeLabel())
                    ->visible(! $inRoom),
                TextColumn::make('location_note')
                    ->label('ตำแหน่งย่อย')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn (AssetStatus $state): string => $state->label())
                    ->color(fn (AssetStatus $state): string => match ($state->trafficLightColor()) {
                        'green' => 'success',
                        'yellow' => 'warning',
                        'red' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('asset_code')
            ->filters([
                SelectFilter::make('category')
                    ->label('หมวดหมู่')
                    ->options(EnumOptions::for(EquipmentCategory::class)),
                SelectFilter::make('status')
                    ->label('สถานะ')
                    ->options(EnumOptions::for(AssetStatus::class)),
                SelectFilter::make('place')
                    ->label('ตำแหน่ง')
                    ->options(fn (): array => EquipmentPlaceOptions::options())
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if (blank($value)) {
                            return $query;
                        }

                        $place = EquipmentPlaceOptions::resolve($value);

                        return match (true) {
                            $place['room_id'] !== null => $query->where('room_id', $place['room_id']),
                            $place['location_id'] !== null => $query->where('location_id', $place['location_id']),
                            default => $query->whereNull('room_id')->whereNull('location_id'),
                        };
                    })
                    ->searchable()
                    ->visible(! $inRoom),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    PrintEquipmentQrBulkAction::makeInstant(),
                    PrintEquipmentQrBulkAction::makeWithOptions(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
