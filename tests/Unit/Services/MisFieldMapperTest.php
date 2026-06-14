<?php

namespace Tests\Unit\Services;

use App\Data\MisFieldMapping;
use App\Data\MisFieldMapRule;
use App\Services\MisFieldMapper;
use Carbon\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class MisFieldMapperTest extends TestCase
{
    private function mapper(array $fieldMapping = []): MisFieldMapper
    {
        $defaults = [
            'asset_code' => [
                'column' => 'assetcode',
                'fallback' => 'assetcodeold1',
            ],
            'brand' => [
                'column' => 'spec',
                'fallback' => null,
            ],
            'model' => [
                'column' => null,
                'fallback' => null,
            ],
            'serial_number' => [
                'column' => null,
                'fallback' => null,
            ],
            'registered_at' => [
                'column' => 'receivedate',
                'fallback' => null,
            ],
            'notes' => [
                'template' => 'ชื่อ: {assetname} | หมายเหตุ: {remark}',
            ],
        ];

        $rules = [];

        foreach (($fieldMapping === [] ? $defaults : $fieldMapping) as $field => $ruleData) {
            $rules[$field] = MisFieldMapRule::fromArray($ruleData);
        }

        return new MisFieldMapper(new MisFieldMapping($rules));
    }

    private function promisRow(array $overrides = []): object
    {
        return (object) array_merge([
            'assetid' => 123,
            'assetcode' => '69-21-410000-0001',
            'assetcodeold1' => null,
            'assetname' => 'คอมพิวเตอร์ตั้งโต๊ะ',
            'spec' => 'HP Desktop OMNI',
            'receivedate' => '2024-05-10 00:00:00',
            'remark' => 'ห้อง lab',
        ], $overrides);
    }

    public function test_resolves_brand_from_spec(): void
    {
        $mapper = $this->mapper();

        $this->assertSame('HP Desktop OMNI', $mapper->resolve($this->promisRow(), 'brand'));
    }

    public function test_brand_is_null_when_spec_empty(): void
    {
        $mapper = $this->mapper();

        $this->assertNull($mapper->resolve($this->promisRow(['spec' => null]), 'brand'));
    }

    public function test_model_is_always_null_when_disabled(): void
    {
        $mapper = $this->mapper();

        $this->assertNull($mapper->resolve($this->promisRow(), 'model'));
    }

    public function test_serial_number_is_null_when_disabled(): void
    {
        $mapper = $this->mapper();

        $this->assertNull($mapper->resolve($this->promisRow(), 'serial_number'));
    }

    public function test_resolves_asset_code_with_fallback(): void
    {
        $mapper = $this->mapper();

        $this->assertSame(
            'OLD-CODE-001',
            $mapper->resolve($this->promisRow([
                'assetcode' => '',
                'assetcodeold1' => 'OLD-CODE-001',
            ]), 'asset_code'),
        );
    }

    public function test_resolves_notes_template_and_skips_empty_segments(): void
    {
        $mapper = $this->mapper();

        $this->assertSame(
            'ชื่อ: คอมพิวเตอร์ตั้งโต๊ะ | หมายเหตุ: ห้อง lab',
            $mapper->resolve($this->promisRow(), 'notes'),
        );

        $this->assertSame(
            'ชื่อ: คอมพิวเตอร์ตั้งโต๊ะ',
            $mapper->resolve($this->promisRow(['remark' => null]), 'notes'),
        );
    }

    public function test_notes_template_returns_null_when_all_segments_empty(): void
    {
        $mapper = $this->mapper();

        $this->assertNull($mapper->resolve($this->promisRow([
            'assetname' => '',
            'remark' => '',
        ]), 'notes'));
    }

    public function test_parses_registered_at_as_carbon(): void
    {
        $mapper = $this->mapper();

        $date = $mapper->resolve($this->promisRow(), 'registered_at');

        $this->assertInstanceOf(Carbon::class, $date);
        $this->assertSame('2024-05-10', $date->toDateString());
    }

    public function test_throws_for_unknown_field(): void
    {
        $mapper = $this->mapper();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown MIS field mapping target: unknown_field');

        $mapper->resolve($this->promisRow(), 'unknown_field');
    }

    public function test_from_config_loads_application_defaults(): void
    {
        if (! function_exists('config')) {
            $this->markTestSkipped('Laravel config helper is not available.');
        }

        $mapper = MisFieldMapper::fromConfig();

        $this->assertTrue($mapper->mapping()->has('brand'));
        $this->assertSame('spec', $mapper->mapping()->rule('brand')->column);
    }

    public function test_reads_row_values_case_insensitively(): void
    {
        $mapper = $this->mapper();

        $this->assertSame(
            'HP Desktop OMNI',
            $mapper->resolve((object) ['SPEC' => 'HP Desktop OMNI'], 'brand'),
        );
    }
}
