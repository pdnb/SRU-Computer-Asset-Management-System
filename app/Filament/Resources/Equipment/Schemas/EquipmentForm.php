<?php

namespace App\Filament\Resources\Equipment\Schemas;

use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Filament\Support\EnumOptions;
use App\Models\Equipment;
use App\Models\EquipmentImage;
use App\Services\QrCodeGenerator;
use App\Services\SyncEquipmentImages;
use App\Support\EquipmentPlaceOptions;
use App\Support\MisAssetStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class EquipmentForm
{
    public static function configure(Schema $schema, bool $forRoomRelation = false, bool $forLocationRelation = false): Schema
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
                            ->unique(table: Equipment::class, column: 'asset_code', ignoreRecord: true),
                        Select::make('category')
                            ->label('หมวดหมู่')
                            ->options(EnumOptions::for(EquipmentCategory::class))
                            ->default(EquipmentCategory::Other->value)
                            ->required()
                            ->native(false),
                        TextInput::make('name')
                            ->label('ชื่อครุภัณฑ์')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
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
                Section::make('ตำแหน่ง')
                    ->schema([
                        match (true) {
                            $forRoomRelation => Hidden::make('room_id'),
                            $forLocationRelation => Hidden::make('location_id'),
                            default => Select::make('place')
                                ->label('ตำแหน่ง')
                                ->options(fn (): array => EquipmentPlaceOptions::options())
                                ->default(EquipmentPlaceOptions::STORAGE)
                                ->required()
                                ->searchable()
                                ->native(false),
                        },
                        TextInput::make('location_note')
                            ->label('ตำแหน่งย่อย')
                            ->placeholder('เช่น ตู้ Rack ด้านหลังห้อง, เพดานหน้าห้อง')
                            ->maxLength(255),
                    ])
                    ->columnSpan(1),
                Section::make('ข้อมูลเครือข่าย')
                    ->description('ระบุเมื่อเป็นอุปกรณ์เครือข่ายหรือเครื่องพิมพ์ (ไม่บังคับ)')
                    ->schema([
                        TextInput::make('ip_address')
                            ->label('IP Address')
                            ->ip()
                            ->maxLength(45),
                        TextInput::make('mac_address')
                            ->label('MAC Address')
                            ->placeholder('AA:BB:CC:DD:EE:FF')
                            ->mask('**:**:**:**:**:**')
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? strtoupper($state) : null)
                            ->regex('/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/')
                            ->validationMessages([
                                'regex' => 'รูปแบบ MAC Address ไม่ถูกต้อง (เช่น AA:BB:CC:DD:EE:FF)',
                            ])
                            ->maxLength(17),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('รูปภาพ')
                    ->description('อัปโหลดได้หลายรูป (JPG, PNG, WebP ไม่เกิน 5 MB ต่อรูป) ลากเพื่อเรียงลำดับได้')
                    ->schema([
                        FileUpload::make('images')
                            ->label('รูปภาพครุภัณฑ์')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->maxSize(5120)
                            ->disk(EquipmentImage::DISK)
                            ->directory(EquipmentImage::DIRECTORY)
                            ->storeFiles(false)
                            ->dehydrated(false)
                            ->afterStateHydrated(function (FileUpload $component, ?Equipment $record): void {
                                $component->state($record?->images->pluck('path')->all() ?? []);
                            })
                            ->saveRelationshipsUsing(function (Equipment $record, mixed $state): void {
                                SyncEquipmentImages::sync($record, $state);
                            })
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Section::make('QR Code')
                    ->schema([
                        Placeholder::make('qr_preview')
                            ->label('QR Code ครุภัณฑ์')
                            ->content(function (?Equipment $record): HtmlString {
                                if (! $record?->qr_token) {
                                    return new HtmlString('<span class="text-gray-400">(สร้างอัตโนมัติเมื่อบันทึก)</span>');
                                }

                                $svg = QrCodeGenerator::svg(QrCodeGenerator::equipmentUrl($record->qr_token), 180);

                                return new HtmlString(
                                    '<div class="inline-block p-2 bg-white border border-gray-200 rounded-lg">'.$svg.'</div>'
                                );
                            }),
                        Placeholder::make('qr_url')
                            ->label('ลิงก์ (Staff/Admin)')
                            ->content(fn (?Equipment $record): string => $record?->qr_token
                                ? QrCodeGenerator::equipmentUrl($record->qr_token)
                                : '—'),
                    ])
                    ->columnSpanFull()
                    ->visible(fn (?Equipment $record): bool => $record !== null),
            ]);
    }
}
