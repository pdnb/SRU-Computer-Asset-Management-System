<?php

namespace App\Enums\Concerns;

trait HasLabels
{
    public function label(): string
    {
        return $this->labels()[$this->value] ?? $this->value;
    }

    /**
     * @return array<string, string>
     */
    abstract public static function labels(): array;
}
