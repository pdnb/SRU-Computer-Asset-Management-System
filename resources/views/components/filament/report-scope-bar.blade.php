@props([
    'buildingName' => null,
    'roomName' => null,
])

@php
    $hasBuilding = filled($buildingName);
    $hasRoom = filled($roomName);
    $isFiltered = $hasBuilding || $hasRoom;
@endphp

<div class="rf-scope" role="status" aria-live="polite" aria-atomic="true">
    <span class="rf-scope__label">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v5.4a9 9 0 01-1.528 5.032L12 21l-6.472-5.794A9 9 0 014.5 10.174v-5.4c0-.54.384-1.006.917-1.096A41.74 41.74 0 0112 3z"/>
        </svg>
        ขอบเขตที่แสดง
    </span>

    @if (! $isFiltered)
        <p class="rf-scope__hint">ภาพรวมทั้งมหาวิทยาลัย — เลือกอาคารหรือห้องเพื่อเจาะจงรายงาน</p>
    @else
        <div class="rf-scope__trail">
            <span class="rf-scope__chip">
                <span class="rf-scope__chip-dot" aria-hidden="true"></span>
                ทั้งหมด
            </span>

            @if ($hasBuilding)
                <svg class="rf-scope__arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5l7 7-7 7"/>
                </svg>
                <span @class(['rf-scope__chip', 'rf-scope__chip--active' => $hasBuilding && ! $hasRoom])>
                    <span class="rf-scope__chip-dot" aria-hidden="true"></span>
                    {{ $buildingName }}
                </span>
            @endif

            @if ($hasRoom)
                <svg class="rf-scope__arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="rf-scope__chip rf-scope__chip--active">
                    <span class="rf-scope__chip-dot" aria-hidden="true"></span>
                    {{ $roomName }}
                </span>
            @endif
        </div>
    @endif
</div>
