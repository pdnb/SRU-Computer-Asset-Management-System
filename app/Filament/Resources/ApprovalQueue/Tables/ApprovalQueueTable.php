<?php

namespace App\Filament\Resources\ApprovalQueue\Tables;

use App\Models\ApprovalQueueEntry;
use App\Models\DisposalRequest;
use App\Models\MovementRequest;
use App\Services\ReviewDisposalRequest;
use App\Services\ReviewMovementRequest;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ApprovalQueueTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(fn () => ApprovalQueueEntry::pendingQuery())
            ->emptyStateHeading('ไม่มีคำขอรออนุมัติ')
            ->emptyStateDescription('คำขอย้ายตำแหน่งและจำหน่ายที่รอดำเนินการจะแสดงที่นี่')
            ->columns([
                TextColumn::make('approval_type')
                    ->label('ประเภท')
                    ->formatStateUsing(fn (ApprovalQueueEntry $record): string => $record->typeLabel())
                    ->badge()
                    ->color(fn (ApprovalQueueEntry $record): string => match ($record->approval_type) {
                        'movement' => 'info',
                        'disposal' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('asset.asset_code')
                    ->label('รหัสครุภัณฑ์')
                    ->searchable(),
                TextColumn::make('asset.type')
                    ->label('ชนิด')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—'),
                TextColumn::make('reason')
                    ->label('เหตุผล')
                    ->limit(80)
                    ->tooltip(fn ($state) => $state),
                TextColumn::make('requester.name')
                    ->label('ผู้ขอ')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('ยื่นเมื่อ')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('approve')
                    ->label('อนุมัติ')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('อนุมัติคำขอ')
                    ->schema([
                        Textarea::make('review_note')
                            ->label('หมายเหตุ (ถ้ามี)')
                            ->rows(2),
                    ])
                    ->action(function (ApprovalQueueEntry $record, array $data): void {
                        static::approve($record, $data['review_note'] ?? null);

                        Notification::make()
                            ->title('อนุมัติคำขอเรียบร้อยแล้ว')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('ปฏิเสธ')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('ปฏิเสธคำขอ')
                    ->schema([
                        Textarea::make('review_note')
                            ->label('เหตุผลในการปฏิเสธ')
                            ->rows(2),
                    ])
                    ->action(function (ApprovalQueueEntry $record, array $data): void {
                        static::reject($record, $data['review_note'] ?? null);

                        Notification::make()
                            ->title('ปฏิเสธคำขอแล้ว')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    private static function approve(ApprovalQueueEntry $record, ?string $note): void
    {
        $approver = auth()->user();

        match ($record->approval_type) {
            'movement' => ReviewMovementRequest::approve(
                MovementRequest::query()->findOrFail($record->id),
                $approver,
                $note,
            ),
            'disposal' => ReviewDisposalRequest::approve(
                DisposalRequest::query()->findOrFail($record->id),
                $approver,
                $note,
            ),
            default => null,
        };
    }

    private static function reject(ApprovalQueueEntry $record, ?string $note): void
    {
        $approver = auth()->user();

        match ($record->approval_type) {
            'movement' => ReviewMovementRequest::reject(
                MovementRequest::query()->findOrFail($record->id),
                $approver,
                $note,
            ),
            'disposal' => ReviewDisposalRequest::reject(
                DisposalRequest::query()->findOrFail($record->id),
                $approver,
                $note,
            ),
            default => null,
        };
    }
}
