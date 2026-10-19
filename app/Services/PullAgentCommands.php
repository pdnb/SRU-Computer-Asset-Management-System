<?php

namespace App\Services;

use App\Enums\AgentCommandStatus;
use App\Models\AgentCommand;
use App\Models\AgentDevice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** agent ดึงคำสั่งที่รออยู่ — คำสั่งที่ดึงไปแล้วจะเปลี่ยนเป็น "ส่งถึงเครื่องแล้ว" จึงไม่ถูกส่งซ้ำ */
class PullAgentCommands
{
    /**
     * @return Collection<int, AgentCommand>
     */
    public static function for(AgentDevice $device): Collection
    {
        $device->commands()
            ->where('status', AgentCommandStatus::Pending)
            ->where('expires_at', '<=', now())
            ->update(['status' => AgentCommandStatus::Expired, 'updated_at' => now()]);

        return DB::transaction(function () use ($device) {
            $commands = $device->commands()
                ->deliverable()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($commands->isNotEmpty()) {
                AgentCommand::query()
                    ->whereKey($commands->modelKeys())
                    ->update(['status' => AgentCommandStatus::Sent, 'delivered_at' => now(), 'updated_at' => now()]);
            }

            return $commands;
        });
    }
}
