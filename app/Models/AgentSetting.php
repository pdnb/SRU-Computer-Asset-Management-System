<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** ค่าตั้งของระบบ agent แบบ key/value (เช่น hash ของ PIN หน้าตั้งค่าในไอคอน tray) */
#[Fillable(['key', 'value'])]
class AgentSetting extends Model
{
    public static function get(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
