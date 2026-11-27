<?php

namespace App\Livewire\Inspection;

use App\Models\RoomInspection;
use App\Services\CancelRoomInspection;
use App\Services\CompleteRoomInspection;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.qr')]
#[Title('ตรวจเช็คห้อง — SRU Asset Tracking')]
class RoomInspectionSessionPage extends Component
{
    public RoomInspection $inspection;

    public bool $showCancelForm = false;

    public string $cancelReason = '';

    public string $successMessage = '';

    public string $errorMessage = '';

    public function mount(RoomInspection $roomInspection): void
    {
        abort_unless(auth()->user()?->canRepairAssets(), 403);

        $this->inspection = $roomInspection->load([
            'room.building',
            'room.inspector',
            'inspector',
            'items.desk',
            'items.assets',
            'facilityChecks',
        ]);
    }

    public function completeInspection(): void
    {
        $this->errorMessage = '';
        $this->successMessage = '';

        try {
            CompleteRoomInspection::complete($this->inspection, auth()->user());
            $this->successMessage = 'ปิดรอบการตรวจเรียบร้อยแล้ว';
            $this->inspection = $this->inspection->fresh([
                'room.building',
                'room.inspector',
                'inspector',
                'items.desk',
                'items.assets',
                'facilityChecks',
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openCancelForm(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->showCancelForm = true;
        $this->cancelReason = '';
        $this->errorMessage = '';
    }

    public function cancelCancelForm(): void
    {
        $this->showCancelForm = false;
        $this->cancelReason = '';
    }

    public function cancelInspection(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->validate([
            'cancelReason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            CancelRoomInspection::cancel($this->inspection, auth()->user(), $this->cancelReason ?: null);
            $this->showCancelForm = false;
            $this->successMessage = 'ยกเลิกรอบการตรวจแล้ว';
            $this->inspection = $this->inspection->fresh([
                'room.building',
                'room.inspector',
                'inspector',
                'items.desk',
                'items.assets',
                'facilityChecks',
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(): View
    {
        return view('livewire.inspection.room-inspection-session-page');
    }
}
