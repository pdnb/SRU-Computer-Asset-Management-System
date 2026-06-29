<?php

namespace Tests\Unit\Services;

use App\Services\QrPrintTemplateLayoutValidator;
use App\Support\DefaultQrPrintTemplates;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QrPrintTemplateLayoutValidatorTest extends TestCase
{
    private QrPrintTemplateLayoutValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new QrPrintTemplateLayoutValidator;
    }

    public function test_it_accepts_default_asset_layout(): void
    {
        $this->validator->validate(DefaultQrPrintTemplates::asset()['layout']);

        $this->assertTrue(true);
    }

    public function test_it_rejects_layout_without_qr(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator->validate([
            'elements' => [
                [
                    'type' => 'text',
                    'mode' => 'static',
                    'content' => 'Hello',
                    'x' => 1,
                    'y' => 1,
                    'width' => 10,
                    'height' => 5,
                ],
            ],
        ]);
    }

    public function test_it_rejects_invalid_json_structure(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator->validate(['elements' => []]);
    }
}
