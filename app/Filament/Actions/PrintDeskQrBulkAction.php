<?php

namespace App\Filament\Actions;

use App\Enums\QrPrintTemplateType;
use App\Filament\Support\QrPrintActionSupport;
use App\Filament\Support\QrPrintOptionsFormSchema;
use App\Filament\Support\QrPrintUrlBuilder;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class PrintDeskQrBulkAction
{
    public static function makeInstant(): BulkAction
    {
        return BulkAction::make('printDeskQr')
            ->label('พิมพ์ QR')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->action(function (Collection $records, BulkAction $action): void {
                QrPrintActionSupport::openUrl(
                    $action,
                    QrPrintUrlBuilder::forDesks($records),
                );
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function makeWithOptions(): BulkAction
    {
        return BulkAction::make('printDeskQrOptions')
            ->label('พิมพ์ QR (ตั้งค่า...)')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('gray')
            ->modalHeading('ตั้งค่าก่อนพิมพ์ QR โต๊ะ')
            ->modalSubmitActionLabel('พิมพ์')
            ->fillForm(fn (): array => QrPrintOptionsFormSchema::defaultFormState(QrPrintTemplateType::Desk))
            ->schema(QrPrintOptionsFormSchema::fields(QrPrintTemplateType::Desk))
            ->action(function (Collection $records, array $data, BulkAction $action): void {
                QrPrintActionSupport::openUrl(
                    $action,
                    QrPrintUrlBuilder::forDesks($records, $data),
                );
            })
            ->deselectRecordsAfterCompletion();
    }

    /** @deprecated Use makeInstant() */
    public static function make(): BulkAction
    {
        return self::makeInstant();
    }
}
