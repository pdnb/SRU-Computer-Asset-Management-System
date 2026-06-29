<div>
    {{-- Back link --}}
    @php $desk = $asset->currentDesk(); @endphp
    @if ($desk)
        <a href="{{ route('qr.desk', $desk->qr_token) }}"
           class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-blue-600 mb-5 transition-colors group">
            <svg class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            กลับไปหน้าโต๊ะ {{ $desk->displayLabel() }}
        </a>
    @endif

    {{-- Success / error banners --}}
    @include('qr.partials.staff-print-actions', [
        'instantUrl' => route('qr.print.asset', $asset),
        'optionsUrl' => route('qr.print.options.asset', $asset),
    ])

    @if ($successMessage)
        <div class="mb-5 flex items-start gap-3 p-4 bg-emerald-50 ring-1 ring-emerald-200 rounded-xl text-sm text-emerald-800">
            <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $successMessage }}</span>
        </div>
    @endif

    {{-- ===== ASSET HERO ===== --}}
    @php
        $color = $asset->status->trafficLightColor();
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
        $isCase = $asset->type->value === 'case';
    @endphp

    <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200/60 border-l-4 {{ $accentBorder }} p-5 mb-5 overflow-hidden">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center shrink-0 mt-0.5">
                    @if ($isCase)
                        <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <rect width="14" height="20" x="5" y="2" rx="2" stroke-width="1.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 14h.01"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 6h6"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 10h6"/>
                        </svg>
                    @else
                        <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    @endif
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-400 uppercase tracking-wider mb-0.5">{{ $asset->type->label() }}</p>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 truncate">{{ $asset->asset_code }}</h1>
                    <p class="text-sm text-slate-500 mt-0.5">{{ $asset->brand }} {{ $asset->model }}</p>
                    @if ($asset->serial_number)
                        <p class="text-xs text-slate-400 font-mono mt-1">S/N: {{ $asset->serial_number }}</p>
                    @endif
                </div>
            </div>
            <div class="shrink-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium ring-1 {{ $badgeBg }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                    {{ $asset->status->label() }}
                </span>
            </div>
        </div>

        {{-- Current location --}}
        @if ($desk)
            <div class="mt-4 flex items-center gap-2 px-3 py-2.5 bg-slate-50 rounded-xl text-sm text-slate-600">
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="text-slate-500">ตำแหน่งปัจจุบัน:</span>
                <span class="font-medium text-slate-800">
                    {{ $desk->room->building->code }} / {{ $desk->room->code }} — {{ $desk->displayLabel() }}
                </span>
            </div>
        @else
            <div class="mt-4 flex items-center gap-2 px-3 py-2.5 bg-slate-50 rounded-xl text-sm text-slate-400">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                </svg>
                <span class="italic">ยังไม่ได้ผูกกับโต๊ะใด (คลัง/สำรอง)</span>
            </div>
        @endif

        {{-- Quick status change --}}
        <div class="mt-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">เปลี่ยนสถานะ</p>
            <div class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1">
                @foreach (\App\Enums\AssetStatus::cases() as $s)
                    @if ($s !== $asset->status)
                        @php
                            $sc = $s->trafficLightColor();
                            $chipClass = match ($sc) {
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
    </div>

    {{-- ===== OPEN TICKETS ===== --}}
    @php
        $openTickets = $asset->repairTickets->filter(fn ($t) => $t->status->isOpen());
    @endphp
    @if ($openTickets->isNotEmpty())
        <section class="mb-5">
            <h2 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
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
                                        wire:loading.class="opacity-60 cursor-wait"
                                        class="inline-flex items-center gap-1.5 text-xs px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors shadow-sm"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        เริ่มซ่อม
                                    </button>
                                @endif
                                <button
                                    wire:click="openCompleteForm({{ $ticket->id }})"
                                    class="inline-flex items-center gap-1.5 text-xs px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-medium transition-colors shadow-sm"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    ปิดงานซ่อม
                                </button>
                            </div>
                        @endif

                        {{-- Complete repair form (inline) --}}
                        @if ($showCompleteForm && $completeTicketId === $ticket->id)
                            <div class="mt-4 pt-4 border-t border-amber-200 space-y-3">
                                <p class="text-sm font-semibold text-slate-800">บันทึกปิดงาน</p>

                                @if ($errorMessage)
                                    <div class="flex items-start gap-2 p-3 bg-red-50 ring-1 ring-red-200 rounded-lg text-xs text-red-700">
                                        <svg class="w-4 h-4 shrink-0 mt-0.5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        {{ $errorMessage }}
                                    </div>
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
                                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-transparent"
                                        placeholder="เช่น HDD 1TB, RAM 8GB" />
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">ค่าใช้จ่าย (บาท)</label>
                                        <input type="number" wire:model="cost" min="0" step="0.01"
                                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-transparent"
                                            placeholder="0.00" />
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
                                        wire:loading.class="opacity-60 cursor-wait"
                                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-xl px-4 py-2.5 text-sm transition-colors shadow-sm active:scale-[0.98]"
                                    >
                                        <span wire:loading.remove wire:target="submitComplete">บันทึกปิดงาน</span>
                                        <span wire:loading wire:target="submitComplete">กำลังบันทึก…</span>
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

    {{-- ===== ACTION BUTTONS ===== --}}
    @if (! $showReportForm || ! $showMoveForm)
        <div class="grid grid-cols-2 gap-3 mb-5">
            @if (! $showReportForm)
                <button
                    wire:click="openReportForm"
                    class="flex flex-col items-start gap-1 p-4 bg-white ring-1 ring-orange-200 rounded-2xl shadow-sm hover:shadow-md hover:ring-orange-300 hover:bg-orange-50 transition-all active:scale-[0.98] group"
                >
                    <div class="w-8 h-8 rounded-lg bg-orange-100 flex items-center justify-center mb-1 group-hover:bg-orange-200 transition-colors">
                        <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-800">สร้างใบงานซ่อม</span>
                    <span class="text-xs text-slate-400 leading-tight">แจ้งซ่อมครุภัณฑ์ชิ้นนี้</span>
                </button>
            @endif

            @if (! $showMoveForm)
                <button
                    wire:click="openMoveForm"
                    class="flex flex-col items-start gap-1 p-4 bg-white ring-1 ring-indigo-200 rounded-2xl shadow-sm hover:shadow-md hover:ring-indigo-300 hover:bg-indigo-50 transition-all active:scale-[0.98] group"
                >
                    <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center mb-1 group-hover:bg-indigo-200 transition-colors">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </div>
                    <span class="text-sm font-semibold text-slate-800">ย้ายตำแหน่ง</span>
                    <span class="text-xs text-slate-400 leading-tight">โยกย้ายไปโต๊ะอื่น</span>
                </button>
            @endif
        </div>
    @endif

    {{-- ===== REPORT FORM ===== --}}
    @if ($showReportForm)
        <div class="bg-white ring-1 ring-orange-200 rounded-2xl shadow-sm p-5 mb-5">
            <div class="flex items-center gap-2 mb-1">
                <div class="w-7 h-7 rounded-lg bg-orange-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </div>
                <h2 class="text-base font-semibold text-slate-900">สร้างใบงานซ่อม</h2>
            </div>
            <p class="text-xs text-slate-400 mb-4 ml-9">บันทึกอาการเพื่อแจ้งให้ช่างทราบ</p>

            @if ($errorMessage)
                <div class="mb-4 flex items-start gap-2 p-3 bg-red-50 ring-1 ring-red-200 rounded-xl text-sm text-red-700">
                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        อาการเสีย <span class="text-red-500">*</span>
                    </label>
                    <textarea wire:model="symptom" rows="3"
                        placeholder="ระบุอาการเสียให้ชัดเจน…"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent resize-none @error('symptom') border-red-400 ring-1 ring-red-300 @enderror">
                    </textarea>
                    @error('symptom') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-3">
                    <button
                        wire:click="submitReport"
                        wire:loading.attr="disabled"
                        wire:loading.class="opacity-60 cursor-wait"
                        class="flex-1 bg-orange-600 hover:bg-orange-700 text-white font-medium rounded-xl px-4 py-2.5 text-sm transition-colors shadow-sm active:scale-[0.98]"
                    >
                        <span wire:loading.remove wire:target="submitReport">บันทึกใบงาน</span>
                        <span wire:loading wire:target="submitReport">กำลังบันทึก…</span>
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
            <div class="flex items-center gap-2 mb-1">
                <div class="w-7 h-7 rounded-lg bg-indigo-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                </div>
                <h2 class="text-base font-semibold text-slate-900">ย้ายตำแหน่งครุภัณฑ์</h2>
            </div>
            <p class="text-xs text-slate-400 mb-4 ml-9">เลือกห้องและโต๊ะปลายทาง</p>

            @if ($errorMessage)
                <div class="mb-4 flex items-start gap-2 p-3 bg-red-50 ring-1 ring-red-200 rounded-xl text-sm text-red-700">
                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">ห้องปลายทาง</label>
                    <select wire:model.live="moveRoomId"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent bg-white">
                        <option value="">— เลือกห้อง —</option>
                        <option value="storage">ถอดออก (คลัง/สำรอง)</option>
                        @foreach ($this->rooms as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($moveRoomId && $moveRoomId !== 'storage')
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">โต๊ะปลายทาง</label>
                        @if (count($this->availableDesks) === 0)
                            <p class="text-sm text-slate-400 italic">ไม่มีช่องว่างในห้องนี้</p>
                        @else
                            <select wire:model="moveDeskId"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent bg-white">
                                <option value="">— เลือกโต๊ะ —</option>
                                @foreach ($this->availableDesks as $id => $label)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                @endif

                @if ($moveRoomId === 'storage')
                    <p class="text-xs text-slate-400 italic flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                        ครุภัณฑ์จะถูกถอดออกจากโต๊ะและเก็บในคลัง
                    </p>
                @endif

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
                        wire:loading.class="opacity-60 cursor-wait"
                        class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-xl px-4 py-2.5 text-sm transition-colors shadow-sm active:scale-[0.98]"
                    >
                        <span wire:loading.remove wire:target="submitMove">ยืนยันย้าย</span>
                        <span wire:loading wire:target="submitMove">กำลังย้าย…</span>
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
    @php $histories = $asset->repairHistories->sortByDesc('repaired_at'); @endphp
    <section class="mb-6">
        <h2 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            ประวัติการซ่อม
            @if ($histories->isNotEmpty())
                <span class="ml-auto px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">{{ $histories->count() }}</span>
            @endif
        </h2>

        @if ($histories->isNotEmpty())
            <div class="relative pl-6">
                <div class="absolute left-2 top-2 bottom-2 w-0.5 bg-slate-200 rounded-full"></div>
                <div class="space-y-4">
                    @foreach ($histories as $history)
                        <div class="relative">
                            <div class="absolute -left-4 top-1.5 w-3 h-3 rounded-full bg-white ring-2 ring-slate-300"></div>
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
                                        <span class="flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                            {{ $history->technician->name }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="flex flex-col items-center justify-center py-8 text-slate-400">
                <svg class="w-10 h-10 mb-2 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <p class="text-sm">ยังไม่มีประวัติการซ่อม</p>
            </div>
        @endif
    </section>

    {{-- ===== MOVEMENT HISTORY ===== --}}
    @php $movements = $asset->movements->sortByDesc('moved_at'); @endphp
    <section class="mb-8">
        <h2 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            ประวัติการย้ายตำแหน่ง
            @if ($movements->isNotEmpty())
                <span class="ml-auto px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">{{ $movements->count() }}</span>
            @endif
        </h2>

        @if ($movements->isNotEmpty())
            <div class="space-y-2">
                @foreach ($movements as $mv)
                    <div class="bg-white ring-1 ring-slate-200/80 rounded-xl px-4 py-3 text-xs shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                                <span class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded-md font-medium truncate">
                                    {{ $mv->fromDesk ? $mv->fromDesk->locationLabel() : 'คลัง' }}
                                </span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                                </svg>
                                <span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded-md font-medium truncate">
                                    {{ $mv->toDesk ? $mv->toDesk->locationLabel() : 'คลัง' }}
                                </span>
                            </div>
                            <span class="shrink-0 text-slate-400 whitespace-nowrap">{{ $mv->moved_at->format('d M Y') }}</span>
                        </div>
                        <div class="mt-1.5 flex items-center gap-3 text-slate-400">
                            <span>เหตุผล: {{ $mv->reason }}</span>
                            @if ($mv->mover)
                                <span class="flex items-center gap-1">
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                    {{ $mv->mover->name }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="flex flex-col items-center justify-center py-8 text-slate-400">
                <svg class="w-10 h-10 mb-2 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
                <p class="text-sm">ยังไม่มีประวัติการย้าย</p>
            </div>
        @endif
    </section>
</div>
