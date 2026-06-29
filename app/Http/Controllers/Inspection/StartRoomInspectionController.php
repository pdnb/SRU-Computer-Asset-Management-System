<?php

namespace App\Http\Controllers\Inspection;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\StartRoomInspection;
use Illuminate\Http\RedirectResponse;

class StartRoomInspectionController extends Controller
{
    public function __invoke(Room $room): RedirectResponse
    {
        abort_unless(auth()->user()?->canRepairAssets(), 403);

        $inspection = StartRoomInspection::start($room, auth()->user());

        return redirect()->route('inspection.session', $inspection);
    }
}
