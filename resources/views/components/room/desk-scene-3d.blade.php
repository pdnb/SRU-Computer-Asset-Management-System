@props([
    'scene' => ['columns' => 6, 'desks' => []],   //  ข้อมูลจาก RoomScene3dBuilder::build()
])

<div {{ $attributes->class('space-y-3') }}>
    <room-scene-3d
        wire:ignore
        data-scene="{{ json_encode($scene, JSON_UNESCAPED_UNICODE) }}"
        class="relative block h-[70vh] min-h-105 w-full overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200"
    >
        <div data-scene-fallback class="absolute inset-0 flex items-center justify-center text-sm text-slate-400">
            กำลังโหลดภาพจำลอง 3 มิติ…
        </div>
    </room-scene-3d>

    {{-- Legend --}}
    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500">
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>พร้อมใช้</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-amber-400"></span>มีปัญหา</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-red-500"></span>วิกฤต</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-300"></span>ไม่มีครุภัณฑ์</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-sky-400 shadow-[0_0_6px_var(--color-sky-400)]"></span>จอติด = เครื่องออนไลน์</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-800"></span>จอดับ = ออฟไลน์</span>
        <span class="ml-auto text-slate-400">ลากเพื่อหมุน · เลื่อนเพื่อซูม · คลิกโต๊ะเพื่อดูรายละเอียด</span>
    </div>
</div>
