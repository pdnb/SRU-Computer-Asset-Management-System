<div>
    {{-- Desk Hero --}}
    @php
        $color = $desk->aggregateTrafficLightColor();
        $badgeBg = match ($color) {
            'green'  => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'yellow' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'red'    => 'bg-red-50 text-red-700 ring-red-200',
            default  => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
        $dotClass = match ($color) {
            'green'  => 'bg-emerald-500',
            'yellow' => 'bg-amber-400',
            'red'    => 'bg-red-500',
            default  => 'bg-slate-300',
        };
        $badgeText = match ($color) {
            'green'  => 'พร้อมใช้งาน',
            'yellow' => 'มีปัญหา / รอซ่อม',
            'red'    => 'วิกฤต',
            default  => 'ไม่มีครุภัณฑ์',
        };
    @endphp

    <div class="mb-5">
        <p class="text-xs font-medium text-slate-400 uppercase tracking-wider flex items-center gap-1.5 mb-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            {{ $desk->room->building->name }} / {{ $desk->room->name }}
        </p>
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ $desk->displayLabel() }}
                </h1>
                @if ($desk->asset_code)
                    <p class="mt-1 text-sm text-slate-500">{{ $desk->asset_code }}</p>
                @endif
            </div>
            <span class="inline-flex items-center gap-1.5 mt-2 px-2.5 py-1 rounded-full text-xs font-medium ring-1 {{ $badgeBg }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                {{ $badgeText }}
            </span>
        </div>
    </div>

    {{-- Success banner --}}
    @if ($successMessage)
        <div class="mb-5 flex items-start gap-3 p-4 bg-emerald-50 ring-1 ring-emerald-200 rounded-xl text-sm text-emerald-800">
            <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $successMessage }}</span>
        </div>
    @endif

    {{-- Asset cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        @foreach ([['label' => 'เคส (Case)', 'asset' => $desk->caseAsset, 'type' => 'case'], ['label' => 'หน้าจอ (Monitor)', 'asset' => $desk->monitorAsset, 'type' => 'monitor']] as $slot)
            @php
                $asset = $slot['asset'];
                $assetColor = $asset ? $asset->status->trafficLightColor() : 'gray';
                $ringClass = match ($assetColor) {
                    'green'  => 'ring-emerald-200',
                    'yellow' => 'ring-amber-200',
                    'red'    => 'ring-red-300',
                    default  => 'ring-slate-200',
                };
                $accentBorder = match ($assetColor) {
                    'green'  => 'border-t-2 border-t-emerald-400',
                    'yellow' => 'border-t-2 border-t-amber-400',
                    'red'    => 'border-t-2 border-t-red-400',
                    default  => 'border-t-2 border-t-slate-200',
                };
                $slotDot = match ($assetColor) {
                    'green'  => 'bg-emerald-500',
                    'yellow' => 'bg-amber-400',
                    'red'    => 'bg-red-500',
                    default  => 'bg-slate-300',
                };
                $slotLabel = $asset ? $asset->status->label() : 'ไม่มีอุปกรณ์';
            @endphp
            <div class="bg-white rounded-2xl shadow-sm ring-1 {{ $ringClass }} {{ $accentBorder }} p-4 overflow-hidden">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-slate-100 flex items-center justify-center">
                            @if ($slot['type'] === 'case')
                                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect width="14" height="20" x="5" y="2" rx="2" stroke-width="1.5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 14h.01"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 6h6"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 10h6"/>
                                </svg>
                            @else
                                <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            @endif
                        </div>
                        <span class="text-xs font-semibold text-slate-600 uppercase tracking-wide">{{ $slot['label'] }}</span>
                    </div>
                    <span class="inline-flex items-center gap-1 text-xs {{ $asset ? 'text-slate-600' : 'text-slate-400' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $slotDot }}"></span>
                        {{ $slotLabel }}
                    </span>
                </div>

                @if ($asset)
                    <p class="text-sm font-bold text-slate-900">{{ $asset->asset_code }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $asset->brand }} {{ $asset->model }}</p>
                    @if ($asset->serial_number)
                        <p class="text-xs text-slate-400 font-mono mt-0.5">S/N: {{ $asset->serial_number }}</p>
                    @endif

                    @auth
                        @if (auth()->user()->canRepairAssets())
                            {{-- Quick status buttons --}}
                            {{--
                            <div class="mt-3 flex flex-wrap gap-1.5">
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
                                            wire:click="updateAssetStatus({{ $asset->id }}, '{{ $s->value }}')"
                                            wire:loading.attr="disabled"
                                            wire:loading.class="opacity-50 cursor-wait"
                                            class="text-xs px-2 py-1 rounded-full ring-1 bg-white transition-colors {{ $chipClass }}"
                                        >
                                            {{ $s->label() }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                           --}}
                            <a href="{{ route('qr.asset', $asset->qr_token) }}"
                               class="mt-3 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium text-blue-600 bg-blue-50 ring-1 ring-blue-100 hover:bg-blue-100 transition-colors">
                                ดูรายละเอียด
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>

                            @if ($statusSuccessMessage)
                                <p class="mt-2 text-xs text-emerald-600 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    {{ $statusSuccessMessage }}
                                </p>
                            @endif
                        @endif
                    @endauth
                @else
                    <p class="text-sm text-slate-400 italic">ยังไม่ได้ติดตั้งอุปกรณ์</p>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Report form / button --}}
    @if (! $showReportForm)
        @if ($desk->caseAsset || $desk->monitorAsset)
            <button
                wire:click="openReportForm"
                class="w-full flex items-center justify-center gap-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-2xl px-4 py-3.5 text-sm transition-colors shadow-sm hover:shadow-md active:scale-[0.99]"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                แจ้งเสีย / แจ้งซ่อม
            </button>
        @endif
    @else
        <div class="bg-white ring-1 ring-red-200 rounded-2xl shadow-sm p-5">
            <div class="flex items-center gap-2 mb-1">
                <div class="w-7 h-7 rounded-lg bg-red-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </div>
                <h2 class="text-base font-semibold text-slate-900">แจ้งเสีย / แจ้งซ่อม</h2>
            </div>
            <p class="text-xs text-slate-400 mb-4 ml-9">กรอกข้อมูลเพื่อแจ้งให้ช่างทราบ</p>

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
                    <label class="block text-sm font-medium text-slate-700 mb-1">ครุภัณฑ์ที่เสีย</label>
                    <select wire:model="selectedAssetId"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent bg-white">
                        @foreach ($this->assetChoices as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('selectedAssetId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        อาการเสีย <span class="text-red-500">*</span>
                    </label>
                    <textarea wire:model="symptom" rows="3"
                        placeholder="เช่น จอไม่ติด, เปิดเครื่องไม่ขึ้น, แป้นพิมพ์พัง…"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent resize-none @error('symptom') border-red-400 ring-1 ring-red-300 @enderror">
                    </textarea>
                    @error('symptom') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">ชื่อผู้แจ้ง (ไม่บังคับ)</label>
                        <input type="text" wire:model="reporterName" placeholder="ชื่อ-นามสกุล"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">ช่องทางติดต่อ (ไม่บังคับ)</label>
                        <input type="text" wire:model="reporterContact" placeholder="เบอร์โทร / ไลน์"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400 focus:border-transparent">
                    </div>
                </div>

                <div class="flex gap-3 pt-1">
                    <button
                        wire:click="submitReport"
                        wire:loading.attr="disabled"
                        wire:loading.class="opacity-60 cursor-wait"
                        class="flex-1 bg-red-600 hover:bg-red-700 text-white font-medium rounded-xl px-4 py-2.5 text-sm transition-colors shadow-sm active:scale-[0.98]"
                    >
                        <span wire:loading.remove wire:target="submitReport">ส่งใบแจ้งซ่อม</span>
                        <span wire:loading wire:target="submitReport">กำลังส่ง…</span>
                    </button>
                    <button
                        wire:click="cancelReport"
                        class="px-4 py-2.5 text-sm text-slate-600 rounded-xl ring-1 ring-slate-200 bg-white hover:bg-slate-50 transition-colors">
                        ยกเลิก
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
