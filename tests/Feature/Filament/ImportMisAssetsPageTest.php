<?php

namespace Tests\Feature\Filament;

use App\Data\ImportMisPreviewRow;
use App\Enums\AssetType;
use App\Enums\ImportMisPreviewAction;
use App\Enums\UserRole;
use App\Filament\Pages\ImportMisAssetsPage;
use App\Filament\Pages\ImportMisAssetsPreviewPage;
use App\Filament\Resources\Assets\AssetResource;
use App\Filament\Support\MisImportSession;
use App\Models\User;
use App\Services\ImportMisAssets;
use App\Services\ImportMisAssetsPreview;
use App\Services\ImportMisAssetsResult;
use App\Services\MisStockLocationOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ImportMisAssetsPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    private function mockImportService(): void
    {
        $this->mockStockLocationOptions();

        $previewRow = new ImportMisPreviewRow(
            assetid: 1001,
            assetcode: '69-21-0001',
            assetname: 'คอมพิวเตอร์',
            type: AssetType::CaseUnit,
            mapped_asset_code: '69-21-0001',
            brand: 'HP spec',
            model: null,
            serial_number: null,
            mis_status: '10',
            action: ImportMisPreviewAction::Create,
        );

        $preview = ImportMisAssetsPreview::fromRows([$previewRow], sourceRowsCount: 1);

        $this->mock(ImportMisAssets::class, function ($mock) use ($preview): void {
            $mock->shouldReceive('preview')->andReturn($preview);
            $mock->shouldReceive('import')->andReturn(new ImportMisAssetsResult(
                created: 1,
                updated: 0,
                skipped: 0,
                case_created: 1,
                monitor_created: 0,
            ));
        });
    }

    private function mockStockLocationOptions(): void
    {
        $this->mock(MisStockLocationOptions::class, function ($mock): void {
            $mock->shouldReceive('forSelect')->andReturn([
                '215001' => '215001 — คลังพัสดุทดสอบ',
            ]);
        });
    }

    public function test_admin_can_access_import_page(): void
    {
        $admin = $this->makeAdmin();
        $this->mockStockLocationOptions();

        $this->actingAs($admin)
            ->get(ImportMisAssetsPage::getUrl())
            ->assertOk();
    }

    public function test_staff_cannot_access_import_page(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);

        $this->actingAs($staff)
            ->get(ImportMisAssetsPage::getUrl())
            ->assertForbidden();
    }

    public function test_submit_preview_requires_at_least_one_filter(): void
    {
        $admin = $this->makeAdmin();
        $this->mockStockLocationOptions();

        Livewire::actingAs($admin)
            ->test(ImportMisAssetsPage::class)
            ->set('assetcode', null)
            ->set('slcode', null)
            ->call('submitPreview')
            ->assertNotified()
            ->assertNoRedirect();
    }

    public function test_submit_preview_stores_session_and_redirects(): void
    {
        $admin = $this->makeAdmin();
        $this->mockStockLocationOptions();

        Livewire::actingAs($admin)
            ->test(ImportMisAssetsPage::class)
            ->set('slcode', '215001')
            ->call('submitPreview')
            ->assertRedirect(ImportMisAssetsPreviewPage::getUrl());

        $this->assertSame('215001', MisImportSession::get()['slcode'] ?? null);
    }

    public function test_submit_preview_with_assetcode_stores_session_and_redirects(): void
    {
        $admin = $this->makeAdmin();
        $this->mockStockLocationOptions();

        Livewire::actingAs($admin)
            ->test(ImportMisAssetsPage::class)
            ->set('assetcode', '69-21')
            ->call('submitPreview')
            ->assertRedirect(ImportMisAssetsPreviewPage::getUrl());

        $this->assertSame('69-21', MisImportSession::get()['assetcode'] ?? null);
    }

    public function test_preview_page_redirects_without_session(): void
    {
        $admin = $this->makeAdmin();
        MisImportSession::forget();

        $this->actingAs($admin)
            ->get(ImportMisAssetsPreviewPage::getUrl())
            ->assertRedirect(ImportMisAssetsPage::getUrl());
    }

    public function test_preview_page_renders_with_session(): void
    {
        $admin = $this->makeAdmin();
        $this->mockImportService();

        MisImportSession::store([
            'assetcode' => '69-21',
            'default_status' => 'in_service',
            'update_existing' => true,
            'split_mode' => 'pair',
        ]);

        $this->actingAs($admin)
            ->get(ImportMisAssetsPreviewPage::getUrl())
            ->assertOk()
            ->assertSee('สร้างใหม่')
            ->assertSee('69-21-0001');
    }

    public function test_confirm_import_clears_session_and_redirects_to_assets(): void
    {
        $admin = $this->makeAdmin();
        $this->mockImportService();

        MisImportSession::store([
            'assetcode' => '69-21',
            'default_status' => 'in_service',
            'update_existing' => true,
            'split_mode' => 'pair',
        ]);

        Livewire::actingAs($admin)
            ->test(ImportMisAssetsPreviewPage::class)
            ->call('confirmImport')
            ->assertRedirect(AssetResource::getUrl('index'));

        $this->assertFalse(MisImportSession::has());
    }

    public function test_asset_list_has_import_link(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(AssetResource::getUrl('index'))
            ->assertOk()
            ->assertSee('นำเข้าจาก MIS');
    }
}
