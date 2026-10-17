<?php

namespace App\Models;

use Database\Factories\AgentDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** เครื่องคอมพิวเตอร์ที่ติดตั้ง SRU Asset Agent และส่งข้อมูลเข้ามา */
#[Fillable([
    'asset_id',
    'asset_code_reported',
    'token_hash',
    'hostname',
    'bios_serial',
    'manufacturer',
    'model',
    'cpu',
    'ram_mb',
    'os_name',
    'os_version',
    'mac_addresses',
    'ip_addresses',
    'disks',
    'monitors',
    'agent_version',
    'logged_in_user',
    'last_seen_at',
    'last_heartbeat_at',
    'specs_updated_at',
    'software_updated_at',
    'revoked_at',
])]
#[Hidden(['token_hash'])]
class AgentDevice extends Model
{
    /** @use HasFactory<AgentDeviceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'ram_mb' => 'integer',
            'mac_addresses' => 'array',
            'ip_addresses' => 'array',
            'disks' => 'array',
            'monitors' => 'array',
            'last_seen_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'specs_updated_at' => 'datetime',
            'software_updated_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(AgentMetric::class);
    }

    public function latestMetric(): HasOne
    {
        return $this->hasOne(AgentMetric::class)->latestOfMany('recorded_at');
    }

    public function software(): HasMany
    {
        return $this->hasMany(AgentSoftware::class);
    }

    /** คำสั่งที่เครื่องนี้ต้องทำ (รวมคำสั่งปลุกเครื่องอื่นในฐานะตัวกลาง) */
    public function commands(): HasMany
    {
        return $this->hasMany(AgentCommand::class);
    }

    /** คำสั่ง Wake-on-LAN ที่ปลุกเครื่องนี้ผ่านเครื่องตัวกลาง */
    public function targetedCommands(): HasMany
    {
        return $this->hasMany(AgentCommand::class, 'target_device_id');
    }

    /**
     * prefix /24 ของ IPv4 ล่าสุด เช่น "10.1.2" — ใช้หาเครื่องในวงเครือข่ายเดียวกัน
     *
     * @return list<string>
     */
    public function subnetPrefixes(): array
    {
        return collect($this->ip_addresses ?? [])
            ->filter(fn ($ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4))
            ->map(fn (string $ip) => implode('.', array_slice(explode('.', $ip), 0, 3)))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * สร้าง token ใหม่ — คืนค่า plain (ส่งให้ agent ครั้งเดียว) และ hash (เก็บใน DB)
     *
     * @return array{0: string, 1: string}
     */
    public static function generateToken(): array
    {
        $plain = Str::random(64);

        return [$plain, self::hashToken($plain)];
    }

    public static function hashToken(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public static function findByToken(string $plain): ?self
    {
        return self::query()
            ->where('token_hash', self::hashToken($plain))
            ->whereNull('revoked_at')
            ->first();
    }

    public static function offlineThreshold(): Carbon
    {
        return now()->subMinutes((int) config('agent.offline_after_minutes'));
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null
            && $this->revoked_at === null
            && $this->last_seen_at->greaterThanOrEqualTo(self::offlineThreshold());
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /** serial จาก BIOS ไม่ตรงกับ serial ที่บันทึกไว้ในครุภัณฑ์ */
    public function hasSerialMismatch(): bool
    {
        $assetSerial = $this->asset?->serial_number;

        if (blank($assetSerial) || blank($this->bios_serial)) {
            return false;
        }

        return strcasecmp(trim($assetSerial), trim($this->bios_serial)) !== 0;
    }

    public function scopeOnline(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')->where('last_seen_at', '>=', self::offlineThreshold());
    }

    public function scopeOffline(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('last_seen_at')
                ->orWhere('last_seen_at', '<', self::offlineThreshold())
                ->orWhereNotNull('revoked_at');
        });
    }
}
