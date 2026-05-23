<?php

namespace Database\Factories;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_code'    => 'ASSET-' . strtoupper(Str::random(6)),
            'type'          => $this->faker->randomElement(AssetType::cases())->value,
            'brand'         => $this->faker->randomElement(['Dell', 'HP', 'Lenovo', 'Samsung']),
            'model'         => $this->faker->bothify('Model-##??'),
            'serial_number' => strtoupper(Str::random(10)),
            'status'        => AssetStatus::InService->value,
            'qr_token'      => (string) Str::uuid(),
            'registered_at' => now(),
        ];
    }

    public function caseUnit(): static
    {
        return $this->state(['type' => AssetType::CaseUnit->value]);
    }

    public function monitor(): static
    {
        return $this->state(['type' => AssetType::Monitor->value]);
    }

    public function damaged(): static
    {
        return $this->state(['status' => AssetStatus::Damaged->value]);
    }
}
