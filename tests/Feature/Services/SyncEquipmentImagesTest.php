<?php

namespace Tests\Feature\Services;

use App\Models\Equipment;
use App\Models\EquipmentImage;
use App\Services\SyncEquipmentImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncEquipmentImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(EquipmentImage::DISK);
    }

    public function test_null_or_empty_items_remove_all_images_and_files(): void
    {
        $equipment = Equipment::factory()->create();
        $image = EquipmentImage::factory()->for($equipment)->create();
        Storage::disk(EquipmentImage::DISK)->put($image->path, 'bytes');

        SyncEquipmentImages::sync($equipment, null);

        $this->assertDatabaseCount('equipment_images', 0);
        Storage::disk(EquipmentImage::DISK)->assertMissing($image->path);
    }

    public function test_unknown_paths_are_ignored_and_do_not_attach_foreign_files(): void
    {
        $equipment = Equipment::factory()->create();
        $otherImage = EquipmentImage::factory()->create();

        SyncEquipmentImages::sync($equipment, [$otherImage->path, 'equipment-images/not-a-real-file.jpg']);

        $this->assertDatabaseCount('equipment_images', 1);
        $this->assertSame($otherImage->id, EquipmentImage::query()->value('id'));
        $this->assertCount(0, $equipment->images()->get());
    }

    public function test_existing_images_keep_their_order_from_the_submitted_list(): void
    {
        $equipment = Equipment::factory()->create();
        $first = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 0]);
        $second = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 1]);

        SyncEquipmentImages::sync($equipment, [$second->path, $first->path]);

        $this->assertSame([$second->id, $first->id], $equipment->images()->pluck('id')->all());
    }
}
