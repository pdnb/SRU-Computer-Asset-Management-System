<?php

namespace Tests\Unit\Services;

use App\Models\MisStockLocation;
use App\Services\MisStockLocationOptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MisStockLocationOptionsTest extends TestCase
{
    public function test_build_options_formats_slcode_and_slname(): void
    {
        $locations = new Collection([
            new MisStockLocation(['slcode' => '001', 'slname' => 'คลังกลาง']),
            new MisStockLocation(['slcode' => '002', 'slname' => 'คลังวิทย์']),
        ]);

        $options = (new MisStockLocationOptions)->buildOptions($locations);

        $this->assertSame([
            '001' => '001 — คลังกลาง',
            '002' => '002 — คลังวิทย์',
        ], $options);
    }

    public function test_for_select_returns_empty_array_when_promis_unavailable(): void
    {
        Cache::shouldReceive('remember')
            ->once()
            ->andThrow(new \RuntimeException('ORA-12154'));

        $options = (new MisStockLocationOptions)->forSelect();

        $this->assertSame([], $options);
    }
}
