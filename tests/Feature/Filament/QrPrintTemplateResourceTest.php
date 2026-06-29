<?php

namespace Tests\Feature\Filament;

use App\Enums\QrPrintTemplateType;
use App\Filament\Resources\QrPrintTemplates\Pages\CreateQrPrintTemplate;
use App\Filament\Resources\QrPrintTemplates\Pages\EditQrPrintTemplate;
use App\Filament\Resources\QrPrintTemplates\Pages\ListQrPrintTemplates;
use App\Filament\Resources\QrPrintTemplates\QrPrintTemplateResource;
use App\Models\QrPrintTemplate;
use App\Models\User;
use App\Support\DefaultQrPrintTemplates;
use Database\Seeders\QrPrintTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QrPrintTemplateResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QrPrintTemplateSeeder::class);
    }

    public function test_guest_cannot_access_qr_print_template_resource(): void
    {
        $this->get('/admin/qr-print-templates')->assertRedirect('/admin/login');
    }

    public function test_staff_cannot_access_qr_print_template_resource(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get('/admin/qr-print-templates')
            ->assertForbidden();
    }

    public function test_admin_can_list_qr_print_templates(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/qr-print-templates')
            ->assertOk()
            ->assertSee('ครุภัณฑ์ — มาตรฐาน')
            ->assertSee('โต๊ะ — มาตรฐาน');
    }

    public function test_admin_edit_page_shows_visual_builder(): void
    {
        $admin = User::factory()->admin()->create();
        $template = QrPrintTemplate::defaultForType(QrPrintTemplateType::Asset);

        $this->actingAs($admin)
            ->get(QrPrintTemplateResource::getUrl('edit', ['record' => $template]))
            ->assertOk()
            ->assertSee('Visual Builder')
            ->assertSee('fi-qr-template-builder', false);
    }

    public function test_admin_assets_list_has_two_print_bulk_actions(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/assets')
            ->assertOk()
            ->assertSee('พิมพ์ QR')
            ->assertSee('พิมพ์ QR (ตั้งค่า...)');
    }

    public function test_admin_can_create_qr_print_template(): void
    {
        $admin = User::factory()->admin()->create();
        $layout = DefaultQrPrintTemplates::asset()['layout'];

        Livewire::actingAs($admin)
            ->test(CreateQrPrintTemplate::class)
            ->fillForm([
                'name' => 'Asset Label ใหม่',
                'type' => QrPrintTemplateType::Asset->value,
                'is_default' => false,
                'label_width_mm' => 66,
                'label_height_mm' => 92,
                'sheet_paper' => 'a4',
                'sheet_orientation' => 'landscape',
                'sheet_columns' => 4,
                'sheet_rows' => 0,
                'sheet_margin_mm' => 10,
                'sheet_gap_mm' => 5,
                'layout_json' => json_encode($layout, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('qr_print_templates', [
            'name' => 'Asset Label ใหม่',
            'type' => QrPrintTemplateType::Asset->value,
        ]);
    }

    public function test_admin_can_duplicate_template_from_table(): void
    {
        $admin = User::factory()->admin()->create();
        $template = QrPrintTemplate::defaultForType(QrPrintTemplateType::Asset);

        Livewire::actingAs($admin)
            ->test(ListQrPrintTemplates::class)
            ->callTableAction('duplicate', $template);

        $this->assertDatabaseHas('qr_print_templates', [
            'name' => $template->name.' (สำเนา)',
            'type' => QrPrintTemplateType::Asset->value,
            'is_default' => false,
        ]);
    }

    public function test_admin_cannot_delete_default_template(): void
    {
        $admin = User::factory()->admin()->create();
        $template = QrPrintTemplate::defaultForType(QrPrintTemplateType::Asset);

        Livewire::actingAs($admin)
            ->test(EditQrPrintTemplate::class, ['record' => $template->getRouteKey()])
            ->callAction('delete');

        $this->assertModelExists($template);
    }

    public function test_admin_can_preview_template_pdf(): void
    {
        $admin = User::factory()->admin()->create();
        $template = QrPrintTemplate::defaultForType(QrPrintTemplateType::Asset);

        $response = $this->actingAs($admin)->get(route('qr.print.template.preview', $template));

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_staff_cannot_preview_template_pdf(): void
    {
        $staff = User::factory()->staff()->create();
        $template = QrPrintTemplate::defaultForType(QrPrintTemplateType::Asset);

        $this->actingAs($staff)
            ->get(route('qr.print.template.preview', $template))
            ->assertForbidden();
    }
}
