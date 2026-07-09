<?php

namespace App\Services;

readonly class BackfillAssetMisStatusResult
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        public int $updated,
        public int $skipped,
        public array $errors = [],
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
