<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    @include('reports.partials.pdf-thai-styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        * {
            margin: 0;
            padding: 0;
        }

        body {
            margin: 10mm;
            font-size: 10pt;
            color: #1e293b;
            line-height: 1.4;
        }

        h1 {
            font-size: 16pt;
            margin-bottom: 4pt;
            color: #0f172a;
        }

        .meta {
            font-size: 9pt;
            color: #64748b;
            margin-bottom: 14pt;
        }

        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16pt;
        }

        .summary td {
            width: 20%;
            padding: 8pt;
            border: 1pt solid #e2e8f0;
            text-align: center;
            vertical-align: top;
        }

        .summary-assets {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16pt;
        }

        .summary-assets th,
        .summary-assets td {
            border: 1pt solid #e2e8f0;
            padding: 6pt 8pt;
            text-align: center;
            font-size: 9pt;
        }

        .summary-assets th {
            background: #f8fafc;
            font-weight: bold;
        }

        .summary-assets .type-label {
            text-align: left;
            font-weight: bold;
        }

        .summary .label {
            font-size: 8pt;
            color: #64748b;
        }

        .summary .value {
            font-size: 14pt;
            font-weight: bold;
            margin-top: 4pt;
        }

        .value-green { color: #059669; }
        .value-yellow { color: #d97706; }
        .value-red { color: #dc2626; }
        .value-gray { color: #64748b; }

        h2 {
            font-size: 12pt;
            margin: 12pt 0 6pt;
            color: #0f172a;
        }

        table.rooms {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14pt;
        }

        table.rooms th,
        table.rooms td {
            border: 1pt solid #e2e8f0;
            padding: 5pt 6pt;
            font-size: 9pt;
        }

        table.rooms th {
            background: #f8fafc;
            text-align: left;
        }

        table.rooms td.num {
            text-align: center;
            width: 12%;
        }

        .desk-section {
            page-break-inside: avoid;
            margin-top: 10pt;
        }

        .desk-label {
            font-size: 8pt;
            color: #64748b;
            margin: 8pt 0 4pt;
        }

        table.desk-grid {
            width: 100%;
            border-collapse: collapse;
        }

        table.desk-grid td {
            padding: 3pt;
            vertical-align: top;
            width: 16.66%;
        }

        .desk-card {
            border: 1pt solid #cbd5e1;
            padding: 4pt;
            font-size: 7pt;
            min-height: 36pt;
        }

        .desk-card.green { background: #ecfdf5; border-color: #6ee7b7; }
        .desk-card.yellow { background: #fffbeb; border-color: #fcd34d; }
        .desk-card.red { background: #fef2f2; border-color: #fca5a5; }
        .desk-card.gray { background: #f8fafc; border-color: #cbd5e1; }

        .desk-num {
            font-weight: bold;
            font-size: 8pt;
            margin-bottom: 2pt;
        }

        .desk-status {
            font-size: 7pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <h1>รายงานความพร้อมโต๊ะ/ห้อง</h1>
    <p class="meta">
        ขอบเขต: {{ $scopeLabel }}<br>
        สร้างเมื่อ: {{ $generatedAt->timezone(config('app.timezone'))->translatedFormat('j F Y H:i') }} น.
    </p>

    <table class="summary">
        <tr>
            <td>
                <div class="label">อัตราพร้อมใช้</div>
                <div class="value value-green">{{ $deskCounts['readinessPercent'] }}%</div>
            </td>
            <td>
                <div class="label">พร้อมใช้</div>
                <div class="value value-green">{{ $deskCounts['green'] }}</div>
            </td>
            <td>
                <div class="label">มีปัญหา</div>
                <div class="value value-yellow">{{ $deskCounts['yellow'] }}</div>
            </td>
            <td>
                <div class="label">วิกฤต</div>
                <div class="value value-red">{{ $deskCounts['red'] }}</div>
            </td>
            <td>
                <div class="label">ไม่มีครุภัณฑ์</div>
                <div class="value value-gray">{{ $deskCounts['gray'] }}</div>
            </td>
        </tr>
    </table>

    <h2>จำแนกตามประเภทครุภัณฑ์</h2>
    <table class="summary-assets">
        <thead>
            <tr>
                <th>ประเภท</th>
                <th>อัตราพร้อมใช้</th>
                <th>พร้อมใช้</th>
                <th>มีปัญหา</th>
                <th>วิกฤต</th>
                <th>ว่าง</th>
            </tr>
        </thead>
        <tbody>
            @foreach (['case' => 'เคส', 'monitor' => 'หน้าจอ'] as $slot => $slotLabel)
                @php $slotCounts = $assetSlotCounts[$slot]; @endphp
                <tr>
                    <td class="type-label">{{ $slotLabel }}</td>
                    <td class="value-green">{{ $slotCounts['readinessPercent'] }}%</td>
                    <td class="value-green">{{ $slotCounts['green'] }}</td>
                    <td class="value-yellow">{{ $slotCounts['yellow'] }}</td>
                    <td class="value-red">{{ $slotCounts['red'] }}</td>
                    <td class="value-gray">{{ $slotCounts['gray'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>รายละเอียดตามห้อง</h2>
    <table class="rooms">
        <thead>
            <tr>
                <th>ห้อง</th>
                <th>อาคาร</th>
                <th class="num" style="text-align: center;">พร้อมใช้</th>
                <th class="num" style="text-align: center;">มีปัญหา</th>
                <th class="num" style="text-align: center;">วิกฤต</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rooms as $room)
                @php $counts = $room->desk_counts; @endphp
                <tr>
                    <td>{{ $room->name }}</td>
                    <td>{{ $room->building->name }}</td>
                    <td class="num">{{ $counts['green'] }}</td>
                    <td class="num">{{ $counts['yellow'] }}</td>
                    <td class="num">{{ $counts['red'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #64748b;">ไม่พบห้องตามเงื่อนไข</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($deskGrid !== null)
        <div class="desk-section">
            <h2>ผังโต๊ะ — {{ $deskGrid['room']->name }} ({{ $deskGrid['room']->building->name }})</h2>

            @if ($deskGrid['instructor'])
                <p class="desk-label">โต๊ะผู้สอน</p>
                @include('reports.partials.desk-card-pdf', ['desk' => $deskGrid['instructor']])
            @endif

            @if ($deskGrid['rows']->isNotEmpty())
                <p class="desk-label">โต๊ะผู้เรียน</p>
                <table class="desk-grid">
                    @foreach ($deskGrid['rows'] as $row)
                        <tr>
                            @foreach ($row as $desk)
                                <td>
                                    @include('reports.partials.desk-card-pdf', ['desk' => $desk])
                                </td>
                            @endforeach
                            @for ($i = $row->count(); $i < 6; $i++)
                                <td></td>
                            @endfor
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    @endif
</body>
</html>
