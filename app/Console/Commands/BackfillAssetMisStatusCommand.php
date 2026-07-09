<?php

namespace App\Console\Commands;

use App\Services\BackfillAssetMisStatus;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('assets:backfill-mis-status
                            {--dry-run : แสดงผลโดยไม่บันทึก}
                            {--all : อัปเดตทุกครุภัณฑ์ที่มี mis_asset_id แม้มี mis_status แล้ว}
                            {--chunk=100 : จำนวน record ต่อรอบ}')]
#[Description('ดึง assetstatus จาก PROMIS มาเติม mis_status ให้ครุภัณฑ์ที่นำเข้าแล้ว')]
class BackfillAssetMisStatusCommand extends Command
{
    public function handle(BackfillAssetMisStatus $backfill): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $onlyMissing = ! (bool) $this->option('all');
        $chunkSize = max(1, (int) $this->option('chunk'));

        if ($dryRun) {
            $this->warn('โหมด dry-run — ไม่บันทึกข้อมูล');
        }

        $result = $backfill->run(
            dryRun: $dryRun,
            onlyMissing: $onlyMissing,
            chunkSize: $chunkSize,
        );

        if ($result->hasErrors()) {
            foreach ($result->errors as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $this->info("อัปเดต {$result->updated} รายการ, ข้าม {$result->skipped} รายการ");

        return self::SUCCESS;
    }
}
