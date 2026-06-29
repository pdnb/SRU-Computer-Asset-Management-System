<?php

namespace App\Filament\Resources\QrPrintTemplates\Concerns;

use App\Filament\Resources\QrPrintTemplates\Support\QrPrintTemplateFormSupport;

trait MutatesQrPrintTemplateFormData
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return QrPrintTemplateFormSupport::prepareForFill($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return QrPrintTemplateFormSupport::prepareForSave($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return QrPrintTemplateFormSupport::prepareForSave($data);
    }
}
