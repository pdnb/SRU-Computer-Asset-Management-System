<?php

namespace App\Services;

use App\Enums\AgentCommandStatus;
use App\Models\AgentCommand;
use RuntimeException;

/** agent รายงานผลการทำคำสั่ง */
class CompleteAgentCommand
{
    public static function complete(AgentCommand $command, bool $succeeded, ?string $result): void
    {
        if ($command->status !== AgentCommandStatus::Sent) {
            throw new RuntimeException('คำสั่งนี้ไม่ได้อยู่ในสถานะรอผล');
        }

        $command->update([
            'status' => $succeeded ? AgentCommandStatus::Succeeded : AgentCommandStatus::Failed,
            'result' => $result !== null ? mb_substr($result, 0, 2000) : null,
            'completed_at' => now(),
        ]);
    }

    public static function cancel(AgentCommand $command): void
    {
        if (! $command->isPending()) {
            throw new RuntimeException('ยกเลิกได้เฉพาะคำสั่งที่ยังไม่ถูกส่งถึงเครื่อง');
        }

        $command->update(['status' => AgentCommandStatus::Cancelled, 'completed_at' => now()]);
    }
}
