<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class QrPrintTemplateLayoutValidator
{
    /**
     * @param  array<string, mixed>  $layout
     */
    public function validate(array $layout): void
    {
        $validator = Validator::make($layout, [
            'elements' => ['required', 'array', 'min:1'],
            'elements.*.type' => ['required', 'string', 'in:qr,text,rect,image'],
            'elements.*.x' => ['required', 'numeric', 'min:0'],
            'elements.*.y' => ['required', 'numeric', 'min:0'],
            'elements.*.width' => ['required', 'numeric', 'gt:0'],
            'elements.*.height' => ['required', 'numeric', 'gt:0'],
            'elements.*.mode' => ['nullable', 'string', 'in:static,field'],
            'elements.*.content' => ['nullable', 'string'],
            'elements.*.field' => ['nullable', 'string'],
            'elements.*.style' => ['nullable', 'array'],
            'elements.*.path' => ['nullable', 'string'],
        ], messages: [
            'elements.required' => 'layout ต้องมี elements',
            'elements.min' => 'layout ต้องมี element อย่างน้อย 1 รายการ',
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                'layout_json' => $validator->errors()->all(),
            ]);
        }

        $elements = $layout['elements'];

        foreach ($elements as $index => $element) {
            $this->validateElement($element, $index);
        }

        $qrCount = collect($elements)->where('type', 'qr')->count();

        if ($qrCount !== 1) {
            throw ValidationException::withMessages([
                'layout_json' => ['template ต้องมี QR Code 1 อันเท่านั้น'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $element
     */
    private function validateElement(array $element, int $index): void
    {
        $position = $index + 1;
        $type = $element['type'];

        if ($type === 'text') {
            $mode = $element['mode'] ?? null;

            if (! in_array($mode, ['static', 'field'], true)) {
                throw ValidationException::withMessages([
                    'layout_json' => ["element ลำดับ {$position}: text ต้องระบุ mode เป็น static หรือ field"],
                ]);
            }

            if ($mode === 'static' && blank($element['content'] ?? null)) {
                throw ValidationException::withMessages([
                    'layout_json' => ["element ลำดับ {$position}: text แบบ static ต้องมี content"],
                ]);
            }

            if ($mode === 'field' && blank($element['field'] ?? null)) {
                throw ValidationException::withMessages([
                    'layout_json' => ["element ลำดับ {$position}: text แบบ field ต้องระบุ field"],
                ]);
            }
        }
    }
}
