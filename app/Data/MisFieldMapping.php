<?php

namespace App\Data;

use InvalidArgumentException;

readonly class MisFieldMapping
{
    /** @var array<string, MisFieldMapRule> */
    public array $fields;

    /** @var list<string> */
    public array $dateFields;

    /**
     * @param  array<string, MisFieldMapRule>  $fields
     * @param  list<string>  $dateFields
     */
    public function __construct(array $fields, array $dateFields = ['registered_at'])
    {
        $this->fields = $fields;
        $this->dateFields = $dateFields;
    }

    public static function fromConfig(?array $config = null): self
    {
        $config ??= config('mis_import.field_mapping', []);
        $fields = [];

        foreach ($config as $assetField => $ruleData) {
            if (! is_string($assetField) || ! is_array($ruleData)) {
                continue;
            }

            $rule = MisFieldMapRule::fromArray($ruleData);

            if ($rule->usesTemplate()) {
                self::validateTemplate($assetField, $rule->template);
            }

            $fields[$assetField] = $rule;
        }

        $dateFields = config('mis_import.field_mapping_date_fields', ['registered_at']);

        return new self($fields, $dateFields);
    }

    public function has(string $assetField): bool
    {
        return array_key_exists($assetField, $this->fields);
    }

    public function rule(string $assetField): MisFieldMapRule
    {
        if (! $this->has($assetField)) {
            throw new InvalidArgumentException("Unknown MIS field mapping target: {$assetField}");
        }

        return $this->fields[$assetField];
    }

    public function isDateField(string $assetField): bool
    {
        return in_array($assetField, $this->dateFields, true);
    }

    /**
     * @return list<string>
     */
    public function mappableFields(): array
    {
        return array_keys($this->fields);
    }

    private static function validateTemplate(string $assetField, string $template): void
    {
        if (! preg_match_all('/\{([a-z_]+)\}/', $template, $matches)) {
            return;
        }

        foreach ($matches[1] as $placeholder) {
            if (! preg_match('/^[a-z_]+$/', $placeholder)) {
                throw new InvalidArgumentException(
                    "Invalid template placeholder [{$placeholder}] in field mapping [{$assetField}]"
                );
            }
        }
    }
}
