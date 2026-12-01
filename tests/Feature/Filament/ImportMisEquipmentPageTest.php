<?php

namespace Tests\Feature\Filament;

use App\Data\ImportMisPreviewRow;
use App\Enums\EquipmentCategory;
use App\Enums\ImportMisPreviewAction;
use App\Enums\UserRole;
use App\Filament\Pages\ImportMisEquipmentPage;
use App\Filament\Pages\ImportMisEquipmentPreviewPage;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Support\MisEquipmentImportSession;
use App\Filament\Support\MisImportSession;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use App\Services\ImportMisEquipment;
use App\Services\ImportMisEquipmentPreview;
use App\Services\ImportMisEquipmentResult;
use App\Services\MisStockLocationOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ImportMisEquipmentPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    private function mockStockLocationOptions(): void
    {
        $this->mock(MisStockLocationOptions::class, function ($mock): void {
            $mock->shouldReceive('forSelect')->andReturn(['215001' => '215001 — คลังพัสดุทดสอบ']);
        });
    }

    private function mockImportService(): void
    {
        $row = new ImportMisPreviewRow(
            assetid: 2001,
            assetcode: '69-21-0001',
            assetname: 'เครื่องพิมพ์',
            type: null,
            mapped_asset_code: '69-21-0001',
            brand: 'Brother',
            model: null,
            serial_number: null,
            mis_status: '10',
            action: ImportMisPreviewAction::Create,
        );

        $this->mock(ImportMisEquipment::class, function ($mock) use ($row): void {
            $mock->shouldReceive('preview')->andReturn(ImportMisEquipmentPreview::fromRows([$row], 1));
            $mock->shouldReceive('import')->andReturn(new ImportMisEquipmentResult(1, 0, 0));
        });
    }

    public function test_admin_can_access_import_page(): void
    {
        $this->mockStockLocationOptions();

        $this->actingAs($this->makeAdmin())
            ->get(ImportMisEquipmentPage::getUrl())
            ->assertOk();
    }

    public function test_staff_cannot_access_import_page(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);

        $this->actingAs($staff)
            ->get(ImportMisEquipmentPage::getUrl())
            ->assertForbidden();
    }

    public function test_submit_preview_requires_a_filter(): void
    {
        $this->mockStockLocationOptions();

        Livewire::actingAs($this->makeAdmin())
            ->test(ImportMisEquipmentPage::class)
            ->call('submitPreview')
            ->assertNotified()
            ->assertNoRedirect();
    }

    public function test_submit_preview_stores_payload_in_equipment_session_only(): void
    {
        $this->mockStockLocationOptions();
        MisImportSession::forget();
        $room = Room::factory()->create();

        Livewire::actingAs($this->makeAdmin())
            ->test(ImportMisEquipmentPage::class)
            ->set('slcode', '215001')
            ->set('category', EquipmentCategory::Printer->value)
            ->set('place', "room:{$room->id}")
            ->call('submitPreview')
            ->assertRedirect(ImportMisEquipmentPreviewPage::getUrl());

        $payload = MisEquipmentImportSession::get();

        $this->assertSame('215001', $payload['slcode']);
        $this->assertSame(EquipmentCategory::Printer->value, $payload['category']);
        $this->assertSame("room:{$room->id}", $payload['place']);
        $this->assertNull(MisImportSession::get());
    }

    public function test_preview_page_redirects_without_session(): void
    {
        MisEquipmentImportSession::forget();

        $this->actingAs($this->makeAdmin())
            ->get(ImportMisEquipmentPreviewPage::getUrl())
            ->assertRedirect(ImportMisEquipmentPage::getUrl());
    }

    public function test_preview_page_renders_rows(): void
    {
        $this->mockImportService();
        MisEquipmentImportSession::store(['slcode' => '215001', 'category' => EquipmentCategory::Printer->value]);

        Livewire::actingAs($this->makeAdmin())
            ->test(ImportMisEquipmentPreviewPage::class)
            ->assertSee('69-21-0001')
            ->assertSee('เครื่องพิมพ์');
    }

    public function test_confirm_import_passes_category_and_room_and_redirects(): void
    {
        $room = Room::factory()->create();

        $this->mock(ImportMisEquipment::class, function ($mock) use ($room): void {
            $mock->shouldReceive('preview')->andReturn(ImportMisEquipmentPreview::empty());
            $mock->shouldReceive('import')
                ->once()
                ->withArgs(fn ($filters, $category, $roomId, $locationId): bool => $category === EquipmentCategory::Network
                    && $roomId === $room->id
                    && $locationId === null)
                ->andReturn(new ImportMisEquipmentResult(3, 0, 0));
        });

        MisEquipmentImportSession::store([
            'slcode' => '215001',
            'category' => EquipmentCategory::Network->value,
            'place' => "room:{$room->id}",
        ]);

        Livewire::actingAs($this->makeAdmin())
            ->test(ImportMisEquipmentPreviewPage::class)
            ->call('confirmImport', app(ImportMisEquipment::class))
            ->assertRedirect(EquipmentResource::getUrl('index'));

        $this->assertNull(MisEquipmentImportSession::get());
    }

    public function test_confirm_import_passes_location_destination(): void
    {
        $location = Location::factory()->create();

        $this->mock(ImportMisEquipment::class, function ($mock) use ($location): void {
            $mock->shouldReceive('preview')->andReturn(ImportMisEquipmentPreview::empty());
            $mock->shouldReceive('import')
                ->once()
                ->withArgs(fn ($filters, $category, $roomId, $locationId): bool => $roomId === null
                    && $locationId === $location->id)
                ->andReturn(new ImportMisEquipmentResult(1, 0, 0));
        });

        MisEquipmentImportSession::store([
            'slcode' => '215001',
            'category' => EquipmentCategory::Network->value,
            'place' => "location:{$location->id}",
        ]);

        Livewire::actingAs($this->makeAdmin())
            ->test(ImportMisEquipmentPreviewPage::class)
            ->call('confirmImport', app(ImportMisEquipment::class))
            ->assertRedirect(EquipmentResource::getUrl('index'));
    }
}
