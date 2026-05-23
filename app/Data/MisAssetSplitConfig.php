<?php

namespace App\Data;

use App\Enums\AssetType;

readonly class MisAssetSplitConfig
{
    /**
     * @param  string  $mode  'rules' | 'pair' | 'single'
     * @param  array<int|string>  $case_materialgroupids
     * @param  array<int|string>  $monitor_materialgroupids
     * @param  array<string>  $case_keywords
     * @param  array<string>  $monitor_keywords
     * @param  string  $unmatched_policy  'skip' | 'case' | 'monitor'
     * @param  array{case: string, monitor: string}  $pair_asset_code_suffix
     */
    public function __construct(
        public string $mode,
        public ?AssetType $single_type = null,
        public array $case_materialgroupids = [],
        public array $monitor_materialgroupids = [],
        public array $case_keywords = [],
        public array $monitor_keywords = [],
        public string $unmatched_policy = 'skip',
        public array $pair_asset_code_suffix = ['case' => '-C', 'monitor' => '-M'],
    ) {}

    public static function fromArray(array $data): self
    {
        $defaults = config('mis_import.split_defaults', []);

        return new self(
            mode: $data['mode'] ?? $defaults['mode'] ?? 'rules',
            single_type: isset($data['single_type'])
                ? AssetType::from($data['single_type'])
                : null,
            case_materialgroupids: (array) ($data['case_materialgroupids'] ?? $defaults['case_materialgroupids'] ?? []),
            monitor_materialgroupids: (array) ($data['monitor_materialgroupids'] ?? $defaults['monitor_materialgroupids'] ?? []),
            case_keywords: (array) ($data['case_keywords'] ?? $defaults['case_keywords'] ?? []),
            monitor_keywords: (array) ($data['monitor_keywords'] ?? $defaults['monitor_keywords'] ?? []),
            unmatched_policy: $data['unmatched_policy'] ?? $defaults['unmatched_policy'] ?? 'skip',
            pair_asset_code_suffix: $data['pair_asset_code_suffix'] ?? $defaults['pair_asset_code_suffix'] ?? ['case' => '-C', 'monitor' => '-M'],
        );
    }
}
