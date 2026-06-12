@php
    $color = $desk->aggregateTrafficLightColor();
    $badgeText = match ($color) {
        'green' => 'พร้อมใช้',
        'yellow' => 'มีปัญหา',
        'red' => 'วิกฤต',
        default => 'ไม่มีครุภัณฑ์',
    };
    $deskLabel = $desk->isInstructorDesk() ? 'ผู้สอน' : (string) $desk->desk_number;

    $caseLabel = $desk->caseAsset ? $desk->caseAsset->status->label() : '—';
    $monitorLabel = $desk->monitorAsset ? $desk->monitorAsset->status->label() : '—';
@endphp

<div class="desk-card {{ $color }}">
    <div class="desk-num">โต๊ะ {{ $deskLabel }} — {{ $badgeText }}</div>
    <div class="desk-status">เคส: {{ $caseLabel }}</div>
    <div class="desk-status">จอ: {{ $monitorLabel }}</div>
</div>
