<?php

namespace App\Livewire\Inspection;

use App\Enums\InspectionAssetOutcome;
use App\Enums\InspectionAssetSlot;
use App\Enums\RoomInspectionItemStatus;
use App\Models\Desk;
use App\Models\RoomInspection;
use App\Models\RoomInspectionItem;
use App\Services\CompleteInspectionDesk;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.qr')]
#[Title('ตรวจโต๊ะ — SRU Asset Tracking')]
class RoomInspectionDeskPage extends Component
{
    public RoomInspection $inspection;

    public Desk $desk;

    public RoomInspectionItem $item;

    /** @var array<string, string> */
    public array $outcomes = [];

    /** @var array<string, string> */
    public array $notes = [];

    public string $deskNotes = '';

    public string $successMessage = '';

    public string $errorMessage = '';

    public function mount(RoomInspection $roomInspection, Desk $desk): void
    {
        abort_unless(auth()->user()?->canRepairAssets(), 403);

        $this->inspection = $roomInspection->load('room.building');

        abort_unless($desk->room_id === $roomInspection->room_id, 404);

        $this->desk = $desk->load(['caseAsset', 'monitorAsset']);

        $this->item = $roomInspection->items()
            ->where('desk_id', $desk->id)
            ->with('assets.asset')
            ->firstOrFail();

        foreach ($this->item->assets as $itemAsset) {
            if (! $itemAsset->isApplicable()) {
                continue;
            }

            $slot = $itemAsset->slot->value;
            $this->outcomes[$slot] = $itemAsset->outcome?->value ?? InspectionAssetOutcome::Ok->value;
            $this->notes[$slot] = $itemAsset->note ?? '';
        }

        $this->deskNotes = $this->item->notes ?? '';
    }

    public function saveDesk(): void
    {
        $this->errorMessage = '';
        $this->successMessage = '';

        $slotResults = [];

        foreach ($this->item->assets as $itemAsset) {
            if (! $itemAsset->isApplicable()) {
                continue;
            }

            $slot = $itemAsset->slot->value;

            $this->validate([
                "outcomes.{$slot}" => ['required', 'in:ok,damaged,missing'],
                "notes.{$slot}" => ['nullable', 'string', 'max:1000'],
            ]);

            $slotResults[$slot] = [
                'outcome' => $this->outcomes[$slot],
                'note' => $this->notes[$slot] ?? null,
            ];
        }

        try {
            CompleteInspectionDesk::record(
                $this->item,
                $slotResults,
                auth()->user(),
                $this->deskNotes ?: null,
            );

            $this->inspection->load('items');
            $nextDesk = $this->nextPendingDesk();

            if ($nextDesk) {
                $this->redirectRoute('inspection.desk', [$this->inspection, $nextDesk], navigate: true);
            } else {
                $this->redirectRoute('inspection.session', $this->inspection, navigate: true);
            }
        } catch (\InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    private function nextPendingDesk(): ?Desk
    {
        $items = $this->inspection->items()
            ->with('desk')
            ->get()
            ->sortBy(fn ($i) => $i->desk->desk_number)
            ->values();

        $pending = $items->filter(
            fn ($i) => $i->status !== RoomInspectionItemStatus::Checked
        );

        if ($pending->isEmpty()) {
            return null;
        }

        $currentNumber = $this->desk->desk_number;

        $next = $pending->first(fn ($i) => $i->desk->desk_number > $currentNumber)
            ?? $pending->first();

        return $next->desk;
    }

    public function getDeskPositionProperty(): int
    {
        $sorted = $this->inspection->items()
            ->with('desk')
            ->get()
            ->sortBy(fn ($i) => $i->desk->desk_number)
            ->values();

        $index = $sorted->search(fn ($i) => $i->desk_id === $this->desk->id);

        return $index !== false ? $index + 1 : 1;
    }

    public function getDeskTotalProperty(): int
    {
        return $this->inspection->items()->count();
    }

    public function getHasNextPendingProperty(): bool
    {
        return $this->inspection->items()
            ->where('status', '!=', RoomInspectionItemStatus::Checked)
            ->where('desk_id', '!=', $this->desk->id)
            ->exists();
    }

    public function getApplicableSlotsProperty(): array
    {
        return $this->item->assets
            ->filter(fn ($a) => $a->isApplicable())
            ->values()
            ->all();
    }

    public function render(): View
    {
        return view('livewire.inspection.room-inspection-desk-page', [
            'outcomeOptions' => InspectionAssetOutcome::cases(),
            'slotLabels' => InspectionAssetSlot::labels(),
        ]);
    }
}
