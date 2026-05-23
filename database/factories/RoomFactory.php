<?php

namespace Database\Factories;

use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'building_id'       => Building::factory(),
            'code'              => strtoupper($this->faker->lexify('RM-??')),
            'name'              => 'ห้อง ' . $this->faker->numerify('###'),
            'student_desk_count' => 30,
            'is_active'         => true,
        ];
    }
}
