<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    @include('reports.partials.pdf-thai-styles')
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        * { margin: 0; padding: 0; }
        body { margin: 10mm; font-size: 10pt; color: #1e293b; line-height: 1.4; }
        h1 { font-size: 16pt; margin-bottom: 4pt; color: #0f172a; }
        .meta { font-size: 9pt; color: #64748b; margin-bottom: 12pt; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1pt solid #e2e8f0; padding: 5pt 7pt; font-size: 9pt; text-align: left; }
        th { background: #f8fafc; font-weight: bold; }
        .center { text-align: center; }
    </style>
</head>
<body>
    <h1>ประวัติตรวจเช็คห้อง</h1>
    <div class="meta">
        ทั้งหมด {{ $inspections->count() }} รายการ · สร้างเมื่อ {{ $generatedAt->format('d/m/Y H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>ห้อง</th>
                <th>อาคาร</th>
                <th>ผู้ตรวจ</th>
                <th>สถานะ</th>
                <th class="center">โต๊ะ</th>
                <th class="center">สิ่งอำนวยความสะดวก</th>
                <th>เริ่มเมื่อ</th>
                <th>ปิดรอบเมื่อ</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($inspections as $inspection)
                <tr>
                    <td>{{ $inspection->room?->name }}</td>
                    <td>{{ $inspection->room?->building?->name ?? '—' }}</td>
                    <td>{{ $inspection->inspector?->name ?? '—' }}</td>
                    <td>{{ $inspection->status->label() }}</td>
                    <td class="center">{{ $inspection->progressLabel() }}</td>
                    <td class="center">{{ $inspection->facilityProgressLabel() }}</td>
                    <td>{{ $inspection->started_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $inspection->completed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">ไม่มีข้อมูล</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
