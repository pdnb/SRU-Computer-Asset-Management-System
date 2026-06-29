<?php

namespace Database\Factories;

use App\Enums\QrPrintTemplateType;
use App\Models\QrPrintTemplate;
use App\Support\DefaultQrPrintTemplates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QrPrintTemplate>
 */
class QrPrintTemplateFactory extends Factory
{
    protected $model = QrPrintTemplate::class;

    public function definition(): array
    {
        $definition = DefaultQrPrintTemplates::asset();

        return [
            'name' => $definition['name'],
            'type' => $definition['type'],
            'is_default' => false,
            'label_width_mm' => $definition['label_width_mm'],
            'label_height_mm' => $definition['label_height_mm'],
            'layout' => $definition['layout'],
            'sheet_paper' => $definition['sheet_paper'],
            'sheet_orientation' => $definition['sheet_orientation'],
            'sheet_columns' => $definition['sheet_columns'],
            'sheet_rows' => $definition['sheet_rows'],
            'sheet_margin_mm' => $definition['sheet_margin_mm'],
            'sheet_gap_mm' => $definition['sheet_gap_mm'],
        ];
    }

    public function assetType(): static
    {
        return $this->state(function (): array {
            $definition = DefaultQrPrintTemplates::asset();

            return [
                'name' => $definition['name'],
                'type' => QrPrintTemplateType::Asset,
                'layout' => $definition['layout'],
            ];
        });
    }

    public function deskType(): static
    {
        return $this->state(function (): array {
            $definition = DefaultQrPrintTemplates::desk();

            return [
                'name' => $definition['name'],
                'type' => QrPrintTemplateType::Desk,
                'layout' => $definition['layout'],
            ];
        });
    }

    public function default(): static
    {
        return $this->state(['is_default' => true]);
    }
}
