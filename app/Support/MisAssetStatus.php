<?php

namespace App\Support;

class MisAssetStatus
{
    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return config('mis_import.assetstatus_options', []);
    }

    public static function label(?string $code): ?string
    {
        if ($code === null || $code === '') {
            return null;
        }

        return self::options()[$code] ?? "{$code} (ไม่ทราบ)";
    }

    public static function normalize(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
