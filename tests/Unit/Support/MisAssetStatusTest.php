<?php

namespace Tests\Unit\Support;

use App\Support\MisAssetStatus;
use Tests\TestCase;

class MisAssetStatusTest extends TestCase
{
    public function test_label_returns_configured_label_for_known_code(): void
    {
        $this->assertSame('10 : ปกติ', MisAssetStatus::label('10'));
    }

    public function test_label_returns_fallback_for_unknown_code(): void
    {
        $this->assertSame('99 (ไม่ทราบ)', MisAssetStatus::label('99'));
    }

    public function test_label_returns_null_for_empty_code(): void
    {
        $this->assertNull(MisAssetStatus::label(null));
        $this->assertNull(MisAssetStatus::label(''));
    }

    public function test_normalize_casts_numeric_values_to_string(): void
    {
        $this->assertSame('10', MisAssetStatus::normalize(10));
        $this->assertSame('22', MisAssetStatus::normalize('22'));
    }

    public function test_normalize_returns_null_for_empty_values(): void
    {
        $this->assertNull(MisAssetStatus::normalize(null));
        $this->assertNull(MisAssetStatus::normalize(''));
    }
}
