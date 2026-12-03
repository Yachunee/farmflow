<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\WateringScheduleRequest;
use App\Models\AuditLog;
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
        $schedule = $location->wateringSchedules()->create($request->scheduleData());
        AuditLog::record('schedule.created', $schedule, 'Added a '.substr($schedule->start_time, 0, 5)." watering schedule to {$location->name}.", $location->farm_id);

        return back()->with('success', 'Schedule added.');
    }

    public function update(WateringScheduleRequest $request, FarmLocation $location, WateringSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->location_id === $location->id, 404);

        $schedule->update($request->scheduleData());

        if ($changes = AuditLog::changesOf($schedule)) {
            AuditLog::record('schedule.updated', $schedule, "Changed a watering schedule of {$location->name}.", $location->farm_id, $changes);
        }

        return back()->with('success', 'Schedule saved.');
    }

    public function destroy(Request $request, FarmLocation $location, WateringSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->location_id === $location->id && $request->user()->farm_id === $location->farm_id, 404);

        $schedule->delete();
        AuditLog::record('schedule.deleted', $schedule, 'Removed the '.substr($schedule->start_time, 0, 5)." watering schedule from {$location->name}.", $location->farm_id);

        return back()->with('success', 'Schedule removed.');
    }
}
