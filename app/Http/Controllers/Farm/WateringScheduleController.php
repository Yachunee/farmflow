<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\WateringScheduleRequest;
use App\Models\FarmLocation;
use App\Models\WateringSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Fixed watering times per zone, run in the farm's timezone and skipped when rain is forecast.
 */
class WateringScheduleController extends Controller
{
    public function store(WateringScheduleRequest $request, FarmLocation $location): RedirectResponse
    {
        $location->wateringSchedules()->create($request->scheduleData());

        return back()->with('success', 'Schedule added.');
    }

    public function update(WateringScheduleRequest $request, FarmLocation $location, WateringSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->location_id === $location->id, 404);

        $schedule->update($request->scheduleData());

        return back()->with('success', 'Schedule saved.');
    }

    public function destroy(Request $request, FarmLocation $location, WateringSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->location_id === $location->id && $request->user()->farm_id === $location->farm_id, 404);

        $schedule->delete();

        return back()->with('success', 'Schedule removed.');
    }
}
