<?php

namespace App\Filament\Resources\AgentDevices\Tables;

use App\Enums\AgentCommandType;
use App\Filament\Resources\AgentDevices\Support\AgentCommandActions;
use App\Filament\Resources\AgentDevices\Support\AgentDeviceActions;
use App\Models\AgentDevice;
use App\Models\Room;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AgentDevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['asset', 'latestMetric']))
            ->poll('60s')
            ->columns([
                TextColumn::make('online_status')
                    ->label('สถานะ')
                    ->badge()
                    ->getStateUsing(fn (AgentDevice $record): string => match (true) {
                        $record->isRevoked() => 'เพิกถอนแล้ว',
                        $record->isOnline() => 'ออนไลน์',
                        default => 'ออฟไลน์',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'ออนไลน์' => 'success',
                        'เพิกถอนแล้ว' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('hostname')
                    ->label('ชื่อเครื่อง')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('asset.asset_code')
                    ->label('รหัสครุภัณฑ์')
                    ->searchable()
                    ->placeholder('ยังไม่ผูก')
                    ->description(fn (AgentDevice $record): ?string => $record->asset_id
                        ? null
                        : "กรอกไว้: {$record->asset_code_reported}"),
                TextColumn::make('desk_location')
                    ->label('ตำแหน่ง')
                    ->getStateUsing(function (AgentDevice $record): string {
                        $desk = $record->asset?->currentDesk();

                        if (! $desk) {
                            return '—';
                        }

                        $desk->loadMissing('room.building');

                        return "{$desk->room->building->code}/{$desk->room->code} โต๊ะ {$desk->desk_number}";
                    }),
                TextColumn::make('latestMetric.cpu_percent')
                    ->label('CPU')
                    ->suffix('%')
                    ->numeric(0)
                    ->placeholder('—'),
                TextColumn::make('latestMetric.ram_percent')
                    ->label('RAM')
                    ->suffix('%')
                    ->numeric(0)
                    ->placeholder('—'),
                TextColumn::make('latestMetric.disk_free_percent')
                    ->label('ดิสก์ว่าง')
                    ->suffix('%')
                    ->numeric(0)
                    ->color(fn ($state): ?string => $state !== null && $state < 10 ? 'danger' : null)
                    ->placeholder('—'),
                TextColumn::make('logged_in_user')
                    ->label('ผู้ใช้ที่ล็อกอิน')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('ip_addresses')
                    ->label('IP')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', $state) : (string) $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('os_name')
                    ->label('ระบบปฏิบัติการ')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('agent_version')
                    ->label('เวอร์ชัน agent')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_seen_at')
                    ->label('ติดต่อล่าสุด')
                    ->since()
                    ->dateTimeTooltip('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->defaultSort('hostname')
            ->filters([
                SelectFilter::make('connection')
                    ->label('สถานะ')
                    ->options([
                        'online' => 'ออนไลน์',
                        'offline' => 'ออฟไลน์',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'online' => $query->online(),
                        'offline' => $query->offline(),
                        default => $query,
                    }),
                SelectFilter::make('room')
                    ->label('ห้อง')
                    ->searchable()
                    ->options(fn (): array => Room::query()
                        ->with('building')
                        ->orderBy('building_id')
                        ->orderBy('ordering')
                        ->get()
                        ->mapWithKeys(fn (Room $room) => [$room->id => "{$room->building->code} / {$room->code} — {$room->name}"])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->whereHas('asset.deskAsCase', fn (Builder $desk) => $desk->where('room_id', $data['value']))),
                Filter::make('unlinked')
                    ->label('ยังไม่ผูกครุภัณฑ์')
                    ->query(fn (Builder $query): Builder => $query->whereNull('asset_id')),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    ActionGroup::make(array_map(
                        fn (AgentCommandType $type) => AgentCommandActions::single($type),
                        AgentCommandType::cases(),
                    ))->dropdown(false),
                    AgentDeviceActions::linkAsset(),
                    AgentDeviceActions::revoke(),
                    AgentDeviceActions::delete(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    AgentCommandActions::bulk(AgentCommandType::Message),
                    AgentCommandActions::bulk(AgentCommandType::Lock),
                    AgentCommandActions::bulk(AgentCommandType::Restart),
                    AgentCommandActions::bulk(AgentCommandType::Shutdown),
                    AgentCommandActions::bulk(AgentCommandType::Wake),
                ])->label('สั่งงานเครื่องที่เลือก'),
            ]);
    }
}
