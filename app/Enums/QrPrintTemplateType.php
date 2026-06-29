<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum QrPrintTemplateType: string
{
    use HasLabels;

    case Asset = 'asset';
    case Desk = 'desk';

    public static function labels(): array
    {
        return [
            self::Asset->value => 'ครุภัณฑ์ (Asset)',
            self::Desk->value => 'โต๊ะ (Desk)',
        ];
    }
}
