<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BuildingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code'      => strtoupper($this->faker->lexify('BLDG-???')),
            'name'      => 'อาคาร ' . $this->faker->word(),
            'is_active' => true,
        ];
    }
}
