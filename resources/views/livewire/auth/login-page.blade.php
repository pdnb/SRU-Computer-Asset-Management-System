<div class="max-w-sm mx-auto mt-10">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8">
        <h1 class="text-xl font-semibold text-gray-900 mb-1">เข้าสู่ระบบ</h1>
        <p class="text-sm text-gray-500 mb-6">สำหรับเจ้าหน้าที่และผู้ดูแลระบบเท่านั้น</p>

        <form wire:submit="login" class="space-y-5">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">อีเมล</label>
                <input
                    type="email"
                    id="email"
                    wire:model="email"
                    autocomplete="email"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('email') border-red-400 @enderror"
                >
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">รหัสผ่าน</label>
                <input
                    type="password"
                    id="password"
                    wire:model="password"
                    autocomplete="current-password"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('password') border-red-400 @enderror"
                >
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg px-4 py-2.5 text-sm transition-colors"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-70 cursor-wait"
            >
                <span wire:loading.remove>เข้าสู่ระบบ</span>
                <span wire:loading>กำลังตรวจสอบ…</span>
            </button>

            @php
                $postLoginRedirect = $redirect && str_starts_with($redirect, url('/'))
                    ? $redirect
                    : route('room-map');
            @endphp

            <div class="relative">
                <div class="absolute inset-0 flex items-center" aria-hidden="true">
                    <div class="w-full border-t border-gray-200"></div>
                </div>
                <div class="relative flex justify-center text-xs">
                    <span class="bg-white px-2 text-gray-500">หรือ</span>
                </div>
            </div>

            @if (config('services.uapp.client_id'))
                <a
                    href="{{ route('auth.uapp.redirect', ['redirect' => $postLoginRedirect]) }}"
                    class="flex w-full items-center justify-center rounded-lg border border-blue-600 bg-blue-50 px-4 py-2.5 text-sm font-medium text-blue-700 hover:bg-blue-100 transition-colors"
                >
                    เข้าสู่ระบบด้วยบัญชีมหาวิทยาลัย
                </a>
            @endif

            <x-passkeys::authenticate :redirect="$postLoginRedirect" />
        </form>

        <p class="mt-4 text-center text-xs text-gray-500">
            ยังไม่มี Passkey? เข้าสู่ระบบด้วยรหัสผ่านก่อน แล้วไปที่เมนู Passkey เพื่อลงทะเบียน
        </p>
    </div>
</div>
