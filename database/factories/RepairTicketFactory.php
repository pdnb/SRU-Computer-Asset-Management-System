<?php

namespace Database\Factories;

use App\Enums\RepairTicketSource;
use App\Enums\RepairTicketStatus;
use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

class RepairTicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_no'   => 'RT-' . now()->format('Ymd') . '-' . str_pad((string) $this->faker->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'asset_id'    => Asset::factory()->caseUnit(),
            'status'      => RepairTicketStatus::Reported->value,
            'source'      => RepairTicketSource::PublicDeskQr->value,
            'symptom'     => $this->faker->sentence(),
            'reported_at' => now(),
        ];
    }
}
