<?php

namespace App\Filament\Resources\AgentDevices\Schemas;

use App\Filament\Resources\Assets\AssetResource;
use App\Models\AgentDevice;
use App\Services\UsageReportService;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

class AgentDeviceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('สถานะ')
                    ->schema([
                        TextEntry::make('online_status')
                            ->label('การเชื่อมต่อ')
                            ->badge()
                            ->state(fn (AgentDevice $record): string => match (true) {
                                $record->isRevoked() => 'เพิกถอนแล้ว',
                                $record->isOnline() => 'ออนไลน์',
                                default => 'ออฟไลน์',
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'ออนไลน์' => 'success',
                                'เพิกถอนแล้ว' => 'danger',
                                default => 'gray',
                            }),
                        TextEntry::make('last_seen_at')
                            ->label('ติดต่อล่าสุด')
                            ->since()
                            ->dateTimeTooltip('d/m/Y H:i:s')
                            ->placeholder('—'),
                        TextEntry::make('asset.asset_code')
                            ->label('ครุภัณฑ์ที่ผูก')
                            ->placeholder(fn (AgentDevice $record): string => "ยังไม่ผูก (กรอกไว้: {$record->asset_code_reported})")
                            ->url(fn (AgentDevice $record): ?string => $record->asset_id
                                ? AssetResource::getUrl('edit', ['record' => $record->asset_id])
                                : null),
                        TextEntry::make('serial_warning')
                            ->label('ตรวจสอบหมายเลขเครื่อง')
                            ->state(fn (AgentDevice $record): string => "BIOS: {$record->bios_serial} ≠ ครุภัณฑ์: {$record->asset?->serial_number}")
                            ->color('warning')
                            ->icon('heroicon-o-exclamation-triangle')
                            ->visible(fn (AgentDevice $record): bool => $record->hasSerialMismatch()),
                        TextEntry::make('logged_in_user')
                            ->label('ผู้ใช้ที่ล็อกอิน')
                            ->placeholder('—'),
                        TextEntry::make('latestMetric.uptime_seconds')
                            ->label('เปิดเครื่องมาแล้ว')
                            ->formatStateUsing(fn (?int $state): string => $state === null
                                ? '—'
                                : sprintf('%d วัน %d ชม. %d นาที', intdiv($state, 86400), intdiv($state % 86400, 3600), intdiv($state % 3600, 60)))
                            ->placeholder('—'),
                        TextEntry::make('agent_version')
                            ->label('เวอร์ชัน agent')
                            ->placeholder('—'),
                    ])
                    ->columnSpan(1),
                Section::make('การใช้งาน 30 วันล่าสุด')
                    ->schema([
                        TextEntry::make('usage_in_use_hours')
                            ->label('ชั่วโมงใช้งาน')
                            ->state(fn (AgentDevice $record): string => number_format(self::usage($record)['in_use_hours'], 1).' ชม.'),
                        TextEntry::make('usage_powered_hours')
                            ->label('ชั่วโมงเปิดเครื่อง')
                            ->state(fn (AgentDevice $record): string => number_format(self::usage($record)['powered_hours'], 1).' ชม.'),
                        TextEntry::make('usage_top_apps')
                            ->label('โปรแกรมที่ใช้มากที่สุด')
                            ->state(fn (AgentDevice $record): array => self::usage($record)['top_apps']
                                ->map(fn (array $app) => "{$app['app_name']} ({$app['hours']} ชม.)")
                                ->all())
                            ->listWithLineBreaks()
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpan(1),
                Section::make('สเปกเครื่อง')
                    ->schema([
                        TextEntry::make('hostname')->label('ชื่อเครื่อง'),
                        TextEntry::make('bios_serial')->label('Serial (BIOS)')->placeholder('—')->copyable(),
                        TextEntry::make('manufacturer')->label('ผู้ผลิต')->placeholder('—'),
                        TextEntry::make('model')->label('รุ่น')->placeholder('—'),
                        TextEntry::make('cpu')->label('CPU')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('ram_mb')
                            ->label('RAM')
                            ->formatStateUsing(fn (?int $state): string => $state ? number_format($state / 1024, 1).' GB' : '—')
                            ->placeholder('—'),
                        TextEntry::make('os_name')
                            ->label('ระบบปฏิบัติการ')
                            ->formatStateUsing(fn (AgentDevice $record): string => trim("{$record->os_name} ({$record->os_version})"))
                            ->placeholder('—'),
                        TextEntry::make('ip_addresses')->label('IP')->badge()->placeholder('—'),
                        TextEntry::make('mac_addresses')->label('MAC')->badge()->color('gray')->placeholder('—'),
                        RepeatableEntry::make('disks')
                            ->label('ดิสก์')
                            ->schema([
                                TextEntry::make('name')->label('ไดรฟ์'),
                                TextEntry::make('size_gb')->label('ขนาด')->suffix(' GB')->numeric(1),
                                TextEntry::make('free_gb')->label('ว่าง')->suffix(' GB')->numeric(1),
                                TextEntry::make('media_type')->label('ชนิด')->placeholder('—'),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                        RepeatableEntry::make('monitors')
                            ->label('จอภาพที่ต่ออยู่')
                            ->schema([
                                TextEntry::make('manufacturer')->label('ผู้ผลิต')->placeholder('—'),
                                TextEntry::make('model')->label('รุ่น')->placeholder('—'),
                                TextEntry::make('serial')->label('Serial')->placeholder('—'),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                        TextEntry::make('specs_updated_at')
                            ->label('อัปเดตสเปกล่าสุด')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('—'),
                    ])
                    ->columns(2)
                    ->columnSpan(2),
            ]);
    }

    /**
     * @return array{powered_hours: float, in_use_hours: float, top_apps: Collection<int, array{app_name: string, hours: float}>}
     */
    private static function usage(AgentDevice $device): array
    {
        return once(fn () => UsageReportService::forDevice($device));
    }
}
