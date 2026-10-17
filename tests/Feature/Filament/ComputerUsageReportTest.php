<?php

namespace Tests\Feature\Filament;

use App\Exports\ComputerUsageExport;
use App\Filament\Pages\ComputerUsageReport;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\AgentDevices\Pages\ViewAgentDevice;
use App\Filament\Widgets\ComputerUsageDailyChart;
use App\Filament\Widgets\ComputerUsageOverview;
use App\Models\AgentAppUsageHour;
use App\Models\AgentDevice;
use App\Models\AgentUsageHour;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ComputerUsageReportTest extends TestCase
{
    use RefreshDatabase;

    private function seedUsage(): AgentDevice
    {
        $room = Room::factory()->create(['name' => 'ห้องแล็บทดสอบ']);
        $device = AgentDevice::factory()->create(['hostname' => 'LAB-USAGE-01']);
        $hour = now()->subDay()->setTime(10, 0);

        AgentUsageHour::create(['agent_device_id' => $device->id, 'room_id' => $room->id, 'hour' => $hour, 'powered_minutes' => 60, 'in_use_minutes' => 45, 'samples' => 12]);
        AgentAppUsageHour::create(['agent_device_id' => $device->id, 'room_id' => $room->id, 'hour' => $hour, 'app_key' => 'code.exe', 'app_name' => 'Visual Studio Code', 'minutes' => 45]);

        return $device;
    }

    public function test_report_page_renders_rooms_and_apps(): void
    {
        $this->seedUsage();

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(ComputerUsageReport::class)
            ->assertOk()
            ->assertSee('ห้องแล็บทดสอบ')
            ->assertSee('Visual Studio Code')
            ->assertSee('LAB-USAGE-01')
            ->assertActionVisible('exportExcel');
    }

    public function test_staff_can_view_report_but_not_export(): void
    {
        Livewire::actingAs(User::factory()->staff()->create())
            ->test(ComputerUsageReport::class)
            ->assertOk()
            ->assertActionHidden('exportExcel');
    }

    public function test_admin_downloads_excel_export(): void
    {
        Excel::fake();
        $this->seedUsage();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.reports.computer-usage.excel', ['from' => now()->subDays(7)->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk();

        Excel::assertDownloaded(
            'computer-usage-'.now()->subDays(7)->toDateString().'_'.now()->toDateString().'.xlsx',
            fn (ComputerUsageExport $export) => count($export->sheets()) === 4
                && $export->service->summary()['in_use_hours'] === 0.8,
        );
    }

    public function test_staff_cannot_download_export(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.reports.computer-usage.excel'))
            ->assertForbidden();
    }

    public function test_range_is_limited_and_reversed_dates_are_swapped(): void
    {
        $service = ComputerUsageReport::makeService('2026-10-10', '2024-01-01', null, null);

        $this->assertSame('2026-10-10', $service->to()->toDateString());
        $this->assertSame('2025-10-10', $service->from()->toDateString());
        $this->assertSame(ComputerUsageReport::MAX_RANGE_DAYS - 1, (int) $service->from()->diffInDays($service->to()->startOfDay()));
    }

    public function test_dashboard_widgets_render(): void
    {
        $this->seedUsage();
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(ComputerUsageOverview::class)->assertOk()->assertSee('เครื่องออนไลน์ตอนนี้');
        Livewire::actingAs($admin)->test(ComputerUsageDailyChart::class)->assertOk();
        Livewire::actingAs($admin)->test(Dashboard::class)->assertOk();
    }

    public function test_device_page_shows_usage_section(): void
    {
        $device = $this->seedUsage();

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(ViewAgentDevice::class, ['record' => $device->getRouteKey()])
            ->assertOk()
            ->assertSee('การใช้งาน 30 วันล่าสุด')
            ->assertSee('Visual Studio Code (0.8 ชม.)');
    }
}
