<?php

namespace App\Filament\Resources\QrPrintTemplates\Support;

use App\Models\QrPrintTemplate;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Collection;

class QrPrintTemplateGuard
{
    /**
     * @param  Collection<int, QrPrintTemplate>  $records
     */
    public static function preventDeletingDefaults(Collection $records): void
    {
        if ($records->contains(fn (QrPrintTemplate $record): bool => $record->is_default)) {
            Notification::make()
                ->title('ไม่สามารถลบ template ที่เป็น default ได้')
                ->body('กรุณาตั้ง template อื่นเป็น default ก่อน')
                ->danger()
                ->send();

            throw new Halt;
        }
    }
}
