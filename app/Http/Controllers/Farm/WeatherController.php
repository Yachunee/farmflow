<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class WeatherController extends Controller
{
    public function index(Request $request, WeatherService $weather): Response
    {
        $farm = $request->user()->farm()->firstOrFail();
        $current = $weather->current($farm);

        return Inertia::render('farm/weather', [
            'hasCoordinates' => $farm->latitude !== null && $farm->longitude !== null,
            'timezone' => $farm->timezone,
            'current' => $current ? [
                'time' => $current->recorded_at->toIso8601String(),
                'temperature' => $current->temperature,
                'humidity' => $current->humidity,
                'rain' => $current->rainfall,
                'probability' => $current->rain_probability,
                'et0' => $current->et0_mm,
                'code' => $current->weather_code,
                'wind' => $current->wind_speed,
            ] : null,
            'outlook' => $weather->outlook($farm),
            'warnings' => $weather->warnings($farm),
            'hourly' => $weather->hourly($farm),
            'daily' => $weather->daily($farm),
        ]);
    }

    /**
     * Pull a fresh forecast now instead of waiting for the hourly schedule.
     */
    public function refresh(Request $request, WeatherService $weather): RedirectResponse
    {
        $farm = $request->user()->farm()->firstOrFail();

        try {
            $weather->fetch($farm);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Could not reach the weather service. The last forecast is still shown.');
        }

        return back()->with('success', 'Forecast updated.');
    }
}
