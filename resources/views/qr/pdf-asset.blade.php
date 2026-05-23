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
            size: A4 landscape;
            margin: 10mm;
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
            width: 33.33%;
            padding: 2.5mm;
            vertical-align: top;
        }

        .card {
            border: 1.5pt solid #002ecb;
            border-radius: 2mm;
            padding: 3mm;
            text-align: center;
        }

        .logo-row {
            font-size: 7pt;
            font-weight: bold;
            color: #002ecb;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 2mm;
        }

        .qr-img {
            width: 50mm;
            height: 50mm;
            display: block;
            margin: 0 auto 2mm;
        }

        .asset-code {
            font-size: 10pt;
            font-weight: bold;
            color: #111827;
            margin-bottom: 1mm;
        }

        .asset-type {
            font-size: 8pt;
            color: #6b7280;
            margin-bottom: 1mm;
        }

        .brand {
            font-size: 8pt;
            color: #374151;
        }

        .url {
            font-size: 5.5pt;
            color: #9ca3af;
            margin-top: 2mm;
            word-break: break-all;
        }
    </style>
</head>
<body>
<table class="grid">
    @foreach (array_chunk($cards, 4) as $row)
    <tr>
        @foreach ($row as $card)
        <td class="cell">
            <div class="card">
                <div class="logo-row">SRU Computer Asset Management</div>
                <img class="qr-img" src="{{ $card['qrData'] }}" />
                <div class="asset-code">{{ $card['model']->asset_code }}</div>
                <div class="asset-type">{{ $card['model']->type->label() }}</div>
                <div class="brand">{{ $card['model']->brand }} {{ $card['model']->model }}</div>
                <div class="url">{{ url('/a/' . $card['model']->qr_token) }}</div>
            </div>
        </td>
        @endforeach
        @for ($i = count($row); $i < 4; $i++)
        <td class="cell"></td>
        @endfor
    </tr>
    @endforeach
</table>
</body>
</html>
