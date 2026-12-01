<?php

namespace App\Filament\Support;

use App\Enums\QrPrintTemplateType;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class PrintQrRecordActions
{
    /**
     * @return array<int, Action>
     */
    public static function forAsset(int $assetId): array
    {
        return [
            self::instantAction(
                name: 'printQr',
                url: QrPrintUrlBuilder::forAsset($assetId),
            ),
            self::optionsAction(
                name: 'printQrOptions',
                heading: 'ตั้งค่าก่อนพิมพ์ QR ครุภัณฑ์',
                type: QrPrintTemplateType::Asset,
                urlResolver: fn (array $data): string => QrPrintUrlBuilder::forAsset($assetId, $data),
            ),
        ];
    }

    /**
     * @return array<int, Action>
     */
    public static function forEquipment(int $equipmentId): array
    {
        return [
            self::instantAction(
                name: 'printQr',
                url: QrPrintUrlBuilder::forEquipment($equipmentId),
            ),
            self::optionsAction(
                name: 'printQrOptions',
                heading: 'ตั้งค่าก่อนพิมพ์ QR ครุภัณฑ์',
                type: QrPrintTemplateType::Asset,
                urlResolver: fn (array $data): string => QrPrintUrlBuilder::forEquipment($equipmentId, $data),
            ),
        ];
    }

    /**
     * @return array<int, Action>
     */
    public static function forDesk(int $deskId): array
    {
        return [
            self::instantAction(
                name: 'printQr',
                url: QrPrintUrlBuilder::forDesk($deskId),
            ),
            self::optionsAction(
                name: 'printQrOptions',
                heading: 'ตั้งค่าก่อนพิมพ์ QR โต๊ะ',
                type: QrPrintTemplateType::Desk,
                urlResolver: fn (array $data): string => QrPrintUrlBuilder::forDesk($deskId, $data),
            ),
        ];
    }

    /**
     * @return array<int, Action>
     */
    public static function forRoomDesks(int $roomId): array
    {
        return [
            // Action::make('printDeskQr')
            //     ->label('พิมพ์ QR โต๊ะทั้งห้อง')
            //     ->icon(Heroicon::OutlinedQrCode)
            //     ->color('gray')
            //     ->url(QrPrintUrlBuilder::forRoomDesks($roomId))
            //     ->openUrlInNewTab(),
            self::optionsAction(
                name: 'printDeskQrOptions',
                label: 'พิมพ์ QR โต๊ะ',
                heading: 'ตั้งค่าก่อนพิมพ์ QR โต๊ะทั้งห้อง',
                type: QrPrintTemplateType::Desk,
                urlResolver: fn (array $data): string => QrPrintUrlBuilder::forRoomDesks($roomId, $data),
            ),
        ];
    }

    /**
     * @return array<int, Action>
     */
    public static function forRoomAssets(int $roomId): array
    {
        return [
            // Action::make('printAssetQr')
            //     ->label('พิมพ์ QR ครุภัณฑ์ทั้งห้อง')
            //     ->icon(Heroicon::OutlinedQrCode)
            //     ->color('gray')
            //     ->url(QrPrintUrlBuilder::forRoomAssets($roomId))
            //     ->openUrlInNewTab(),
            self::optionsAction(
                name: 'printAssetQrOptions',
                label: 'พิมพ์ QR ครุภัณฑ์',
                heading: 'ตั้งค่าก่อนพิมพ์ QR ครุภัณฑ์ทั้งห้อง',
                type: QrPrintTemplateType::Asset,
                urlResolver: fn (array $data): string => QrPrintUrlBuilder::forRoomAssets($roomId, $data),
            ),
        ];
    }

    private static function instantAction(string $name, string $url): Action
    {
        return Action::make($name)
            ->label('พิมพ์ QR')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->url($url)
            ->openUrlInNewTab();
    }

    /**
     * @param  callable(array<string, mixed>): string  $urlResolver
     */
    private static function optionsAction(
        string $name,
        string $heading,
        QrPrintTemplateType $type,
        callable $urlResolver,
        string $label = 'พิมพ์ QR (ตั้งค่า...)',
    ): Action {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('gray')
            ->modalHeading($heading)
            ->modalSubmitActionLabel('พิมพ์')
            ->fillForm(fn (): array => QrPrintOptionsFormSchema::defaultFormState($type))
            ->schema(QrPrintOptionsFormSchema::fields($type))
            ->action(function (array $data, Action $action) use ($urlResolver): void {
                QrPrintActionSupport::openUrl($action, $urlResolver($data));
            });
    }
}
