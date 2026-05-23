<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Data\MisAssetSplitConfig;
use App\Data\MisImportFilters;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Filament\Resources\Assets\AssetResource;
use App\Services\ImportMisAssets;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            // $this->importFromPromisAction(),
        ];
    }

    private function importFromPromisAction(): Action
    {
        $defaults = config('mis_import.split_defaults', []);

        return Action::make('importFromPromis')
            ->label('นำเข้าจาก MIS')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('info')
            ->modalHeading('นำเข้าครุภัณฑ์จากระบบ MIS')
            ->modalWidth('4xl')
            ->schema(fn (): array => [
                // ── ส่วน 1: กรองข้อมูล ────────────────────────────────────────────
                Section::make('กรองข้อมูลจาก MIS')
                    ->collapsible()
                    ->schema([
                        TextInput::make('assetcode')
                            ->label('รหัสครุภัณฑ์ (ค้นหา)')
                            ->placeholder('เช่น 69-21-410000')
                            ->live(debounce: 600)
                            ->required(),
                        // TextInput::make('departmentid')
                        //     ->label('รหัสหน่วยงาน')
                        //     ->live(debounce: 600),
                        // TagsInput::make('materialgroupids')
                        //     ->label('กลุ่มวัสดุ (materialgroupid)')
                        //     ->placeholder('พิมพ์แล้ว Enter')
                        //     ->reorderable(false)
                        //     ->live(debounce: 600),
                        // DatePicker::make('received_from')
                        //     ->label('วันรับตั้งแต่')
                        //     ->displayFormat('d/m/Y')
                        //     ->live(debounce: 600),
                        // DatePicker::make('received_to')
                        //     ->label('วันรับถึง')
                        //     ->displayFormat('d/m/Y')
                        //     ->live(debounce: 600),
                        // Select::make('assetstatus')
                        //     ->label('สถานะครุภัณฑ์ใน MIS')
                        //     ->options([
                        //         'A' => 'A — ใช้งาน',
                        //         'D' => 'D — จำหน่าย',
                        //         'R' => 'R — ซ่อม',
                        //         'S' => 'S — สำรอง',
                        //     ])
                        //     ->placeholder('— ทั้งหมด —')
                        //     ->native(false)
                        //     ->live(),
                        Select::make('default_status')
                            ->label('สถานะที่กำหนดให้ครุภัณฑ์ที่นำเข้า')
                            ->options([
                                AssetStatus::InService->value => AssetStatus::InService->label(),
                                AssetStatus::Spare->value => AssetStatus::Spare->label(),
                                AssetStatus::Damaged->value => AssetStatus::Damaged->label(),
                                AssetStatus::Repairing->value => AssetStatus::Repairing->label(),
                                AssetStatus::Disposed->value => AssetStatus::Disposed->label(),
                            ])
                            ->default(AssetStatus::InService->value)
                            ->required()
                            ->native(false),
                        Toggle::make('update_existing')
                            ->label('อัปเดตครุภัณฑ์ที่นำเข้าแล้ว')
                            ->default(true)
                            ->live(),
                    ])
                    ->columns(2),

                // ── ส่วน 2: วิธีแยกเคส / หน้าจอ ─────────────────────────────────
                Section::make('การแยกเคส / หน้าจอ')
                    ->schema([
                        Select::make('split_mode')
                            ->label('โหมดแยกประเภท')
                            ->options([
                                'rules' => 'ตามกฎ (materialgroupid + keyword)',
                                'pair' => 'คู่จากแถวเดียว — 1 แถว MIS → เคส + จอ',
                                'single' => 'ประเภทเดียวทั้ง batch',
                            ])
                            ->default($defaults['mode'] ?? 'rules')
                            ->required()
                            ->native(false)
                            ->live(),

                        // ── โหมด single ──
                        Select::make('single_type')
                            ->label('ประเภท')
                            ->options([
                                AssetType::CaseUnit->value => 'เคส',
                                AssetType::Monitor->value => 'หน้าจอ',
                            ])
                            ->native(false)
                            ->required(fn (Get $get): bool => $get('split_mode') === 'single')
                            ->visible(fn (Get $get): bool => $get('split_mode') === 'single'),

                        // ── โหมด pair ──
                        Placeholder::make('pair_info')
                            ->label('ข้อมูล')
                            ->content(function (): string {
                                $suffix = config('mis_import.split_defaults.pair_asset_code_suffix', ['case' => '-C', 'monitor' => '-M']);

                                return '1 แถว MIS จะสร้าง 2 ครุภัณฑ์ (เคส + จอ) — รหัสจะต่อ suffix '
                                    .'"'.$suffix['case'].'" (เคส) และ "'.$suffix['monitor'].'" (จอ) '
                                    .'เมื่อรหัสชนกับ record ที่มีอยู่แล้ว';
                            })
                            ->visible(fn (Get $get): bool => $get('split_mode') === 'pair'),

                        // ── โหมด rules ──
                        TagsInput::make('case_materialgroupids')
                            ->label('กลุ่มวัสดุ "เคส"')
                            ->placeholder('materialgroupid — พิมพ์แล้ว Enter')
                            ->reorderable(false)
                            ->default($defaults['case_materialgroupids'] ?? [])
                            ->live(debounce: 600)
                            ->visible(fn (Get $get): bool => $get('split_mode') === 'rules'),

                        TagsInput::make('monitor_materialgroupids')
                            ->label('กลุ่มวัสดุ "หน้าจอ"')
                            ->placeholder('materialgroupid — พิมพ์แล้ว Enter')
                            ->reorderable(false)
                            ->default($defaults['monitor_materialgroupids'] ?? [])
                            ->live(debounce: 600)
                            ->visible(fn (Get $get): bool => $get('split_mode') === 'rules'),

                        TagsInput::make('case_keywords')
                            ->label('คำค้น "เคส" (ใน assetname/spec)')
                            ->placeholder('keyword — พิมพ์แล้ว Enter')
                            ->default($defaults['case_keywords'] ?? [])
                            ->live(debounce: 600)
                            ->visible(fn (Get $get): bool => $get('split_mode') === 'rules'),

                        TagsInput::make('monitor_keywords')
                            ->label('คำค้น "หน้าจอ" (ใน assetname/spec)')
                            ->placeholder('keyword — พิมพ์แล้ว Enter')
                            ->default($defaults['monitor_keywords'] ?? [])
                            ->live(debounce: 600)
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

                // ── ส่วน 3: Preview ───────────────────────────────────────────────
                Section::make('ผลลัพธ์ที่คาดการณ์')
                    ->schema([
                        Placeholder::make('preview_result')
                            ->label('ตัวอย่างข้อมูลก่อน Import')
                            ->content(function (Get $get): HtmlString {
                                try {
                                    $service = new ImportMisAssets;
                                    $filters = MisImportFilters::fromArray($get());
                                    $split = MisAssetSplitConfig::fromArray([
                                        'mode' => $get('split_mode') ?? 'rules',
                                        'single_type' => $get('single_type'),
                                        'case_materialgroupids' => $get('case_materialgroupids') ?? [],
                                        'monitor_materialgroupids' => $get('monitor_materialgroupids') ?? [],
                                        'case_keywords' => $get('case_keywords') ?? [],
                                        'monitor_keywords' => $get('monitor_keywords') ?? [],
                                        'unmatched_policy' => $get('unmatched_policy') ?? 'skip',
                                    ]);

                                    $preview = $service->preview($filters, $split);

                                    return new HtmlString($preview->toHtml());
                                } catch (\Exception $e) {
                                    return new HtmlString(
                                        '<p class="text-sm text-red-600">ไม่สามารถคำนวณ preview ได้: '.e($e->getMessage()).'</p>'
                                    );
                                }
                            }),
                    ]),
            ])
            ->before(function (array $data, Action $action): void {
                $filters = MisImportFilters::fromArray($data);

                if (! $filters->hasAnyFilter()) {
                    Notification::make()
                        ->title('กรุณาระบุตัวกรองก่อน')
                        ->body('ต้องระบุตัวกรองอย่างน้อย 1 ตัว เพื่อป้องกันการดึงข้อมูลทั้งหมดจาก MIS')
                        ->warning()
                        ->send();

                    $action->halt();
                }
            })
            ->action(function (array $data): void {
                $filters = MisImportFilters::fromArray($data);
                $split = MisAssetSplitConfig::fromArray([
                    'mode' => $data['split_mode'] ?? 'rules',
                    'single_type' => $data['single_type'] ?? null,
                    'case_materialgroupids' => $data['case_materialgroupids'] ?? [],
                    'monitor_materialgroupids' => $data['monitor_materialgroupids'] ?? [],
                    'case_keywords' => $data['case_keywords'] ?? [],
                    'monitor_keywords' => $data['monitor_keywords'] ?? [],
                    'unmatched_policy' => $data['unmatched_policy'] ?? 'skip',
                ]);

                try {
                    $result = (new ImportMisAssets)->import($filters, $split);

                    Notification::make()
                        ->title('นำเข้าสำเร็จ')
                        ->body($result->successMessage())
                        ->success()
                        ->send();

                    if (! empty($result->errors)) {
                        Notification::make()
                            ->title('พบข้อผิดพลาดบางแถว')
                            ->body(implode("\n", array_slice($result->errors, 0, 5)))
                            ->warning()
                            ->send();
                    }
                } catch (\Exception $e) {
                    Notification::make()
                        ->title('เกิดข้อผิดพลาด')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }
}
