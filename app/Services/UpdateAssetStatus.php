<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\Asset;

class UpdateAssetStatus
{
    public static function update(Asset $asset, AssetStatus $newStatus): void
    {
        $data = ['status' => $newStatus];

        if ($newStatus === AssetStatus::Disposed) {
            $data['disposed_at'] = now();
        }

        $asset->update($data);
    }
}
