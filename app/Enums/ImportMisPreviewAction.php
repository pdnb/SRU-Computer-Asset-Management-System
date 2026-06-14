<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum ImportMisPreviewAction: string
{
    use HasLabels;

    case Create = 'create';
    case Update = 'update';
    case Skip = 'skip';

    public static function labels(): array
    {
        return [
            self::Create->value => 'สร้างใหม่',
            self::Update->value => 'อัปเดต',
            self::Skip->value => 'ข้าม',
        ];
    }
}
