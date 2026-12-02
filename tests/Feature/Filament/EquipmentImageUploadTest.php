<?php

namespace Tests\Feature\Filament;

use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Models\Equipment;
use App\Models\EquipmentImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EquipmentImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(EquipmentImage::DISK);
    }

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    public function test_admin_can_upload_multiple_images_when_creating_equipment(): void
    {
        Livewire::actingAs($this->makeAdmin())
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'OTH-IMG-1',
                'category' => EquipmentCategory::Other->value,
                'name' => 'ตู้เซฟ',
                'status' => AssetStatus::InService->value,
                'images' => [
                    UploadedFile::fake()->image('front.jpg'),
                    UploadedFile::fake()->image('side.png'),
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $equipment = Equipment::query()->where('asset_code', 'OTH-IMG-1')->firstOrFail();

        $this->assertCount(2, $equipment->images);
        $this->assertSame([0, 1], $equipment->images->pluck('sort_order')->all());

        foreach ($equipment->images as $image) {
            $this->assertStringStartsWith(EquipmentImage::DIRECTORY.'/', $image->path);
            Storage::disk(EquipmentImage::DISK)->assertExists($image->path);
        }
    }

    public function test_edit_form_is_prefilled_with_existing_image_paths(): void
    {
        $equipment = Equipment::factory()->create();
        $first = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 0]);
        $second = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 1]);

        Livewire::actingAs($this->makeAdmin())
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->assertFormSet(['images' => [$first->path, $second->path]]);
    }

    public function test_removing_an_image_on_edit_deletes_the_row_and_file(): void
    {
        $equipment = Equipment::factory()->create();
        $kept = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 0]);
        $removed = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 1]);
        Storage::disk(EquipmentImage::DISK)->put($kept->path, 'kept');
        Storage::disk(EquipmentImage::DISK)->put($removed->path, 'removed');

        Livewire::actingAs($this->makeAdmin())
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->fillForm(['images' => [$kept->path]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('equipment_images', ['id' => $kept->id]);
        $this->assertDatabaseMissing('equipment_images', ['id' => $removed->id]);
        Storage::disk(EquipmentImage::DISK)->assertExists($kept->path);
        Storage::disk(EquipmentImage::DISK)->assertMissing($removed->path);
    }

    public function test_reordering_existing_images_is_saved_on_edit(): void
    {
        $equipment = Equipment::factory()->create();
        $first = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 0]);
        $second = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 1]);

        Livewire::actingAs($this->makeAdmin())
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->fillForm(['images' => [$second->path, $first->path]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0, $second->fresh()->sort_order);
        $this->assertSame(1, $first->fresh()->sort_order);
    }

    public function test_new_image_is_added_on_edit_while_existing_images_are_kept(): void
    {
        $equipment = Equipment::factory()->create();
        $existing = EquipmentImage::factory()->for($equipment)->create(['sort_order' => 0]);
        Storage::disk(EquipmentImage::DISK)->put($existing->path, 'bytes');

        Livewire::actingAs($this->makeAdmin())
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->fillForm(['images' => [$existing->path, UploadedFile::fake()->image('new.jpg')]])
            ->call('save')
            ->assertHasNoFormErrors();

        $equipment->refresh();
        $this->assertCount(2, $equipment->images);
        $this->assertDatabaseHas('equipment_images', ['id' => $existing->id]);

        $newImage = $equipment->images->firstWhere('id', '!=', $existing->id);
        $this->assertNotNull($newImage);
        Storage::disk(EquipmentImage::DISK)->assertExists($newImage->path);
        Storage::disk(EquipmentImage::DISK)->assertExists($existing->path);
    }

    public function test_non_image_file_is_rejected(): void
    {
        Livewire::actingAs($this->makeAdmin())
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'OTH-IMG-2',
                'category' => EquipmentCategory::Other->value,
                'name' => 'เอกสาร',
                'status' => AssetStatus::InService->value,
                'images' => [UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf')],
            ])
            ->call('create')
            ->assertHasFormErrors(['images']);

        $this->assertDatabaseMissing('equipment', ['asset_code' => 'OTH-IMG-2']);
        $this->assertDatabaseCount('equipment_images', 0);
    }

    public function test_image_larger_than_five_megabytes_is_rejected(): void
    {
        Livewire::actingAs($this->makeAdmin())
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'OTH-IMG-3',
                'category' => EquipmentCategory::Other->value,
                'name' => 'รูปใหญ่เกิน',
                'status' => AssetStatus::InService->value,
                'images' => [UploadedFile::fake()->image('huge.jpg')->size(5121)],
            ])
            ->call('create')
            ->assertHasFormErrors(['images']);

        $this->assertDatabaseMissing('equipment', ['asset_code' => 'OTH-IMG-3']);
    }

    public function test_deleting_an_image_row_removes_its_file(): void
    {
        $image = EquipmentImage::factory()->create();
        Storage::disk(EquipmentImage::DISK)->put($image->path, 'bytes');

        $image->delete();

        Storage::disk(EquipmentImage::DISK)->assertMissing($image->path);
    }

    public function test_force_deleting_equipment_removes_its_images_and_files(): void
    {
        $equipment = Equipment::factory()->create();
        $images = EquipmentImage::factory()->for($equipment)->count(2)->create();
        foreach ($images as $image) {
            Storage::disk(EquipmentImage::DISK)->put($image->path, 'bytes');
        }

        $equipment->forceDelete();

        $this->assertDatabaseCount('equipment_images', 0);
        foreach ($images as $image) {
            Storage::disk(EquipmentImage::DISK)->assertMissing($image->path);
        }
    }
}
