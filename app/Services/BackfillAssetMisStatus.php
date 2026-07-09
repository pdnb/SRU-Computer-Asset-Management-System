<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\MisAsset;
use App\Support\MisAssetStatus;
use Illuminate\Support\Collection;

class BackfillAssetMisStatus
{
    public function run(bool $dryRun = false, bool $onlyMissing = true, int $chunkSize = 100): BackfillAssetMisStatusResult
    {
        $updated = 0;
        $skipped = 0;
        /** @var list<string> $errors */
        $errors = [];

        $query = Asset::query()->whereNotNull('mis_asset_id');

        if ($onlyMissing) {
            $query->whereNull('mis_status');
        }

        $query->chunkById($chunkSize, function (Collection $assets) use ($dryRun, &$updated, &$skipped, &$errors): void {
            $misAssetIds = $assets->pluck('mis_asset_id')->unique()->filter()->values()->all();

            if ($misAssetIds === []) {
                return;
            }

            try {
                $statusByMisId = MisAsset::query()
                    ->whereIn('assetid', $misAssetIds)
                    ->pluck('assetstatus', 'assetid');
            } catch (\Exception $e) {
                $errors[] = $e->getMessage();

                return;
            }

            foreach ($assets as $asset) {
                $misStatus = MisAssetStatus::normalize($statusByMisId[$asset->mis_asset_id] ?? null);

                if ($misStatus === null) {
                    $skipped++;

                    continue;
                }

                if (! $dryRun) {
                    $asset->update(['mis_status' => $misStatus]);
                }

                $updated++;
            }
        });

        return new BackfillAssetMisStatusResult(
            updated: $updated,
            skipped: $skipped,
            errors: $errors,
        );
    }
}
