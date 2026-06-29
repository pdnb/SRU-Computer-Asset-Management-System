<?php

namespace App\Data;

use App\Models\QrPrintTemplate;

readonly class QrPrintSheetSettings
{
    public function __construct(
        public string $paper = 'a4',
        public string $orientation = 'landscape',
        public int $columns = 4,
        public int $rows = 0,
        public float $marginMm = 10.0,
        public float $gapMm = 5.0,
    ) {}

    public static function fromTemplate(QrPrintTemplate $template): self
    {
        return new self(
            paper: $template->sheet_paper,
            orientation: $template->sheet_orientation,
            columns: $template->sheet_columns,
            rows: $template->sheet_rows,
            marginMm: (float) $template->sheet_margin_mm,
            gapMm: (float) $template->sheet_gap_mm,
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function fromRequestOverrides(array $overrides, QrPrintTemplate $template): self
    {
        $base = self::fromTemplate($template);

        return new self(
            paper: is_string($overrides['paper'] ?? null) ? $overrides['paper'] : $base->paper,
            orientation: is_string($overrides['orientation'] ?? null) ? $overrides['orientation'] : $base->orientation,
            columns: isset($overrides['columns']) ? max(1, (int) $overrides['columns']) : $base->columns,
            rows: isset($overrides['rows']) ? max(0, (int) $overrides['rows']) : $base->rows,
            marginMm: isset($overrides['margin']) ? max(0, (float) $overrides['margin']) : $base->marginMm,
            gapMm: isset($overrides['gap']) ? max(0, (float) $overrides['gap']) : $base->gapMm,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function domPdfPaper(): array
    {
        return [$this->paper, $this->orientation];
    }
}
