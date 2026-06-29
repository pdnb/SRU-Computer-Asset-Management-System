<?php

namespace App\Filament\Resources\Desks\Pages;

use App\Filament\Resources\Desks\DeskResource;
use App\Filament\Support\PrintQrRecordActions;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditDesk extends EditRecord
{
    protected static string $resource = DeskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...PrintQrRecordActions::forDesk($this->record->id),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * Block any change to asset slot fields (case_asset_id / monitor_asset_id) that bypasses
     * the MoveAsset service and would leave no movement log.
     * Admin must use the "ย้ายตำแหน่ง" action on the Asset edit page instead.
     */
    protected function beforeSave(): void
    {
        $original = $this->record->getOriginal();
        $dirty = $this->data;

        $slotFields = ['case_asset_id', 'monitor_asset_id'];

        foreach ($slotFields as $field) {
            $oldValue = $original[$field] ?? null;
            $newValue = isset($dirty[$field]) && $dirty[$field] !== '' ? (int) $dirty[$field] : null;

            if ($oldValue !== $newValue) {
                Notification::make()
                    ->title('ไม่สามารถเปลี่ยนครุภัณฑ์ในช่องนี้โดยตรงได้')
                    ->body('กรุณาใช้ปุ่ม "ย้ายตำแหน่ง" บนหน้าแก้ไขครุภัณฑ์เพื่อให้ระบบบันทึกประวัติการย้ายได้ถูกต้อง')
                    ->warning()
                    ->persistent()
                    ->send();

                $this->halt();
            }
        }
    }
}
