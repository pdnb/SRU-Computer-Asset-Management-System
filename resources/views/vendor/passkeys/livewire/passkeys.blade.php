<div>
    <form id="passkeyForm" wire:submit="validatePasskeyProperties" class="space-y-4">
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">ชื่อ Passkey</label>
            <input
                autocomplete="off"
                type="text"
                id="name"
                wire:model="name"
                placeholder="เช่น iPhone, MacBook"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
            @error('name')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg px-4 py-2.5 text-sm transition-colors"
            wire:loading.attr="disabled"
            wire:loading.class="opacity-70 cursor-wait"
        >
            <span wire:loading.remove>เพิ่ม Passkey</span>
            <span wire:loading>กำลังเตรียม…</span>
        </button>
    </form>

    <div class="mt-8">
        <h2 class="text-sm font-medium text-gray-700 mb-3">Passkey ที่ลงทะเบียนแล้ว</h2>

        @if ($passkeys->isEmpty())
            <p class="text-sm text-gray-500 rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center">
                ยังไม่มี Passkey — เพิ่ม Passkey ด้านบนเพื่อเข้าสู่ระบบแบบไม่ใช้รหัสผ่าน
            </p>
        @else
            <ul class="space-y-3">
                @foreach ($passkeys as $passkey)
                    <li class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-slate-50 px-4 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900 truncate">{{ $passkey->name }}</p>
                            <p class="text-xs text-gray-500">
                                ใช้งานล่าสุด: {{ $passkey->last_used_at?->diffForHumans() ?? 'ยังไม่เคยใช้' }}
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="deletePasskey({{ $passkey->id }})"
                            wire:confirm="ลบ Passkey นี้?"
                            class="shrink-0 text-xs font-medium text-red-600 hover:text-red-700 px-2 py-1"
                        >
                            ลบ
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

@include('passkeys::livewire.partials.createScript')
