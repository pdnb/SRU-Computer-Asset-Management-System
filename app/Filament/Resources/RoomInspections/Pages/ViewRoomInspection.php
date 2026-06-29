<?php

namespace App\Filament\Resources\RoomInspections\Pages;

use App\Enums\RoomInspectionStatus;
use App\Filament\Resources\RoomInspections\RoomInspectionResource;
use App\Models\RoomInspection;
use App\Services\CancelRoomInspection;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewRoomInspection extends ViewRecord
{
    protected static string $resource = RoomInspectionResource::class;

    protected string $view = 'filament.room-inspections.view-room-inspection';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openMobileSession')
                ->label('เปิดหน้าตรวจ (มือถือ)')
                ->icon(Heroicon::OutlinedDevicePhoneMobile)
                ->color('primary')
                ->url(fn (RoomInspection $record): string => route('inspection.session', $record))
                ->openUrlInNewTab()
                ->visible(fn (RoomInspection $record): bool => $record->status === RoomInspectionStatus::InProgress),
            Action::make('cancelInspection')
                ->label('ยกเลิกรอบ')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (RoomInspection $record): bool => $record->status === RoomInspectionStatus::InProgress)
                ->requiresConfirmation()
                ->schema([
                    Textarea::make('cancel_reason')
                        ->label('เหตุผล (ไม่บังคับ)')
                        ->rows(3),
                ])
                ->action(function (RoomInspection $record, array $data): void {
                    CancelRoomInspection::cancel(
                        $record,
                        auth()->user(),
                        $data['cancel_reason'] ?? null,
                    );

                    Notification::make()
                        ->title('ยกเลิกรอบการตรวจแล้ว')
                        ->success()
                        ->send();

                    $this->refreshFormData([]);
                }),
        ];
    }

    public function getTitle(): string
    {
        $room = $this->record->room;

        return "ตรวจเช็ค — {$room->building->name} / {$room->name}";
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->record->load([
            'room.building',
            'inspector',
            'items.desk',
            'items.assets.asset',
            'items.checker',
            'facilityChecks.checker',
        ]);

        return $data;
    }
}
