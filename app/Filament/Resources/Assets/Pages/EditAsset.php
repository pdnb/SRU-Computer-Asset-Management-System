<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Filament\Resources\Assets\AssetResource;
use App\Models\Desk;
use App\Models\Room;
use App\Services\MoveAsset;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

class EditAsset extends EditRecord
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printQr')
                ->label('พิมพ์ QR')
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->url(fn () => route('qr.print.asset', $this->record))
                ->openUrlInNewTab(),

            Action::make('moveAsset')
                ->label('ย้ายตำแหน่ง')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color('gray')
                ->modalHeading('ย้ายตำแหน่งครุภัณฑ์')
                ->modalWidth('lg')
                ->schema(fn (): array => $this->buildMoveSchema())
                ->action(function (array $data): void {
                    $toDesk = isset($data['desk_id']) && $data['desk_id'] !== 'storage'
                        ? Desk::find((int) $data['desk_id'])
                        : null;

                    try {
                        MoveAsset::move(
                            asset: $this->record,
                            toDesk: $toDesk,
                            reason: $data['reason'],
                            movedBy: auth()->user(),
                        );

                        Notification::make()
                            ->title('ย้ายตำแหน่งสำเร็จ')
                            ->success()
                            ->send();
                    } catch (RuntimeException $e) {
                        Notification::make()
                            ->title($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    private function buildMoveSchema(): array
    {
        $asset = $this->record;
        $column = $asset->type->deskForeignKey();

        return [
            Select::make('room_id')
                ->label('ห้องปลายทาง')
                ->options(function (): array {
                    $options = ['storage' => 'ถอดออก (คลัง/สำรอง)'];

                    $rooms = Room::query()
                        ->where('is_active', true)
                        ->with('building')
                        ->orderBy('building_id')
                        ->orderBy('ordering')
                        ->get();

                    foreach ($rooms as $room) {
                        $options[$room->id] = "{$room->building->code} / {$room->code} — {$room->name}";
                    }

                    return $options;
                })
                ->required()
                ->live()
                ->native(false),

            Select::make('desk_id')
                ->label('โต๊ะปลายทาง')
                ->options(function (Get $get) use ($asset, $column): array {
                    $roomId = $get('room_id');

                    if (! $roomId || $roomId === 'storage') {
                        return ['storage' => 'ถอดออก (คลัง/สำรอง)'];
                    }

                    return Desk::query()
                        ->where('room_id', (int) $roomId)
                        ->where('is_active', true)
                        ->where(function (Builder $q) use ($column, $asset) {
                            $q->whereNull($column)->orWhere($column, $asset->id);
                        })
                        ->orderBy('desk_number')
                        ->get()
                        ->mapWithKeys(fn (Desk $d) => [$d->id => $d->displayLabel()])
                        ->all();
                })
                ->required()
                ->live()
                ->native(false)
                ->hidden(fn (Get $get): bool => ! $get('room_id')),

            Textarea::make('reason')
                ->label('เหตุผลการย้าย')
                ->required()
                ->rows(2)
                ->maxLength(1000),
        ];
    }
}
