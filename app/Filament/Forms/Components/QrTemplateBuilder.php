<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;

class QrTemplateBuilder extends Field
{
    protected string $view = 'filament.forms.components.qr-template-builder';

    protected function setUp(): void
    {
        parent::setUp();

        $this->columnSpanFull();
    }

    /**
     * @return array<string, mixed>
     */
    public function getBuilderConfig(): array
    {
        return [
            'scale' => (float) config('qr_print.builder_scale', 3.5),
            'fieldPalettes' => config('qr_print.field_palettes', []),
            'samplePlaceholders' => config('qr_print.sample_placeholders', []),
        ];
    }

    public function getTemplateType(?string $state = null): ?string
    {
        $livewire = $this->getLivewire();

        if (! is_object($livewire) || ! property_exists($livewire, 'data')) {
            return $state;
        }

        /** @var array<string, mixed> $data */
        $data = $livewire->data ?? [];

        $type = $data['type'] ?? null;

        return is_string($type) ? $type : $state;
    }

    public function getLabelWidthMm(): float
    {
        return $this->resolveNumericFormValue('label_width_mm', 66.0);
    }

    public function getLabelHeightMm(): float
    {
        return $this->resolveNumericFormValue('label_height_mm', 92.0);
    }

    private function resolveNumericFormValue(string $key, float $default): float
    {
        $livewire = $this->getLivewire();

        if (! is_object($livewire) || ! property_exists($livewire, 'data')) {
            return $default;
        }

        /** @var array<string, mixed> $data */
        $data = $livewire->data ?? [];
        $value = $data[$key] ?? $default;

        return is_numeric($value) ? (float) $value : $default;
    }
}
