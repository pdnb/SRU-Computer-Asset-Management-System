<?php

namespace Tests\Unit\Models;

use App\Enums\QrPrintTemplateType;
use App\Models\QrPrintTemplate;
use App\Support\DefaultQrPrintTemplates;
use Database\Seeders\QrPrintTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrPrintTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_default_templates_for_both_types(): void
    {
        $this->seed(QrPrintTemplateSeeder::class);

        $this->assertDatabaseHas('qr_print_templates', [
            'type' => QrPrintTemplateType::Asset->value,
            'is_default' => true,
        ]);

        $this->assertDatabaseHas('qr_print_templates', [
            'type' => QrPrintTemplateType::Desk->value,
            'is_default' => true,
        ]);
    }

    public function test_setting_default_unsets_previous_default_for_same_type(): void
    {
        $this->seed(QrPrintTemplateSeeder::class);

        $original = QrPrintTemplate::defaultForType(QrPrintTemplateType::Asset);

        QrPrintTemplate::query()->create([
            ...DefaultQrPrintTemplates::asset(),
            'name' => 'Alternative Asset Template',
            'is_default' => true,
        ]);

        $original->refresh();

        $this->assertFalse($original->is_default);
        $this->assertSame(1, QrPrintTemplate::query()->defaultForType(QrPrintTemplateType::Asset)->count());
    }
}
