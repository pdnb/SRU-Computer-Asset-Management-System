<div>
    @if ($successMessage)
        <div class="mb-5 flex items-start gap-3 p-4 bg-emerald-50 ring-1 ring-emerald-200 rounded-xl text-sm text-emerald-800">
            <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $successMessage }}</span>
        </div>
    @endif

    {{-- ===== EQUIPMENT HERO ===== --}}
    @php
        $color = $equipment->status->trafficLightColor();
        $accentBorder = match ($color) {
            'green'  => 'border-l-emerald-500',
            'yellow' => 'border-l-amber-400',
            'red'    => 'border-l-red-500',
            default  => 'border-l-slate-300',
        };
        $dotClass = match ($color) {
            'green'  => 'bg-emerald-500',
            'yellow' => 'bg-amber-400',
            'red'    => 'bg-red-500',
            default  => 'bg-slate-300',
        };
        $badgeBg = match ($color) {
            'green'  => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'yellow' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'red'    => 'bg-red-50 text-red-700 ring-red-200',
            default  => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    @endphp

    <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200/60 border-l-4 {{ $accentBorder }} p-5 mb-5 overflow-hidden">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/>
                </svg>
            </div>
            <div class="flex-grow min-w-0">
                <p class="flex justify-between items-center text-xs font-medium text-slate-400 uppercase tracking-wider mb-0.5">
                    {{ $equipment->category->label() }}
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs ring-1 {{ $badgeBg }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                        {{ $equipment->status->label() }}
                    </span>
                </p>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 truncate">{{ $equipment->asset_code }}</h1>
                <p class="text-sm text-slate-700 mt-0.5">{{ $equipment->name }}</p>
                <p class="text-sm text-slate-500">{{ $equipment->brand }} {{ $equipment->model }}</p>
                @if ($equipment->serial_number)
                    <p class="text-xs text-slate-400 font-mono mt-1">S/N: {{ $equipment->serial_number }}</p>
                @endif
                @if ($equipment->ip_address)
                    <p class="text-xs text-slate-400 font-mono">IP: {{ $equipment->ip_address }}</p>
                @endif
                @if ($equipment->mac_address)
                    <p class="text-xs text-slate-400 font-mono">MAC: {{ $equipment->mac_address }}</p>
                @endif
            </div>
        </div>

        {{-- Current location --}}
        @if ($equipment->room || $equipment->location)
            <div class="mt-4 flex items-center gap-2 px-3 py-2.5 bg-slate-50 rounded-xl text-sm text-slate-600">
                <span class="text-slate-500">ตำแหน่งปัจจุบัน:</span>
                <span class="font-medium text-slate-800">
                    {{ $equipment->placeLabel() }} — {{ $equipment->room?->name ?? $equipment->location?->name }}
                    @if ($equipment->location_note)
                        ({{ $equipment->location_note }})
                    @endif
                </span>
            </div>
        @else
            <div class="mt-4 flex items-center gap-2 px-3 py-2.5 bg-slate-50 rounded-xl text-sm text-slate-400">
                <span class="italic">ยังไม่ได้ระบุตำแหน่ง (คลัง)</span>
            </div>
        @endif

        {{-- Quick status change --}}
        @if ($canManage)
        <div class="mt-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">เปลี่ยนสถานะ</p>
            <div class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1">
                @foreach (\App\Enums\AssetStatus::cases() as $s)
                    @if ($s !== $equipment->status)
                        @php
                            $chipClass = match ($s->trafficLightColor()) {
                                'green'  => 'ring-emerald-200 text-emerald-700 hover:bg-emerald-50',
                                'yellow' => 'ring-amber-200 text-amber-700 hover:bg-amber-50',
                                'red'    => 'ring-red-200 text-red-700 hover:bg-red-50',
                                default  => 'ring-slate-200 text-slate-600 hover:bg-slate-50',
                            };
                        @endphp
                        <button
                            wire:click="updateStatus('{{ $s->value }}')"
                            wire:loading.attr="disabled"
                            wire:loading.class="opacity-50 cursor-wait"
                            class="shrink-0 text-xs px-3 py-1.5 rounded-full ring-1 bg-white transition-colors {{ $chipClass }}"
                        >
                            {{ $s->label() }}
                        </button>
                    @endif
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- ===== IMAGES ===== --}}
    @if ($equipment->images->isNotEmpty())
        <section class="mb-5">
            <h2 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
                รูปภาพ
                <span class="ml-auto px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">{{ $equipment->images->count() }}</span>
            </h2>
            <div class="grid grid-cols-3 gap-2">
                @foreach ($equipment->images as $image)
                    <a href="{{ $image->url() }}" target="_blank" rel="noopener"
                        class="block aspect-square overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200/80">
                        <img src="{{ $image->url() }}" alt="รูปภาพครุภัณฑ์ {{ $equipment->asset_code }}" loading="lazy"
                            class="w-full h-full object-cover" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== OPEN TICKETS ===== --}}
    @php
        $openTickets = $equipment->repairTickets->filter(fn ($t) => $t->status->isOpen());
    @endphp
    @if ($canManage && $openTickets->isNotEmpty())
        <section class="mb-5">
            <h2 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
                ใบงานซ่อมที่เปิดอยู่
                <span class="ml-auto px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-semibold">{{ $openTickets->count() }}</span>
            </h2>
            <div class="space-y-3">
                @foreach ($openTickets as $ticket)
                    <div class="bg-amber-50 ring-1 ring-amber-200/80 rounded-2xl p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-semibold text-slate-900">{{ $ticket->ticket_no }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-medium ring-1 ring-amber-200">
                                {{ $ticket->status->label() }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-700">{{ $ticket->symptom }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ $ticket->reported_at->diffForHumans() }}</p>

                        @if (! $showCompleteForm || $completeTicketId !== $ticket->id)
                            <div class="flex gap-2 mt-3">
                                @if ($ticket->status->value === 'reported')
                                    <button
                                        wire:click="startTicket({{ $ticket->id }})"
                                        wire:loading.attr="disabled"
                                        class="inline-flex items-center gap-1.5 text-xs px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors shadow-sm"
                                    >
                                        เริ่มซ่อม
                                    </button>
                                @endif
                                <button
                                    wire:click="openCompleteForm({{ $ticket->id }})"
                                    class="inline-flex items-center gap-1.5 text-xs px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-medium transition-colors shadow-sm"
                                >
                                    ปิดงานซ่อม
                                </button>
                            </div>
                        @endif

                        @if ($showCompleteForm && $completeTicketId === $ticket->id)
                            <div class="mt-4 pt-4 border-t border-amber-200 space-y-3">
                                <p class="text-sm font-semibold text-slate-800">บันทึกปิดงาน</p>

                                @if ($errorMessage)
                                    <div class="p-3 bg-red-50 ring-1 ring-red-200 rounded-lg text-xs text-red-700">{{ $errorMessage }}</div>
                                @endif

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">สิ่งที่แก้ไข <span class="text-red-500">*</span></label>
                                    <textarea wire:model="actionsTaken" rows="2"
                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-transparent resize-none @error('actionsTaken') border-red-400 ring-1 ring-red-300 @enderror"
                                        placeholder="อธิบายสิ่งที่แก้ไข…"></textarea>
                                    @error('actionsTaken') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">อะไหล่ที่ใช้</label>
                                    <input type="text" wire:model="partsUsed"
                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-transparent" />
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">ค่าใช้จ่าย (บาท)</label>
                                        <input type="number" wire:model="cost" min="0" step="0.01"
                                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-transparent" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">สถานะหลังซ่อม <span class="text-red-500">*</span></label>
                                        <select wire:model="statusAfter"
                                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-transparent bg-white">
                                            @foreach (\App\Enums\AssetStatus::cases() as $s)
                                                <option value="{{ $s->value }}">{{ $s->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="flex gap-2 pt-1">
                                    <button
                                        wire:click="submitComplete"
                                        wire:loading.attr="disabled"
                                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-xl px-4 py-2.5 text-sm transition-colors shadow-sm"
                                    >
                                        บันทึกปิดงาน
                                    </button>
                                    <button wire:click="cancelComplete"
                                        class="px-4 py-2.5 text-sm text-slate-600 rounded-xl ring-1 ring-slate-200 bg-white hover:bg-slate-50 transition-colors">
                                        ยกเลิก
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($canManage)
    {{-- ===== ACTION BUTTONS ===== --}}
    @if (! $showReportForm || ! $showMoveForm)
        <div class="grid grid-cols-2 gap-3 mb-5">
            @if (! $showReportForm)
                <button
                    wire:click="openReportForm"
                    class="flex flex-col items-start gap-1 p-4 bg-white ring-1 ring-orange-200 rounded-2xl shadow-sm hover:shadow-md hover:ring-orange-300 hover:bg-orange-50 transition-all active:scale-[0.98]"
                >
                    <span class="text-sm font-semibold text-slate-800">สร้างใบงานซ่อม</span>
                    <span class="text-xs text-slate-400 leading-tight">แจ้งซ่อมครุภัณฑ์ชิ้นนี้</span>
                </button>
            @endif

            @if (! $showMoveForm)
                <button
                    wire:click="openMoveForm"
                    class="flex flex-col items-start gap-1 p-4 bg-white ring-1 ring-indigo-200 rounded-2xl shadow-sm hover:shadow-md hover:ring-indigo-300 hover:bg-indigo-50 transition-all active:scale-[0.98]"
                >
                    <span class="text-sm font-semibold text-slate-800">ย้ายตำแหน่ง</span>
                    <span class="text-xs text-slate-400 leading-tight">โยกย้ายไปตำแหน่งอื่น</span>
                </button>
            @endif
        </div>
    @endif

    {{-- ===== REPORT FORM ===== --}}
    @if ($showReportForm)
        <div class="bg-white ring-1 ring-orange-200 rounded-2xl shadow-sm p-5 mb-5">
            <h2 class="text-base font-semibold text-slate-900 mb-1">สร้างใบงานซ่อม</h2>
            <p class="text-xs text-slate-400 mb-4">บันทึกอาการเพื่อแจ้งให้ช่างทราบ</p>

            @if ($errorMessage)
                <div class="mb-4 p-3 bg-red-50 ring-1 ring-red-200 rounded-xl text-sm text-red-700">{{ $errorMessage }}</div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        อาการเสีย <span class="text-red-500">*</span>
                    </label>
                    <textarea wire:model="symptom" rows="3"
                        placeholder="ระบุอาการเสียให้ชัดเจน…"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent resize-none @error('symptom') border-red-400 ring-1 ring-red-300 @enderror"></textarea>
                    @error('symptom') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-3">
                    <button
                        wire:click="submitReport"
                        wire:loading.attr="disabled"
                        class="flex-1 bg-orange-600 hover:bg-orange-700 text-white font-medium rounded-xl px-4 py-2.5 text-sm transition-colors shadow-sm active:scale-[0.98]"
                    >
                        บันทึกใบงาน
                    </button>
                    <button wire:click="cancelReport"
                        class="px-4 py-2.5 text-sm text-slate-600 rounded-xl ring-1 ring-slate-200 bg-white hover:bg-slate-50 transition-colors">
                        ยกเลิก
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===== MOVE FORM ===== --}}
    @if ($showMoveForm)
        <div class="bg-white ring-1 ring-indigo-200 rounded-2xl shadow-sm p-5 mb-5">
            <h2 class="text-base font-semibold text-slate-900 mb-1">ย้ายตำแหน่งครุภัณฑ์</h2>
            <p class="text-xs text-slate-400 mb-4">เลือกตำแหน่งปลายทาง</p>

            @if ($errorMessage)
                <div class="mb-4 p-3 bg-red-50 ring-1 ring-red-200 rounded-xl text-sm text-red-700">{{ $errorMessage }}</div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ตำแหน่งปลายทาง</label>
                    <select wire:model="movePlace"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent bg-white">
                        <option value="">— เลือกตำแหน่ง —</option>
                        @foreach ($this->places as $group => $entries)
                            <optgroup label="{{ $group }}">
                                @foreach ($entries as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('movePlace') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        เหตุผลการย้าย <span class="text-red-500">*</span>
                    </label>
                    <textarea wire:model="moveReason" rows="2"
                        placeholder="ระบุเหตุผล…"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent resize-none @error('moveReason') border-red-400 ring-1 ring-red-300 @enderror"></textarea>
                    @error('moveReason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-3">
                    <button
                        wire:click="submitMove"
                        wire:loading.attr="disabled"
                        class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-xl px-4 py-2.5 text-sm transition-colors shadow-sm active:scale-[0.98]"
                    >
                        ยืนยันย้าย
                    </button>
                    <button wire:click="cancelMove"
                        class="px-4 py-2.5 text-sm text-slate-600 rounded-xl ring-1 ring-slate-200 bg-white hover:bg-slate-50 transition-colors">
                        ยกเลิก
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ===== REPAIR HISTORY ===== --}}
    @php $histories = $equipment->repairHistories->sortByDesc('repaired_at'); @endphp
    <section class="mb-6">
        <h2 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
            ประวัติการซ่อม
            @if ($histories->isNotEmpty())
                <span class="ml-auto px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">{{ $histories->count() }}</span>
            @endif
        </h2>

        @if ($histories->isNotEmpty())
            <div class="space-y-3">
                @foreach ($histories as $history)
                    <div class="bg-white ring-1 ring-slate-200/80 rounded-xl p-4 text-sm shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">
                                {{ $history->repaired_at ? $history->repaired_at->format('d M Y') : 'ไม่ระบุวันที่' }}
                            </span>
                            @if ($history->status_after)
                                <span class="text-xs px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full ring-1 ring-slate-200">
                                    {{ $history->status_after->label() }}
                                </span>
                            @endif
                        </div>
                        <p class="font-medium text-slate-900 mb-1">{{ $history->symptom }}</p>
                        @if ($history->actions_taken)
                            <p class="text-slate-600 text-xs">วิธีแก้: {{ $history->actions_taken }}</p>
                        @endif
                        @if ($history->parts_used)
                            <p class="text-slate-400 text-xs mt-1">อะไหล่: {{ $history->parts_used }}</p>
                        @endif
                        <div class="flex items-center gap-3 mt-2 text-xs text-slate-400">
                            @if ($history->cost !== null)
                                <span>฿{{ number_format((float) $history->cost, 2) }}</span>
                            @endif
                            @if ($history->technician)
                                <span>{{ $history->technician->name }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="py-6 text-center text-sm text-slate-400">ยังไม่มีประวัติการซ่อม</p>
        @endif
    </section>

    {{-- ===== MOVEMENT HISTORY ===== --}}
    @php $movements = $equipment->movements->sortByDesc('moved_at'); @endphp
    <section class="mb-8">
        <h2 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
            ประวัติการย้ายตำแหน่ง
            @if ($movements->isNotEmpty())
                <span class="ml-auto px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">{{ $movements->count() }}</span>
            @endif
        </h2>

        @if ($movements->isNotEmpty())
            <div class="space-y-3">
                @foreach ($movements as $movement)
                    <div class="bg-white ring-1 ring-slate-200/80 rounded-xl p-4 text-sm shadow-sm">
                        <p class="text-xs text-slate-400">{{ $movement->moved_at->format('d M Y H:i') }}</p>
                        <p class="text-slate-800 mt-1">
                            {{ $movement->fromPlaceLabel() }} → {{ $movement->toPlaceLabel() }}
                        </p>
                        @if ($movement->reason)
                            <p class="text-xs text-slate-500 mt-1">{{ $movement->reason }}</p>
                        @endif
                        @if ($movement->mover)
                            <p class="text-xs text-slate-400 mt-1">โดย {{ $movement->mover->name }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="py-6 text-center text-sm text-slate-400">ยังไม่มีประวัติการย้ายตำแหน่ง</p>
        @endif
    </section>
    @endif
</div>
