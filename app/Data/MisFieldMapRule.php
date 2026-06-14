<?php

namespace App\Data;

readonly class MisFieldMapRule
{
    public function __construct(
        public ?string $column = null,
        public ?string $fallback = null,
        public ?string $template = null,
    ) {}

    public function usesTemplate(): bool
    {
        return $this->template !== null && $this->template !== '';
    }

    public function isDisabled(): bool
    {
        return ! $this->usesTemplate()
            && ($this->column === null || $this->column === '');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            column: isset($data['column']) && $data['column'] !== ''
                ? (string) $data['column']
                : null,
            fallback: isset($data['fallback']) && $data['fallback'] !== ''
                ? (string) $data['fallback']
                : null,
            template: isset($data['template']) && $data['template'] !== ''
                ? (string) $data['template']
                : null,
        );
    }
}
