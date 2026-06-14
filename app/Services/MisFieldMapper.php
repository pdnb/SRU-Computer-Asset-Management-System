<?php

namespace App\Services;

use App\Data\MisFieldMapping;
use App\Data\MisFieldMapRule;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class MisFieldMapper
{
    public function __construct(
        private MisFieldMapping $mapping,
    ) {}

    public static function fromConfig(): self
    {
        return new self(MisFieldMapping::fromConfig());
    }

    public function mapping(): MisFieldMapping
    {
        return $this->mapping;
    }

    /**
     * @param  object|array<string, mixed>  $row
     */
    public function resolve(object|array $row, string $assetField): string|CarbonInterface|null
    {
        $rule = $this->mapping->rule($assetField);

        if ($rule->isDisabled()) {
            return null;
        }

        $value = $rule->usesTemplate()
            ? $this->resolveTemplate($row, $rule->template)
            : $this->resolveColumn($row, $rule);

        if ($value === null || $value === '') {
            return null;
        }

        if ($this->mapping->isDateField($assetField)) {
            return $this->castDate($value, $assetField);
        }

        return (string) $value;
    }

    /**
     * @param  object|array<string, mixed>  $row
     */
    public function resolveTemplate(object|array $row, string $template): ?string
    {
        $segments = preg_split('/\s\|\s/', $template) ?: [];
        $resolvedSegments = [];

        foreach ($segments as $segment) {
            $resolved = preg_replace_callback(
                '/\{([a-z_]+)\}/',
                function (array $matches) use ($row): string {
                    $column = $matches[1];
                    $value = $this->readRowValue($row, $column);

                    return $value ?? '';
                },
                trim($segment),
            );

            if ($this->segmentHasContent($resolved)) {
                $resolvedSegments[] = $resolved;
            }
        }

        if ($resolvedSegments === []) {
            return null;
        }

        return implode(' | ', $resolvedSegments);
    }

    /**
     * @param  object|array<string, mixed>  $row
     */
    private function resolveColumn(object|array $row, MisFieldMapRule $rule): ?string
    {
        $value = $rule->column !== null
            ? $this->readRowValue($row, $rule->column)
            : null;

        if ($this->isEmptyValue($value) && $rule->fallback !== null) {
            $value = $this->readRowValue($row, $rule->fallback);
        }

        if ($this->isEmptyValue($value)) {
            return null;
        }

        return trim((string) $value);
    }

    /**
     * @param  object|array<string, mixed>  $row
     */
    private function readRowValue(object|array $row, string $column): ?string
    {
        foreach ($this->columnCandidates($column) as $key) {
            $value = null;

            if (is_array($row) && array_key_exists($key, $row)) {
                $value = $row[$key];
            } elseif (is_object($row) && isset($row->{$key})) {
                $value = $row->{$key};
            }

            if ($value !== null) {
                if (is_string($value)) {
                    $trimmed = trim($value);

                    return $trimmed === '' ? null : $trimmed;
                }

                if (is_scalar($value)) {
                    return (string) $value;
                }
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function columnCandidates(string $column): array
    {
        return array_values(array_unique([
            $column,
            strtolower($column),
            strtoupper($column),
        ]));
    }

    private function isEmptyValue(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        return false;
    }

    private function segmentHasContent(string $segment): bool
    {
        $valuePart = str_contains($segment, ':')
            ? trim((string) preg_replace('/^[^:]*:\s*/', '', $segment))
            : trim($segment);

        return $valuePart !== '';
    }

    private function castDate(string $value, string $assetField): ?CarbonInterface
    {
        try {
            return Carbon::parse($value);
        } catch (\Exception $e) {
            throw new InvalidArgumentException(
                "Unable to parse date for field [{$assetField}]: {$value}",
                previous: $e,
            );
        }
    }
}
