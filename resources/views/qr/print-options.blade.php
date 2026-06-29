<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — SRU Asset Tracking</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div class="mx-auto max-w-xl px-4 py-8">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('room-map') }}"
           class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-blue-600">
            ← กลับ
        </a>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h1 class="text-xl font-bold">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>

            <form method="GET" action="{{ $printUrl }}" class="mt-6 space-y-5">
                <div>
                    <label for="template" class="mb-1 block text-sm font-medium">Template</label>
                    <select
                        id="template"
                        name="template"
                        required
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        data-template-defaults='@json($templateSheetDefaults)'
                    >
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}" @selected($template->id === $defaults['template_id'])>
                                {{ $template->name }}@if ($template->is_default) (default) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="paper" class="mb-1 block text-sm font-medium">ขนาดกระดาษ</label>
                        <select id="paper" name="paper" class="w-full rounded-xl border-slate-300 text-sm">
                            @foreach ($sheetPapers as $value => $label)
                                <option value="{{ $value }}" @selected($value === $defaults['paper'])>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="orientation" class="mb-1 block text-sm font-medium">ทิศทาง</label>
                        <select id="orientation" name="orientation" class="w-full rounded-xl border-slate-300 text-sm">
                            @foreach ($sheetOrientations as $value => $label)
                                <option value="{{ $value }}" @selected($value === $defaults['orientation'])>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="columns" class="mb-1 block text-sm font-medium">คอลัมน์</label>
                        <input id="columns" name="columns" type="number" min="1" max="10" value="{{ $defaults['columns'] }}"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="rows" class="mb-1 block text-sm font-medium">แถว (0 = ไม่จำกัด)</label>
                        <input id="rows" name="rows" type="number" min="0" max="20" value="{{ $defaults['rows'] }}"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="margin" class="mb-1 block text-sm font-medium">ขอบ (mm)</label>
                        <input id="margin" name="margin" type="number" min="0" step="0.1" value="{{ $defaults['margin'] }}"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="gap" class="mb-1 block text-sm font-medium">ช่องว่าง (mm)</label>
                        <input id="gap" name="gap" type="number" min="0" step="0.1" value="{{ $defaults['gap'] }}"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700">
                    พิมพ์ PDF
                </button>
            </form>
        </div>
    </div>

    <script>
        const templateSelect = document.getElementById('template');
        const defaults = @json($templateSheetDefaults);

        templateSelect?.addEventListener('change', () => {
            const sheet = defaults[templateSelect.value];
            if (!sheet) return;

            document.getElementById('paper').value = sheet.paper;
            document.getElementById('orientation').value = sheet.orientation;
            document.getElementById('columns').value = sheet.columns;
            document.getElementById('rows').value = sheet.rows;
            document.getElementById('margin').value = sheet.margin;
            document.getElementById('gap').value = sheet.gap;
        });
    </script>
</body>
</html>
