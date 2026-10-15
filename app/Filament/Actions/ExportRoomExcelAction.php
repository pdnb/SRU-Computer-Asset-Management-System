<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

class ExportRoomExcelAction
{
    public static function make(): Action
    {
        return Action::make('exportExcel')
            ->label('Export')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->modalHeading('Export Excel')
            ->modalSubmitActionLabel('ดาวน์โหลด')
            ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
            ->schema([
                Select::make('type')
                    ->label('ประเภทข้อมูล')
                    ->options([
                        'desks' => 'โต๊ะ',
                        'assets' => 'ครุภัณฑ์',
                    ])
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data, Component $livewire): void {
                $livewire->redirect(route('admin.rooms.export-excel', [
                    'type' => $data['type'],
                    'room_id' => $livewire->getRecord()->getKey(),
                ]), navigate: false);
            });
    }
}
