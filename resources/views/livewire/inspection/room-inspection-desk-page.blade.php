<div>
    {{-- Breadcrumb + hero --}}
    <nav class="mb-4" aria-label="breadcrumb">
        <a href="{{ route('inspection.session', $inspection) }}"
           wire:navigate
           class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:text-blue-700 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            กลับรายการโต๊ะ
        </a>
    </nav>

    <div class="mb-5">
        <p class="text-xs font-medium text-slate-400 uppercase tracking-wider mb-1">
            {{ $inspection->room->building->name }} / {{ $inspection->room->name }}
        </p>
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $desk->displayLabel() }}</h1>
                <p class="text-sm text-slate-500 mt-1">เลือกผลการตรวจสภาพครุภัณฑ์แต่ละชิ้น</p>
            </div>
            <span class="inline-flex items-center shrink-0 mt-1 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600 ring-1 ring-slate-200">
                โต๊ะ {{ $this->deskPosition }}/{{ $this->deskTotal }}
            </span>
        </div>
    </div>

    @if ($errorMessage)
        <div role="alert" class="mb-4 flex items-start gap-3 p-4 bg-red-50 ring-1 ring-red-200 rounded-xl text-sm text-red-800">
            <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $errorMessage }}</span>
        </div>
    @endif

    <div class="space-y-4 mb-6">
        @foreach ($this->applicableSlots as $itemAsset)
            @php
                $slot = $itemAsset->slot->value;
                $asset = $itemAsset->asset;
                $isCase = $slot === 'case';
                $selected = $outcomes[$slot] ?? 'ok';
            @endphp
            <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 border-t-2 {{ $isCase ? 'border-t-slate-400' : 'border-t-blue-400' }} p-4">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center">
                            @if ($isCase)
                                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect width="14" height="20" x="5" y="2" rx="2" stroke-width="1.5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 6h6M9 10h6"/>
                                </svg>
                            @else
                                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            @endif
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $itemAsset->slot->label() }}</p>
                            @if ($asset)
                                <p class="text-xs text-slate-500 font-mono">{{ $asset->asset_code }}</p>
                            @endif
                        </div>
                    </div>
                    @if ($asset)
                        <span class="text-xs text-slate-500 hidden sm:inline">{{ $asset->brand }} {{ $asset->model }}</span>
                    @endif
                </div>

                <fieldset>
                    <legend class="sr-only">ผลการตรวจ {{ $itemAsset->slot->label() }}</legend>
                    <div class="grid grid-cols-3 gap-2 mb-3" role="radiogroup" aria-label="ผลการตรวจ {{ $itemAsset->slot->label() }}">
                        @foreach ($outcomeOptions as $option)
                            @php
                                $checkedStyle = match ($option->value) {
                                    'ok' => 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:ring-emerald-600',
                                    'damaged' => 'peer-checked:bg-amber-500 peer-checked:text-white peer-checked:ring-amber-500',
                                    'missing' => 'peer-checked:bg-red-600 peer-checked:text-white peer-checked:ring-red-600',
                                    default => 'peer-checked:bg-blue-600 peer-checked:text-white peer-checked:ring-blue-600',
                                };
                            @endphp
                            <label class="cursor-pointer">
                                <input type="radio"
                                       wire:model.live="outcomes.{{ $slot }}"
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

                @if ($selected === 'missing' || $selected === 'damaged')
                    <div class="mt-1">
                        <label for="note-{{ $slot }}" class="block text-xs font-medium text-slate-700 mb-1">
                            หมายเหตุ
                            @if ($selected === 'missing')
                                <span class="text-red-600" aria-hidden="true">*</span>
                                <span class="sr-only">(จำเป็น)</span>
                            @endif
                        </label>
                        <textarea id="note-{{ $slot }}" wire:model="notes.{{ $slot }}" rows="2"
                                  class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"
                                  placeholder="{{ $selected === 'missing' ? 'ระบุรายละเอียด เช่น หาไม่เจอที่โต๊ะ' : 'อาการหรือรายละเอียด (ไม่บังคับ)' }}"></textarea>
                    </div>
                @endif
            </div>
        @endforeach

        @if (count($this->applicableSlots) === 0)
            <div role="status" class="flex flex-col items-center justify-center p-8 bg-slate-50 rounded-2xl ring-1 ring-slate-200 text-center">
                <svg class="w-10 h-10 text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <p class="text-sm font-medium text-slate-600">ไม่มีครุภัณฑ์ผูกไว้</p>
                <p class="text-xs text-slate-500 mt-1">โต๊ะนี้ไม่ต้องบันทึกผล — กดบันทึกเพื่อทำเครื่องหมายว่าตรวจแล้ว</p>
            </div>
        @endif
    </div>

    <div class="mb-5">
        <label for="desk-notes" class="block text-sm font-medium text-slate-700 mb-1">หมายเหตุโต๊ะ (ไม่บังคับ)</label>
        <textarea id="desk-notes" wire:model="deskNotes" rows="2"
                  placeholder="บันทึกเพิ่มเติมเกี่ยวกับโต๊ะนี้"
                  class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"></textarea>
    </div>

    <div class="flex gap-3 sticky bottom-0 bg-slate-50/95 backdrop-blur-sm -mx-4 px-4 py-4 border-t border-slate-200/80 sm:static sm:bg-transparent sm:border-0 sm:p-0 sm:mx-0">
        <button type="button"
                wire:click="saveDesk"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-60 cursor-wait"
                class="flex-1 flex items-center justify-center gap-2 py-3.5 px-4 rounded-2xl text-sm font-semibold bg-blue-600 text-white hover:bg-blue-700 transition-colors shadow-sm active:scale-[0.99] cursor-pointer">
            @if ($this->hasNextPending)
                <span wire:loading.remove wire:target="saveDesk">บันทึก & ไปต่อ</span>
                <svg wire:loading.remove wire:target="saveDesk" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            @else
                <svg wire:loading.remove wire:target="saveDesk" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span wire:loading.remove wire:target="saveDesk">บันทึก & กลับรายการ</span>
            @endif
            <span wire:loading wire:target="saveDesk">กำลังบันทึก…</span>
        </button>
        <a href="{{ route('inspection.session', $inspection) }}"
           wire:navigate
           class="py-3.5 px-4 rounded-2xl text-sm font-medium text-slate-600 ring-1 ring-slate-200 bg-white hover:bg-slate-50 transition-colors cursor-pointer">
            ยกเลิก
        </a>
    </div>
</div>
