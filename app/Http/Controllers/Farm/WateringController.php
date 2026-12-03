<?php

namespace App\Http\Controllers\Farm;

use App\Enums\IrrigationMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\StartWateringRequest;
use App\Models\AuditLog;
use App\Models\FarmLocation;
use App\Services\IrrigationEngine;
use App\Services\WateringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Manual valve control for a zone. Commands are queued; the ESP32 picks them up on its next poll.
 */
class WateringController extends Controller
{
    public function start(StartWateringRequest $request, FarmLocation $location, WateringService $watering, IrrigationEngine $engine): RedirectResponse
    {
        $device = $watering->controllerFor($location);

        $problem = match (true) {
            $location->irrigation_mode === IrrigationMode::Off => 'Zone irrigation is off. Switch the zone to manual or automatic first.',
            $device === null => 'No ESP32 controller is wired to this zone.',
            ! $device->isOnline() => 'The ESP32 controller is offline. Try again once it reconnects.',
            $watering->isBusy($location) => 'This zone is already watering.',
            default => null,
        };

        if ($problem !== null) {
            return back()->withErrors(['watering' => $problem]);
        }

        $outlook = $engine->outlookFor($location->farm);
        $override = $request->boolean('override_rain');

        if ($outlook['rain_expected'] && ! $override) {
            return back()->withErrors([
                'rain' => "Rain is forecast: {$outlook['rain_mm']} mm (up to ".round($outlook['max_probability'])."% chance) in the next {$outlook['hours']} hours. Water anyway?",
            ]);
        }

        $minutes = $request->integer('duration_minutes');

        $command = $watering->open(
            $location,
            $minutes * 60,
            IrrigationMode::Manual,
            $request->user(),
            $override && $outlook['rain_expected'] ? 'Manual run (rain forecast overridden).' : 'Manual run.',
            WateringService::TRIGGER_MANUAL,
        );

        if ($command === null) {
            return back()->withErrors(['watering' => 'This zone is already watering.']);
        }

        AuditLog::record('watering.started', $location, "Started watering {$location->name} for {$minutes} min".($override && $outlook['rain_expected'] ? ' (rain forecast overridden)' : '').'.', $location->farm_id);

        return back()->with('success', "Watering {$location->name} for {$minutes} min. The valve opens when the controller next checks in.");
    }

    public function stop(Request $request, FarmLocation $location, WateringService $watering): RedirectResponse
    {
        abort_unless($request->user()->farm_id === $location->farm_id, 403);

        if (! $watering->isBusy($location)) {
            return back()->withErrors(['watering' => 'This zone is not watering.']);
        }

        $watering->close($location, $request->user(), 'Stopped by '.$request->user()->name.'.');
        AuditLog::record('watering.stopped', $location, "Stopped watering {$location->name}.", $location->farm_id);

        return back()->with('success', "Stopping {$location->name}.");
    }
}
