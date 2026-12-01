<?php

namespace App\Filament\Actions;

use App\Enums\QrPrintTemplateType;
use App\Filament\Support\QrPrintActionSupport;
use App\Filament\Support\QrPrintOptionsFormSchema;
use App\Filament\Support\QrPrintUrlBuilder;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class PrintEquipmentQrBulkAction
{
    public static function makeInstant(): BulkAction
    {
        return BulkAction::make('printEquipmentQr')
            ->label('พิมพ์ QR')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->action(function (Collection $records, BulkAction $action): void {
                QrPrintActionSupport::openUrl(
                    $action,
                    QrPrintUrlBuilder::forEquipmentList($records),
                );
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function makeWithOptions(): BulkAction
    {
        return BulkAction::make('printEquipmentQrOptions')
            ->label('พิมพ์ QR (ตั้งค่า...)')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('gray')
            ->modalHeading('ตั้งค่าก่อนพิมพ์ QR ครุภัณฑ์')
            ->modalSubmitActionLabel('พิมพ์')
            ->fillForm(fn (): array => QrPrintOptionsFormSchema::defaultFormState(QrPrintTemplateType::Asset))
            ->schema(QrPrintOptionsFormSchema::fields(QrPrintTemplateType::Asset))
            ->action(function (Collection $records, array $data, BulkAction $action): void {
                QrPrintActionSupport::openUrl(
                    $action,
                    QrPrintUrlBuilder::forEquipmentList($records, $data),
                );
            })
            ->deselectRecordsAfterCompletion();
    }
}
