<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Services\SyncRoomDesks;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditRoom extends EditRecord
{
    protected static string $resource = RoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncDesks')
                ->label('สร้างโต๊ะตามจำนวน')
                ->icon('heroicon-o-plus-circle')
                ->action(function (): void {
                    SyncRoomDesks::sync($this->getRecord());
                    $this->refreshFormData(['student_desk_count']);
                })
                ->successNotificationTitle('สร้างโต๊ะครบแล้ว'),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        SyncRoomDesks::sync($this->getRecord());
    }
}
