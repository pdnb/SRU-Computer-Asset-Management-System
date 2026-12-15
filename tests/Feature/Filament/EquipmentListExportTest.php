<?php

namespace Tests\Feature\Filament;

use App\Enums\EquipmentCategory;
use App\Exports\EquipmentExport;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Models\Equipment;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class EquipmentListExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_exports_all_equipment_ordered_by_asset_code(): void
    {
        $this->actingAs(User::factory()->admin()->create(['is_active' => true]));
        Equipment::factory()->create(['asset_code' => 'EQ-B']);
        Equipment::factory()->create(['asset_code' => 'EQ-A']);
        Excel::fake();

        Livewire::test(ListEquipment::class)->callAction('exportExcel');

        $this->assertExportedCodes(['EQ-A', 'EQ-B']);
    }

    public function test_export_follows_table_filters(): void
    {
        $this->actingAs(User::factory()->admin()->create(['is_active' => true]));
        Equipment::factory()->network()->create(['asset_code' => 'NET-1']);
        Equipment::factory()->create(['asset_code' => 'PRN-1', 'category' => EquipmentCategory::Printer]);
        Excel::fake();

        Livewire::test(ListEquipment::class)
            ->filterTable('category', EquipmentCategory::Network->value)
            ->callAction('exportExcel');

        $this->assertExportedCodes(['NET-1']);
    }

    public function test_export_follows_table_search(): void
    {
        $this->actingAs(User::factory()->admin()->create(['is_active' => true]));
        Equipment::factory()->create(['asset_code' => 'FIND-ME']);
        Equipment::factory()->create(['asset_code' => 'SKIP-ME']);
        Excel::fake();

        Livewire::test(ListEquipment::class)
            ->searchTable('FIND-ME')
            ->callAction('exportExcel');

        $this->assertExportedCodes(['FIND-ME']);
    }

    public function test_staff_cannot_see_export_action(): void
    {
        $this->actingAs(User::factory()->staff()->create(['is_active' => true]));

        Livewire::test(ListEquipment::class)->assertActionHidden('exportExcel');
    }

    /**
     * @param  list<string>  $codes
     */
    private function assertExportedCodes(array $codes): void
    {
        Excel::assertDownloaded(
            'equipment-'.now()->format('Y-m-d').'.xlsx',
            function (EquipmentExport $export) use ($codes): bool {
                $this->assertSame($codes, $export->collectionRows()->pluck(0)->all());

                return true;
            },
        );
    }
}
