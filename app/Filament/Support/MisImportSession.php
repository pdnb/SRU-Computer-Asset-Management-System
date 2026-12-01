<?php

namespace App\Filament\Support;

class MisImportSession
{
    public const SESSION_KEY = 'mis_import.preview_payload';

    /**
     * @param  array<string, mixed>  $formData
     */
    public static function store(array $formData): void
    {
        session([static::SESSION_KEY => $formData]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(): ?array
    {
        $payload = session(static::SESSION_KEY);

        return is_array($payload) ? $payload : null;
    }

    public static function forget(): void
    {
        session()->forget(static::SESSION_KEY);
    }

    public static function has(): bool
    {
        return self::get() !== null;
    }
}
