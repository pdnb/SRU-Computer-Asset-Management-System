<?php

namespace App\Models;

use App\Enums\QrPrintTemplateType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'type',
    'is_default',
    'label_width_mm',
    'label_height_mm',
    'layout',
    'sheet_paper',
    'sheet_orientation',
    'sheet_columns',
    'sheet_rows',
    'sheet_margin_mm',
    'sheet_gap_mm',
])]
class QrPrintTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (QrPrintTemplate $template): void {
            if (! $template->is_default) {
                return;
            }

            static::query()
                ->where('type', $template->type)
                ->when($template->exists, fn (Builder $query) => $query->whereKeyNot($template->getKey()))
                ->update(['is_default' => false]);
        });
    }

    protected function casts(): array
    {
        return [
            'type' => QrPrintTemplateType::class,
            'is_default' => 'boolean',
            'label_width_mm' => 'decimal:2',
            'label_height_mm' => 'decimal:2',
            'layout' => 'array',
            'sheet_columns' => 'integer',
            'sheet_rows' => 'integer',
            'sheet_margin_mm' => 'decimal:2',
            'sheet_gap_mm' => 'decimal:2',
        ];
    }

    public function scopeDefaultForType(Builder $query, QrPrintTemplateType $type): Builder
    {
        return $query
            ->where('type', $type)
            ->where('is_default', true);
    }

    public static function defaultForType(QrPrintTemplateType $type): self
    {
        return static::query()
            ->defaultForType($type)
            ->firstOrFail();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function elements(): array
    {
        return $this->layout['elements'] ?? [];
    }
}
