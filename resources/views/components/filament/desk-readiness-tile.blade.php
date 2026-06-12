@props(['desk'])

@php
    $color = $desk->aggregateTrafficLightColor();
    $isInstructor = $desk->isInstructorDesk();

    $badgeText = match ($color) {
        'green' => 'พร้อมใช้',
        'yellow' => 'มีปัญหา',
        'red' => 'วิกฤต',
        default => 'ไม่มีครุภัณฑ์',
    };

    $assetSlots = [
        ['label' => 'เคส', 'asset' => $desk->caseAsset],
        ['label' => 'หน้าจอ', 'asset' => $desk->monitorAsset],
    ];
@endphp

<div class="drg__tile drg__tile--{{ $color }}" title="{{ $desk->displayLabel() }}">
    <div class="drg__tile-header">
        <span class="drg__tile-number">{{ $isInstructor ? 'ผู้สอน' : $desk->desk_number }}</span>
        <span class="drg__badge">
            <span class="drg__badge-dot"></span>
            <span class="drg__badge-text">{{ $badgeText }}</span>
        </span>
    </div>

    <div class="drg__slots">
        @foreach ($assetSlots as $slot)
            @php
                $asset = $slot['asset'];
                $assetColor = $asset ? $asset->status->trafficLightColor() : 'gray';
                $slotLabel = $asset ? $asset->status->label() : 'ไม่มีอุปกรณ์';
            @endphp
            <div class="drg__slot">
                <span class="drg__slot-label">{{ $slot['label'] }}</span>
                <span @class([
                    'drg__slot-status',
                    'drg__slot-status--empty' => ! $asset,
                ])>
                    <span class="drg__slot-dot drg__slot-dot--{{ $assetColor }}"></span>
                    <span>{{ $slotLabel }}</span>
                </span>
            </div>
        @endforeach
    </div>
</div>
