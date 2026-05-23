<?php

namespace App\Filament\Resources\RepairTickets\Pages;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Filament\Resources\RepairTickets\RepairTicketResource;
use App\Services\CompleteRepairTicket;
use App\Services\StartRepairTicket;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EditRepairTicket extends EditRecord
{
    protected static string $resource = RepairTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('startRepair')
                ->label('เริ่มซ่อม')
                ->icon(Heroicon::OutlinedWrenchScrewdriver)
                ->color('info')
                ->visible(fn () => $this->record->status === RepairTicketStatus::Reported)
                ->action(function (): void {
                    StartRepairTicket::start($this->record);
                    $this->record->refresh();

                    Notification::make()
                        ->title('เปลี่ยนสถานะเป็น "กำลังซ่อม" แล้ว')
                        ->success()
                        ->send();
                }),

            Action::make('completeRepair')
                ->label('ปิดงานซ่อม')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn () => $this->record->status->isOpen())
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
                        ->label('ค่าใช้จ่าย (บาท)')
                        ->numeric()
                        ->minValue(0),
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
                ->action(function (array $data): void {
                    $statusAfter = AssetStatus::from($data['status_after']);

                    CompleteRepairTicket::complete(
                        ticket: $this->record,
                        actionsTaken: $data['actions_taken'],
                        partsUsed: $data['parts_used'] ?? null,
                        cost: isset($data['cost']) && $data['cost'] !== '' ? (float) $data['cost'] : null,
                        statusAfter: $statusAfter,
                        repairedBy: auth()->id(),
                    );

                    $this->record->refresh();

                    Notification::make()
                        ->title('ปิดงานซ่อมเรียบร้อยแล้ว')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }
}
