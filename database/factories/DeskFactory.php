<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DeskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'desk_number' => $this->faker->unique()->numberBetween(1, 50),
            'label' => null,
            'asset_code' => null,
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ];
    }

    public function withAssetCode(?string $assetCode = null): static
    {
        return $this->state(fn (): array => [
            'asset_code' => $assetCode ?? 'DESK-'.strtoupper(Str::random(6)),
        ]);
    }
}
