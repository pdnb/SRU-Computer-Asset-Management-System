<?php

namespace App\Filament\Resources\Desks\Schemas;

use App\Enums\AssetType;
use App\Models\Asset;
use App\Models\Desk;
use App\Services\QrCodeGenerator;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class DeskForm
{
    public static function configure(Schema $schema, bool $forRoomRelation = false): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('deskTabs')
                    ->persistTabInQueryString('deskTab')
                    ->contained()
                    ->tabs([
                        Tab::make('ตำแหน่ง')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->schema(self::locationFields($forRoomRelation))
                            ->columns(2),

                        Tab::make('ครุภัณฑ์')
                            ->icon(Heroicon::OutlinedComputerDesktop)
                            ->schema(self::assetFields())
                            ->columns(2),

                        Tab::make('QR Code')
                            ->icon(Heroicon::OutlinedQrCode)
                            ->schema(self::qrFields())
                            ->columns(2)
                            ->visible(fn (string $operation): bool => $operation === 'edit'),
                    ]),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    private static function locationFields(bool $forRoomRelation): array
    {
        $roomField = $forRoomRelation
            ? Hidden::make('room_id')
                ->default(fn (RelationManager $livewire): int => $livewire->getOwnerRecord()->getKey())
            : Select::make('room_id')
                ->label('ห้องเรียน')
                ->relationship(
                    name: 'room',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn (Builder $query) => $query->with('building'),
                )
                ->getOptionLabelFromRecordUsing(
                    fn ($record) => "{$record->building->code} / {$record->code} — {$record->name}",
                )
                ->searchable(['code', 'name'])
                ->preload()
                ->required()
                ->live();

        return [
            $roomField,
            TextInput::make('desk_number')
                ->label('หมายเลขโต๊ะ')
                ->helperText('0 = ผู้สอน, 1–N = ผู้เรียน')
                ->required()
                ->numeric()
                ->integer()
                ->minValue(0)
                ->unique(
                    table: Desk::class,
                    column: 'desk_number',
                    ignoreRecord: true,
                    modifyRuleUsing: fn ($rule, Get $get) => $rule->where('room_id', $get('room_id')),
                ),
            TextInput::make('label')
                ->label('ป้ายกำกับ')
                ->placeholder('เช่น แถวหน้า, โต๊ะผู้สอน')
                ->maxLength(100)
                ->columnSpanFull(),
            TextInput::make('asset_code')
                ->label('รหัสครุภัณฑ์')
                ->maxLength(100)
                ->nullable()
                ->unique(
                    table: Desk::class,
                    column: 'asset_code',
                    ignoreRecord: true,
                )
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label('เปิดใช้งาน')
                ->default(true),
        ];
    }

    /**
     * @return array<int, Component>
     */
    private static function assetFields(): array
    {
        return [
            Placeholder::make('asset_hint')
                ->label('')
                ->content('โต๊ะหนึ่งมีได้เพียง 1 เคส และ 1 หน้าจอ')
                ->columnSpanFull(),

            Select::make('case_asset_id')
                ->label('เคส (Case)')
                ->searchable()
                ->preload()
                ->nullable()
                ->relationship(
                    name: 'caseAsset',
                    titleAttribute: 'asset_code',
                    modifyQueryUsing: fn (Builder $query, ?Desk $record) => $query
                        ->where('type', AssetType::CaseUnit->value)
                        ->availableForAssignment($record?->case_asset_id),
                )
                ->getOptionLabelFromRecordUsing(
                    fn (Asset $record): string => "{$record->asset_code} — {$record->status->label()}",
                )
                ->helperText('เลือกเฉพาะครุภัณฑ์ประเภทเคสที่ยังไม่ติดโต๊ะอื่น'),

            Select::make('monitor_asset_id')
                ->label('หน้าจอ (Monitor)')
                ->searchable()
                ->preload()
                ->nullable()
                ->relationship(
                    name: 'monitorAsset',
                    titleAttribute: 'asset_code',
                    modifyQueryUsing: fn (Builder $query, ?Desk $record) => $query
                        ->where('type', AssetType::Monitor->value)
                        ->availableForAssignment($record?->monitor_asset_id),
                )
                ->getOptionLabelFromRecordUsing(
                    fn (Asset $record): string => "{$record->asset_code} — {$record->status->label()}",
                )
                ->helperText('เลือกเฉพาะครุภัณฑ์ประเภทหน้าจอที่ยังไม่ติดโต๊ะอื่น'),
        ];
    }

    /**
     * @return array<int, Component>
     */
    private static function qrFields(): array
    {
        return [
            Placeholder::make('qr_preview')
                ->label('QR Code โต๊ะ')
                ->content(function (?Desk $record): HtmlString {
                    if (! $record?->qr_token) {
                        return new HtmlString('<span class="text-gray-400">—</span>');
                    }

                    $svg = QrCodeGenerator::svg(QrCodeGenerator::deskUrl($record->qr_token), 180);

                    return new HtmlString(
                        '<div class="inline-block p-2 bg-white border border-gray-200 rounded-lg">'.$svg.'</div>'
                    );
                })
                ->columnSpanFull(),

            Placeholder::make('qr_public_url')
                ->label('ลิงก์สาธารณะ (Desk QR)')
                ->content(fn (?Desk $record): string => $record?->qr_token
                    ? url('/d/'.$record->qr_token)
                    : '—')
                ->copyable(fn (?Desk $record): ?string => $record?->qr_token
                    ? url('/d/'.$record->qr_token)
                    : null),

            Placeholder::make('desk_status_summary')
                ->label('สถานะรวมโต๊ะ')
                ->content(function (?Desk $record): string {
                    if (! $record) {
                        return '—';
                    }

                    $record->loadMissing(['caseAsset', 'monitorAsset']);

                    return match ($record->aggregateTrafficLightColor()) {
                        'green' => 'พร้อมใช้งาน',
                        'yellow' => 'มีปัญหา / รอซ่อม',
                        'red' => 'วิกฤต',
                        default => 'ว่างหรือยังไม่ครบอุปกรณ์',
                    };
                }),
        ];
    }
}
