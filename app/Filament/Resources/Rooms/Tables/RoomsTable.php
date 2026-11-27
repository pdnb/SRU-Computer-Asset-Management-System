<?php

namespace App\Filament\Resources\Rooms\Tables;

use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Resources\Rooms\Schemas\RoomForm;
use App\Models\Room;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('รหัสห้อง')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('ชื่อห้อง')
                    ->searchable()
                    ->sortable(),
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
                    ->sortable()
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
                TextColumn::make('building.name')
                    ->label('อาคาร')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('inspector.name')
                    ->label('ผู้รับผิดชอบตรวจห้อง')
                    ->placeholder('ยังไม่กำหนด')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('เปิดใช้งาน')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->defaultSort('ordering')
            ->filters([
                SelectFilter::make('building_id')
                    ->label('อาคาร')
                    ->relationship('building', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('inspector_id')
                    ->label('ผู้รับผิดชอบตรวจห้อง')
                    ->relationship('inspector', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('เปิดใช้งาน'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('dashboard')
                    ->label('แดชบอร์ด')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->color('primary')
                    ->url(fn ($record) => RoomResource::getUrl('dashboard', ['record' => $record])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('assignInspector')
                        ->label('กำหนดผู้รับผิดชอบตรวจห้อง')
                        ->icon(Heroicon::OutlinedUserGroup)
                        ->schema([
                            RoomForm::inspectorSelect(required: true),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records, array $data): void {
                            $records->each(fn (Room $room) => $room->update([
                                'inspector_id' => $data['inspector_id'],
                            ]));

                            Notification::make()
                                ->title('กำหนดผู้รับผิดชอบตรวจห้อง '.$records->count().' ห้อง')
                                ->success()
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->reorderable('ordering');
    }
}
