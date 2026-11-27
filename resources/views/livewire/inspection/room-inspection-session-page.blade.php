@php
    $progress = $inspection->totalCount() > 0
        ? (int) round(($inspection->checkedCount() / $inspection->totalCount()) * 100)
        : 0;
    $isEditable = $inspection->isEditable();
    $pendingCount = $inspection->totalCount() - $inspection->checkedCount();
    $desksComplete = $inspection->isFullyChecked();
    $facilitiesComplete = $inspection->areFacilitiesFullyChecked();
    $facilityPendingCount = $inspection->facilityTotalCount() - $inspection->facilityCheckedCount();
@endphp

<div x-data x-init="@if ($desksComplete && ! $facilitiesComplete) $nextTick(() => document.getElementById('facilities-section')?.scrollIntoView({ behavior: 'smooth' })) @endif">
    {{-- Hero --}}
    <div class="mb-5">
        <p class="text-xs font-medium text-slate-400 uppercase tracking-wider flex items-center gap-1.5 mb-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            {{ $inspection->room->building->name }} / {{ $inspection->room->name }}
        </p>
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">ตรวจเช็คห้อง</h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $inspection->inspector->name }}
                    · เริ่ม {{ $inspection->started_at->format('d M Y H:i') }}
                </p>
                @if ($inspection->room->inspector)
                    <p class="text-xs text-slate-500 mt-0.5">
                        ผู้รับผิดชอบตรวจห้อง: {{ $inspection->room->inspector->name }}
                    </p>
                @endif
            </div>
            <span class="inline-flex items-center gap-1.5 shrink-0 mt-1 px-2.5 py-1 rounded-full text-xs font-medium ring-1
                {{ $isEditable ? 'bg-blue-50 text-blue-700 ring-blue-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                {{ $inspection->status->label() }}
            </span>
        </div>
    </div>

    @if ($successMessage)
        <div role="status" class="mb-4 flex items-start gap-3 p-4 bg-emerald-50 ring-1 ring-emerald-200 rounded-xl text-sm text-emerald-800">
            <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $successMessage }}</span>
        </div>
    @endif

    @if ($errorMessage)
        <div role="alert" class="mb-4 flex items-start gap-3 p-4 bg-red-50 ring-1 ring-red-200 rounded-xl text-sm text-red-800">
            <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $errorMessage }}</span>
        </div>
    @endif

    {{-- Progress --}}
    <div class="mb-6 p-4 bg-white rounded-2xl shadow-sm ring-1 ring-slate-200">
        <div class="flex items-center gap-4">
            <div class="relative w-14 h-14 shrink-0" aria-hidden="true">
                <svg class="w-14 h-14 -rotate-90" viewBox="0 0 36 36">
                    <circle cx="18" cy="18" r="15.5" fill="none" class="stroke-slate-100" stroke-width="3"/>
                    <circle cx="18" cy="18" r="15.5" fill="none" class="stroke-blue-600 transition-all duration-500"
                            stroke-width="3" stroke-linecap="round"
                            stroke-dasharray="97.4" stroke-dashoffset="{{ 97.4 - (97.4 * $progress / 100) }}"/>
                </svg>
                <span class="absolute inset-0 flex items-center justify-center text-xs font-bold text-slate-900">{{ $progress }}%</span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-slate-900">{{ $inspection->progressLabel() }} โต๊ะ</p>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if ($isEditable && $pendingCount > 0)
                        เหลืออีก {{ $pendingCount }} โต๊ะที่ยังไม่ได้ตรวจ
                    @elseif ($isEditable)
                        ตรวจครบแล้ว — พร้อมปิดรอบ
                    @else
                        รอบนี้ปิดแล้ว
                    @endif
                </p>
                <div class="mt-2 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-blue-600 rounded-full transition-all duration-500" style="width: {{ $progress }}%"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Desk checklist --}}
    <div class="mb-6">
        <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">รายการโต๊ะ</h2>
        <ul class="space-y-2" role="list">
            @foreach ($inspection->items->sortBy(fn ($i) => $i->desk->desk_number) as $item)
                @php
                    $isChecked = $item->status->value === 'checked';
                    $hasIssue = $isChecked && $item->hasDiscrepancy();
                    $rowClass = match (true) {
                        $hasIssue => 'bg-amber-50 ring-amber-200 hover:ring-amber-300',
                        $isChecked => 'bg-emerald-50 ring-emerald-200',
                        default => 'bg-white ring-slate-200 hover:ring-blue-300',
                    };
                    $badgeClass = match (true) {
                        $hasIssue => 'bg-amber-100 text-amber-800',
                        $isChecked => 'bg-emerald-100 text-emerald-700',
                        default => 'bg-slate-100 text-slate-600',
                    };
                @endphp

                <li>
                    @if ($isEditable)
                        <a href="{{ route('inspection.desk', [$inspection, $item->desk]) }}"
                           wire:navigate
                           class="flex items-center justify-between gap-3 p-4 rounded-xl ring-1 transition-colors cursor-pointer {{ $rowClass }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0
                                    {{ $item->desk->isInstructorDesk() ? 'bg-violet-100 text-violet-700' : 'bg-slate-100 text-slate-600' }}">
                                    <span class="text-xs font-bold">{{ $item->desk->desk_number }}</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-900 truncate">{{ $item->desk->displayLabel() }}</p>
                                    @if ($hasIssue)
                                        <p class="text-xs text-amber-700 mt-0.5 flex items-center gap-1">
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                            </svg>
                                            พบปัญหา
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-xs font-medium px-2.5 py-1 rounded-full {{ $badgeClass }}">
                                    {{ $item->status->label() }}
                                </span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>
                        </a>
                    @else
                        <div class="flex items-center justify-between gap-3 p-4 rounded-xl ring-1 {{ $rowClass }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 bg-slate-100 text-slate-600">
                                    <span class="text-xs font-bold">{{ $item->desk->desk_number }}</span>
                                </div>
                                <p class="font-medium text-slate-900 truncate">{{ $item->desk->displayLabel() }}</p>
                            </div>
                            <span class="text-xs font-medium px-2.5 py-1 rounded-full shrink-0 {{ $badgeClass }}">
                                {{ $item->status->label() }}
                            </span>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Facility checklist --}}
    <div id="facilities-section" class="mb-6">
        <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">สิ่งอำนวยความสะดวก</h2>
        <div class="p-4 rounded-xl ring-1 {{ $facilitiesComplete ? 'bg-emerald-50 ring-emerald-200' : ($desksComplete ? 'bg-white ring-slate-200' : 'bg-slate-50 ring-slate-200') }}">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900">ตรวจสภาพห้องและอุปกรณ์</p>
                    <p class="text-xs text-slate-500 mt-0.5">
                        @if ($facilitiesComplete)
                            ตรวจครบ {{ $inspection->facilityProgressLabel() }} รายการแล้ว
                        @elseif ($desksComplete)
                            เหลืออีก {{ $facilityPendingCount }} รายการที่ยังไม่ได้ตรวจ
                        @else
                            ปลดล็อกเมื่อตรวจโต๊ะครบ ({{ $inspection->progressLabel() }})
                        @endif
                    </p>
                </div>
                <span class="text-xs font-medium px-2.5 py-1 rounded-full shrink-0
                    {{ $facilitiesComplete ? 'bg-emerald-100 text-emerald-700' : ($desksComplete ? 'bg-slate-100 text-slate-600' : 'bg-slate-200 text-slate-500') }}">
                    {{ $inspection->facilityProgressLabel() }}
                </span>
            </div>

            @if ($isEditable)
                <div class="mt-3">
                    @if ($desksComplete)
                        <a href="{{ route('inspection.facilities', $inspection) }}"
                           wire:navigate
                           class="flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-xl text-sm font-medium transition-colors cursor-pointer
                               {{ $facilitiesComplete ? 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' : 'bg-blue-600 text-white hover:bg-blue-700' }}">
                            {{ $facilitiesComplete ? 'แก้ไขผลการตรวจ' : 'เริ่มตรวจสิ่งอำนวยความสะดวก' }}
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    @else
                        <button type="button" disabled
                                class="w-full py-2.5 px-4 rounded-xl text-sm font-medium bg-slate-100 text-slate-400 cursor-not-allowed">
                            เริ่มตรวจสิ่งอำนวยความสะดวก
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($isEditable)
        <div class="space-y-3 pb-2">
            <button type="button"
                    wire:click="completeInspection"
                    wire:loading.attr="disabled"
                    wire:loading.class="opacity-60 cursor-wait"
                    @disabled(! $inspection->isReadyToComplete())
                    class="w-full flex items-center justify-center gap-2 py-3.5 px-4 rounded-2xl text-sm font-semibold transition-colors shadow-sm
                        {{ $inspection->isReadyToComplete()
                            ? 'bg-blue-600 text-white hover:bg-blue-700 active:scale-[0.99] cursor-pointer'
                            : 'bg-slate-100 text-slate-400 cursor-not-allowed' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span wire:loading.remove wire:target="completeInspection">ปิดรอบการตรวจ</span>
                <span wire:loading wire:target="completeInspection">กำลังปิดรอบ…</span>
            </button>

            @if (! $inspection->isReadyToComplete())
                <p class="text-center text-xs text-slate-500">
                    @if (! $desksComplete)
                        ต้องตรวจครบทุกโต๊ะก่อนจึงจะปิดรอบได้
                    @elseif (! $facilitiesComplete)
                        ต้องตรวจสิ่งอำนวยความสะดวกครบก่อนปิดรอบ
                    @endif
                </p>
            @endif

            @if (auth()->user()?->isAdmin())
                @if ($showCancelForm)
                    <div class="p-4 bg-white rounded-2xl ring-1 ring-red-200 space-y-3">
                        <label for="cancel-reason" class="block text-sm font-medium text-slate-700">เหตุผลการยกเลิก (ไม่บังคับ)</label>
                        <textarea id="cancel-reason" wire:model="cancelReason" rows="2"
                                  class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent resize-none"></textarea>
                        <div class="flex gap-2">
                            <button type="button" wire:click="cancelInspection"
                                    wire:loading.attr="disabled"
                                    class="flex-1 py-2.5 px-3 rounded-xl text-sm font-medium bg-red-600 text-white hover:bg-red-700 transition-colors cursor-pointer">
                                ยืนยันยกเลิก
                            </button>
                            <button type="button" wire:click="cancelCancelForm"
                                    class="flex-1 py-2.5 px-3 rounded-xl text-sm font-medium bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 transition-colors cursor-pointer">
                                ปิด
                            </button>
                        </div>
                    </div>
                @else
                    <button type="button" wire:click="openCancelForm"
                            class="w-full py-2.5 px-4 rounded-xl text-sm font-medium text-red-600 ring-1 ring-red-200 bg-white hover:bg-red-50 transition-colors cursor-pointer">
                        ยกเลิกรอบ (Admin)
                    </button>
                @endif
            @endif
        </div>
    @endif

    <div class="mt-6 pt-4 border-t border-slate-200">
        <a href="{{ route('room-map', ['room' => $inspection->room_id]) }}"
           wire:navigate
           class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            กลับแผนผังห้อง
        </a>
    </div>
</div>
