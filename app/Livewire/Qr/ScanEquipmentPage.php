<?php

namespace App\Livewire\Qr;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketSource;
use App\Models\Equipment;
use App\Services\CompleteRepairTicket;
use App\Services\CreateRepairTicket;
use App\Services\MoveEquipment;
use App\Services\StartRepairTicket;
use App\Services\UpdateAssetStatus;
use App\Support\EquipmentPlaceOptions;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.qr')]
#[Title('ข้อมูลครุภัณฑ์อื่นๆ — SRU Asset Tracking')]
class ScanEquipmentPage extends Component
{
    public Equipment $equipment;

    public bool $showReportForm = false;

    public string $symptom = '';

    public bool $showMoveForm = false;

    public string $movePlace = '';

    public string $moveReason = '';

    public bool $showCompleteForm = false;

    public int $completeTicketId = 0;

    public string $actionsTaken = '';

    public string $partsUsed = '';

    public string $cost = '';

    public string $statusAfter = '';

    public string $successMessage = '';

    public string $errorMessage = '';

    public function mount(Equipment $equipment): void
    {
        $this->equipment = $this->loadEquipment($equipment);
        $this->statusAfter = AssetStatus::InService->value;
    }

    public function openReportForm(): void
    {
        $this->authorizeStaffAction();

        $this->showReportForm = true;
        $this->successMessage = '';
        $this->errorMessage = '';
    }

    public function cancelReport(): void
    {
        $this->showReportForm = false;
        $this->reset(['symptom', 'errorMessage']);
    }

    public function submitReport(): void
    {
        $this->authorizeStaffAction();

        $this->validate(['symptom' => ['required', 'string', 'max:1000']]);

        $source = auth()->user()->isAdmin()
            ? RepairTicketSource::Admin
            : RepairTicketSource::Staff;

        $ticket = CreateRepairTicket::create(
            asset: $this->equipment,
            symptom: $this->symptom,
            source: $source,
            reportedBy: auth()->id(),
        );

        if ($ticket === null) {
            $this->errorMessage = 'ครุภัณฑ์ชิ้นนี้มีใบงานซ่อมที่ยังเปิดอยู่แล้ว';

            return;
        }

        $this->successMessage = "สร้างใบงานซ่อม {$ticket->ticket_no} เรียบร้อยแล้ว";
        $this->showReportForm = false;
        $this->reset(['symptom', 'errorMessage']);
        $this->equipment = $this->loadEquipment($this->equipment);
    }

    public function updateStatus(string $status): void
    {
        $this->authorizeStaffAction();

        $enum = AssetStatus::tryFrom($status);

        if (! $enum) {
            return;
        }

        UpdateAssetStatus::update($this->equipment, $enum);
        $this->equipment = $this->loadEquipment($this->equipment);
        $this->successMessage = 'อัปเดตสถานะเรียบร้อยแล้ว';
    }

    public function openMoveForm(): void
    {
        $this->authorizeStaffAction();

        $this->showMoveForm = true;
        $this->movePlace = '';
        $this->moveReason = '';
        $this->successMessage = '';
        $this->errorMessage = '';
    }

    public function cancelMove(): void
    {
        $this->showMoveForm = false;
        $this->reset(['movePlace', 'moveReason', 'errorMessage']);
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function getPlacesProperty(): array
    {
        return EquipmentPlaceOptions::options();
    }

    public function submitMove(): void
    {
        $this->authorizeStaffAction();

        $this->validate([
            'movePlace' => ['required'],
            'moveReason' => ['required', 'string', 'max:1000'],
        ], [
            'movePlace.required' => 'กรุณาเลือกตำแหน่งปลายทางหรือเลือก "คลัง"',
            'moveReason.required' => 'กรุณาระบุเหตุผลการย้าย',
        ]);

        $isStorage = $this->movePlace === EquipmentPlaceOptions::STORAGE;
        $destination = $isStorage ? null : EquipmentPlaceOptions::find($this->movePlace);

        if (! $isStorage && ! $destination) {
            $this->errorMessage = 'ไม่พบตำแหน่งปลายทาง';

            return;
        }

        MoveEquipment::move($this->equipment, $destination, $this->moveReason, auth()->user());

        $to = $destination ? "{$destination->code} — {$destination->name}" : 'คลัง';
        $this->successMessage = "ย้ายไปยัง {$to} เรียบร้อยแล้ว";
        $this->showMoveForm = false;
        $this->reset(['movePlace', 'moveReason', 'errorMessage']);
        $this->equipment = $this->loadEquipment($this->equipment);
    }

    public function startTicket(int $ticketId): void
    {
        $this->authorizeStaffAction();

        $ticket = $this->equipment->repairTickets->firstWhere('id', $ticketId);

        if (! $ticket) {
            return;
        }

        StartRepairTicket::start($ticket);
        $this->successMessage = 'เปลี่ยนสถานะเป็น "กำลังซ่อม" แล้ว';
        $this->equipment = $this->loadEquipment($this->equipment);
    }

    public function openCompleteForm(int $ticketId): void
    {
        $this->authorizeStaffAction();

        $this->completeTicketId = $ticketId;
        $this->showCompleteForm = true;
        $this->actionsTaken = '';
        $this->partsUsed = '';
        $this->cost = '';
        $this->statusAfter = AssetStatus::InService->value;
        $this->errorMessage = '';
    }

    public function cancelComplete(): void
    {
        $this->showCompleteForm = false;
        $this->reset(['completeTicketId', 'actionsTaken', 'partsUsed', 'cost', 'statusAfter', 'errorMessage']);
    }

    public function submitComplete(): void
    {
        $this->authorizeStaffAction();

        $this->validate([
            'actionsTaken' => ['required', 'string', 'max:2000'],
            'partsUsed' => ['nullable', 'string', 'max:500'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'statusAfter' => ['required', 'string'],
        ]);

        $statusEnum = AssetStatus::tryFrom($this->statusAfter);

        if (! $statusEnum) {
            return;
        }

        $ticket = $this->equipment->repairTickets->firstWhere('id', $this->completeTicketId);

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

        $this->successMessage = 'ปิดงานซ่อมเรียบร้อยแล้ว';
        $this->showCompleteForm = false;
        $this->reset(['completeTicketId', 'actionsTaken', 'partsUsed', 'cost', 'errorMessage']);
        $this->equipment = $this->loadEquipment($this->equipment);
    }

    public function render(): View
    {
        return view('livewire.qr.scan-equipment-page', [
            'canManage' => $this->canManage(),
        ]);
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_active && $user->canRepairAssets();
    }

    private function authorizeStaffAction(): void
    {
        abort_unless($this->canManage(), 403);
    }

    private function loadEquipment(Equipment $equipment): Equipment
    {
        return $equipment->fresh([
            'room.building',
            'location.building',
            'repairHistories.technician',
            'repairTickets' => fn ($query) => $query->latest()->limit(10),
            'repairTickets.assignee',
            'images',
            'movements' => fn ($query) => $query->with(['fromRoom', 'toRoom', 'fromLocation', 'toLocation', 'mover'])->latest('moved_at')->limit(10),
        ]);
    }
}
