@props([
    'instructor' => null,
    'rows' => collect(),   //  Collection<Collection<Desk>> จาก chunkStudents()
    'static' => false,
])

<div class="space-y-6">
    {{-- Instructor desk (row 0) — centered --}}
    @if ($instructor)
        <div>
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400 mb-2">โต๊ะผู้สอน</p>
            <div class="flex justify-center">
                <div class="w-full max-w-xs">
                    <x-room.desk-tile :desk="$instructor" :static="$static" />
                </div>
            </div>
        </div>
    @endif

    {{-- Student desks --}}
    @if ($rows->isNotEmpty())
        <div>
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400 mb-2">โต๊ะผู้เรียน</p>
            <div class="space-y-2">
                @foreach ($rows as $row)
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-6 gap-2">
                        @foreach ($row as $desk)
                            <x-room.desk-tile :desk="$desk" :static="$static" />
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if (!$instructor && $rows->isEmpty())
        <div class="flex flex-col items-center justify-center py-20 text-slate-400">
            <svg class="w-12 h-12 mb-3 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-sm">ยังไม่มีโต๊ะในห้องนี้</p>
        </div>
    @endif
</div>
