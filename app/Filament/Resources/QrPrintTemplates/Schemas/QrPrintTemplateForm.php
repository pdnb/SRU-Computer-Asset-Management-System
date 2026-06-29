<?php

namespace App\Filament\Resources\QrPrintTemplates\Schemas;

use App\Enums\QrPrintTemplateType;
use App\Filament\Forms\Components\QrTemplateBuilder;
use App\Filament\Resources\QrPrintTemplates\Support\QrPrintTemplateFormSupport;
use App\Filament\Support\EnumOptions;
use App\Support\DefaultQrPrintTemplates;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class QrPrintTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('ข้อมูลทั่วไป')
                    ->schema([
                        TextInput::make('name')
                            ->label('ชื่อ template')
                            ->required()
                            ->maxLength(255),
                        Select::make('type')
                            ->label('ประเภท')
                            ->options(EnumOptions::for(QrPrintTemplateType::class))
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                                if ($operation !== 'create' || blank($state)) {
                                    return;
                                }

                                $type = QrPrintTemplateType::from($state);
                                $definition = match ($type) {
                                    QrPrintTemplateType::Asset => DefaultQrPrintTemplates::asset(),
                                    QrPrintTemplateType::Desk => DefaultQrPrintTemplates::desk(),
                                };

                                $set('label_width_mm', $definition['label_width_mm']);
                                $set('label_height_mm', $definition['label_height_mm']);
                                $set('sheet_paper', $definition['sheet_paper']);
                                $set('sheet_orientation', $definition['sheet_orientation']);
                                $set('sheet_columns', $definition['sheet_columns']);
                                $set('sheet_rows', $definition['sheet_rows']);
                                $set('sheet_margin_mm', $definition['sheet_margin_mm']);
                                $set('sheet_gap_mm', $definition['sheet_gap_mm']);
                                $set('layout_json', json_encode(
                                    $definition['layout'],
                                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE,
                                ));
                                $set('label_preset', '66x92');
                            }),
                        Toggle::make('is_default')
                            ->label('ใช้เป็น template default')
                            ->helperText('template default จะถูกใช้เมื่อพิมพ์ QR โดยไม่เลือก template อื่น'),
                    ])
                    ->columns(2),

                Section::make('ขนาด label')
                    ->schema([
                        Select::make('label_preset')
                            ->label('ขนาดสติกเกอร์ (preset)')
                            ->options(QrPrintTemplateFormSupport::labelPresetOptions())
                            ->default('66x92')
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if ($state === null || $state === 'custom') {
                                    return;
                                }

                                $preset = config("qr_print.label_presets.{$state}");

                                if (! is_array($preset)) {
                                    return;
                                }

                                $set('label_width_mm', $preset['width']);
                                $set('label_height_mm', $preset['height']);
                            }),
                        TextInput::make('label_width_mm')
                            ->label('ความกว้าง (mm)')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->live(onBlur: true),
                        TextInput::make('label_height_mm')
                            ->label('ความสูง (mm)')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->live(onBlur: true),
                    ])
                    ->columns(3),

                Section::make('การจัดวางบนกระดาษ (ค่าเริ่มต้น)')
                    ->description('Staff สามารถ override ค่าเหล่านี้ตอนพิมพ์ได้ (Phase 4)')
                    ->schema([
                        Select::make('sheet_paper')
                            ->label('ขนาดกระดาษ')
                            ->options(config('qr_print.sheet_papers'))
                            ->required(),
                        Select::make('sheet_orientation')
                            ->label('ทิศทาง')
                            ->options(config('qr_print.sheet_orientations'))
                            ->required(),
                        TextInput::make('sheet_columns')
                            ->label('จำนวนคอลัมน์')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(10),
                        TextInput::make('sheet_rows')
                            ->label('จำนวนแถว (0 = ไม่จำกัด)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->maxValue(20),
                        TextInput::make('sheet_margin_mm')
                            ->label('ขอบกระดาษ (mm)')
                            ->numeric()
                            ->required()
                            ->minValue(0),
                        TextInput::make('sheet_gap_mm')
                            ->label('ช่องว่างระหว่าง label (mm)')
                            ->numeric()
                            ->required()
                            ->minValue(0),
                    ])
                    ->columns(3),

                Section::make('Visual Builder')
                    ->description('ลากวาง element บน canvas — ใช้ปุ่ม "ดู PDF ตัวอย่าง" เพื่อตรวจ DomPDF ก่อนใช้งานจริง')
                    ->schema([
                        QrTemplateBuilder::make('layout_json')
                            ->label('Layout')
                            ->required(),
                    ]),
            ]);
    }
}
