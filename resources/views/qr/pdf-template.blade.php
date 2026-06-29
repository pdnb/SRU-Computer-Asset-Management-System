<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face {
            font-family: 'Sarabun';
            src: url("{{ storage_path('fonts/Sarabun-Regular.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @page {
            size: {{ strtoupper($sheet->paper) }} {{ $sheet->orientation }};
            margin: {{ $sheet->marginMm }}mm;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Sarabun', 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            background: #fff;
        }

        table.grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        td.cell {
            width: {{ 100 / max(1, $sheet->columns) }}%;
            padding: {{ $sheet->gapMm / 2 }}mm;
            vertical-align: top;
        }

        .label-canvas {
            position: relative;
            width: {{ $template->label_width_mm }}mm;
            height: {{ $template->label_height_mm }}mm;
            overflow: hidden;
        }

        .element {
            position: absolute;
            overflow: hidden;
        }

        .element-text {
            line-height: 1.2;
            word-break: break-word;
        }

        .element-qr img {
            width: 100%;
            height: 100%;
            display: block;
        }
    </style>
</head>
<body>
@php
    $columns = max(1, $sheet->columns);
@endphp

<table class="grid">
    @foreach (array_chunk($labels, $columns) as $row)
    <tr>
        @foreach ($row as $label)
        <td class="cell">
            <div class="label-canvas">
                @foreach ($template->elements() as $element)
                    @include('qr.partials.template-element', ['element' => $element, 'label' => $label])
                @endforeach
            </div>
        </td>
        @endforeach
        @for ($i = count($row); $i < $columns; $i++)
        <td class="cell"></td>
        @endfor
    </tr>
    @endforeach
</table>
</body>
</html>
