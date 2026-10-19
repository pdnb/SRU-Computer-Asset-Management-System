<x-filament-panels::page>
    @php
        $service = $this->reportService();
        $summary = $service->summary();
        $rooms = $service->byRoom();
        $heatmap = $service->heatmap();
        $leastUsed = $service->leastUsedDevices();
        $apps = $service->topApps();
        $opening = $this->openingHours();
        $chartKey = 'usage-chart-'.md5(json_encode($this->filterParameters()));
    @endphp

    <div class="space-y-6">
        <div class="rf-panel rf-filter-form">
            {{ $this->filterForm }}
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">อัตราการใช้งาน</p>
                <p class="mt-1 text-2xl font-semibold text-primary-600">{{ $summary['utilization'] }}%</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    ในเวลาเปิดบริการ {{ sprintf('%02d:00–%02d:00', $opening['start'], $opening['end']) }}
                    ({{ collect($opening['days'])->map(fn ($d) => \App\Services\UsageReportService::DAY_LABELS[$d] ?? $d)->implode(' ') }})
                </p>
            </x-filament::section>

            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">ชั่วโมงใช้งานรวม</p>
                <p class="mt-1 text-2xl font-semibold text-success-600">{{ number_format($summary['in_use_hours'], 1) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">มีผู้ใช้ล็อกอินและหน้าจอไม่ล็อก</p>
            </x-filament::section>

            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">ชั่วโมงเปิดเครื่องรวม</p>
                <p class="mt-1 text-2xl font-semibold text-gray-700 dark:text-gray-200">{{ number_format($summary['powered_hours'], 1) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    เปิดทิ้งไว้โดยไม่มีผู้ใช้ {{ number_format(max(0, $summary['powered_hours'] - $summary['in_use_hours']), 1) }} ชม.
                </p>
            </x-filament::section>

            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">จำนวนเครื่องที่มีข้อมูล</p>
                <p class="mt-1 text-2xl font-semibold text-gray-700 dark:text-gray-200">{{ $summary['devices'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $service->from()->format('d/m/Y') }} – {{ $service->to()->format('d/m/Y') }}
                </p>
            </x-filament::section>
        </div>

        @livewire(\App\Filament\Widgets\ComputerUsageDailyChart::class, [
            'fromDate' => $service->from()->toDateString(),
            'toDate' => $service->to()->toDateString(),
            'buildingId' => $this->buildingId,
            'roomId' => $this->roomId,
        ], key($chartKey))

        <x-filament::section>
            <x-slot name="heading">ช่วงเวลาที่มีการใช้งาน</x-slot>
            <x-slot name="description">อัตราการใช้งานเฉลี่ย (%) ตามวันและชั่วโมง — สีเข้ม = เครื่องถูกใช้มาก</x-slot>

            <div class="overflow-x-auto">
                <table class="w-full border-separate border-spacing-0.5 text-center text-[11px]">
                    <thead>
                        <tr>
                            <th class="w-10"></th>
                            @for ($h = 0; $h < 24; $h++)
                                <th class="font-normal text-gray-500 dark:text-gray-400">{{ $h }}</th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->dayLabels() as $isoDay => $dayLabel)
                            <tr>
                                <th class="pr-1 text-right font-medium text-gray-600 dark:text-gray-300">{{ $dayLabel }}</th>
                                @for ($h = 0; $h < 24; $h++)
                                    @php $percent = $heatmap[$isoDay][$h] ?? 0; @endphp
                                    <td
                                        class="h-7 min-w-7 rounded {{ $percent >= 50 ? 'text-white' : 'text-gray-700 dark:text-gray-200' }}"
                                        style="background-color: color-mix(in oklab, var(--primary-600) {{ $percent > 0 ? max(8, min(100, $percent)) : 0 }}%, transparent); {{ $percent == 0 ? 'outline: 1px solid rgb(127 127 127 / 0.12);' : '' }}"
                                        title="{{ $dayLabel }} {{ sprintf('%02d:00', $h) }} — {{ $percent }}%"
                                    >
                                        {{ $percent > 0 ? round($percent) : '' }}
                                    </td>
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">อัตราการใช้งานตามห้อง</x-slot>

            @if ($rooms->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">ยังไม่มีข้อมูลการใช้งานในช่วงที่เลือก</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                <th class="py-2 pr-4 font-medium">ห้อง</th>
                                <th class="py-2 pr-4 text-right font-medium">เครื่อง</th>
                                <th class="py-2 pr-4 text-right font-medium">เปิดเครื่อง (ชม.)</th>
                                <th class="py-2 pr-4 text-right font-medium">ใช้งาน (ชม.)</th>
                                <th class="w-1/3 py-2 font-medium">อัตราการใช้งาน</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rooms as $row)
                                <tr class="border-b border-gray-100 dark:border-gray-800">
                                    <td class="py-2 pr-4 text-gray-900 dark:text-white">{{ $row['room'] }}</td>
                                    <td class="py-2 pr-4 text-right">{{ $row['devices'] }}</td>
                                    <td class="py-2 pr-4 text-right">{{ number_format($row['powered_hours'], 1) }}</td>
                                    <td class="py-2 pr-4 text-right">{{ number_format($row['in_use_hours'], 1) }}</td>
                                    <td class="py-2">
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 flex-1 rounded-full bg-gray-100 dark:bg-gray-800">
                                                <div class="h-2 rounded-full bg-primary-500" style="width: {{ $row['utilization'] }}%"></div>
                                            </div>
                                            <span class="w-12 text-right tabular-nums">{{ $row['utilization'] }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-filament::section>
                <x-slot name="heading">เครื่องที่ถูกใช้น้อยที่สุด</x-slot>
                <x-slot name="description">รวมเครื่องที่ไม่มีการใช้งานเลยในช่วงที่เลือก</x-slot>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            <th class="py-2 pr-4 font-medium">เครื่อง</th>
                            <th class="py-2 pr-4 font-medium">ครุภัณฑ์</th>
                            <th class="py-2 pr-4 text-right font-medium">เปิด (ชม.)</th>
                            <th class="py-2 text-right font-medium">ใช้ (ชม.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($leastUsed as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2 pr-4">
                                    <a href="{{ \App\Filament\Resources\AgentDevices\AgentDeviceResource::getUrl('view', ['record' => $row['device_id']]) }}" class="text-primary-600 hover:underline">
                                        {{ $row['hostname'] ?? '—' }}
                                    </a>
                                </td>
                                <td class="py-2 pr-4 text-gray-600 dark:text-gray-300">{{ $row['asset_code'] ?? '—' }}</td>
                                <td class="py-2 pr-4 text-right">{{ number_format($row['powered_hours'], 1) }}</td>
                                <td class="py-2 text-right">{{ number_format($row['in_use_hours'], 1) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-3 text-gray-500 dark:text-gray-400">ไม่มีข้อมูล</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">โปรแกรมที่ใช้มากที่สุด</x-slot>
                <x-slot name="description">นับเวลาที่โปรแกรมเปิดอยู่ขณะมีผู้ใช้หน้าเครื่อง</x-slot>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            <th class="py-2 pr-4 font-medium">โปรแกรม</th>
                            <th class="py-2 pr-4 text-right font-medium">ชั่วโมง</th>
                            <th class="py-2 text-right font-medium">จำนวนเครื่อง</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($apps as $app)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2 pr-4">
                                    <span class="text-gray-900 dark:text-white">{{ $app['app_name'] }}</span>
                                    <span class="block text-xs text-gray-400">{{ $app['app_key'] }}</span>
                                </td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($app['hours'], 1) }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $app['devices'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-3 text-gray-500 dark:text-gray-400">ยังไม่มีข้อมูลโปรแกรม (ต้องใช้ agent รุ่น 1.2 ขึ้นไป)</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
