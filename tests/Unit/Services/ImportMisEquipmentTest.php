<?php

namespace Tests\Unit\Services;

use App\Data\MisImportFilters;
use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Enums\ImportMisPreviewAction;
use App\Models\Equipment;
use App\Models\MisAsset;
use App\Models\Room;
use App\Services\ImportMisEquipment;
use App\Services\ImportMisEquipmentPreview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class ImportMisEquipmentTest extends TestCase
{
    use RefreshDatabase;

    private function invoke(object $object, string $method, mixed ...$args): mixed
    {
        $reflection = new ReflectionMethod($object, $method);

        return $reflection->invoke($object, ...$args);
    }

    private function promisRow(array $overrides = []): MisAsset
    {
        $row = new MisAsset;
        $row->forceFill(array_merge([
            'assetid' => 2001,
            'assetcode' => '69-21-500000-0001',
            'assetcodeold1' => null,
            'assetname' => 'เครื่องพิมพ์เลเซอร์',
            'spec' => 'Brother HL-L2370',
            'receivedate' => '2024-05-10 00:00:00',
            'assetstatus' => 10,
            'remark' => 'ห้อง lab',
        ], $overrides));

        return $row;
    }

    private function filters(bool $updateExisting = true): MisImportFilters
    {
        return new MisImportFilters(
            assetcode: '69-21',
            default_status: AssetStatus::InService,
            update_existing: $updateExisting,
        );
    }

    public function test_map_fields_uses_assetname_as_name_and_config_mapping(): void
    {
        $fields = $this->invoke(
            new ImportMisEquipment,
            'mapFields',
            $this->promisRow(),
            '69-21-500000-0001',
            $this->filters(),
            false,
        );

        $this->assertSame('69-21-500000-0001', $fields['asset_code']);
        $this->assertSame('เครื่องพิมพ์เลเซอร์', $fields['name']);
        $this->assertSame('Brother HL-L2370', $fields['brand']);
        $this->assertSame(AssetStatus::InService, $fields['status']);
        $this->assertSame('10', $fields['mis_status']);
        $this->assertNotEmpty($fields['qr_token']);
    }

    public function test_map_fields_on_update_does_not_touch_status_or_qr_token(): void
    {
        $fields = $this->invoke(
            new ImportMisEquipment,
            'mapFields',
            $this->promisRow(),
            '69-21-500000-0001',
            $this->filters(),
            true,
        );

        $this->assertArrayNotHasKey('status', $fields);
        $this->assertArrayNotHasKey('qr_token', $fields);
    }

    public function test_name_falls_back_to_asset_code_when_assetname_is_blank(): void
    {
        $fields = $this->invoke(
            new ImportMisEquipment,
            'mapFields',
            $this->promisRow(['assetname' => '  ']),
            '69-21-500000-0001',
            $this->filters(),
            false,
        );

        $this->assertSame('69-21-500000-0001', $fields['name']);
    }

    public function test_preview_row_is_create_for_new_equipment(): void
    {
        $row = $this->invoke(new ImportMisEquipment, 'buildPreviewRow', $this->promisRow(), $this->filters(), false);

        $this->assertSame(ImportMisPreviewAction::Create, $row->action);
        $this->assertSame('69-21-500000-0001', $row->mapped_asset_code);
    }

    public function test_preview_row_is_update_for_existing_equipment(): void
    {
        $row = $this->invoke(new ImportMisEquipment, 'buildPreviewRow', $this->promisRow(), $this->filters(), true);

        $this->assertSame(ImportMisPreviewAction::Update, $row->action);
    }

    public function test_preview_row_is_skipped_when_existing_and_update_disabled(): void
    {
        $row = $this->invoke(new ImportMisEquipment, 'buildPreviewRow', $this->promisRow(), $this->filters(false), true);

        $this->assertSame(ImportMisPreviewAction::Skip, $row->action);
        $this->assertNull($row->mapped_asset_code);
    }

    public function test_preview_row_is_skipped_when_asset_code_is_empty(): void
    {
        $row = $this->invoke(
            new ImportMisEquipment,
            'buildPreviewRow',
            $this->promisRow(['assetcode' => null, 'assetcodeold1' => null]),
            $this->filters(),
            false,
        );

        $this->assertSame(ImportMisPreviewAction::Skip, $row->action);
        $this->assertSame('assetcode ว่าง', $row->reason);
    }

    public function test_preview_without_filter_returns_no_filter_result(): void
    {
        $preview = (new ImportMisEquipment)->preview(new MisImportFilters);

        $this->assertTrue($preview->no_filter);
        $this->assertSame([], $preview->rows);
    }

    public function test_preview_summary_counts_actions(): void
    {
        $service = new ImportMisEquipment;
        $rows = [
            $this->invoke($service, 'buildPreviewRow', $this->promisRow(['assetid' => 1]), $this->filters(), false),
            $this->invoke($service, 'buildPreviewRow', $this->promisRow(['assetid' => 2]), $this->filters(), true),
            $this->invoke($service, 'buildPreviewRow', $this->promisRow(['assetid' => 3, 'assetcode' => null]), $this->filters(), false),
        ];

        $preview = ImportMisEquipmentPreview::fromRows($rows, 3);

        $this->assertSame(1, $preview->create_count);
        $this->assertSame(1, $preview->update_count);
        $this->assertSame(1, $preview->skip_count);
        $this->assertStringContainsString('PROMIS 3 แถว', $preview->summaryText());
    }

    public function test_existing_mis_ids_detects_trashed_equipment(): void
    {
        $equipment = Equipment::factory()->create(['mis_asset_id' => 2001]);
        $equipment->delete();

        $existing = $this->invoke(new ImportMisEquipment, 'existingMisIds', [$this->promisRow(), $this->promisRow(['assetid' => 9999])]);

        $this->assertSame(['2001' => true], $existing);
    }

    public function test_equipment_can_be_created_with_category_and_room_from_mapped_fields(): void
    {
        $room = Room::factory()->create();
        $service = new ImportMisEquipment;
        $fields = $this->invoke($service, 'mapFields', $this->promisRow(), '69-21-500000-0001', $this->filters(), false);

        $equipment = Equipment::create(array_merge($fields, [
            'mis_asset_id' => 2001,
            'category' => EquipmentCategory::Printer,
            'room_id' => $room->id,
        ]));

        $this->assertSame(EquipmentCategory::Printer, $equipment->fresh()->category);
        $this->assertSame($room->id, $equipment->fresh()->room_id);
        $this->assertSame('2001', (string) $equipment->fresh()->mis_asset_id);
    }
}
