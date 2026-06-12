<x-filament-panels::page>
    @php
        $deskCounts = $this->deskCounts();
        $assetSlotCounts = $this->assetSlotCounts();
        $rooms = $this->reportRooms();
        $deskGrid = $this->deskGrid();
    @endphp

    <div class="space-y-6">
        <div class="rf-panel rf-filter-form">
            {{ $this->filterForm }}
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">อัตราโต๊ะพร้อมใช้</p>
                <p class="mt-1 text-2xl font-semibold text-success-600">{{ $deskCounts['readinessPercent'] }}%</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $deskCounts['green'] }} จาก {{ $deskCounts['total'] }} โต๊ะ</p>
            </x-filament::section>

            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">พร้อมใช้</p>
                <p class="mt-1 text-2xl font-semibold text-success-600">{{ $deskCounts['green'] }}</p>
            </x-filament::section>

            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">มีปัญหา</p>
                <p class="mt-1 text-2xl font-semibold text-warning-600">{{ $deskCounts['yellow'] }}</p>
            </x-filament::section>

            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">วิกฤต</p>
                <p class="mt-1 text-2xl font-semibold text-danger-600">{{ $deskCounts['red'] }}</p>
            </x-filament::section>

            <x-filament::section class="!p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">ไม่มีครุภัณฑ์</p>
                <p class="mt-1 text-2xl font-semibold text-gray-600 dark:text-gray-300">{{ $deskCounts['gray'] }}</p>
            </x-filament::section>
        </div>

        <x-filament::section>
            <x-slot name="heading">จำแนกตามประเภทครุภัณฑ์</x-slot>
            <x-slot name="description">นับแยกช่องเคสและหน้าจอบนโต๊ะทั้งหมดในขอบเขตที่เลือก</x-slot>

            <div class="grid gap-4 md:grid-cols-2">
                @foreach (['case' => 'เคส', 'monitor' => 'หน้าจอ'] as $slot => $slotLabel)
                    @php $slotCounts = $assetSlotCounts[$slot]; @endphp
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <div class="mb-3 flex items-baseline justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $slotLabel }}</h3>
                            <p class="text-sm text-success-600">{{ $slotCounts['readinessPercent'] }}% พร้อมใช้</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">พร้อมใช้</p>
                                <p class="mt-0.5 text-lg font-semibold text-success-600">{{ $slotCounts['green'] }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">มีปัญหา</p>
                                <p class="mt-0.5 text-lg font-semibold text-warning-600">{{ $slotCounts['yellow'] }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">วิกฤต</p>
                                <p class="mt-0.5 text-lg font-semibold text-danger-600">{{ $slotCounts['red'] }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">ว่าง</p>
                                <p class="mt-0.5 text-lg font-semibold text-gray-600 dark:text-gray-300">{{ $slotCounts['gray'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">รายละเอียดตามห้อง</x-slot>
            <x-slot name="description">เรียงตามความรุนแรงของปัญหา</x-slot>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] divide-y divide-gray-200 text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">ห้อง</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-200">อาคาร</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">พร้อมใช้</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">มีปัญหา</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-200">วิกฤต</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($rooms as $room)
                            @php $counts = $room->desk_counts; @endphp
                            <tr wire:key="room-{{ $room->id }}">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $room->name }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $room->building->name }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-success-50 px-2 py-0.5 text-xs font-medium text-success-700 ring-1 ring-success-200">{{ $counts['green'] }}</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-warning-50 px-2 py-0.5 text-xs font-medium text-warning-700 ring-1 ring-warning-200">{{ $counts['yellow'] }}</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-danger-50 px-2 py-0.5 text-xs font-medium text-danger-700 ring-1 ring-danger-200">{{ $counts['red'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                    ไม่พบห้องตามเงื่อนไขที่เลือก
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        @if ($deskGrid !== null)
            <x-filament::section>
                <x-slot name="heading">ผังโต๊ะ — {{ $deskGrid['room']->name }}</x-slot>
                <x-slot name="description">{{ $deskGrid['room']->building->name }}</x-slot>

                <x-filament.desk-readiness-grid
                    :instructor="$deskGrid['instructor']"
                    :rows="$deskGrid['rows']"
                />
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
