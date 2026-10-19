<?php

namespace App\Filament\Resources\Assets\Schemas;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Filament\Resources\AgentDevices\AgentDeviceResource;
use App\Filament\Support\EnumOptions;
use App\Models\Asset;
use App\Services\QrCodeGenerator;
use App\Support\MisAssetStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class AssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('ข้อมูลครุภัณฑ์')
                    ->schema([
                        TextInput::make('asset_code')
                            ->label('รหัสครุภัณฑ์')
                            ->required()
                            ->maxLength(100)
                            ->unique(
                                table: Asset::class,
                                column: 'asset_code',
                                ignoreRecord: true,
                                modifyRuleUsing: fn ($rule, Get $get) => $rule->where('type', $get('type'))->whereNull('deleted_at'),
                            ),
                        Select::make('type')
                            ->label('ประเภท')
                            ->options(EnumOptions::for(AssetType::class))
                            ->required()
                            ->native(false),
                        TextInput::make('brand')
                            ->label('ยี่ห้อ')
                            ->maxLength(100),
                        TextInput::make('model')
                            ->label('รุ่น')
                            ->maxLength(100),
                        TextInput::make('serial_number')
                            ->label('หมายเลขเครื่อง')
                            ->maxLength(100),
                        Select::make('status')
                            ->label('สถานะ')
                            ->options(EnumOptions::for(AssetStatus::class))
                            ->default(AssetStatus::InService->value)
                            ->required()
                            ->native(false),
                        Select::make('mis_status')
                            ->label('สถานะ MIS')
                            ->options(MisAssetStatus::options())
                            ->placeholder('— ไม่ระบุ —')
                            ->native(false)
                            ->disabled(fn (): bool => ! auth()->user()?->isAdmin()),
                        DateTimePicker::make('registered_at')
                            ->label('วันที่ลงทะเบียน')
                            ->default(now()),
                        DateTimePicker::make('disposed_at')
                            ->label('วันที่จำหน่าย')
                            ->visible(fn ($get) => $get('status') === AssetStatus::Disposed->value),
                        Textarea::make('notes')
                            ->label('หมายเหตุ')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpan(2),
                Section::make('QR Code')
                    ->schema([
                        Placeholder::make('qr_preview')
                            ->label('QR Code ครุภัณฑ์')
                            ->content(function (?Asset $record): HtmlString {
                                if (! $record?->qr_token) {
                                    return new HtmlString('<span class="text-gray-400">(สร้างอัตโนมัติเมื่อบันทึก)</span>');
                                }

                                $svg = QrCodeGenerator::svg(QrCodeGenerator::assetUrl($record->qr_token), 180);

                                return new HtmlString(
                                    '<div class="inline-block p-2 bg-white border border-gray-200 rounded-lg">'.$svg.'</div>'
                                );
                            })
                            ->columnSpanFull(),
                        Placeholder::make('qr_url')
                            ->label('ลิงก์ (Staff/Admin)')
                            ->content(fn (?Asset $record): string => $record?->qr_token
                                ? url('/a/'.$record->qr_token)
                                : '—')
                            ->visible(fn (?Asset $record): bool => (bool) $record?->qr_token),
                        Placeholder::make('current_desk')
                            ->label('ติดอยู่ที่โต๊ะ')
                            ->content(function (?Asset $record): string {
                                if (! $record) {
                                    return '—';
                                }

                                $desk = $record->currentDesk();

                                if (! $desk) {
                                    return 'ยังไม่ผูกโต๊ะ (คลัง/สำรอง)';
                                }

                                $desk->loadMissing('room.building');

                                return "{$desk->room->building->code} / {$desk->room->code} — {$desk->displayLabel()}";
                            })
                            ->visible(fn (?Asset $record): bool => $record !== null),
                    ])
                    ->visible(fn (?Asset $record): bool => $record !== null),
                Section::make('ข้อมูลจาก Agent')
                    ->schema([
                        Placeholder::make('agent_status')
                            ->label('สถานะเครื่อง')
                            ->content(function (Asset $record): HtmlString {
                                $device = $record->agentDevice;
                                $online = $device->isOnline();
                                $color = $online ? 'text-success-600' : 'text-gray-500';
                                $label = $online ? 'ออนไลน์' : 'ออฟไลน์';
                                $seen = $device->last_seen_at?->diffForHumans() ?? '—';
                                $url = AgentDeviceResource::getUrl('view', ['record' => $device]);

                                return new HtmlString(
                                    '<span class="font-semibold '.$color.'">● '.$label.'</span>'
                                    .' <span class="text-gray-500">(ติดต่อล่าสุด '.e($seen).')</span>'
                                    .' — <a href="'.e($url).'" class="text-primary-600 underline">ดูรายละเอียด</a>'
                                );
                            }),
                        Placeholder::make('agent_hostname')
                            ->label('ชื่อเครื่อง')
                            ->content(fn (Asset $record): string => $record->agentDevice->hostname ?? '—'),
                        Placeholder::make('agent_specs')
                            ->label('สเปก')
                            ->content(function (Asset $record): string {
                                $device = $record->agentDevice;
                                $ram = $device->ram_mb ? number_format($device->ram_mb / 1024, 1).' GB' : null;

                                return collect([$device->cpu, $ram, $device->os_name])->filter()->implode(' · ') ?: '—';
                            }),
                        Placeholder::make('agent_serial_warning')
                            ->label('หมายเลขเครื่องจาก BIOS')
                            ->content(fn (Asset $record): HtmlString => new HtmlString(
                                '<span class="text-warning-600">⚠ '.e($record->agentDevice->bios_serial).' (ไม่ตรงกับหมายเลขเครื่องที่บันทึก)</span>'
                            ))
                            ->visible(fn (Asset $record): bool => $record->agentDevice->hasSerialMismatch()),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->visible(fn (?Asset $record): bool => $record?->agentDevice !== null),
            ]);
    }
}
