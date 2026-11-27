<x-filament-panels::page>
    @php
        $service = $this->reportService();
        $summary = $service->summary();
        $previous = $service->previousWeekSummary();
        $days = $service->dailyBreakdown();
        $assetCounts = $service->assetOutcomeCounts();
        $facilityCounts = $service->facilityOutcomeCounts();
        $roomRows = $service->roomRows();
        $uninspectedRooms = $service->uninspectedRooms();
        $discrepancies = $service->discrepancies();
        $inspectionUrl = fn (int $id): string => \App\Filament\Resources\RoomInspections\RoomInspectionResource::getUrl('view', ['record' => $id]);

        $cards = [
            ['key' => 'completed', 'label' => 'ตรวจเสร็จแล้ว', 'value' => $summary['completed'], 'color' => 'text-success-600', 'higherIsBetter' => true],
            ['key' => 'roomsInspected', 'label' => 'ห้องที่ตรวจแล้ว', 'value' => $summary['roomsInspected'], 'suffix' => ' / '.$summary['roomsInScope'], 'hint' => 'ครอบคลุม '.$summary['coveragePercent'].'%', 'color' => 'text-primary-600', 'higherIsBetter' => true],
            ['key' => 'issues', 'label' => 'ปัญหาที่พบ', 'value' => $summary['issues'], 'color' => 'text-danger-600', 'higherIsBetter' => false],
            ['key' => 'inProgress', 'label' => 'กำลังตรวจ', 'value' => $summary['inProgress'], 'color' => 'text-warning-600', 'higherIsBetter' => null],
            ['key' => 'cancelled', 'label' => 'ยกเลิก', 'value' => $summary['cancelled'], 'color' => 'text-gray-600 dark:text-gray-300', 'higherIsBetter' => null],
        ];
    @endphp

    <div class="space-y-6">
        <div class="rf-panel rf-filter-form">
            {{ $this->filterForm }}
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($cards as $card)
                @php
                    $delta = $card['value'] - $previous[$card['key']];
                    $deltaClass = match (true) {
                        $delta === 0 || $card['higherIsBetter'] === null => 'text-gray-500 dark:text-gray-400',
                        ($delta > 0) === $card['higherIsBetter'] => 'text-success-600',
                        default => 'text-danger-600',
                    };
                @endphp
                <x-filament::section class="!p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                    <p class="mt-1 text-2xl font-semibold {{ $card['color'] }}">
                        {{ $card['value'] }}<span class="text-base font-normal text-gray-500 dark:text-gray-400">{{ $card['suffix'] ?? '' }}</span>
                    </p>
                    <p class="text-xs {{ $deltaClass }}">
                        @if ($delta === 0)
                            เท่ากับสัปดาห์ก่อน
                        @else
                            {{ $delta > 0 ? '↑' : '↓' }} {{ abs($delta) }} จากสัปดาห์ก่อน
                        @endif
                        @isset($card['hint'])
                            <span class="text-gray-500 dark:text-gray-400">· {{ $card['hint'] }}</span>
                        @endisset
                    </p>
                </x-filament::section>
            @endforeach
        </div>

        <x-filament::section>
            <x-slot name="heading">การตรวจรายวัน</x-slot>
            <x-slot name="description">{{ $service->dateRangeLabel() }}</x-slot>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">วัน</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">เริ่มตรวจ</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">ตรวจเสร็จ</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">ปัญหาที่พบ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($days as $day)
                            <tr wire:key="day-{{ $day['date']->toDateString() }}" @class(['bg-primary-50/50 dark:bg-primary-950/20' => $day['date']->isToday()])>
                                <td class="px-4 py-3 text-gray-900 dark:text-white">
                                    <span class="font-medium">{{ $day['dayName'] }}</span>
                                    <span class="text-gray-500 dark:text-gray-400">{{ \App\Services\RoomInspectionReportService::thaiShortDate($day['date']) }}</span>
                                </td>
                                <td class="px-4 py-3 text-center text-gray-700 dark:text-gray-200">{{ $day['total'] ?: '–' }}</td>
                                <td class="px-4 py-3 text-center text-gray-700 dark:text-gray-200">{{ $day['completed'] ?: '–' }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if ($day['issues'] > 0)
                                        <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-danger-50 px-2 py-0.5 text-xs font-medium text-danger-700 ring-1 ring-danger-200">{{ $day['issues'] }}</span>
                                    @else
                                        <span class="text-gray-400">–</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-filament::section>
                <x-slot name="heading">ผลตรวจครุภัณฑ์บนโต๊ะ</x-slot>
                <x-slot name="description">นับเฉพาะรอบตรวจที่เสร็จสิ้นในสัปดาห์นี้</x-slot>

                <div class="space-y-4">
                    @foreach ($assetCounts as $slot => $counts)
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                            <div class="mb-3 flex items-baseline justify-between gap-2">
                                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $counts['label'] }}</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">ตรวจ {{ $counts['total'] }} รายการ</p>
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">ปกติ</p>
                                    <p class="mt-0.5 text-lg font-semibold text-success-600">{{ $counts['ok'] }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">ชำรุด</p>
                                    <p class="mt-0.5 text-lg font-semibold text-warning-600">{{ $counts['damaged'] }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">สูญหาย</p>
                                    <p class="mt-0.5 text-lg font-semibold text-danger-600">{{ $counts['missing'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">ผลตรวจสภาพห้องและอุปกรณ์ส่วนกลาง</x-slot>
                <x-slot name="description">นับเฉพาะรอบตรวจที่เสร็จสิ้นในสัปดาห์นี้</x-slot>

                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-200">รายการ</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-200">ผลตรวจ</th>
                                <th class="px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-200">มีปัญหา</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($facilityCounts as $facility)
                                <tr wire:key="facility-{{ $facility['facility']->value }}">
                                    <td class="px-3 py-2 font-medium text-gray-900 dark:text-white">{{ $facility['label'] }}</td>
                                    <td class="px-3 py-2 text-gray-600 dark:text-gray-300">
                                        @if ($facility['checked'] === 0)
                                            <span class="text-gray-400">ยังไม่มีผลตรวจ</span>
                                        @else
                                            {{ collect($facility['outcomes'])->map(fn (int $count, string $label): string => "{$label} {$count}")->implode(' · ') }}
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        @if ($facility['issues'] > 0)
                                            <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-danger-50 px-2 py-0.5 text-xs font-medium text-danger-700 ring-1 ring-danger-200">{{ $facility['issues'] }}</span>
                                        @else
                                            <span class="text-gray-400">–</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        </div>

        <x-filament::section>
            <x-slot name="heading">สรุปรายห้อง</x-slot>
            <x-slot name="description">เรียงตามจำนวนปัญหาที่พบ</x-slot>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">ห้อง</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">ผู้รับผิดชอบตรวจห้อง</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">ตรวจเสร็จ</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">ตรวจล่าสุด</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">ชำรุด</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">สูญหาย</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">สภาพห้อง</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">ค้างติดตาม</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($roomRows as $row)
                            <tr wire:key="room-row-{{ $row['room']->id }}">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900 dark:text-white">{{ $row['room']->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $row['room']->building?->name }}</p>
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $row['room']->inspector?->name ?? 'ยังไม่กำหนด' }}
                                </td>
                                <td class="px-4 py-3 text-center text-gray-700 dark:text-gray-200">
                                    {{ $row['completedCount'] }}
                                    @if ($row['inspectionCount'] > $row['completedCount'])
                                        <span class="text-xs text-warning-600">(+{{ $row['inspectionCount'] - $row['completedCount'] }} กำลังตรวจ)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    @if ($row['lastCompleted'])
                                        <a href="{{ $inspectionUrl($row['lastCompleted']->id) }}" class="text-primary-600 hover:underline">
                                            {{ \App\Services\RoomInspectionReportService::thaiShortDate($row['lastCompleted']->completed_at) }}
                                            {{ $row['lastCompleted']->completed_at->format('H:i') }}
                                        </a>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $row['lastCompleted']->inspector?->name }}</p>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">ยังไม่ได้ตรวจ</span>
                                    @endif
                                </td>
                                @foreach ([
                                    'damaged' => 'bg-warning-50 text-warning-700 ring-warning-200',
                                    'missing' => 'bg-danger-50 text-danger-700 ring-danger-200',
                                    'facilityIssues' => 'bg-warning-50 text-warning-700 ring-warning-200',
                                    'openFollowups' => 'bg-danger-50 text-danger-700 ring-danger-200',
                                ] as $key => $badgeClasses)
                                    <td class="px-4 py-3 text-center">
                                        @if ($row[$key] > 0)
                                            <span class="inline-flex min-w-8 items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $badgeClasses }}">{{ $row[$key] }}</span>
                                        @else
                                            <span class="text-gray-400">–</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    ไม่พบห้องตามเงื่อนไขที่เลือก
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        @if ($uninspectedRooms->isNotEmpty())
            <x-filament::section>
                <x-slot name="heading">ห้องที่ยังไม่ได้ตรวจในสัปดาห์นี้ ({{ $uninspectedRooms->count() }})</x-slot>

                <div class="flex flex-wrap gap-2">
                    @foreach ($uninspectedRooms as $room)
                        <span wire:key="uninspected-{{ $room->id }}" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2.5 py-1 text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                            <span class="font-medium">{{ $room->name }}</span>
                            <span class="text-gray-500 dark:text-gray-400">· {{ $room->building?->name }}</span>
                            <span class="text-gray-500 dark:text-gray-400">· {{ $room->inspector?->name ?? 'ยังไม่กำหนดผู้รับผิดชอบ' }}</span>
                        </span>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        <x-filament::section>
            <x-slot name="heading">รายการปัญหาที่พบ ({{ $discrepancies->count() }})</x-slot>
            <x-slot name="description">ครุภัณฑ์ชำรุด/สูญหาย และสภาพห้องที่ต้องดำเนินการ</x-slot>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">วันที่</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">ห้อง</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">ตำแหน่ง/รายการ</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">ผลตรวจ</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">หมายเหตุ</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">ติดตาม</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($discrepancies as $index => $issue)
                            <tr wire:key="issue-{{ $index }}">
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                                    <a href="{{ $inspectionUrl($issue['inspectionId']) }}" class="text-primary-600 hover:underline">
                                        {{ $issue['date'] ? \App\Services\RoomInspectionReportService::thaiShortDate($issue['date']) : '—' }}
                                    </a>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900 dark:text-white">{{ $issue['room'] }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $issue['building'] }}</p>
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-200">
                                    {{ $issue['location'] }}
                                    @if ($issue['assetCode'])
                                        <p class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $issue['assetCode'] }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <x-filament::badge :color="$issue['severity']">{{ $issue['outcome'] }}</x-filament::badge>
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $issue['note'] ?: '–' }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $issue['followup'] ?? '–' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    ไม่พบปัญหาในสัปดาห์นี้
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
