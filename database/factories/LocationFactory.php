<?php

namespace Database\Factories;

use App\Enums\LocationType;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'building_id' => null,
            'code' => strtoupper($this->faker->unique()->lexify('LOC-?????')),
            'name' => 'สถานที่ '.$this->faker->word(),
            'type' => LocationType::Other->value,
            'is_active' => true,
        ];
    }

    public function serverRoom(): static
    {
        return $this->state([
            'type' => LocationType::ServerRoom->value,
            'name' => 'ห้อง Server',
        ]);
    }
}
