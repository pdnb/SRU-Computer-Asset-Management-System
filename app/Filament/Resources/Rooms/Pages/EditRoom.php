<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Services\SyncRoomDesks;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditRoom extends EditRecord
{
    protected static string $resource = RoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('roomDashboard')
                ->label('แดชบอร์ดห้อง')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->color('primary')
                ->url(fn () => RoomResource::getUrl('dashboard', ['record' => $this->record])),
            Action::make('syncDesks')
                ->label('สร้างโต๊ะตามจำนวน')
                ->icon('heroicon-o-plus-circle')
                ->action(function (): void {
                    SyncRoomDesks::sync($this->getRecord());
                    $this->refreshFormData(['student_desk_count']);
                })
                ->successNotificationTitle('สร้างโต๊ะครบแล้ว'),
            Action::make('printDeskQr')
                ->label('พิมพ์ QR โต๊ะทั้งห้อง')
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->url(fn () => route('qr.print.desks', ['room' => $this->record->id]))
                ->openUrlInNewTab(),
            Action::make('printAssetQr')
                ->label('พิมพ์ QR ครุภัณฑ์ทั้งห้อง')
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->url(fn () => route('qr.print.assets', ['room' => $this->record->id]))
                ->openUrlInNewTab(),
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
