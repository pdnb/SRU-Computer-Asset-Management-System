<?php

namespace App\Exports;

use App\Services\UsageReportService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** สถิติการใช้งานเครื่อง 4 ชีต: ห้อง / รายวัน / เครื่อง / โปรแกรม */
class ComputerUsageExport implements WithMultipleSheets
{
    public function __construct(public UsageReportService $service) {}

    public function sheets(): array
    {
        $service = $this->service;

        return [
            new UsageSheet('ห้อง', ['ห้อง', 'จำนวนเครื่อง', 'ชั่วโมงเปิดเครื่อง', 'ชั่วโมงใช้งาน', 'อัตราการใช้งาน (%)'],
                $service->byRoom()->map(fn (array $row) => [$row['room'], $row['devices'], $row['powered_hours'], $row['in_use_hours'], $row['utilization']])->all()),
            new UsageSheet('รายวัน', ['วันที่', 'ชั่วโมงเปิดเครื่อง', 'ชั่วโมงใช้งาน'],
                $service->daily()->map(fn (array $row) => [$row['date'], $row['powered_hours'], $row['in_use_hours']])->all()),
            new UsageSheet('เครื่อง', ['ชื่อเครื่อง', 'รหัสครุภัณฑ์', 'ชั่วโมงเปิดเครื่อง', 'ชั่วโมงใช้งาน'],
                $service->deviceTotals()->sortByDesc('in_use_hours')->map(fn (array $row) => [$row['hostname'], $row['asset_code'], $row['powered_hours'], $row['in_use_hours']])->values()->all()),
            new UsageSheet('โปรแกรม', ['โปรแกรม', 'ไฟล์', 'ชั่วโมง', 'จำนวนเครื่อง'],
                $service->topApps(500)->map(fn (array $row) => [$row['app_name'], $row['app_key'], $row['hours'], $row['devices']])->all()),
        ];
    }
}
