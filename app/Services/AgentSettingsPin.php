<?php

namespace App\Services;

use App\Models\AgentSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * PIN สำหรับเข้าหน้าตั้งค่าในไอคอน tray ของ agent
 *
 * เก็บเป็น hash รูปแบบ pbkdf2-sha256$<iterations>$<salt base64>$<hash base64>
 * ซึ่ง agent (.NET Rfc2898DeriveBytes.Pbkdf2) ตรวจได้เองแม้ต่อเซิร์ฟเวอร์ไม่ได้ — ไม่ส่ง PIN จริงไปที่เครื่อง
 */
class AgentSettingsPin
{
    public const HASH_KEY = 'settings_pin_hash';

    public const UPDATED_AT_KEY = 'settings_pin_updated_at';

    public const UPDATED_BY_KEY = 'settings_pin_updated_by';

    public const ITERATIONS = 100_000;

    public static function set(string $pin, User $by): void
    {
        if (! $by->isAdmin()) {
            throw new RuntimeException('เฉพาะผู้ดูแลระบบเท่านั้นที่ตั้ง PIN ได้');
        }

        if (! preg_match('/^\d{4,8}$/', $pin)) {
            throw new RuntimeException('PIN ต้องเป็นตัวเลข 4–8 หลัก');
        }

        AgentSetting::put(self::HASH_KEY, self::makeHash($pin));
        AgentSetting::put(self::UPDATED_AT_KEY, now()->toIso8601String());
        AgentSetting::put(self::UPDATED_BY_KEY, (string) $by->id);
    }

    public static function hash(): ?string
    {
        return AgentSetting::get(self::HASH_KEY);
    }

    public static function updatedAt(): ?Carbon
    {
        $value = AgentSetting::get(self::UPDATED_AT_KEY);

        return $value ? Carbon::parse($value) : null;
    }

    public static function updatedBy(): ?User
    {
        $id = AgentSetting::get(self::UPDATED_BY_KEY);

        return $id ? User::find($id) : null;
    }

    public static function makeHash(string $pin, ?string $salt = null, int $iterations = self::ITERATIONS): string
    {
        $salt ??= random_bytes(16);
        $hash = hash_pbkdf2('sha256', $pin, $salt, $iterations, 32, true);

        return sprintf('pbkdf2-sha256$%d$%s$%s', $iterations, base64_encode($salt), base64_encode($hash));
    }

    public static function verify(string $pin, string $stored): bool
    {
        $parts = explode('$', $stored);

        if (count($parts) !== 4 || $parts[0] !== 'pbkdf2-sha256') {
            return false;
        }

        [, $iterations, $salt, $expected] = $parts;
        $actual = hash_pbkdf2('sha256', $pin, base64_decode($salt), (int) $iterations, 32, true);

        return hash_equals(base64_decode($expected), $actual);
    }
}
