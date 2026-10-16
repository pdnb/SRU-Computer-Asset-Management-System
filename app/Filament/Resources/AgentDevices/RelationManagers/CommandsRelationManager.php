<?php

namespace App\Filament\Resources\AgentDevices\RelationManagers;

use App\Enums\AgentCommandStatus;
use App\Enums\AgentCommandType;
use App\Filament\Resources\AgentDevices\Support\AgentCommandActions;
use App\Models\AgentCommand;
use App\Services\CompleteAgentCommand;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

class CommandsRelationManager extends RelationManager
{
    protected static string $relationship = 'commands';

    protected static ?string $title = 'ประวัติการสั่งงาน';

    protected static ?string $modelLabel = 'คำสั่ง';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function table(Table $table): Table
    {
        $deviceId = $this->getOwnerRecord()->getKey();

        return $table
            ->query(fn (): Builder => AgentCommand::query()
                ->with(['issuer', 'device', 'target'])
                ->where(fn (Builder $q) => $q
                    ->where('agent_device_id', $deviceId)
                    ->orWhere('target_device_id', $deviceId)))
            ->defaultSort('id', 'desc')
            ->poll('15s')
            ->columns([
                TextColumn::make('created_at')
                    ->label('สั่งเมื่อ')
                    ->dateTime('d/m/Y H:i:s'),
                TextColumn::make('type')
                    ->label('คำสั่ง')
                    ->formatStateUsing(fn (AgentCommandType $state): string => $state->label())
                    ->description(fn (AgentCommand $record): ?string => match (true) {
                        $record->type !== AgentCommandType::Wake => $record->payload['message'] ?? null,
                        $record->target_device_id === $deviceId => "ผ่านเครื่อง {$record->device?->hostname}",
                        default => "ปลุกเครื่อง {$record->target?->hostname}",
                    }),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn (AgentCommandStatus $state): string => $state->label())
                    ->color(fn (AgentCommandStatus $state): string => $state->color()),
                TextColumn::make('issuer.name')
                    ->label('ผู้สั่ง'),
                TextColumn::make('completed_at')
                    ->label('เสร็จเมื่อ')
                    ->dateTime('d/m/Y H:i:s')
                    ->placeholder('—'),
                TextColumn::make('result')
                    ->label('ผลลัพธ์')
                    ->limit(60)
                    ->tooltip(fn ($state) => $state)
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('ยกเลิก')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (AgentCommand $record): bool => AgentCommandActions::canIssue() && $record->isPending())
                    ->action(function (AgentCommand $record): void {
                        try {
                            CompleteAgentCommand::cancel($record);
                            Notification::make()->title('ยกเลิกคำสั่งแล้ว')->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }
}
