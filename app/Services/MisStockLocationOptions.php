<?php

namespace App\Services;

use App\Models\MisStockLocation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class MisStockLocationOptions
{
    /**
     * @return array<string, string> slcode => "slcode — slname"
     */
    public function forSelect(): array
    {
        $cacheKey = config('mis_import.stocklocation_cache_key', 'mis.stocklocation.options');
        $ttl = (int) config('mis_import.stocklocation_cache_ttl', 3600);

        try {
            return Cache::remember($cacheKey, $ttl, fn (): array => $this->fetchFromPromis());
        } catch (Throwable $exception) {
            Log::warning('Unable to load PROMIS stock locations.', [
                'exception' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * @param  Collection<int, MisStockLocation>  $locations
     * @return array<string, string>
     */
    public function buildOptions(Collection $locations): array
    {
        return $locations
            ->mapWithKeys(fn (MisStockLocation $location): array => [
                $location->slcode => trim($location->slcode).' — '.$location->slname,
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function fetchFromPromis(): array
    {
        return $this->buildOptions(
            MisStockLocation::query()
                ->orderBy('sortby')
                ->orderBy('slcode')
                ->get(['slcode', 'slname']),
        );
    }
}
