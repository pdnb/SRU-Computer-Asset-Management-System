<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\EquipmentImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentImage>
 */
class EquipmentImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'path' => EquipmentImage::DIRECTORY.'/'.$this->faker->uuid().'.jpg',
            'sort_order' => 0,
        ];
    }
}
