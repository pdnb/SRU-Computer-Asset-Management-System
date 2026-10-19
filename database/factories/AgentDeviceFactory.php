<?php

namespace Database\Factories;

use App\Models\AgentDevice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AgentDevice>
 */
class AgentDeviceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_code_reported' => 'ASSET-'.strtoupper(Str::random(6)),
            'token_hash' => AgentDevice::hashToken(Str::random(64)),
            'hostname' => 'LAB-'.strtoupper($this->faker->bothify('??##')),
            'bios_serial' => strtoupper(Str::random(10)),
            'manufacturer' => $this->faker->randomElement(['Dell Inc.', 'HP', 'LENOVO']),
            'model' => $this->faker->bothify('OptiPlex ####'),
            'cpu' => 'Intel(R) Core(TM) i5-12500',
            'ram_mb' => 16384,
            'os_name' => 'Microsoft Windows 11 Pro',
            'os_version' => '10.0.22631',
            'agent_version' => '1.0.0',
            'last_seen_at' => now(),
        ];
    }

    public function offline(): static
    {
        return $this->state(['last_seen_at' => now()->subHour()]);
    }

    public function revoked(): static
    {
        return $this->state(['revoked_at' => now()]);
    }

    /** กำหนด token ที่รู้ค่า เพื่อใช้ยิง API ในเทสต์ */
    public function withToken(string $plainToken): static
    {
        return $this->state(['token_hash' => AgentDevice::hashToken($plainToken)]);
    }
}
