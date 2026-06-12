@props([
    'instructor' => null,
    'rows' => collect(),
])

<div class="drg">
    @if ($instructor)
        <div>
            <p class="drg__section-label">โต๊ะผู้สอน</p>
            <div class="drg__instructor-wrap">
                <x-filament.desk-readiness-tile :desk="$instructor" />
            </div>
        </div>
    @endif

    @if ($rows->isNotEmpty())
        <div>
            <p class="drg__section-label">โต๊ะผู้เรียน</p>
            <div class="drg__rows">
                @foreach ($rows as $row)
                    <div class="drg__row">
                        @foreach ($row as $desk)
                            <x-filament.desk-readiness-tile :desk="$desk" />
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if (! $instructor && $rows->isEmpty())
        <div class="drg__empty">ยังไม่มีโต๊ะในห้องนี้</div>
    @endif
</div>
