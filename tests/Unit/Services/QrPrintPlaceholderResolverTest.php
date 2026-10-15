<?php

namespace Tests\Unit\Services;

use App\Enums\QrPrintTemplateType;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\Room;
use App\Services\QrCodeGenerator;
use App\Services\QrPrintPlaceholderResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrPrintPlaceholderResolverTest extends TestCase
{
    use RefreshDatabase;

    private QrPrintPlaceholderResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new QrPrintPlaceholderResolver;
    }

    public function test_it_resolves_asset_placeholders(): void
    {
        $asset = Asset::factory()->caseUnit()->create([
            'asset_code' => 'PC-001',
            'brand' => 'Dell',
            'model' => 'OptiPlex',
        ]);

        $values = $this->resolver->resolve(QrPrintTemplateType::Asset, $asset);

        $this->assertSame('PC-001', $values['asset_code']);
        $this->assertSame($asset->type->label(), $values['type']);
        $this->assertSame('Dell', $values['brand']);
        $this->assertSame('OptiPlex', $values['model']);
        $this->assertSame(QrCodeGenerator::assetUrl($asset->qr_token), $values['url']);
    }

    public function test_it_resolves_desk_placeholders(): void
    {
        $room = Room::factory()->create([
            'code' => 'COM-1',
            'name' => 'Lab 1',
        ]);
        $room->load('building');

        $desk = Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 5,
        ]);
        $desk->load('room.building');

        $values = $this->resolver->resolve(QrPrintTemplateType::Desk, $desk);

        $this->assertSame('โต๊ะ 5', $values['desk_label']);
        $this->assertSame('COM-1', $values['room_code']);
        $this->assertSame('Lab 1', $values['room_name']);
        $this->assertSame($room->building->code, $values['building_code']);
        $this->assertSame(
            sprintf('%s / %s — %s', $room->building->code, $room->code, $room->name),
            $values['room_line'],
        );
        $this->assertSame(QrCodeGenerator::deskUrl($desk->qr_token), $values['url']);
        $this->assertSame('', $values['desk_asset_code']);
    }

    public function test_it_resolves_desk_asset_code_placeholder(): void
    {
        $desk = Desk::factory()->withAssetCode('DESK-042')->create();
        $desk->load('room.building');

        $values = $this->resolver->resolve(QrPrintTemplateType::Desk, $desk);

        $this->assertSame('DESK-042', $values['desk_asset_code']);
    }
}
