<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SRU Computer Asset Management')</title>
    <link href="https://fonts.googleapis.com/css2?family=Anuphan:wght@100..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        body { font-family: 'Anuphan', ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">

    <header class="sticky top-0 z-10 backdrop-blur-md bg-white/85 border-b border-slate-200/80">
        <div class="max-w-2xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ route('room-map') }}">
                    <div class="w-7 h-7 rounded-lg bg-blue-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </a>
                <a href="{{ route('room-map') }}">
                    <span class="font-semibold text-sm tracking-tight text-slate-800">SRU CAMS</span>
                </a>

            </div>
            <div class="flex items-center gap-2 text-sm">
                @auth
                    <span class="text-slate-500 hidden sm:inline text-xs">{{ auth()->user()->name }}</span>
                    <a href="{{ route('qr.passkeys') }}"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-medium text-slate-600 ring-1 ring-slate-200 bg-white hover:bg-slate-50 transition-colors">
                        Passkey
                    </a>
                    <form method="POST" action="{{ route('qr.logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-medium text-red-600 ring-1 ring-red-200 bg-white hover:bg-red-50 transition-colors">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            ออกจากระบบ
                        </button>
                    </form>
                @else
                    <a href="{{ route('qr.login') }}"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-medium text-blue-600 ring-1 ring-blue-200 bg-white hover:bg-blue-50 transition-colors">
                        เข้าสู่ระบบ
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 py-6 sm:py-8">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
