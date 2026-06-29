<?php

namespace Tests\Unit\Filament\Support;

use App\Filament\Support\QrPrintUrlBuilder;
use App\Models\Asset;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class QrPrintUrlBuilderTest extends TestCase
{
    public function test_it_builds_asset_url_without_options(): void
    {
        $url = QrPrintUrlBuilder::forAsset(42);

        $this->assertStringContainsString('/print/asset/42', $url);
        $this->assertStringNotContainsString('template=', $url);
    }

    public function test_it_builds_asset_bulk_url_with_template_and_sheet_overrides(): void
    {
        $url = QrPrintUrlBuilder::forAssets(
            new Collection([
                (new Asset)->forceFill(['id' => 1]),
                (new Asset)->forceFill(['id' => 2]),
            ]),
            [
                'template_id' => 5,
                'columns' => 2,
                'rows' => 0,
                'margin' => 8,
                'gap' => 4,
                'orientation' => 'portrait',
                'paper' => 'a4',
            ],
        );

        $this->assertStringContainsString('ids=1%2C2', $url);
        $this->assertStringContainsString('template=5', $url);
        $this->assertStringContainsString('columns=2', $url);
        $this->assertStringContainsString('margin=8', $url);
        $this->assertStringContainsString('gap=4', $url);
        $this->assertStringContainsString('orientation=portrait', $url);
    }

    public function test_query_params_ignore_empty_options(): void
    {
        $this->assertSame([], QrPrintUrlBuilder::queryParams(null));
        $this->assertSame([], QrPrintUrlBuilder::queryParams([]));
    }
}
