<?php

namespace App\Livewire\Qr;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketSource;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\Room;
use App\Services\CompleteRepairTicket;
use App\Services\CreateRepairTicket;
use App\Services\MoveAsset;
use App\Services\StartRepairTicket;
use App\Services\UpdateAssetStatus;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.qr')]
#[Title('ข้อมูลครุภัณฑ์ — SRU Asset Tracking')]
class ScanAssetPage extends Component
{
    public Asset $asset;

    // ---------- Report form ----------
    public bool $showReportForm = false;
    public string $symptom = '';

    // ---------- Move form ----------
    public bool $showMoveForm = false;
    public string $moveRoomId = '';
    public string $moveDeskId = ''; // '' = none selected, 'storage' = คลัง
    public string $moveReason = '';

    // ---------- Complete repair form ----------
    public bool $showCompleteForm = false;
    public int $completeTicketId = 0;
    public string $actionsTaken = '';
    public string $partsUsed = '';
    public string $cost = '';
    public string $statusAfter = '';

    // ---------- Feedback ----------
    public string $successMessage = '';
    public string $errorMessage = '';

    public function mount(Asset $asset): void
    {
        $this->asset = $this->loadAsset($asset);
        $this->statusAfter = AssetStatus::InService->value;
    }

    // =========================================================
    // Report form
    // =========================================================

    public function openReportForm(): void
    {
        $this->showReportForm = true;
        $this->successMessage = '';
        $this->errorMessage   = '';
    }

    public function cancelReport(): void
    {
        $this->showReportForm = false;
        $this->reset(['symptom', 'errorMessage']);
    }

    public function submitReport(): void
    {
        $this->validate(['symptom' => ['required', 'string', 'max:1000']]);

        $source = auth()->user()->isAdmin()
            ? RepairTicketSource::Admin
            : RepairTicketSource::Staff;

        $desk = $this->asset->currentDesk();

        $ticket = CreateRepairTicket::create(
            asset: $this->asset,
            symptom: $this->symptom,
            source: $source,
            desk: $desk,
            reportedBy: auth()->id(),
        );

        if ($ticket === null) {
            $this->errorMessage = 'ครุภัณฑ์ชิ้นนี้มีใบงานซ่อมที่ยังเปิดอยู่แล้ว';
            return;
        }

        $this->successMessage = "สร้างใบงานซ่อม {$ticket->ticket_no} เรียบร้อยแล้ว";
        $this->showReportForm = false;
        $this->reset(['symptom', 'errorMessage']);
        $this->asset = $this->loadAsset($this->asset);
    }

    // =========================================================
    // Status update (quick)
    // =========================================================

    public function updateStatus(string $status): void
    {
        $enum = AssetStatus::tryFrom($status);
        if (! $enum) {
            return;
        }

        UpdateAssetStatus::update($this->asset, $enum);
        $this->asset = $this->loadAsset($this->asset);
        $this->successMessage = 'อัปเดตสถานะเรียบร้อยแล้ว';
    }

    // =========================================================
    // Move form
    // =========================================================

    public function openMoveForm(): void
    {
        $this->showMoveForm  = true;
        $this->moveRoomId    = '';
        $this->moveDeskId    = '';
        $this->moveReason    = '';
        $this->successMessage = '';
        $this->errorMessage   = '';
    }

    public function cancelMove(): void
    {
        $this->showMoveForm = false;
        $this->reset(['moveRoomId', 'moveDeskId', 'moveReason', 'errorMessage']);
    }

    /** Desks available for this asset type in the selected room */
    public function getAvailableDesksProperty(): array
    {
        if (! $this->moveRoomId) {
            return [];
        }

        $column   = $this->asset->type->deskForeignKey();
        $currentId = $this->asset->id;

        return Desk::query()
            ->where('room_id', $this->moveRoomId)
            ->where('is_active', true)
            ->where(function ($q) use ($column, $currentId) {
                $q->whereNull($column)->orWhere($column, $currentId);
            })
            ->with('room.building')
            ->orderBy('desk_number')
            ->get()
            ->mapWithKeys(fn (Desk $d) => [$d->id => $d->displayLabel()])
            ->all();
    }

    /** All active rooms for the room picker */
    public function getRoomsProperty(): array
    {
        return Room::query()
            ->where('is_active', true)
            ->with('building')
            ->orderBy('code')
            ->get()
            ->mapWithKeys(fn (Room $r) => [$r->id => "{$r->building->code} / {$r->code} — {$r->name}"])
            ->all();
    }

    public function updatedMoveRoomId(): void
    {
        // 'storage' is a pseudo-room; map it directly to the special desk id
        $this->moveDeskId = $this->moveRoomId === 'storage' ? 'storage' : '';
    }

    public function submitMove(): void
    {
        $this->validate([
            'moveDeskId'  => ['required'],
            'moveReason'  => ['required', 'string', 'max:1000'],
        ], [
            'moveDeskId.required'  => 'กรุณาเลือกโต๊ะปลายทางหรือเลือก "ถอดออก (คลัง)"',
            'moveReason.required'  => 'กรุณาระบุเหตุผลการย้าย',
        ]);

        $toDesk = $this->moveDeskId === 'storage'
            ? null
            : Desk::find((int) $this->moveDeskId);

        if ($this->moveDeskId !== 'storage' && ! $toDesk) {
            $this->errorMessage = 'ไม่พบโต๊ะปลายทาง';
            return;
        }

        try {
            MoveAsset::move($this->asset, $toDesk, $this->moveReason, auth()->user());
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
            return;
        }

        $to = $toDesk ? $toDesk->locationLabel() : 'คลัง';
        $this->successMessage = "ย้ายไปยัง {$to} เรียบร้อยแล้ว";
        $this->showMoveForm   = false;
        $this->reset(['moveRoomId', 'moveDeskId', 'moveReason', 'errorMessage']);
        $this->asset = $this->loadAsset($this->asset);
    }

    // =========================================================
    // Start / Complete repair ticket
    // =========================================================

    public function startTicket(int $ticketId): void
    {
        $ticket = $this->asset->repairTickets->firstWhere('id', $ticketId);
        if (! $ticket) {
            return;
        }

        StartRepairTicket::start($ticket);
        $this->successMessage = 'เปลี่ยนสถานะเป็น "กำลังซ่อม" แล้ว';
        $this->asset = $this->loadAsset($this->asset);
    }

    public function openCompleteForm(int $ticketId): void
    {
        $this->completeTicketId = $ticketId;
        $this->showCompleteForm = true;
        $this->actionsTaken     = '';
        $this->partsUsed        = '';
        $this->cost             = '';
        $this->statusAfter      = AssetStatus::InService->value;
        $this->errorMessage     = '';
    }

    public function cancelComplete(): void
    {
        $this->showCompleteForm = false;
        $this->reset(['completeTicketId', 'actionsTaken', 'partsUsed', 'cost', 'statusAfter', 'errorMessage']);
    }

    public function submitComplete(): void
    {
        $this->validate([
            'actionsTaken' => ['required', 'string', 'max:2000'],
            'partsUsed'    => ['nullable', 'string', 'max:500'],
            'cost'         => ['nullable', 'numeric', 'min:0'],
            'statusAfter'  => ['required', 'string'],
        ]);

        $statusEnum = AssetStatus::tryFrom($this->statusAfter);
        if (! $statusEnum) {
            return;
        }

        $ticket = $this->asset->repairTickets->firstWhere('id', $this->completeTicketId);
        if (! $ticket) {
            $this->errorMessage = 'ไม่พบใบงาน';
            return;
        }

        CompleteRepairTicket::complete(
            ticket: $ticket,
            actionsTaken: $this->actionsTaken,
            partsUsed: $this->partsUsed ?: null,
            cost: $this->cost !== '' ? (float) $this->cost : null,
            statusAfter: $statusEnum,
            repairedBy: auth()->id(),
        );

        $this->successMessage   = 'ปิดงานซ่อมเรียบร้อยแล้ว';
        $this->showCompleteForm = false;
        $this->reset(['completeTicketId', 'actionsTaken', 'partsUsed', 'cost', 'errorMessage']);
        $this->asset = $this->loadAsset($this->asset);
    }

    // =========================================================

    public function render(): \Illuminate\View\View
    {
        return view('livewire.qr.scan-asset-page');
    }

    private function loadAsset(Asset $asset): Asset
    {
        return $asset->fresh([
            'repairHistories.technician',
            'repairTickets' => fn ($q) => $q->latest()->limit(10),
            'repairTickets.assignee',
            'movements' => fn ($q) => $q->with(['fromDesk.room.building', 'toDesk.room.building', 'mover'])->latest('moved_at')->limit(10),
        ]);
    }
}
