<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ApprovalQueue\ApprovalQueueResource;
use App\Filament\Resources\ApprovalQueue\Tables\ApprovalQueueTable;
use App\Models\ApprovalQueueEntry;
use App\Models\DisposalRequest;
use App\Models\MovementRequest;
use App\Services\ReviewDisposalRequest;
use App\Services\ReviewMovementRequest;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingApprovalsTable extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return ApprovalQueueTable::configure($table)
            ->heading('คิวอนุมัติรอดำเนินการ')
            ->description('คำขอย้ายตำแหน่งและจำหน่ายที่ต้องพิจารณา')
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->headerActions([
                Action::make('viewAll')
                    ->label('ดูทั้งหมด')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(ApprovalQueueResource::getUrl())
                    ->color('gray'),
            ])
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
                        $approver = auth()->user();

                        match ($record->approval_type) {
                            'movement' => ReviewMovementRequest::approve(
                                MovementRequest::query()->findOrFail($record->id),
                                $approver,
                                $data['review_note'] ?? null,
                            ),
                            'disposal' => ReviewDisposalRequest::approve(
                                DisposalRequest::query()->findOrFail($record->id),
                                $approver,
                                $data['review_note'] ?? null,
                            ),
                            default => null,
                        };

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
                        $approver = auth()->user();

                        match ($record->approval_type) {
                            'movement' => ReviewMovementRequest::reject(
                                MovementRequest::query()->findOrFail($record->id),
                                $approver,
                                $data['review_note'] ?? null,
                            ),
                            'disposal' => ReviewDisposalRequest::reject(
                                DisposalRequest::query()->findOrFail($record->id),
                                $approver,
                                $data['review_note'] ?? null,
                            ),
                            default => null,
                        };

                        Notification::make()
                            ->title('ปฏิเสธคำขอแล้ว')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
