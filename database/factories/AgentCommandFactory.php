<?php

namespace Database\Factories;

use App\Enums\AgentCommandStatus;
use App\Enums\AgentCommandType;
use App\Models\AgentCommand;
use App\Models\AgentDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgentCommand>
 */
class AgentCommandFactory extends Factory
{
    public function definition(): array
    {
        return [
            'agent_device_id' => AgentDevice::factory(),
            'type' => AgentCommandType::Lock,
            'payload' => [],
            'status' => AgentCommandStatus::Pending,
            'issued_by' => User::factory()->admin(),
            'expires_at' => now()->addMinutes(10),
        ];
    }

    public function sent(): static
    {
        return $this->state(['status' => AgentCommandStatus::Sent, 'delivered_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }
}
