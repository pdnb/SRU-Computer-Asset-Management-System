<?php

namespace App\Services;

use App\Data\QrPrintSheetSettings;
use App\Enums\QrPrintTemplateType;
use App\Models\QrPrintTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class QrTemplateRenderer
{
    public function __construct(
        private QrPrintPlaceholderResolver $placeholderResolver,
    ) {}

    /**
     * @param  Collection<int, Model>  $models
     */
    public function streamPdf(
        QrPrintTemplate $template,
        Collection $models,
        QrPrintSheetSettings $sheet,
        string $filename,
    ): Response {
        $labels = $models
            ->map(fn (Model $model): array => $this->buildLabel($template->type, $template, $model))
            ->all();

        [$paper, $orientation] = $sheet->domPdfPaper();

        return Pdf::loadView('qr.pdf-template', [
            'template' => $template,
            'sheet' => $sheet,
            'labels' => $labels,
        ])
            ->setPaper($paper, $orientation)
            ->stream($filename);
    }

    /**
     * @return array{placeholders: array<string, string>, qrData: string}
     */
    private function buildLabel(QrPrintTemplateType $type, QrPrintTemplate $template, Model $model): array
    {
        $placeholders = $this->placeholderResolver->resolve($type, $model);
        $qrUrl = $placeholders['url'];
        $qrPixelSize = $this->resolveQrPixelSize($template);

        return [
            'placeholders' => $placeholders,
            'qrData' => QrCodeGenerator::svgDataUri($qrUrl, size: $qrPixelSize),
        ];
    }

    private function resolveQrPixelSize(QrPrintTemplate $template): int
    {
        $elements = $template->layout['elements'] ?? [];

        foreach ($elements as $element) {
            if (($element['type'] ?? null) === 'qr') {
                $mm = max((float) ($element['width'] ?? 50), (float) ($element['height'] ?? 50));

                return (int) max(120, round($mm * 3.78));
            }
        }

        return 200;
    }
}
