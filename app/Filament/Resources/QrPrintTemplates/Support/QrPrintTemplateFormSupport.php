<?php

namespace App\Filament\Resources\QrPrintTemplates\Support;

use App\Services\QrPrintTemplateLayoutValidator;
use Illuminate\Validation\ValidationException;
use JsonException;

class QrPrintTemplateFormSupport
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareForFill(array $data): array
    {
        $layout = $data['layout'] ?? ['elements' => []];

        $data['layout_json'] = json_encode(
            $layout,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );

        $data['label_preset'] = self::detectPreset(
            (float) ($data['label_width_mm'] ?? 0),
            (float) ($data['label_height_mm'] ?? 0),
        );

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareForSave(array $data): array
    {
        $layoutJson = $data['layout_json'] ?? null;

        if (! is_string($layoutJson) || trim($layoutJson) === '') {
            throw ValidationException::withMessages([
                'layout_json' => ['กรุณาระบุ layout JSON'],
            ]);
        }

        try {
            $layout = json_decode($layoutJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'layout_json' => ['รูปแบบ JSON ไม่ถูกต้อง'],
            ]);
        }

        if (! is_array($layout)) {
            throw ValidationException::withMessages([
                'layout_json' => ['layout ต้องเป็น JSON object'],
            ]);
        }

        app(QrPrintTemplateLayoutValidator::class)->validate($layout);

        $data['layout'] = $layout;
        unset($data['layout_json'], $data['label_preset']);

        return $data;
    }

    private static function detectPreset(float $width, float $height): string
    {
        foreach (config('qr_print.label_presets', []) as $key => $preset) {
            if (
                abs($width - (float) $preset['width']) < 0.01
                && abs($height - (float) $preset['height']) < 0.01
            ) {
                return $key;
            }
        }

        return 'custom';
    }

    /**
     * @return array<string, string>
     */
    public static function labelPresetOptions(): array
    {
        $options = collect(config('qr_print.label_presets', []))
            ->mapWithKeys(fn (array $preset, string $key): array => [$key => $preset['label']])
            ->all();

        $options['custom'] = 'กำหนดเอง';

        return $options;
    }
}
