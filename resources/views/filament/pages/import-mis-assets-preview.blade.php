<x-filament-panels::page>
    @php
        $preview = $this->previewResult();
        $rows = $this->paginatedPreviewRows();
        $totalPages = $this->totalPreviewPages();
    @endphp

    <div class="space-y-6">
        @if ($preview === null)
            <x-filament::section>
                <p class="text-sm text-gray-500">กำลังโหลด preview...</p>
            </x-filament::section>
        @elseif ($preview->hasError())
            <x-filament::section>
                <p class="text-sm text-danger-600">ไม่สามารถเชื่อมต่อ PROMIS: {{ $preview->connection_error }}</p>
            </x-filament::section>
        @else
            <x-filament::section>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-200">
                    {{ $preview->summaryText() }}
                </p>
                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-gray-500">สร้างใหม่</dt>
                        <dd class="font-semibold text-success-600">{{ number_format($preview->create_count) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">อัปเดต</dt>
                        <dd class="font-semibold text-warning-600">{{ number_format($preview->update_count) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">ข้าม</dt>
                        <dd class="font-semibold text-gray-500">{{ number_format($preview->skip_count) }}</dd>
                    </div>
                </dl>
            </x-filament::section>

            <x-filament::section heading="รายการทั้งหมด">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[960px] text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left dark:border-gray-700">
                                <th class="px-3 py-2 font-medium">รหัส MIS</th>
                                <th class="px-3 py-2 font-medium">รหัสที่ map</th>
                                <th class="px-3 py-2 font-medium">ชื่อ</th>
                                <th class="px-3 py-2 font-medium">ประเภท</th>
                                <th class="px-3 py-2 font-medium">brand (spec)</th>
                                <th class="px-3 py-2 font-medium">model</th>
                                <th class="px-3 py-2 font-medium">การทำ</th>
                                <th class="px-3 py-2 font-medium">เหตุผล</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr class="border-b border-gray-100 odd:bg-gray-50/50 dark:border-gray-800 dark:odd:bg-white/5">
                                    <td class="px-3 py-2 font-mono text-xs">{{ $row->assetcode }}</td>
                                    <td class="px-3 py-2 font-mono text-xs">{{ $row->mapped_asset_code ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $row->assetname }}</td>
                                    <td class="px-3 py-2">{{ $row->type?->label() ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $row->brand ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $row->model ?? '—' }}</td>
                                    <td class="px-3 py-2 @class([
                                        'text-success-600' => $row->action->value === 'create',
                                        'text-warning-600' => $row->action->value === 'update',
                                        'text-gray-500' => $row->action->value === 'skip',
                                    ])">{{ $row->action->label() }}</td>
                                    <td class="px-3 py-2 text-danger-600">{{ $row->reason }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-3 py-6 text-center text-gray-500">ไม่พบรายการ</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($totalPages > 1)
                    <div class="mt-4 flex items-center justify-between gap-4">
                        <p class="text-sm text-gray-500">
                            หน้า {{ $previewPage }} / {{ $totalPages }}
                            ({{ number_format(count($preview->rows)) }} รายการ)
                        </p>
                        <div class="flex gap-2">
                            <x-filament::button
                                size="sm"
                                color="gray"
                                wire:click="previousPreviewPage"
                                :disabled="$previewPage <= 1"
                            >
                                ก่อนหน้า
                            </x-filament::button>
                            <x-filament::button
                                size="sm"
                                color="gray"
                                wire:click="nextPreviewPage"
                                :disabled="$previewPage >= $totalPages"
                            >
                                ถัดไป
                            </x-filament::button>
                        </div>
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
