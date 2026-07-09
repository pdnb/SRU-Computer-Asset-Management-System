<?php

namespace App\Filament\Resources\Assets\Tables;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Filament\Actions\PrintAssetQrBulkAction;
use App\Models\Asset;
use App\Support\MisAssetStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class AssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('asset_code')
                    ->label('รหัส')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('ประเภท')
                    ->badge()
                    ->formatStateUsing(fn (AssetType $state): string => $state->label())
                    ->color(fn (AssetType $state): string => match ($state) {
                        AssetType::CaseUnit => 'info',
                        AssetType::Monitor => 'primary',
                    }),
                TextColumn::make('brand')
                    ->label('ยี่ห้อ')
                    ->toggleable(),
                TextColumn::make('model')
                    ->label('รุ่น')
                    ->toggleable(),
                TextColumn::make('desk_location')
                    ->label('ตำแหน่ง')
                    ->getStateUsing(function (Asset $record): string {
                        $desk = $record->currentDesk();

                        if (! $desk) {
                            return '—';
                        }

                        $desk->loadMissing('room.building');

                        return "{$desk->room->building->code}/{$desk->room->code} โต๊ะ {$desk->desk_number}";
                    }),
                TextColumn::make('notes')
                    ->label('หมายเหตุ')
                    ->limit(50),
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
                TextColumn::make('mis_status')
                    ->label('สถานะ MIS')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => MisAssetStatus::label($state) ?? '—')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('registered_at')
                    ->label('ลงทะเบียน')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('asset_code')
            ->filters([
                SelectFilter::make('type')
                    ->label('ประเภท')
                    ->options([
                        AssetType::CaseUnit->value => AssetType::CaseUnit->label(),
                        AssetType::Monitor->value => AssetType::Monitor->label(),
                    ]),
                SelectFilter::make('status')
                    ->label('สถานะ')
                    ->options([
                        AssetStatus::InService->value => AssetStatus::InService->label(),
                        AssetStatus::Damaged->value => AssetStatus::Damaged->label(),
                        AssetStatus::Repairing->value => AssetStatus::Repairing->label(),
                        AssetStatus::Spare->value => AssetStatus::Spare->label(),
                        AssetStatus::Disposed->value => AssetStatus::Disposed->label(),
                    ]),
                SelectFilter::make('mis_status')
                    ->label('สถานะ MIS')
                    ->options(MisAssetStatus::options()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    PrintAssetQrBulkAction::makeInstant(),
                    PrintAssetQrBulkAction::makeWithOptions(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
