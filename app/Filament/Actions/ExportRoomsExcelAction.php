<?php

namespace App\Filament\Actions;

use App\Support\RoomListQuery;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Livewire\Component;

class ExportRoomsExcelAction
{
    public static function make(): Action
    {
        return Action::make('exportExcel')
            ->label('Export Excel')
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
                $filters = RoomListQuery::filtersFromTableState(
                    $livewire->tableFilters ?? null,
                );

                $livewire->redirect(route('admin.rooms.export-excel', array_filter([
                    'type' => $data['type'],
                    'building_id' => $filters['building_id'],
                    'is_active' => $filters['is_active'],
                    'trashed' => $filters['trashed'],
                ], fn (mixed $value): bool => $value !== null && $value !== '')), navigate: false);
            });
    }
}
