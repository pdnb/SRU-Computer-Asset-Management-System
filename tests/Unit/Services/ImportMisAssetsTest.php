<?php

namespace Tests\Unit\Services;

use App\Data\MisAssetSplitConfig;
use App\Data\MisFieldMapping;
use App\Data\MisFieldMapRule;
use App\Data\MisImportFilters;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\ImportMisPreviewAction;
use App\Models\Asset;
use App\Models\MisAsset;
use App\Services\ImportMisAssets;
use App\Services\ImportMisAssetsPreview;
use App\Services\MisFieldMapper;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class ImportMisAssetsTest extends TestCase
{
    use RefreshDatabase;

    private function service(?MisFieldMapper $mapper = null): ImportMisAssets
    {
        return new ImportMisAssets($mapper);
    }

    private function invoke(object $object, string $method, mixed ...$args): mixed
    {
        $reflection = new ReflectionMethod($object, $method);
        $reflection->setAccessible(true);

        return $reflection->invoke($object, ...$args);
    }

    private function promisRow(array $overrides = []): MisAsset
    {
        $row = new MisAsset;
        $row->forceFill(array_merge([
            'assetid' => 1001,
            'assetcode' => '69-21-410000-0001',
            'assetcodeold1' => null,
            'assetname' => 'คอมพิวเตอร์ตั้งโต๊ะ',
            'spec' => 'HP Desktop OMNI',
            'receivedate' => '2024-05-10 00:00:00',
            'assetstatus' => 10,
            'remark' => 'ห้อง lab',
            'location_t' => 'อาคาร 8',
        ], $overrides));

        return $row;
    }

    private function defaultFilters(): MisImportFilters
    {
        return new MisImportFilters(
            assetcode: '69-21',
            default_status: AssetStatus::InService,
        );
    }

    private function pairSplit(): MisAssetSplitConfig
    {
        return MisAssetSplitConfig::fromArray(['mode' => 'pair']);
    }

    public function test_map_fields_uses_configured_field_mapping(): void
    {
        $service = $this->service();
        $fields = $this->invoke(
            $service,
            'mapFields',
            $this->promisRow(),
            AssetType::CaseUnit,
            '69-21-410000-0001',
            $this->defaultFilters(),
        );

        $this->assertSame('69-21-410000-0001', $fields['asset_code']);
        $this->assertSame('HP Desktop OMNI', $fields['brand']);
        $this->assertNull($fields['model']);
        $this->assertNull($fields['serial_number']);
        $this->assertSame('ชื่อ: คอมพิวเตอร์ตั้งโต๊ะ | หมายเหตุ: ห้อง lab', $fields['notes']);
        $this->assertInstanceOf(Carbon::class, $fields['registered_at']);
        $this->assertSame(AssetStatus::InService, $fields['status']);
        $this->assertSame('10', $fields['mis_status']);
    }

    public function test_map_fields_respects_custom_mapper_config(): void
    {
        $mapper = new MisFieldMapper(new MisFieldMapping([
            'brand' => new MisFieldMapRule(column: 'assetname'),
            'model' => new MisFieldMapRule(column: 'spec'),
            'serial_number' => new MisFieldMapRule(column: null),
            'notes' => new MisFieldMapRule(template: 'หมายเหตุ: {remark}'),
            'registered_at' => new MisFieldMapRule(column: 'receivedate'),
        ]));

        $service = $this->service($mapper);
        $fields = $this->invoke(
            $service,
            'mapFields',
            $this->promisRow(),
            AssetType::CaseUnit,
            'CODE',
            $this->defaultFilters(),
        );

        $this->assertSame('คอมพิวเตอร์ตั้งโต๊ะ', $fields['brand']);
        $this->assertSame('HP Desktop OMNI', $fields['model']);
        $this->assertSame('หมายเหตุ: ห้อง lab', $fields['notes']);
    }

    public function test_resolve_asset_code_uses_fallback_from_field_mapping(): void
    {
        $service = $this->service();

        $code = $this->invoke(
            $service,
            'resolveAssetCode',
            $this->promisRow([
                'assetcode' => '',
                'assetcodeold1' => 'OLD-CODE-99',
            ]),
            AssetType::CaseUnit,
            MisAssetSplitConfig::fromArray(['mode' => 'single', 'single_type' => AssetType::CaseUnit->value]),
        );

        $this->assertSame('OLD-CODE-99', $code);
    }

    public function test_resolve_asset_code_applies_pair_suffix_on_conflict(): void
    {
        Asset::factory()->caseUnit()->create([
            'asset_code' => 'PAIR-CODE-001',
            'mis_asset_id' => null,
        ]);

        $service = $this->service();

        $caseCode = $this->invoke(
            $service,
            'resolveAssetCode',
            $this->promisRow(['assetcode' => 'PAIR-CODE-001']),
            AssetType::CaseUnit,
            $this->pairSplit(),
        );

        $monitorCode = $this->invoke(
            $service,
            'resolveAssetCode',
            $this->promisRow(['assetcode' => 'PAIR-CODE-001']),
            AssetType::Monitor,
            $this->pairSplit(),
        );

        $this->assertSame('PAIR-CODE-001-C', $caseCode);
        $this->assertSame('PAIR-CODE-001', $monitorCode);
    }

    public function test_build_preview_entries_for_pair_mode_creates_two_rows(): void
    {
        $service = $this->service();

        $entries = $this->invoke(
            $service,
            'buildPreviewEntries',
            $this->promisRow(),
            $this->pairSplit(),
            $this->defaultFilters(),
            [],
        );

        $this->assertCount(2, $entries);
        $this->assertSame(ImportMisPreviewAction::Create, $entries[0]->action);
        $this->assertSame(ImportMisPreviewAction::Create, $entries[1]->action);
        $this->assertSame(AssetType::CaseUnit, $entries[0]->type);
        $this->assertSame(AssetType::Monitor, $entries[1]->type);
        $this->assertSame('HP Desktop OMNI', $entries[0]->brand);
        $this->assertNull($entries[0]->model);
        $this->assertSame('10', $entries[0]->mis_status);
        $this->assertSame('69-21-410000-0001', $entries[0]->mapped_asset_code);
    }

    public function test_build_preview_entries_marks_existing_asset_as_update(): void
    {
        Asset::factory()->caseUnit()->create([
            'mis_asset_id' => 1001,
            'asset_code' => 'EXISTING-CODE',
        ]);

        $service = $this->service();
        $existingByKey = $this->invoke($service, 'indexExistingAssets', collect([$this->promisRow()]));

        $entries = $this->invoke(
            $service,
            'buildPreviewEntries',
            $this->promisRow(),
            MisAssetSplitConfig::fromArray(['mode' => 'single', 'single_type' => AssetType::CaseUnit->value]),
            $this->defaultFilters(),
            $existingByKey,
        );

        $this->assertCount(1, $entries);
        $this->assertSame(ImportMisPreviewAction::Update, $entries[0]->action);
    }

    public function test_build_preview_entries_skips_existing_when_update_disabled(): void
    {
        Asset::factory()->caseUnit()->create(['mis_asset_id' => 1001]);

        $service = $this->service();
        $existingByKey = $this->invoke($service, 'indexExistingAssets', collect([$this->promisRow()]));

        $entries = $this->invoke(
            $service,
            'buildPreviewEntries',
            $this->promisRow(),
            MisAssetSplitConfig::fromArray(['mode' => 'single', 'single_type' => AssetType::CaseUnit->value]),
            new MisImportFilters(assetcode: '69-21', update_existing: false),
            $existingByKey,
        );

        $this->assertCount(1, $entries);
        $this->assertSame(ImportMisPreviewAction::Skip, $entries[0]->action);
        $this->assertSame('มีอยู่แล้ว — ไม่อัปเดต', $entries[0]->reason);
    }

    public function test_build_preview_entries_skips_when_no_targets(): void
    {
        $service = $this->service();

        $entries = $this->invoke(
            $service,
            'buildPreviewEntries',
            $this->promisRow(['assetcode' => '', 'assetcodeold1' => null]),
            $this->pairSplit(),
            $this->defaultFilters(),
            [],
        );

        $this->assertCount(1, $entries);
        $this->assertSame(ImportMisPreviewAction::Skip, $entries[0]->action);
        $this->assertSame('assetcode ว่าง', $entries[0]->reason);
        $this->assertNull($entries[0]->type);
    }

    public function test_preview_summary_aggregates_create_update_and_skip_counts(): void
    {
        $service = $this->service();

        $entries = $this->invoke(
            $service,
            'buildPreviewEntries',
            $this->promisRow(),
            $this->pairSplit(),
            $this->defaultFilters(),
            [],
        );

        $preview = ImportMisAssetsPreview::fromRows($entries, sourceRowsCount: 1);

        $this->assertSame(1, $preview->source_rows_count);
        $this->assertSame(2, $preview->create_count);
        $this->assertSame(0, $preview->update_count);
        $this->assertSame(0, $preview->skip_count);
        $this->assertSame(1, $preview->case_count);
        $this->assertSame(1, $preview->monitor_count);
        $this->assertCount(2, $preview->rows);
    }

    public function test_resolve_targets_pair_skips_when_asset_code_unresolvable(): void
    {
        $service = $this->service();

        [$targets, $reason] = $this->invoke(
            $service,
            'resolveTargets',
            $this->promisRow(['assetcode' => '', 'assetcodeold1' => null]),
            $this->pairSplit(),
        );

        $this->assertSame([], $targets);
        $this->assertSame('assetcode ว่าง', $reason);
    }

    public function test_map_fields_for_update_excludes_status_disposed_at_and_qr_token(): void
    {
        $service = $this->service();

        $fields = $this->invoke(
            $service,
            'mapFields',
            $this->promisRow(),
            AssetType::CaseUnit,
            '69-21-410000-0001',
            new MisImportFilters(default_status: AssetStatus::Disposed),
            true,
        );

        $this->assertArrayNotHasKey('status', $fields);
        $this->assertArrayNotHasKey('disposed_at', $fields);
        $this->assertArrayNotHasKey('qr_token', $fields);
        $this->assertSame('HP Desktop OMNI', $fields['brand']);
    }

    public function test_map_fields_for_create_sets_disposed_at_when_default_status_is_disposed(): void
    {
        $service = $this->service();

        $fields = $this->invoke(
            $service,
            'mapFields',
            $this->promisRow(),
            AssetType::CaseUnit,
            '69-21-410000-0001',
            new MisImportFilters(default_status: AssetStatus::Disposed),
            false,
        );

        $this->assertSame(AssetStatus::Disposed, $fields['status']);
        $this->assertNotNull($fields['disposed_at']);
        $this->assertNotEmpty($fields['qr_token']);
    }

    public function test_update_fill_preserves_existing_status_and_disposed_at(): void
    {
        $asset = Asset::factory()->caseUnit()->create([
            'mis_asset_id' => 1001,
            'status' => AssetStatus::Repairing->value,
            'disposed_at' => null,
            'brand' => 'Old Brand',
        ]);

        $service = $this->service();
        $fields = $this->invoke(
            $service,
            'mapFields',
            $this->promisRow(['spec' => 'New Spec From MIS']),
            AssetType::CaseUnit,
            $asset->asset_code,
            new MisImportFilters(default_status: AssetStatus::Disposed),
            true,
        );

        $asset->fill($fields)->save();
        $asset->refresh();

        $this->assertSame(AssetStatus::Repairing, $asset->status);
        $this->assertNull($asset->disposed_at);
        $this->assertSame('New Spec From MIS', $asset->brand);
    }

    public function test_map_fields_for_update_includes_mis_status(): void
    {
        $service = $this->service();

        $fields = $this->invoke(
            $service,
            'mapFields',
            $this->promisRow(['assetstatus' => 22]),
            AssetType::CaseUnit,
            '69-21-410000-0001',
            $this->defaultFilters(),
            true,
        );

        $this->assertSame('22', $fields['mis_status']);
        $this->assertArrayNotHasKey('status', $fields);
    }

    public function test_update_fill_overwrites_mis_status_from_promis(): void
    {
        $asset = Asset::factory()->caseUnit()->create([
            'mis_asset_id' => 1001,
            'mis_status' => '10',
            'status' => AssetStatus::Repairing->value,
        ]);

        $service = $this->service();
        $fields = $this->invoke(
            $service,
            'mapFields',
            $this->promisRow(['assetstatus' => 22]),
            AssetType::CaseUnit,
            $asset->asset_code,
            $this->defaultFilters(),
            true,
        );

        $asset->fill($fields)->save();
        $asset->refresh();

        $this->assertSame('22', $asset->mis_status);
        $this->assertSame(AssetStatus::Repairing, $asset->status);
    }

    public function test_map_fields_normalizes_null_assetstatus_to_null_mis_status(): void
    {
        $service = $this->service();

        $fields = $this->invoke(
            $service,
            'mapFields',
            $this->promisRow(['assetstatus' => null]),
            AssetType::CaseUnit,
            'CODE',
            $this->defaultFilters(),
        );

        $this->assertNull($fields['mis_status']);
    }
}
