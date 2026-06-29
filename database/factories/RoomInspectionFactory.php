<?php

namespace Database\Factories;

use App\Enums\RoomInspectionStatus;
use App\Models\Room;
use App\Models\RoomInspection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomInspection>
 */
class RoomInspectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'inspector_id' => User::factory()->staff(),
            'status' => RoomInspectionStatus::InProgress,
            'started_at' => now(),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => RoomInspectionStatus::Completed,
            'completed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => RoomInspectionStatus::Cancelled,
            'cancelled_by' => User::factory()->admin(),
            'cancel_reason' => 'ยกเลิกเพื่อทดสอบ',
        ]);
    }
}
