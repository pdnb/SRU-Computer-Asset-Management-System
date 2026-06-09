@props([
    'buildings'       => collect(),
    'selectedRoomId'  => null,
    'selectedRoom'    => null,
])

<div
    x-data="{ sidebarOpen: false }"
    class="min-h-screen flex"
>
    {{-- ======================================================
         Sidebar overlay (mobile)
    ====================================================== --}}
    <div
        x-show="sidebarOpen"
        x-transition:enter="transition-opacity duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-20 bg-black/40 lg:hidden"
        style="display:none"
    ></div>

    {{-- ======================================================
         Sidebar
    ====================================================== --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="h-screen fixed lg:sticky lg:top-0 lg:self-start inset-y-0 left-0 z-30 w-64 shrink-0 flex flex-col bg-white border-r border-slate-200 transition-transform duration-200"
    >
        {{-- Brand --}}
        <div class="h-14 flex items-center gap-2.5 px-4 border-b border-slate-200 shrink-0">
            <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <span class="font-semibold text-sm tracking-tight text-slate-800 leading-tight">SRU Computer<br />Asset Management</span>
        </div>

        {{-- Room navigation --}}
        <nav class="flex-1 overflow-y-auto py-3 px-2">
            <p class="px-2 mb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">ห้องเรียน</p>

            @forelse ($buildings as $building)
                <div class="mb-3">
                    <p class="px-2 py-1 text-[11px] font-medium text-slate-500 truncate">
                        {{ $building->name }}
                    </p>
                    @foreach ($building->activeRooms as $room)
                        <a
                            href="{{ route('room-map', ['room' => $room->id]) }}"
                            wire:navigate
                            @click="sidebarOpen = false"
                            class="flex items-center gap-2 w-full px-3 py-2 rounded-lg text-sm transition-colors
                                {{ $selectedRoomId == $room->id
                                    ? 'bg-blue-50 text-blue-700 font-medium'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            data-ordering="{{ $room->ordering }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span class="truncate">{{ $room->name }}</span>
                        </a>
                    @endforeach
                </div>
            @empty
                <p class="px-3 py-2 text-xs text-slate-400">ไม่มีข้อมูลห้องเรียน</p>
            @endforelse
        </nav>

        {{-- Bottom actions --}}
        <div class="border-t border-slate-200 p-3 space-y-1 shrink-0">
            @auth
                @if (auth()->user()->isAdmin() || auth()->user()->isStaff())
                    <a href="{{ url('/admin') }}"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        จัดการระบบ
                    </a>
                @endif

                <div class="flex items-center gap-2 px-3 py-2">
                    <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span class="text-xs text-slate-500 truncate flex-1">{{ auth()->user()->name }}</span>
                </div>

                <form method="POST" action="{{ route('qr.logout') }}">
                    @csrf
                    <button type="submit"
                        class="flex items-center gap-2 w-full px-3 py-2 rounded-lg text-sm text-red-600 hover:bg-red-50 transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        ออกจากระบบ
                    </button>
                </form>
            @else
                <a href="{{ route('qr.login') }}"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-blue-600 hover:bg-blue-50 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    เข้าสู่ระบบ
                </a>
            @endauth
        </div>
    </aside>

    {{-- ======================================================
         Main column
    ====================================================== --}}
    <div class="flex-1 flex flex-col min-w-0">

        {{-- Mobile top bar --}}
        <header class="lg:hidden sticky top-0 z-10 h-14 flex items-center gap-3 px-4 bg-white/90 backdrop-blur border-b border-slate-200">
            <button
                @click="sidebarOpen = true"
                class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 transition-colors"
                aria-label="เปิดเมนู"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <span class="text-sm font-medium text-slate-800 truncate">
                {{ $selectedRoom?->name ?? 'แผนผังห้องเรียน' }}
            </span>
        </header>

        {{-- Page content --}}
        <main class="flex-1 overflow-auto">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
                {{ $slot }}
            </div>
        </main>
    </div>
</div>
