<div>
    <nav class="mb-4" aria-label="breadcrumb">
        <a href="{{ route('inspection.session', $inspection) }}"
           wire:navigate
           class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-700 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            กลับรายการตรวจ
        </a>
    </nav>

    <div class="mb-5">
        <p class="text-xs font-medium text-slate-400 uppercase tracking-wider mb-1">
            {{ $inspection->room->building->name }} / {{ $inspection->room->name }}
        </p>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">สิ่งอำนวยความสะดวก</h1>
        <p class="text-sm text-slate-500 mt-1">ตรวจสภาพอุปกรณ์และความสะอาดระดับห้อง</p>
    </div>

    @if ($errorMessage)
        <div role="alert" class="mb-4 flex items-start gap-3 p-4 bg-red-50 ring-1 ring-red-200 rounded-xl text-sm text-red-800">
            <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $errorMessage }}</span>
        </div>
    @endif

    <div class="mb-6">
        <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">อุปกรณ์</h2>
        <div class="space-y-3">
            @foreach ($equipmentFacilities as $facility)
                @php
                    $key = $facility->value;
                    $selected = $outcomes[$key] ?? 'ok';
                @endphp
                <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-4">
                    <p class="text-sm font-semibold text-slate-900 mb-3">{{ $facility->label() }}</p>

                    <fieldset>
                        <legend class="sr-only">ผลการตรวจ {{ $facility->label() }}</legend>
                        <div class="grid grid-cols-3 gap-2 mb-3" role="radiogroup">
                            @foreach ($equipmentOutcomes as $option)
                                @php
                                    $checkedStyle = match ($option->value) {
                                        'ok' => 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:ring-emerald-600',
                                        'damaged' => 'peer-checked:bg-amber-500 peer-checked:text-white peer-checked:ring-amber-500',
                                        'not_present' => 'peer-checked:bg-slate-500 peer-checked:text-white peer-checked:ring-slate-500',
                                        default => 'peer-checked:bg-blue-600 peer-checked:text-white peer-checked:ring-blue-600',
                                    };
                                @endphp
                                <label class="cursor-pointer">
                                    <input type="radio"
                                           wire:model.live="outcomes.{{ $key }}"
                                           value="{{ $option->value }}"
                                           class="sr-only peer">
                                    <span class="flex items-center justify-center py-2.5 px-2 rounded-xl text-xs font-semibold ring-1 transition-colors duration-200
                                        bg-white text-slate-600 ring-slate-200 hover:ring-slate-300
                                        {{ $checkedStyle }}">
                                        {{ $option->label() }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    @if ($selected === 'damaged')
                        <div>
                            <label for="note-{{ $key }}" class="block text-xs font-medium text-slate-700 mb-1">
                                หมายเหตุ <span class="text-red-600" aria-hidden="true">*</span>
                            </label>
                            <textarea id="note-{{ $key }}" wire:model="notes.{{ $key }}" rows="2"
                                      class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"
                                      placeholder="ระบุอาการหรือรายละเอียด"></textarea>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="mb-6">
        <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">ความสะอาด</h2>
        <div class="space-y-3">
            @foreach ($cleanlinessFacilities as $facility)
                @php
                    $key = $facility->value;
                    $selected = $outcomes[$key] ?? 'clean';
                @endphp
                <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-4">
                    <p class="text-sm font-semibold text-slate-900 mb-3">{{ $facility->label() }}</p>

                    <fieldset>
                        <legend class="sr-only">ผลการตรวจ {{ $facility->label() }}</legend>
                        <div class="grid grid-cols-2 gap-2 mb-3" role="radiogroup">
                            @foreach ($cleanlinessOutcomes as $option)
                                @php
                                    $checkedStyle = match ($option->value) {
                                        'clean' => 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:ring-emerald-600',
                                        'needs_cleaning' => 'peer-checked:bg-amber-500 peer-checked:text-white peer-checked:ring-amber-500',
                                        default => 'peer-checked:bg-blue-600 peer-checked:text-white peer-checked:ring-blue-600',
                                    };
                                @endphp
                                <label class="cursor-pointer">
                                    <input type="radio"
                                           wire:model.live="outcomes.{{ $key }}"
                                           value="{{ $option->value }}"
                                           class="sr-only peer">
                                    <span class="flex items-center justify-center py-2.5 px-2 rounded-xl text-xs font-semibold ring-1 transition-colors duration-200
                                        bg-white text-slate-600 ring-slate-200 hover:ring-slate-300
                                        {{ $checkedStyle }}">
                                        {{ $option->label() }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    @if ($selected === 'needs_cleaning')
                        <div>
                            <label for="note-{{ $key }}" class="block text-xs font-medium text-slate-700 mb-1">
                                หมายเหตุ <span class="text-red-600" aria-hidden="true">*</span>
                            </label>
                            <textarea id="note-{{ $key }}" wire:model="notes.{{ $key }}" rows="2"
                                      class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"
                                      placeholder="ระบุจุดที่ต้องทำความสะอาด"></textarea>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex gap-3 sticky bottom-0 bg-slate-50/95 backdrop-blur-sm -mx-4 px-4 py-4 border-t border-slate-200/80 sm:static sm:bg-transparent sm:border-0 sm:p-0 sm:mx-0">
        <button type="button"
                wire:click="saveFacilities"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-60 cursor-wait"
                class="flex-1 flex items-center justify-center gap-2 py-3.5 px-4 rounded-2xl text-sm font-semibold bg-blue-600 text-white hover:bg-blue-700 transition-colors shadow-sm active:scale-[0.99] cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span wire:loading.remove wire:target="saveFacilities">บันทึกสิ่งอำนวยความสะดวก</span>
            <span wire:loading wire:target="saveFacilities">กำลังบันทึก…</span>
        </button>
        <a href="{{ route('inspection.session', $inspection) }}"
           wire:navigate
           class="py-3.5 px-4 rounded-2xl text-sm font-medium text-slate-600 ring-1 ring-slate-200 bg-white hover:bg-slate-50 transition-colors cursor-pointer">
            ยกเลิก
        </a>
    </div>
</div>
