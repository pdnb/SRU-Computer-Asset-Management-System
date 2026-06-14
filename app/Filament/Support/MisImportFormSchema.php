<?php

namespace App\Filament\Support;

use App\Data\MisAssetSplitConfig;
use App\Data\MisFieldMapping;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Services\MisStockLocationOptions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;

class MisImportFormSchema
{
    /**
     * @return list<Section>
     */
    public static function sections(): array
    {
        $defaults = config('mis_import.split_defaults', []);

        return [
            Section::make('กรองข้อมูลจาก MIS')
                ->description('ต้องระบุตัวกรองอย่างน้อย 1 ตัว')
                ->schema([
                    TextInput::make('assetcode')
                        ->label('รหัสครุภัณฑ์ (ค้นหา)')
                        ->placeholder('เช่น 69-21-410000'),
                    Select::make('slcode')
                        ->label('คลังพัสดุ')
                        ->options(fn (): array => app(MisStockLocationOptions::class)->forSelect())
                        ->searchable()
                        ->preload()
                        ->placeholder('— เลือกคลังพัสดุ —')
                        ->native(false)
                        ->helperText(function (): ?string {
                            $options = app(MisStockLocationOptions::class)->forSelect();

                            return $options === []
                                ? 'ไม่สามารถโหลดรายการคลังพัสดุจาก PROMIS — ตรวจสอบการเชื่อมต่อ Oracle'
                                : null;
                        }),
                    DatePicker::make('received_from')
                        ->label('วันที่รับตั้งแต่')
                        ->displayFormat('d/m/Y'),
                    DatePicker::make('received_to')
                        ->label('วันที่รับถึง')
                        ->displayFormat('d/m/Y'),
                    Select::make('assetstatus')
                        ->label('สถานะครุภัณฑ์ใน MIS (assetstatus)')
                        ->options(config('mis_import.assetstatus_options', []))
                        ->placeholder('— ทั้งหมด —')
                        ->native(false),
                    Select::make('default_status')
                        ->label('สถานะที่กำหนดให้ครุภัณฑ์ใหม่')
                        ->options(AssetStatus::labels())
                        ->default(AssetStatus::InService->value)
                        ->required()
                        ->native(false),
                    Toggle::make('update_existing')
                        ->label('อัปเดตครุภัณฑ์ที่นำเข้าแล้ว')
                        ->default(true)
                        ->helperText('ปิด = ข้าม record ที่มี mis_asset_id แล้ว'),
                ])
                ->columns(2),

            Section::make('การแยกเคส / หน้าจอ')
                ->schema([
                    Select::make('split_mode')
                        ->label('โหมดแยกประเภท')
                        ->options([
                            'rules' => 'ตามกฎ (keyword ใน assetname/spec)',
                            'pair' => 'คู่จากแถวเดียว — 1 แถว MIS → เคส + จอ',
                            'single' => 'ประเภทเดียวทั้ง batch',
                        ])
                        ->default($defaults['mode'] ?? 'pair')
                        ->required()
                        ->native(false)
                        ->live(),
                    Select::make('single_type')
                        ->label('ประเภท')
                        ->options([
                            AssetType::CaseUnit->value => 'เคส',
                            AssetType::Monitor->value => 'หน้าจอ',
                        ])
                        ->native(false)
                        ->required(fn (Get $get): bool => $get('split_mode') === 'single')
                        ->visible(fn (Get $get): bool => $get('split_mode') === 'single'),
                    Placeholder::make('pair_info')
                        ->label('ข้อมูล')
                        ->content(function (): string {
                            $suffix = config('mis_import.split_defaults.pair_asset_code_suffix', ['case' => '-C', 'monitor' => '-M']);

                            return '1 แถว MIS → เคส + จอ — suffix "'
                                .$suffix['case'].'" / "'.$suffix['monitor'].'" เมื่อรหัสชน';
                        })
                        ->visible(fn (Get $get): bool => $get('split_mode') === 'pair'),
                    TagsInput::make('case_keywords')
                        ->label('คำค้น "เคส"')
                        ->default($defaults['case_keywords'] ?? [])
                        ->visible(fn (Get $get): bool => $get('split_mode') === 'rules'),
                    TagsInput::make('monitor_keywords')
                        ->label('คำค้น "หน้าจอ"')
                        ->default($defaults['monitor_keywords'] ?? [])
                        ->visible(fn (Get $get): bool => $get('split_mode') === 'rules'),
                    Select::make('unmatched_policy')
                        ->label('แถวที่ไม่ตรงกฎใดเลย')
                        ->options([
                            'skip' => 'ข้าม',
                            'case' => 'นับเป็นเคส',
                            'monitor' => 'นับเป็นหน้าจอ',
                        ])
                        ->default($defaults['unmatched_policy'] ?? 'skip')
                        ->native(false)
                        ->visible(fn (Get $get): bool => $get('split_mode') === 'rules'),
                ])
                ->columns(2),

            Section::make('Field mapping (จาก config)')
                ->description('อ่านอย่างเดียว — แก้ที่ config/mis_import.php')
                ->collapsed()
                ->schema([
                    Placeholder::make('field_mapping_summary')
                        ->label('การ map ฟิลด์')
                        ->html()
                        ->content(fn (): string => new HtmlString(self::fieldMappingSummary())),
                ]),
        ];
    }

    public static function fieldMappingSummary(): string
    {
        $mapping = MisFieldMapping::fromConfig();
        $lines = [];

        foreach ($mapping->mappableFields() as $field) {
            $rule = $mapping->rule($field);

            if ($rule->usesTemplate()) {
                $lines[] = "{$field} ← template: {$rule->template}";

                continue;
            }

            if ($rule->isDisabled()) {
                $lines[] = "{$field} ← (ว่าง)";

                continue;
            }

            $fallback = $rule->fallback ? " → fallback: {$rule->fallback}" : '';
            $lines[] = "{$field} ← {$rule->column}{$fallback}";
        }

        return implode('<br/>', $lines);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultFormState(): array
    {
        $defaults = config('mis_import.split_defaults', []);

        return [
            'assetcode' => null,
            'slcode' => null,
            'received_from' => null,
            'received_to' => null,
            'assetstatus' => null,
            'default_status' => AssetStatus::InService->value,
            'update_existing' => true,
            'split_mode' => $defaults['mode'] ?? 'pair',
            'single_type' => AssetType::CaseUnit->value,
            'case_keywords' => $defaults['case_keywords'] ?? [],
            'monitor_keywords' => $defaults['monitor_keywords'] ?? [],
            'unmatched_policy' => $defaults['unmatched_policy'] ?? 'skip',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function splitConfigFromForm(array $data): MisAssetSplitConfig
    {
        return MisAssetSplitConfig::fromArray([
            'mode' => $data['split_mode'] ?? 'pair',
            'single_type' => $data['single_type'] ?? null,
            'case_keywords' => $data['case_keywords'] ?? [],
            'monitor_keywords' => $data['monitor_keywords'] ?? [],
            'unmatched_policy' => $data['unmatched_policy'] ?? 'skip',
        ]);
    }
}
