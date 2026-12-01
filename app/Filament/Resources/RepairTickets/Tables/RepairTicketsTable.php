<?php

namespace App\Filament\Resources\RepairTickets\Tables;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Models\RepairTicket;
use App\Services\CompleteRepairTicket;
use App\Services\StartRepairTicket;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RepairTicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['asset', 'equipment', 'desk.room.building']))
            ->columns([
                TextColumn::make('ticket_no')
                    ->label('หมายเลขใบงาน')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('subject_code')
                    ->label('รหัสครุภัณฑ์')
                    ->placeholder('—')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where(fn (Builder $q) => $q
                            ->whereHas('asset', fn (Builder $a) => $a->where('asset_code', 'like', "%{$search}%"))
                            ->orWhereHas('equipment', fn (Builder $e) => $e->where('asset_code', 'like', "%{$search}%")))),
                TextColumn::make('subject_label')
                    ->label('ประเภท')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('symptom')
                    ->label('อาการ')
                    ->limit(60)
                    ->tooltip(fn ($state) => $state),
                TextColumn::make('desk')
                    ->label('โต๊ะที่แจ้ง')
                    ->getStateUsing(fn (RepairTicket $record): string => $record->desk
                        ? $record->desk->locationLabel()
                        : '—'
                    ),
                TextColumn::make('source')
                    ->label('แหล่งที่มา')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reporter_name')
                    ->label('ผู้แจ้ง')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('assignee.name')
                    ->label('ช่างผู้รับผิดชอบ')
                    ->placeholder('—'),
                TextColumn::make('reported_at')
                    ->label('แจ้งเมื่อ')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn (RepairTicketStatus $state): string => $state->label())
                    ->color(fn (RepairTicketStatus $state): string => match ($state) {
                        RepairTicketStatus::Reported => 'warning',
                        RepairTicketStatus::InProgress => 'info',
                        RepairTicketStatus::Completed => 'success',
                        RepairTicketStatus::Cancelled => 'gray',
                    }),
            ])
            ->defaultSort('reported_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('สถานะ')
                    ->options([
                        RepairTicketStatus::Reported->value => RepairTicketStatus::Reported->label(),
                        RepairTicketStatus::InProgress->value => RepairTicketStatus::InProgress->label(),
                        RepairTicketStatus::Completed->value => RepairTicketStatus::Completed->label(),
                        RepairTicketStatus::Cancelled->value => RepairTicketStatus::Cancelled->label(),
                    ]),
            ])
            ->recordActions([
                // EditAction::make()->label('จัดการ'),
                // ActionGroup::make([
                Action::make('startRepair')
                    ->label('เริ่มซ่อม')
                    ->icon(Heroicon::OutlinedWrenchScrewdriver)
                    ->color('info')
                    ->visible(fn ($record) => $record->status === RepairTicketStatus::Reported)
                    ->requiresConfirmation()
                    ->action(function (RepairTicket $record): void {
                        StartRepairTicket::start($record);
                        $record->refresh();

                        Notification::make()
                            ->title('เปลี่ยนสถานะเป็น "กำลังซ่อม" แล้ว')
                            ->success()
                            ->send();
                    }),
                Action::make('completeRepair')
                    ->label('ปิดงานซ่อม')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (RepairTicket $record) => $record->status->isOpen())
                    ->modalHeading('บันทึกปิดงานซ่อม')
                    ->modalWidth('lg')
                    ->schema([
                        Textarea::make('actions_taken')
                            ->label('สิ่งที่แก้ไข')
                            ->required()
                            ->rows(3),
                        Textarea::make('parts_used')
                            ->label('อะไหล่ที่ใช้')
                            ->rows(2),
                        TextInput::make('cost')
                            ->label('ค่าใช้จ่าย')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('บาท'),
                        Select::make('status_after')
                            ->label('สถานะครุภัณฑ์หลังซ่อม')
                            ->options(array_combine(
                                array_column(AssetStatus::cases(), 'value'),
                                array_map(fn ($s) => $s->label(), AssetStatus::cases()),
                            ))
                            ->default(AssetStatus::InService->value)
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (RepairTicket $record, array $data): void {
                        $statusAfter = AssetStatus::from($data['status_after']);

                        CompleteRepairTicket::complete(
                            ticket: $record,
                            actionsTaken: $data['actions_taken'],
                            partsUsed: $data['parts_used'] ?? null,
                            cost: isset($data['cost']) && $data['cost'] !== '' ? (float) $data['cost'] : null,
                            statusAfter: $statusAfter,
                            repairedBy: auth()->id(),
                        );

                        $record->refresh();

                        Notification::make()
                            ->title('ปิดงานซ่อมเรียบร้อยแล้ว')
                            ->success()
                            ->send();
                    })
                    ->modalFooterActions(fn ($action) => [
                        $action->getModalSubmitAction()->color('primary'),
                        $action->getModalCancelAction()->color('gray'),
                    ]),
                // ]),
            ]);
    }
}
