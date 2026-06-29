<?php

namespace App\Filament\Support;

use App\Enums\QrPrintTemplateType;
use App\Models\QrPrintTemplate;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;

class QrPrintOptionsFormSchema
{
    /**
     * @return array<int, Component|\Filament\Schemas\Components\Component>
     */
    public static function fields(QrPrintTemplateType $type): array
    {
        return [
            Section::make('Template')
                ->schema([
                    Select::make('template_id')
                        ->label('Template')
                        ->options(fn (): array => QrPrintTemplate::query()
                            ->where('type', $type)
                            ->orderByDesc('is_default')
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->default(fn (): ?int => QrPrintTemplate::query()
                            ->defaultForType($type)
                            ->value('id'))
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if (blank($state)) {
                                return;
                            }

                            $template = QrPrintTemplate::query()->find($state);

                            if (! $template) {
                                return;
                            }

                            self::applyTemplateSheetDefaults($template, $set);
                        }),
                ]),

            Section::make('การจัดวางบนกระดาษ')
                ->description('ค่าเริ่มต้นจาก template — แก้ได้ก่อนพิมพ์')
                ->schema([
                    Select::make('paper')
                        ->label('ขนาดกระดาษ')
                        ->options(config('qr_print.sheet_papers'))
                        ->required(),
                    Select::make('orientation')
                        ->label('ทิศทาง')
                        ->options(config('qr_print.sheet_orientations'))
                        ->required(),
                    TextInput::make('columns')
                        ->label('จำนวนคอลัมน์')
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->maxValue(10),
                    TextInput::make('rows')
                        ->label('จำนวนแถว (0 = ไม่จำกัด)')
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->maxValue(20),
                    TextInput::make('margin')
                        ->label('ขอบกระดาษ (mm)')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                    TextInput::make('gap')
                        ->label('ช่องว่างระหว่าง label (mm)')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                ])
                ->columns(2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultFormState(QrPrintTemplateType $type): array
    {
        $template = QrPrintTemplate::defaultForType($type);

        return self::sheetDefaultsFromTemplate($template) + [
            'template_id' => $template->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function sheetDefaultsFromTemplate(QrPrintTemplate $template): array
    {
        return [
            'paper' => $template->sheet_paper,
            'orientation' => $template->sheet_orientation,
            'columns' => $template->sheet_columns,
            'rows' => $template->sheet_rows,
            'margin' => (float) $template->sheet_margin_mm,
            'gap' => (float) $template->sheet_gap_mm,
        ];
    }

    public static function applyTemplateSheetDefaults(QrPrintTemplate $template, Set $set): void
    {
        foreach (self::sheetDefaultsFromTemplate($template) as $key => $value) {
            $set($key, $value);
        }
    }
}
