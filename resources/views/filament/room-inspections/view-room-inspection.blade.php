<x-filament-panels::page>
    @php
        /** @var \App\Models\RoomInspection $record */
        $record = $this->record;
    @endphp

    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-filament::section>
                <p class="text-sm text-gray-500">ผู้ตรวจ</p>
                <p class="font-medium">{{ $record->inspector->name }}</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-sm text-gray-500">สถานะ</p>
                <p class="font-medium">{{ $record->status->label() }}</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-sm text-gray-500">ความคืบหน้า</p>
                <p class="font-medium">{{ $record->progressLabel() }} โต๊ะ</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-sm text-gray-500">เริ่ม / ปิดรอบ</p>
                <p class="font-medium text-sm">
                    {{ $record->started_at->format('d M Y H:i') }}
                    @if ($record->completed_at)
                        <br>→ {{ $record->completed_at->format('d M Y H:i') }}
                    @endif
                </p>
            </x-filament::section>
        </div>

        @if ($record->cancel_reason)
            <x-filament::section heading="เหตุผลการยกเลิก">
                <p class="text-sm text-gray-700">{{ $record->cancel_reason }}</p>
            </x-filament::section>
        @endif

        <x-filament::section heading="ผลการตรวจรายโต๊ะ">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-gray-500 uppercase border-b">
                        <tr>
                            <th class="py-2 pr-4">โต๊ะ</th>
                            <th class="py-2 pr-4">ช่อง</th>
                            <th class="py-2 pr-4">ครุภัณฑ์</th>
                            <th class="py-2 pr-4">ผล</th>
                            <th class="py-2">หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($record->items->sortBy(fn ($i) => $i->desk->desk_number) as $item)
                            @foreach ($item->assets as $assetRow)
                                <tr>
                                    <td class="py-2 pr-4 font-medium">{{ $item->desk->displayLabel() }}</td>
                                    <td class="py-2 pr-4">{{ $assetRow->slot->label() }}</td>
                                    <td class="py-2 pr-4">{{ $assetRow->asset?->asset_code ?? '—' }}</td>
                                    <td class="py-2 pr-4">
                                        @if ($assetRow->asset_id === null)
                                            <span class="text-gray-400">N/A</span>
                                        @else
                                            {{ $assetRow->outcome?->label() ?? $item->status->label() }}
                                        @endif
                                    </td>
                                    <td class="py-2 text-gray-600">{{ $assetRow->note ?? '—' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section heading="ผลการตรวจสิ่งอำนวยความสะดวก">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-gray-500 uppercase border-b">
                        <tr>
                            <th class="py-2 pr-4">รายการ</th>
                            <th class="py-2 pr-4">ผล</th>
                            <th class="py-2">หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($record->facilityChecks->sortBy(fn ($c) => $c->facility->value) as $check)
                            <tr>
                                <td class="py-2 pr-4 font-medium">{{ $check->facility->label() }}</td>
                                <td class="py-2 pr-4">{{ $check->isChecked() ? $check->outcomeLabel() : $record->status->label() }}</td>
                                <td class="py-2 text-gray-600">{{ $check->note ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
