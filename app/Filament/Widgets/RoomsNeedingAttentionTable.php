<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Rooms\RoomResource;
use App\Models\Room;
use App\Services\AdminDashboardStats;
use App\Services\RoomDeskGridLayout;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RoomsNeedingAttentionTable extends TableWidget
{
    protected static ?int $sort = 5;

    public function table(Table $table): Table
    {
        $roomIds = AdminDashboardStats::roomsNeedingAttention(10)->pluck('id');

        return $table
            ->query(function () use ($roomIds): Builder {
                if ($roomIds->isEmpty()) {
                    return Room::query()->whereRaw('0 = 1');
                }

                $orderCases = $roomIds
                    ->values()
                    ->map(fn (int $id, int $index): string => "WHEN {$id} THEN {$index}")
                    ->implode(' ');

                return Room::query()
                    ->with(['building', 'activeDesks.caseAsset', 'activeDesks.monitorAsset'])
                    ->whereIn('id', $roomIds)
                    ->orderByRaw("CASE id {$orderCases} ELSE 999 END");
            })
            ->heading('ห้องที่ต้องติดตาม')
            ->description('เรียงตามจำนวนโต๊ะวิกฤตและมีปัญหา')
            ->emptyStateHeading('ทุกห้องพร้อมใช้งาน')
            ->emptyStateDescription('ไม่มีห้องที่มีโต๊ะสีเหลืองหรือแดงในขณะนี้')
            ->columns([
                TextColumn::make('name')
                    ->label('ห้อง')
                    ->searchable(),
                TextColumn::make('building.name')
                    ->label('อาคาร'),
                TextColumn::make('desk_counts.green')
                    ->label('พร้อมใช้')
                    ->badge()
                    ->color('success')
                    ->getStateUsing(fn (Room $record): int => $this->deskCounts($record)['green']),
                TextColumn::make('desk_counts.yellow')
                    ->label('มีปัญหา')
                    ->badge()
                    ->color('warning')
                    ->getStateUsing(fn (Room $record): int => $this->deskCounts($record)['yellow']),
                TextColumn::make('desk_counts.red')
                    ->label('วิกฤต')
                    ->badge()
                    ->color('danger')
                    ->getStateUsing(fn (Room $record): int => $this->deskCounts($record)['red']),
            ])
            ->paginated(false)
            ->recordActions([
                Action::make('dashboard')
                    ->label('แดชบอร์ด')
                    ->icon(Heroicon::OutlinedChartBarSquare)
                    ->url(fn (Room $record): string => RoomResource::getUrl('dashboard', ['record' => $record])),
            ]);
    }

    /**
     * @return array{green: int, yellow: int, red: int, gray: int}
     */
    private function deskCounts(Room $record): array
    {
        $ranked = AdminDashboardStats::roomsNeedingAttention(50)
            ->firstWhere('id', $record->id);

        if ($ranked && is_array($ranked->desk_counts)) {
            return $ranked->desk_counts;
        }

        return RoomDeskGridLayout::summaryCounts($record->activeDesks);
    }
}
