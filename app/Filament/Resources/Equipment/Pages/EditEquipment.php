<?php

namespace App\Filament\Resources\Equipment\Pages;

use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Support\PrintQrRecordActions;
use App\Services\MoveEquipment;
use App\Support\EquipmentPlaceOptions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditEquipment extends EditRecord
{
    protected static string $resource = EquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...PrintQrRecordActions::forEquipment($this->record->id),

            Action::make('moveEquipment')
                ->label('ย้ายตำแหน่ง')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color('gray')
                ->modalHeading('ย้ายตำแหน่งครุภัณฑ์')
                ->modalWidth('lg')
                ->schema([
                    Select::make('place')
                        ->label('ตำแหน่งปลายทาง')
                        ->options(fn (): array => EquipmentPlaceOptions::options())
                        ->required()
                        ->searchable()
                        ->native(false),
                    Textarea::make('reason')
                        ->label('เหตุผลการย้าย')
                        ->required()
                        ->rows(2)
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    MoveEquipment::move(
                        $this->record,
                        EquipmentPlaceOptions::find($data['place']),
                        $data['reason'],
                        auth()->user(),
                    );

                    Notification::make()
                        ->title('ย้ายตำแหน่งสำเร็จ')
                        ->success()
                        ->send();

                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->record]), navigate: true);
                }),

            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['place'] = $this->record->placeKey();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return EquipmentPlaceOptions::applyToFormData($data);
    }
}
