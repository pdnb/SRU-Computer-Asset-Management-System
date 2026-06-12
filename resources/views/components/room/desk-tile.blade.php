@props(['desk', 'static' => false])

@php
    $color = $desk->aggregateTrafficLightColor();
    $isInstructor = $desk->isInstructorDesk();

    $badgeBg = match ($color) {
        'green'  => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'yellow' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'red'    => 'bg-red-50 text-red-700 ring-red-200',
        default  => 'bg-slate-100 text-slate-600 ring-slate-200',
    };
    $dotClass = match ($color) {
        'green'  => 'bg-emerald-500',
        'yellow' => 'bg-amber-400',
        'red'    => 'bg-red-500',
        default  => 'bg-slate-300',
    };
    $badgeText = match ($color) {
        'green'  => 'พร้อมใช้',
        'yellow' => 'มีปัญหา',
        'red'    => 'วิกฤต',
        default  => 'ไม่มีครุภัณฑ์',
    };

    $deskRingClass = match ($color) {
        'green'  => 'ring-emerald-200',
        'yellow' => 'ring-amber-200',
        'red'    => 'ring-red-300',
        default  => 'ring-slate-200',
    };
    $deskAccentBorder = match ($color) {
        'green'  => 'border-t-2 border-t-emerald-400',
        'yellow' => 'border-t-2 border-t-amber-400',
        'red'    => 'border-t-2 border-t-red-400',
        default  => 'border-t-2 border-t-slate-200',
    };

    $assetSlots = [
        ['label' => 'เคส', 'asset' => $desk->caseAsset, 'type' => 'case'],
        ['label' => 'หน้าจอ', 'asset' => $desk->monitorAsset, 'type' => 'monitor'],
    ];
@endphp

@php
    $tileClass = 'block bg-white rounded-2xl shadow-sm ring-1 ' . $deskRingClass . ' ' . $deskAccentBorder . ' p-3 overflow-hidden';
    if (! $static) {
        $tileClass .= ' group transition hover:-translate-y-0.5 hover:shadow-md';
    }
@endphp

@if ($static)
<div class="{{ $tileClass }}" title="{{ $desk->displayLabel() }}">
@else
<a
    href="{{ route('qr.desk', $desk->qr_token) }}"
    class="{{ $tileClass }}"
    title="{{ $desk->displayLabel() }}"
>
@endif
    {{-- Desk header --}}
    <div class="flex items-center justify-between gap-1.5 mb-2.5 pb-2.5 border-b border-slate-100">
        <span class="font-bold tracking-tight text-slate-900 truncate">
            {{ $isInstructor ? 'ผู้สอน' : $desk->desk_number }}
        </span>
        <span class="inline-flex shrink-0 items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium ring-1 {{ $badgeBg }}">
            <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
            <span class="truncate max-w-[5.5rem]">{{ $badgeText }}</span>
        </span>
    </div>

    {{-- Asset cards --}}
    <div class="space-y-2">
        @foreach ($assetSlots as $slot)
            @php
                $asset = $slot['asset'];
                $assetColor = $asset ? $asset->status->trafficLightColor() : 'gray';
                $slotDot = match ($assetColor) {
                    'green'  => 'bg-emerald-500',
                    'yellow' => 'bg-amber-400',
                    'red'    => 'bg-red-500',
                    default  => 'bg-slate-300',
                };
                $slotLabel = $asset ? $asset->status->label() : 'ไม่มีอุปกรณ์';
            @endphp
            <div class="overflow-hidden">
                <div class="flex items-center justify-between gap-1">
                    <div class="flex items-center gap-1 min-w-0">
                        <div class="w-3 h-3 shrink-0 rounded-md flex items-center justify-center">
                            @if ($slot['type'] === 'case')
                                <svg class="w-3 h-3 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect width="14" height="20" x="5" y="2" rx="2" stroke-width="1.5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 14h.01"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 6h6"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 10h6"/>
                                </svg>
                            @else
                                <svg class="w-3 h-3 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            @endif
                        </div>
                        <span class="text-[10px] font-semibold text-slate-600 uppercase tracking-wide truncate">{{ $slot['label'] }}</span>
                    </div>
                    <span class="inline-flex shrink-0 items-center gap-0.5 text-[10px] {{ $asset ? 'text-slate-600' : 'text-slate-400' }}">
                        <span class="w-1 h-1 rounded-full {{ $slotDot }}"></span>
                        <span class="truncate max-w-[3.5rem]">{{ $slotLabel }}</span>
                    </span>
                </div>
            </div>
        @endforeach
    </div>
@if ($static)
</div>
@else
</a>
@endif
