<?php

namespace App\Support;

use App\Enums\QrPrintTemplateType;

class DefaultQrPrintTemplates
{
    /**
     * @return array{
     *     name: string,
     *     type: QrPrintTemplateType,
     *     is_default: bool,
     *     label_width_mm: float,
     *     label_height_mm: float,
     *     layout: array{elements: list<array<string, mixed>>},
     *     sheet_paper: string,
     *     sheet_orientation: string,
     *     sheet_columns: int,
     *     sheet_rows: int,
     *     sheet_margin_mm: float,
     *     sheet_gap_mm: float,
     * }
     */
    public static function asset(): array
    {
        return [
            'name' => 'ครุภัณฑ์ — มาตรฐาน',
            'type' => QrPrintTemplateType::Asset,
            'is_default' => true,
            'label_width_mm' => 66.0,
            'label_height_mm' => 92.0,
            'sheet_paper' => 'a4',
            'sheet_orientation' => 'landscape',
            'sheet_columns' => 4,
            'sheet_rows' => 0,
            'sheet_margin_mm' => 10.0,
            'sheet_gap_mm' => 5.0,
            'layout' => [
                'elements' => [
                    self::cardBorder('#002ecb'),
                    self::staticText('SRU Computer Asset Management', 3, 3, 60, 4, [
                        'fontSize' => 7,
                        'fontWeight' => 'bold',
                        'color' => '#002ecb',
                        'textAlign' => 'center',
                        'textTransform' => 'uppercase',
                    ]),
                    self::qrElement(8, 9, 50, 50),
                    self::fieldText('asset_code', 3, 62, 60, 5, [
                        'fontSize' => 10,
                        'fontWeight' => 'bold',
                        'color' => '#111827',
                        'textAlign' => 'center',
                    ]),
                    self::fieldText('type', 3, 68, 60, 4, [
                        'fontSize' => 8,
                        'color' => '#6b7280',
                        'textAlign' => 'center',
                    ]),
                    self::fieldText('brand', 3, 73, 60, 4, [
                        'fontSize' => 8,
                        'color' => '#374151',
                        'textAlign' => 'center',
                    ]),
                    self::fieldText('model', 3, 78, 60, 4, [
                        'fontSize' => 8,
                        'color' => '#374151',
                        'textAlign' => 'center',
                    ]),
                    self::fieldText('url', 3, 84, 60, 6, [
                        'fontSize' => 5.5,
                        'color' => '#9ca3af',
                        'textAlign' => 'center',
                    ]),
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     type: QrPrintTemplateType,
     *     is_default: bool,
     *     label_width_mm: float,
     *     label_height_mm: float,
     *     layout: array{elements: list<array<string, mixed>>},
     *     sheet_paper: string,
     *     sheet_orientation: string,
     *     sheet_columns: int,
     *     sheet_rows: int,
     *     sheet_margin_mm: float,
     *     sheet_gap_mm: float,
     * }
     */
    public static function desk(): array
    {
        return [
            'name' => 'โต๊ะ — มาตรฐาน',
            'type' => QrPrintTemplateType::Desk,
            'is_default' => true,
            'label_width_mm' => 66.0,
            'label_height_mm' => 92.0,
            'sheet_paper' => 'a4',
            'sheet_orientation' => 'landscape',
            'sheet_columns' => 4,
            'sheet_rows' => 0,
            'sheet_margin_mm' => 10.0,
            'sheet_gap_mm' => 5.0,
            'layout' => [
                'elements' => [
                    self::cardBorder('#002ecb'),
                    self::staticText('SRU Computer Asset Management', 3, 3, 60, 4, [
                        'fontSize' => 7,
                        'fontWeight' => 'bold',
                        'color' => '#002ecb',
                        'textAlign' => 'center',
                        'textTransform' => 'uppercase',
                    ]),
                    self::qrElement(8, 9, 50, 50),
                    self::fieldText('desk_label', 3, 62, 60, 6, [
                        'fontSize' => 14,
                        'color' => '#111827',
                        'textAlign' => 'center',
                    ]),
                    self::fieldText('desk_asset_code', 3, 69, 60, 4, [
                        'fontSize' => 8,
                        'fontWeight' => 'bold',
                        'color' => '#374151',
                        'textAlign' => 'center',
                    ]),
                    self::fieldText('room_line', 3, 74, 60, 8, [
                        'fontSize' => 8,
                        'color' => '#6b7280',
                        'textAlign' => 'center',
                    ]),
                    self::fieldText('url', 3, 84, 60, 6, [
                        'fontSize' => 5.5,
                        'color' => '#9ca3af',
                        'textAlign' => 'center',
                    ]),
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $style
     * @return array<string, mixed>
     */
    private static function cardBorder(string $color): array
    {
        return [
            'type' => 'rect',
            'x' => 0,
            'y' => 0,
            'width' => 66,
            'height' => 92,
            'style' => [
                'borderWidth' => 1.5,
                'borderColor' => $color,
                'borderRadius' => 2,
                'fill' => 'transparent',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function qrElement(float $x, float $y, float $width, float $height): array
    {
        return [
            'type' => 'qr',
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * @param  array<string, mixed>  $style
     * @return array<string, mixed>
     */
    private static function staticText(
        string $content,
        float $x,
        float $y,
        float $width,
        float $height,
        array $style,
    ): array {
        return [
            'type' => 'text',
            'mode' => 'static',
            'content' => $content,
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
            'style' => $style,
        ];
    }

    /**
     * @param  array<string, mixed>  $style
     * @return array<string, mixed>
     */
    private static function fieldText(
        string $field,
        float $x,
        float $y,
        float $width,
        float $height,
        array $style,
    ): array {
        return [
            'type' => 'text',
            'mode' => 'field',
            'field' => $field,
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
            'style' => $style,
        ];
    }
}
