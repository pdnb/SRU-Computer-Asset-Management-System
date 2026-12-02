<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\EquipmentImage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SyncEquipmentImages
{
    /**
     * ทำให้รูปภาพของครุภัณฑ์ตรงกับรายการที่ส่งมา: ไฟล์ใหม่จะถูกบันทึก, path เดิมที่อยู่ในรายการจะคงไว้พร้อมลำดับใหม่,
     * ส่วนรูปที่ไม่อยู่ในรายการจะถูกลบทั้งแถวและไฟล์
     *
     * @param  array<int, TemporaryUploadedFile|string>|TemporaryUploadedFile|string|null  $items
     */
    public static function sync(Equipment $equipment, array|TemporaryUploadedFile|string|null $items): void
    {
        $items = array_values(Arr::wrap($items));

        DB::transaction(function () use ($equipment, $items) {
            $existingImagesByPath = $equipment->images()->get()->keyBy('path');
            $keptImageIds = [];

            foreach ($items as $position => $item) {
                if ($item instanceof TemporaryUploadedFile) {
                    $keptImageIds[] = $equipment->images()->create([
                        'path' => self::storeUploadedFile($item),
                        'sort_order' => $position,
                    ])->id;

                    continue;
                }

                $image = is_string($item) ? $existingImagesByPath->get($item) : null;

                if (! $image) {
                    continue;
                }

                if ($image->sort_order !== $position) {
                    $image->update(['sort_order' => $position]);
                }

                $keptImageIds[] = $image->id;
            }

            $equipment->images()
                ->whereNotIn('id', $keptImageIds)
                ->get()
                ->each(fn (EquipmentImage $image) => $image->delete());
        });
    }

    private static function storeUploadedFile(TemporaryUploadedFile $file): string
    {
        return $file->storeAs(
            EquipmentImage::DIRECTORY,
            Str::ulid().'.'.$file->guessExtension(),
            ['disk' => EquipmentImage::DISK],
        );
    }
}
