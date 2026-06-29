<?php

use App\Models\Building;
use App\Models\Room;
use App\Services\RoomDeskGridLayout;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url(as: 'room', history: true)]
    public ?int $selectedRoomId = null;

    public function mount(): void
    {
        if ($this->selectedRoomId === null) {
            $first = Building::query()
                ->where('is_active', true)
                ->with('activeRooms')
                ->orderBy('name')
                ->first()
                ?->activeRooms
                ->sortBy('ordering')
                ->first();

            $this->selectedRoomId = $first?->id;
        }
    }

    public function render()
    {
        $buildings = Building::query()
            ->where('is_active', true)
            ->with('activeRooms')
            ->orderBy('name')
            ->get();

        $buildings->each(function (Building $building) {
            $building->setRelation(
                'activeRooms',
                $building->activeRooms->sortBy('ordering')->values()
            );
        });

        $selectedRoom = $this->selectedRoomId
            ? Room::with(['activeDesks.caseAsset', 'activeDesks.monitorAsset'])
                ->find($this->selectedRoomId)
            : null;

        $layout = $selectedRoom ? RoomDeskGridLayout::forRoom($selectedRoom) : ['instructor' => null, 'students' => collect()];
        $counts = RoomDeskGridLayout::summaryCounts(
            collect(array_filter([$layout['instructor']]))->merge($layout['students'])
        );
        $rows = RoomDeskGridLayout::chunkStudents($layout['students']);

        return $this->view([
            'buildings' => $buildings,
            'selectedRoom' => $selectedRoom,
            'instructor' => $layout['instructor'],
            'rows' => $rows,
            'counts' => $counts,
        ]);
    }
};
?>

<div>
    <x-layout.shell
        :buildings="$buildings"
        :selectedRoomId="$selectedRoomId"
        :selectedRoom="$selectedRoom"
    >
        @if ($selectedRoom)
            {{-- Page header --}}
            <div class="mb-6">
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div>
                        <p class="text-sm font-medium text-slate-400 uppercase tracking-wider mb-0.5">
                            {{ $selectedRoom->building->name }}
                        </p>
                        <h1 class="text-xl font-bold text-slate-900">{{ $selectedRoom->name }}</h1>
                    </div>

                    {{-- Summary chips --}}
                    <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        พร้อมใช้ {{ $counts['green'] }}
                    </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 ring-1 ring-amber-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                        มีปัญหา {{ $counts['yellow'] }}
                    </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-red-50 text-red-700 ring-1 ring-red-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        วิกฤต {{ $counts['red'] }}
                    </span>
                        @if ($counts['gray'] > 0)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500 ring-1 ring-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                            ว่าง {{ $counts['gray'] }}
                        </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Desk grid --}}
            <x-room.desk-grid
                :instructor="$instructor"
                :rows="$rows"
            />
        @else
            {{-- Empty state — no rooms available --}}
            <div class="flex flex-col items-center justify-center min-h-[60vh] text-slate-400">
                <svg class="w-16 h-16 mb-4 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <p class="text-base font-medium text-slate-500">ยังไม่มีห้องเรียนในระบบ</p>
                <p class="mt-1 text-sm">กรุณาเพิ่มอาคารและห้องเรียนใน
                    <a href="{{ url('/admin') }}" class="text-blue-600 hover:underline">หน้าจัดการระบบ</a>
                </p>
            </div>
        @endif
    </x-layout.shell>
</div>
