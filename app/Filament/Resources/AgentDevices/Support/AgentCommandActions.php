<?php

namespace App\Filament\Resources\AgentDevices\Support;

use App\Enums\AgentCommandType;
use App\Models\AgentDevice;
use App\Services\IssueAgentCommand;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

/** ปุ่มสั่งงานเครื่องจากระยะไกล — แสดงเฉพาะผู้ดูแลระบบ */
class AgentCommandActions
{
    public static function group(): ActionGroup
    {
        return ActionGroup::make(array_map(
            fn (AgentCommandType $type) => self::single($type),
            AgentCommandType::cases(),
        ))
            ->label('สั่งงานเครื่อง')
            ->icon(Heroicon::OutlinedCommandLine)
            ->button()
            ->color('primary')
            ->visible(fn (): bool => self::canIssue());
    }

    public static function single(AgentCommandType $type): Action
    {
        return Action::make('command_'.$type->value)
            ->label($type->label())
            ->icon(self::icon($type))
            ->color(in_array($type, [AgentCommandType::Shutdown, AgentCommandType::Restart, AgentCommandType::Logoff], true) ? 'danger' : 'gray')
            ->requiresConfirmation()
            ->modalHeading(fn (AgentDevice $record): string => "{$type->label()} — {$record->hostname}")
            ->modalDescription(self::description($type))
            ->schema(self::schema($type))
            ->visible(fn (AgentDevice $record): bool => self::canIssue()
                && ! $record->isRevoked()
                && ($type->requiresOnlineTarget() ? $record->isOnline() : ! $record->isOnline()))
            ->action(function (AgentDevice $record, array $data) use ($type): void {
                try {
                    IssueAgentCommand::issue($record, $type, auth()->user(), $data);

                    Notification::make()
                        ->title("ส่งคำสั่ง \"{$type->label()}\" แล้ว")
                        ->body('เครื่องจะรับคำสั่งภายในประมาณ '.config('agent.intervals.commands').' วินาที')
                        ->success()
                        ->send();
                } catch (RuntimeException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    /** สั่งงานหลายเครื่องพร้อมกัน เครื่องที่สั่งไม่ได้ (เช่น ออฟไลน์) จะถูกข้าม */
    public static function bulk(AgentCommandType $type): BulkAction
    {
        return BulkAction::make('bulk_'.$type->value)
            ->label($type->label())
            ->icon(self::icon($type))
            ->requiresConfirmation()
            ->modalDescription(self::description($type))
            ->schema(self::schema($type))
            ->visible(fn (): bool => self::canIssue())
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data) use ($type): void {
                $sent = 0;
                $skipped = [];

                foreach ($records as $device) {
                    $eligible = $type->requiresOnlineTarget() ? $device->isOnline() : ! $device->isOnline();

                    if (! $eligible) {
                        $skipped[] = $device->hostname;

                        continue;
                    }

                    try {
                        IssueAgentCommand::issue($device, $type, auth()->user(), $data);
                        $sent++;
                    } catch (RuntimeException) {
                        $skipped[] = $device->hostname;
                    }
                }

                Notification::make()
                    ->title("ส่งคำสั่ง \"{$type->label()}\" {$sent} เครื่อง")
                    ->body($skipped === [] ? null : 'ข้าม '.count($skipped).' เครื่อง: '.implode(', ', array_slice($skipped, 0, 10)))
                    ->color($sent > 0 ? 'success' : 'warning')
                    ->send();
            });
    }

    public static function canIssue(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    private static function schema(AgentCommandType $type): array
    {
        return match (true) {
            $type === AgentCommandType::Message => [
                Textarea::make('message')
                    ->label('ข้อความที่จะแสดงบนหน้าจอ')
                    ->required()
                    ->maxLength(500)
                    ->rows(3),
            ],
            $type->hasDelay() => [
                TextInput::make('delay_seconds')
                    ->label('หน่วงเวลา (วินาที)')
                    ->helperText('ให้ผู้ใช้มีเวลาบันทึกงาน')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(IssueAgentCommand::MAX_DELAY_SECONDS)
                    ->default(60)
                    ->required(),
            ],
            default => [],
        };
    }

    private static function description(AgentCommandType $type): string
    {
        return match ($type) {
            AgentCommandType::Wake => 'ส่ง magic packet ผ่านเครื่องที่ออนไลน์ในวงเครือข่ายเดียวกัน (เครื่องต้องเปิด Wake-on-LAN ใน BIOS)',
            AgentCommandType::Message => 'ข้อความจะเด้งขึ้นบนหน้าจอของผู้ใช้ที่ล็อกอินอยู่',
            default => 'ผู้ใช้หน้าเครื่องจะเห็นข้อความแจ้งเตือนก่อนดำเนินการ และระบบจะบันทึกผู้สั่งไว้ในประวัติ',
        };
    }

    private static function icon(AgentCommandType $type): Heroicon
    {
        return match ($type) {
            AgentCommandType::Shutdown => Heroicon::OutlinedPower,
            AgentCommandType::Restart => Heroicon::OutlinedArrowPath,
            AgentCommandType::Lock => Heroicon::OutlinedLockClosed,
            AgentCommandType::Logoff => Heroicon::OutlinedArrowRightStartOnRectangle,
            AgentCommandType::Message => Heroicon::OutlinedChatBubbleLeftEllipsis,
            AgentCommandType::Wake => Heroicon::OutlinedBolt,
        };
    }
}
