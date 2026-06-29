<?php

namespace App\Filament\Resources\QrPrintTemplates\Pages;

use App\Enums\QrPrintTemplateType;
use App\Filament\Resources\QrPrintTemplates\Concerns\MutatesQrPrintTemplateFormData;
use App\Filament\Resources\QrPrintTemplates\QrPrintTemplateResource;
use App\Support\DefaultQrPrintTemplates;
use Filament\Resources\Pages\CreateRecord;

class CreateQrPrintTemplate extends CreateRecord
{
    use MutatesQrPrintTemplateFormData;

    protected static string $resource = QrPrintTemplateResource::class;

    public function mount(): void
    {
        parent::mount();

        $definition = DefaultQrPrintTemplates::asset();

        $this->form->fill([
            'type' => QrPrintTemplateType::Asset->value,
            'label_preset' => '66x92',
            'label_width_mm' => $definition['label_width_mm'],
            'label_height_mm' => $definition['label_height_mm'],
            'sheet_paper' => $definition['sheet_paper'],
            'sheet_orientation' => $definition['sheet_orientation'],
            'sheet_columns' => $definition['sheet_columns'],
            'sheet_rows' => $definition['sheet_rows'],
            'sheet_margin_mm' => $definition['sheet_margin_mm'],
            'sheet_gap_mm' => $definition['sheet_gap_mm'],
            'layout_json' => json_encode(
                $definition['layout'],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE,
            ),
            'is_default' => false,
        ]);
    }
}
