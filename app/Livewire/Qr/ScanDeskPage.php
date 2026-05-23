<?php

namespace App\Livewire\Qr;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketSource;
use App\Models\Asset;
use App\Models\Desk;
use App\Services\CreateRepairTicket;
use App\Services\UpdateAssetStatus;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.qr')]
#[Title('สถานะโต๊ะ — SRU Asset Tracking')]
class ScanDeskPage extends Component
{
    public Desk $desk;

    // Report form
    public bool $showReportForm = false;
    public string $selectedAssetId = '';
    public string $symptom = '';
    public string $reporterName = '';
    public string $reporterContact = '';
    public string $successMessage = '';
    public string $errorMessage = '';

    // Staff status change
    public string $statusChangeAssetId = '';
    public string $newStatus = '';
    public string $statusSuccessMessage = '';

    public function mount(Desk $desk): void
    {
        $this->desk = $desk->load(['room.building', 'caseAsset', 'monitorAsset']);
    }

    /** Asset choices for the "report broken" form */
    public function getAssetChoicesProperty(): array
    {
        $choices = [];

        if ($this->desk->caseAsset) {
            $choices[$this->desk->caseAsset->id] = "เคส — {$this->desk->caseAsset->asset_code}";
        }

        if ($this->desk->monitorAsset) {
            $choices[$this->desk->monitorAsset->id] = "หน้าจอ — {$this->desk->monitorAsset->asset_code}";
        }

        return $choices;
    }

    public function openReportForm(): void
    {
        $this->showReportForm = true;
        $this->selectedAssetId = array_key_first($this->getAssetChoicesProperty()) ?? '';
        $this->successMessage = '';
        $this->errorMessage = '';
    }

    public function cancelReport(): void
    {
        $this->showReportForm = false;
        $this->reset(['selectedAssetId', 'symptom', 'reporterName', 'reporterContact', 'errorMessage']);
    }

    public function submitReport(): void
    {
        $this->validate([
            'selectedAssetId' => ['required', 'exists:assets,id'],
            'symptom'         => ['required', 'string', 'max:1000'],
            'reporterName'    => ['nullable', 'string', 'max:100'],
            'reporterContact' => ['nullable', 'string', 'max:100'],
        ]);

        $rateLimiterKey = 'report-desk-' . request()->ip() . '-' . $this->desk->id;

        if (RateLimiter::tooManyAttempts($rateLimiterKey, 10)) {
            $this->errorMessage = 'แจ้งเสียบ่อยเกินไป กรุณารอสักครู่';

            return;
        }

        RateLimiter::hit($rateLimiterKey, 60);

        $asset = Asset::find($this->selectedAssetId);

        if (! $asset) {
            $this->errorMessage = 'ไม่พบครุภัณฑ์ที่เลือก';

            return;
        }

        $source = $this->resolveSource();

        $ticket = CreateRepairTicket::create(
            asset: $asset,
            symptom: $this->symptom,
            source: $source,
            desk: $this->desk,
            reporterName: $this->reporterName ?: null,
            reporterContact: $this->reporterContact ?: null,
            reportedBy: auth()->id(),
        );

        if ($ticket === null) {
            $this->errorMessage = 'ครุภัณฑ์ชิ้นนี้มีใบงานซ่อมที่ยังเปิดอยู่แล้ว ไม่สามารถแจ้งซ้ำได้';

            return;
        }

        $this->successMessage = "แจ้งเสียสำเร็จ หมายเลขใบงาน: {$ticket->ticket_no}";
        $this->showReportForm = false;
        $this->reset(['selectedAssetId', 'symptom', 'reporterName', 'reporterContact', 'errorMessage']);

        // Refresh desk so UI reflects the updated asset status
        $this->desk = $this->desk->fresh(['room.building', 'caseAsset', 'monitorAsset']);
    }

    /** Staff/Admin: quick status change for an asset on this desk */
    public function updateAssetStatus(int $assetId, string $status): void
    {
        if (! auth()->check() || ! auth()->user()->canRepairAssets()) {
            abort(403);
        }

        $enum = AssetStatus::tryFrom($status);
        if (! $enum) {
            return;
        }

        $asset = Asset::find($assetId);

        if (! $asset) {
            return;
        }

        // Allow only assets on this desk
        if ($asset->id !== $this->desk->case_asset_id && $asset->id !== $this->desk->monitor_asset_id) {
            return;
        }

        UpdateAssetStatus::update($asset, $enum);

        $this->desk = $this->desk->fresh(['room.building', 'caseAsset', 'monitorAsset']);
        $this->statusSuccessMessage = "อัปเดตสถานะเรียบร้อยแล้ว";
    }

    private function resolveSource(): RepairTicketSource
    {
        if (! auth()->check()) {
            return RepairTicketSource::PublicDeskQr;
        }

        return auth()->user()->isAdmin()
            ? RepairTicketSource::Admin
            : RepairTicketSource::Staff;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.qr.scan-desk-page');
    }
}
