<?php

namespace Database\Factories;

use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_code' => 'EQ-'.strtoupper(Str::random(8)),
            'category' => EquipmentCategory::Other->value,
            'name' => $this->faker->words(2, true),
            'brand' => $this->faker->randomElement(['Cisco', 'HP', 'Epson', 'Canon']),
            'model' => $this->faker->bothify('Model-##??'),
            'serial_number' => strtoupper(Str::random(10)),
            'status' => AssetStatus::InService->value,
            'qr_token' => (string) Str::uuid(),
            'registered_at' => now(),
        ];
    }

    public function network(): static
    {
        return $this->state([
            'category' => EquipmentCategory::Network->value,
            'name' => 'Switch',
        ]);
    }

    public function printer(): static
    {
        return $this->state([
            'category' => EquipmentCategory::Printer->value,
            'name' => 'เครื่องพิมพ์',
        ]);
    }

    public function display(): static
    {
        return $this->state([
            'category' => EquipmentCategory::Display->value,
            'name' => 'โปรเจคเตอร์',
        ]);
    }

    public function damaged(): static
    {
        return $this->state(['status' => AssetStatus::Damaged->value]);
    }
}
