<?php

namespace App\Filament\Actions;

use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class PrintAssetQrBulkAction
{
    public static function make(): BulkAction
    {
        return BulkAction::make('printAssetQr')
            ->label('พิมพ์ QR')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->action(function (Collection $records, BulkAction $action): void {
                $url = route('qr.print.assets', [
                    'ids' => $records->pluck('id')->implode(','),
                ]);

                $action->getLivewire()->js('window.open(' . json_encode($url) . ', "_blank")');
            })
            ->deselectRecordsAfterCompletion();
    }
}
