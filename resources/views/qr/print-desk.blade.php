<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>QR โต๊ะ ({{ count($cards) }} รายการ)</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Sarabun', 'Arial', sans-serif;
            background: #fff;
        }

        .page {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            padding: 24px;
        }

        .card {
            width: 240px;
            border: 2px solid #1d4ed8;
            border-radius: 12px;
            padding: 16px;
            text-align: center;
            page-break-inside: avoid;
        }

        .logo-row {
            font-size: 10px;
            font-weight: 700;
            color: #1d4ed8;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .qr-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 10px;
        }

        .qr-wrap svg {
            width: 160px;
            height: 160px;
        }

        .desk-label {
            font-size: 18px;
            font-weight: 800;
            color: #111827;
            margin-bottom: 2px;
        }

        .room-label {
            font-size: 11px;
            color: #6b7280;
        }

        .url {
            font-size: 9px;
            color: #9ca3af;
            margin-top: 8px;
            word-break: break-all;
        }

        @media print {
            body { background: #fff; }

            .card {
                border: 2px solid #1d4ed8 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="padding:16px; background:#f3f4f6; display:flex; gap:12px; align-items:center;">
        <button onclick="window.print()"
            style="background:#1d4ed8;color:#fff;border:none;padding:8px 20px;border-radius:8px;cursor:pointer;font-size:14px;">
            🖨 พิมพ์
        </button>
        <a href="{{ url()->previous() }}" style="font-size:14px;color:#374151;">← กลับ</a>
        <span style="font-size:13px;color:#6b7280;">พิมพ์ QR โต๊ะ {{ count($cards) }} รายการ</span>
    </div>

    <div class="page">
        @foreach ($cards as $card)
            @include('qr.partials.desk-card')
        @endforeach
    </div>

</body>
</html>
