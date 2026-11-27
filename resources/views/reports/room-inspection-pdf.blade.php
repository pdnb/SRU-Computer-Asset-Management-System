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

        h2 {
            font-size: 12pt;
            margin: 12pt 0 6pt;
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
            margin-bottom: 12pt;
        }

        .summary td {
            width: 20%;
            padding: 8pt;
            border: 1pt solid #e2e8f0;
            text-align: center;
            vertical-align: top;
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

        .summary .delta {
            font-size: 7pt;
            color: #64748b;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
        }

        table.data th,
        table.data td {
            border: 1pt solid #e2e8f0;
            padding: 4pt 6pt;
            font-size: 8.5pt;
            vertical-align: top;
        }

        table.data th {
            background: #f8fafc;
            text-align: left;
        }

        table.data td.num,
        table.data th.num {
            text-align: center;
        }

        .muted { color: #64748b; }
        .small { font-size: 7.5pt; }
        .value-green { color: #059669; }
        .value-blue { color: #2563eb; }
        .value-yellow { color: #d97706; }
        .value-red { color: #dc2626; }
        .value-gray { color: #64748b; }

        .section {
            page-break-inside: avoid;
        }

        .footer {
            margin-top: 12pt;
            font-size: 8pt;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    @php
        $cards = [
            ['key' => 'completed', 'label' => 'ตรวจเสร็จแล้ว', 'class' => 'value-green'],
            ['key' => 'roomsInspected', 'label' => 'ห้องที่ตรวจแล้ว', 'class' => 'value-blue', 'suffix' => ' / '.$summary['roomsInScope']],
            ['key' => 'issues', 'label' => 'ปัญหาที่พบ', 'class' => 'value-red'],
            ['key' => 'inProgress', 'label' => 'กำลังตรวจ', 'class' => 'value-yellow'],
            ['key' => 'cancelled', 'label' => 'ยกเลิก', 'class' => 'value-gray'],
        ];
        $thaiDate = fn ($date): string => $date ? \App\Services\RoomInspectionReportService::thaiShortDate($date) : '—';
    @endphp

    <h1>รายงานสรุปการตรวจเช็คห้องรายสัปดาห์</h1>
    <p class="meta">
        {{ $weekLabel }}<br>
        ขอบเขต: {{ $scopeLabel }}<br>
        สร้างเมื่อ: {{ $generatedAt->timezone(config('app.timezone'))->translatedFormat('j F Y H:i') }} น.
    </p>

    <table class="summary">
        <tr>
            @foreach ($cards as $card)
                @php $delta = $summary[$card['key']] - $previousSummary[$card['key']]; @endphp
                <td>
                    <div class="label">{{ $card['label'] }}</div>
                    <div class="value {{ $card['class'] }}">{{ $summary[$card['key']] }}{{ $card['suffix'] ?? '' }}</div>
                    <div class="delta">
                        @if ($delta === 0)
                            เท่ากับสัปดาห์ก่อน
                        @else
                            {{ $delta > 0 ? '+' : '−' }}{{ abs($delta) }} จากสัปดาห์ก่อน
                        @endif
                    </div>
                </td>
            @endforeach
        </tr>
    </table>
    <p class="small muted">ครอบคลุมห้อง {{ $summary['coveragePercent'] }}% · ผลตรวจและปัญหานับเฉพาะรอบตรวจที่เสร็จสิ้น</p>

    <div class="section">
        <h2>การตรวจรายวัน</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>วัน</th>
                    <th class="num">เริ่มตรวจ</th>
                    <th class="num">ตรวจเสร็จ</th>
                    <th class="num">ปัญหาที่พบ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($dailyBreakdown as $day)
                    <tr>
                        <td>{{ $day['dayName'] }} {{ $thaiDate($day['date']) }}</td>
                        <td class="num">{{ $day['total'] ?: '–' }}</td>
                        <td class="num">{{ $day['completed'] ?: '–' }}</td>
                        <td class="num {{ $day['issues'] > 0 ? 'value-red' : '' }}">{{ $day['issues'] ?: '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>ผลตรวจครุภัณฑ์บนโต๊ะ</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>ประเภท</th>
                    <th class="num">ตรวจทั้งหมด</th>
                    <th class="num">ปกติ</th>
                    <th class="num">ชำรุด</th>
                    <th class="num">สูญหาย</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($assetOutcomeCounts as $counts)
                    <tr>
                        <td>{{ $counts['label'] }}</td>
                        <td class="num">{{ $counts['total'] }}</td>
                        <td class="num value-green">{{ $counts['ok'] }}</td>
                        <td class="num value-yellow">{{ $counts['damaged'] }}</td>
                        <td class="num value-red">{{ $counts['missing'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>ผลตรวจสภาพห้องและอุปกรณ์ส่วนกลาง</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>รายการ</th>
                    <th>ผลตรวจ</th>
                    <th class="num">มีปัญหา</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($facilityOutcomeCounts as $facility)
                    <tr>
                        <td>{{ $facility['label'] }}</td>
                        <td>
                            @if ($facility['checked'] === 0)
                                <span class="muted">ยังไม่มีผลตรวจ</span>
                            @else
                                {{ collect($facility['outcomes'])->map(fn (int $count, string $label): string => "{$label} {$count}")->implode(' · ') }}
                            @endif
                        </td>
                        <td class="num {{ $facility['issues'] > 0 ? 'value-red' : '' }}">{{ $facility['issues'] ?: '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2>สรุปรายห้อง</h2>
    <table class="data">
        <thead>
            <tr>
                <th>ห้อง</th>
                <th>อาคาร</th>
                <th>ผู้รับผิดชอบตรวจห้อง</th>
                <th class="num">ตรวจเสร็จ</th>
                <th>ตรวจล่าสุด</th>
                <th class="num">ชำรุด</th>
                <th class="num">สูญหาย</th>
                <th class="num">สภาพห้อง</th>
                <th class="num">ค้างติดตาม</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($roomRows as $row)
                <tr>
                    <td>{{ $row['room']->name }}</td>
                    <td>{{ $row['room']->building?->name }}</td>
                    <td>{{ $row['room']->inspector?->name ?? 'ยังไม่กำหนด' }}</td>
                    <td class="num">{{ $row['completedCount'] }}</td>
                    <td>
                        @if ($row['lastCompleted'])
                            {{ $thaiDate($row['lastCompleted']->completed_at) }}
                            <div class="small muted">{{ $row['lastCompleted']->inspector?->name }}</div>
                        @else
                            <span class="muted">ยังไม่ได้ตรวจ</span>
                        @endif
                    </td>
                    <td class="num">{{ $row['damaged'] ?: '–' }}</td>
                    <td class="num">{{ $row['missing'] ?: '–' }}</td>
                    <td class="num">{{ $row['facilityIssues'] ?: '–' }}</td>
                    <td class="num">{{ $row['openFollowups'] ?: '–' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="num muted">ไม่พบห้องตามเงื่อนไขที่เลือก</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($uninspectedRooms->isNotEmpty())
        <h2>ห้องที่ยังไม่ได้ตรวจในสัปดาห์นี้ ({{ $uninspectedRooms->count() }})</h2>
        <p class="small">
            {{ $uninspectedRooms->map(fn ($room): string => $room->name.' ('.($room->building?->name ?? '—').') — '.($room->inspector?->name ?? 'ยังไม่กำหนด'))->implode(', ') }}
        </p>
    @endif

    <h2>รายการปัญหาที่พบ ({{ $discrepancies->count() }})</h2>
    <table class="data">
        <thead>
            <tr>
                <th>วันที่</th>
                <th>ห้อง</th>
                <th>ตำแหน่ง/รายการ</th>
                <th>ผลตรวจ</th>
                <th>หมายเหตุ</th>
                <th>ติดตาม</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($discrepancies as $issue)
                <tr>
                    <td>{{ $thaiDate($issue['date']) }}</td>
                    <td>{{ $issue['room'] }}<div class="small muted">{{ $issue['building'] }}</div></td>
                    <td>
                        {{ $issue['location'] }}
                        @if ($issue['assetCode'])
                            <div class="small muted">{{ $issue['assetCode'] }}</div>
                        @endif
                    </td>
                    <td class="{{ $issue['severity'] === 'danger' ? 'value-red' : 'value-yellow' }}">{{ $issue['outcome'] }}</td>
                    <td>{{ $issue['note'] ?: '–' }}</td>
                    <td>{{ $issue['followup'] ?? '–' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="num muted">ไม่พบปัญหาในสัปดาห์นี้</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">ระบบติดตามครุภัณฑ์ — รายงานนี้สร้างโดยอัตโนมัติ</p>
</body>
</html>
