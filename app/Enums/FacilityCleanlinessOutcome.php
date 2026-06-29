<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum FacilityCleanlinessOutcome: string
{
    use HasLabels;

    case Clean = 'clean';
    case NeedsCleaning = 'needs_cleaning';

    public static function labels(): array
    {
        return [
            self::Clean->value => 'สะอาด',
            self::NeedsCleaning->value => 'ต้องทำความสะอาด',
        ];
    }

    public function requiresNote(): bool
    {
        return $this === self::NeedsCleaning;
    }

    public function opensFollowup(): bool
    {
        return $this === self::NeedsCleaning;
    }
}
