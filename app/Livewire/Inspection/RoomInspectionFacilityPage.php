<?php

namespace App\Livewire\Inspection;

use App\Enums\FacilityCleanlinessOutcome;
use App\Enums\FacilityEquipmentOutcome;
use App\Enums\RoomFacility;
use App\Models\RoomInspection;
use App\Models\RoomInspectionFacilityCheck;
use App\Services\RecordFacilityChecks;
use App\Services\StartRoomInspection;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.qr')]
#[Title('ตรวจสิ่งอำนวยความสะดวก — SRU Asset Tracking')]
class RoomInspectionFacilityPage extends Component
{
    public RoomInspection $inspection;

    /** @var array<string, string> */
    public array $outcomes = [];

    /** @var array<string, string> */
    public array $notes = [];

    public string $errorMessage = '';

    public function mount(RoomInspection $roomInspection): void
    {
        abort_unless(auth()->user()?->canRepairAssets(), 403);

        $this->inspection = $roomInspection->load([
            'room.building',
            'facilityChecks',
        ]);

        if (! $this->inspection->isFullyChecked()) {
            abort(403, 'ต้องตรวจโต๊ะครบก่อนตรวจสิ่งอำนวยความสะดวก');
        }

        StartRoomInspection::ensureFacilityChecks($this->inspection);
        $this->inspection->load('facilityChecks');

        $checksByFacility = $this->inspection->facilityChecks->keyBy(
            fn (RoomInspectionFacilityCheck $check): string => $check->facility->value,
        );

        foreach (RoomFacility::cases() as $facility) {
            $key = $facility->value;
            $check = $checksByFacility->get($key);

            if ($facility->isEquipment()) {
                $this->outcomes[$key] = $check?->outcome ?? FacilityEquipmentOutcome::Ok->value;
            } else {
                $this->outcomes[$key] = $check?->outcome ?? FacilityCleanlinessOutcome::Clean->value;
            }

            $this->notes[$key] = $check?->note ?? '';
        }
    }

    public function saveFacilities(): void
    {
        $this->errorMessage = '';

        $facilityResults = [];

        foreach (RoomFacility::cases() as $facility) {
            $key = $facility->value;

            if ($facility->isEquipment()) {
                $allowed = implode(',', array_column(FacilityEquipmentOutcome::cases(), 'value'));
            } else {
                $allowed = implode(',', array_column(FacilityCleanlinessOutcome::cases(), 'value'));
            }

            $this->validate([
                "outcomes.{$key}" => ['required', "in:{$allowed}"],
                "notes.{$key}" => ['nullable', 'string', 'max:1000'],
            ]);

            $facilityResults[$key] = [
                'outcome' => $this->outcomes[$key],
                'note' => $this->notes[$key] ?? null,
            ];
        }

        try {
            RecordFacilityChecks::record($this->inspection, $facilityResults, auth()->user());
            $this->redirectRoute('inspection.session', $this->inspection, navigate: true);
        } catch (\InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(): View
    {
        return view('livewire.inspection.room-inspection-facility-page', [
            'equipmentFacilities' => RoomFacility::equipmentCases(),
            'cleanlinessFacilities' => RoomFacility::cleanlinessCases(),
            'equipmentOutcomes' => FacilityEquipmentOutcome::cases(),
            'cleanlinessOutcomes' => FacilityCleanlinessOutcome::cases(),
        ]);
    }
}
