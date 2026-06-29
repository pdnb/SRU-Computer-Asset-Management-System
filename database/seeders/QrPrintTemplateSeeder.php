<?php

namespace Database\Seeders;

use App\Enums\QrPrintTemplateType;
use App\Models\QrPrintTemplate;
use App\Support\DefaultQrPrintTemplates;
use Illuminate\Database\Seeder;

class QrPrintTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([DefaultQrPrintTemplates::asset(), DefaultQrPrintTemplates::desk()] as $definition) {
            QrPrintTemplate::query()->updateOrCreate(
                [
                    'type' => $definition['type'],
                    'is_default' => true,
                ],
                [
                    'name' => $definition['name'],
                    'label_width_mm' => $definition['label_width_mm'],
                    'label_height_mm' => $definition['label_height_mm'],
                    'layout' => $definition['layout'],
                    'sheet_paper' => $definition['sheet_paper'],
                    'sheet_orientation' => $definition['sheet_orientation'],
                    'sheet_columns' => $definition['sheet_columns'],
                    'sheet_rows' => $definition['sheet_rows'],
                    'sheet_margin_mm' => $definition['sheet_margin_mm'],
                    'sheet_gap_mm' => $definition['sheet_gap_mm'],
                ],
            );
        }

        foreach (QrPrintTemplateType::cases() as $type) {
            if (QrPrintTemplate::query()->defaultForType($type)->exists()) {
                continue;
            }

            $definition = match ($type) {
                QrPrintTemplateType::Asset => DefaultQrPrintTemplates::asset(),
                QrPrintTemplateType::Desk => DefaultQrPrintTemplates::desk(),
            };

            QrPrintTemplate::query()->create($definition);
        }
    }
}
