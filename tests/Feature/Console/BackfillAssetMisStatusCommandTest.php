<?php

namespace Tests\Feature\Console;

use App\Services\BackfillAssetMisStatus;
use App\Services\BackfillAssetMisStatusResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackfillAssetMisStatusCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_runs_backfill_service(): void
    {
        $this->mock(BackfillAssetMisStatus::class, function ($mock): void {
            $mock->shouldReceive('run')
                ->once()
                ->with(false, true, 100)
                ->andReturn(new BackfillAssetMisStatusResult(updated: 3, skipped: 1));
        });

        $this->artisan('assets:backfill-mis-status')
            ->expectsOutput('อัปเดต 3 รายการ, ข้าม 1 รายการ')
            ->assertSuccessful();
    }

    public function test_command_supports_dry_run_and_all_options(): void
    {
        $this->mock(BackfillAssetMisStatus::class, function ($mock): void {
            $mock->shouldReceive('run')
                ->once()
                ->with(true, false, 50)
                ->andReturn(new BackfillAssetMisStatusResult(updated: 0, skipped: 0));
        });

        $this->artisan('assets:backfill-mis-status --dry-run --all --chunk=50')
            ->expectsOutput('โหมด dry-run — ไม่บันทึกข้อมูล')
            ->assertSuccessful();
    }

    public function test_command_fails_when_backfill_reports_connection_error(): void
    {
        $this->mock(BackfillAssetMisStatus::class, function ($mock): void {
            $mock->shouldReceive('run')
                ->once()
                ->andReturn(new BackfillAssetMisStatusResult(
                    updated: 0,
                    skipped: 0,
                    errors: ['Connection refused'],
                ));
        });

        $this->artisan('assets:backfill-mis-status')
            ->expectsOutput('Connection refused')
            ->assertFailed();
    }
}
