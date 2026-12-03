<?php

namespace App\Http\Controllers\Farm;

use App\Enums\IrrigationMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\LocationRequest;
use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use App\Models\IrrigationSetting;
use App\Models\WateringSchedule;
use App\Services\WateringService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Monitoring locations / irrigation zones, with crop assignment and thresholds (farmflow.md §3 modules 03 and 07).
 */
class LocationController extends Controller
{
    public function index(Request $request): Response
    {
        $zones = FarmLocation::where('farm_id', $request->user()->farm_id)
            ->withSummary()
            ->orderBy('code')
            ->get()
            ->map(fn (FarmLocation $location) => $location->summary());

        return Inertia::render('farm/locations/index', ['zones' => $zones]);
    }

    public function create(): Response
    {
        return Inertia::render('farm/locations/form', [
            'location' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        $location = DB::transaction(function () use ($request) {
            $location = FarmLocation::create([
                ...$request->safe()->only(['name', 'code', 'description', 'latitude', 'longitude', 'irrigation_mode']),
                'farm_id' => $request->user()->farm_id,
            ]);

            $this->saveSettingsAndCrop($location, $request);

            return $location;
        });

        AuditLog::record('zone.created', $location, "Created zone {$location->name}.", $location->farm_id);

        return to_route('farm.locations.show', $location)->with('success', "{$location->name} created.");
    }

    public function show(FarmLocation $location, WateringService $watering, WeatherService $weather): Response
    {
        Gate::authorize('view', $location);

        $location->load(['farm', 'activeCrop.crop', 'irrigationSetting', 'sensors.latestReading', 'sensors.device:id,device_code,last_seen_at']);
        $controller = $watering->controllerFor($location);

        return Inertia::render('farm/locations/show', [
            'zone' => $location->summary(),
            'control' => [
                'busy' => $watering->isBusy($location),
                'running_since' => $watering->runningLog($location)?->start_time->toIso8601String(),
                'has_controller' => $controller !== null,
                'controller_online' => $controller?->isOnline() ?? false,
                'weather_aware' => $location->irrigationSetting->weather_aware ?? true,
                'max_minutes' => (int) ceil(($location->irrigationSetting->max_runtime_seconds ?? 600) / 60),
            ],
            'outlook' => $weather->outlook($location->farm),
            'timezone' => $location->farm->timezone,
            'schedules' => $location->wateringSchedules()->orderBy('start_time')->get()
                ->map(fn (WateringSchedule $schedule) => [
                    'id' => $schedule->id,
                    'start_time' => substr($schedule->start_time, 0, 5),
                    'duration_minutes' => intdiv($schedule->duration_seconds, 60),
                    'days_of_week' => $schedule->days_of_week,
                    'enabled' => $schedule->enabled,
                    'last_run_at' => $schedule->last_run_at?->toIso8601String(),
                ]),
            'recommendations' => $location->recommendations()->latest()->limit(6)->get()
                ->map(fn (IrrigationRecommendation $recommendation) => $recommendation->present()),
            'location' => $location->only(['latitude', 'longitude']),
            'sensors' => $location->sensors->map(fn ($sensor) => [
                'id' => $sensor->id,
                'device' => $sensor->device->device_code,
                'channel' => $sensor->channel_number,
                'type' => $sensor->sensor_type->label(),
                'active' => $sensor->is_active,
            ]),
            'readings' => $location->readings()
                ->where('recorded_at', '>=', now()->subHours(48))
                ->orderBy('recorded_at')
                ->get(['moisture_value', 'temperature', 'recorded_at'])
                ->map(fn ($reading) => [
                    'time' => $reading->recorded_at->toIso8601String(),
                    'moisture' => $reading->moisture_value,
                    'temperature' => $reading->temperature,
                ]),
            'cropHistory' => $location->locationCrops()->with('crop:id,name')->latest('planting_date')->get()
                ->map(fn ($planting) => [
                    'id' => $planting->id,
                    'crop' => $planting->crop->name,
                    'planting_date' => $planting->planting_date?->toDateString(),
                    'growth_stage' => $planting->growth_stage,
                    'active' => $planting->is_active,
                ]),
            'wateringLogs' => $location->wateringLogs()->with('triggeredBy:id,name')->latest('start_time')->limit(10)->get()
                ->map(fn ($log) => [
                    'id' => $log->id,
                    'start_time' => $log->start_time->toIso8601String(),
                    'end_time' => $log->end_time?->toIso8601String(),
                    'mode' => $log->mode->label(),
                    'trigger' => $log->trigger,
                    'status' => $log->status,
                    'liters' => $log->water_volume_liters === null ? null : (float) $log->water_volume_liters,
                    'by' => $log->triggeredBy?->name,
                ]),
        ]);
    }

    public function edit(FarmLocation $location): Response
    {
        Gate::authorize('manage', $location);

        $location->load(['activeCrop', 'irrigationSetting']);

        return Inertia::render('farm/locations/form', [
            'location' => [
                ...$location->only(['id', 'name', 'code', 'description', 'latitude', 'longitude']),
                'irrigation_mode' => $location->irrigation_mode->value,
                'crop_id' => $location->activeCrop?->crop_id,
                'planting_date' => $location->activeCrop?->planting_date?->toDateString(),
                'growth_stage' => $location->activeCrop?->growth_stage,
                'dry_threshold' => $location->irrigationSetting?->dry_threshold,
                'wet_threshold' => $location->irrigationSetting?->wet_threshold,
                'max_runtime_seconds' => $location->irrigationSetting?->max_runtime_seconds,
                'weather_aware' => $location->irrigationSetting->weather_aware ?? true,
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(LocationRequest $request, FarmLocation $location): RedirectResponse
    {
        Gate::authorize('manage', $location);

        $changes = DB::transaction(function () use ($request, $location) {
            $location->update($request->safe()->only(['name', 'code', 'description', 'latitude', 'longitude', 'irrigation_mode']));

            return AuditLog::changesOf($location, $this->saveSettingsAndCrop($location, $request));
        });

        if ($changes !== []) {
            AuditLog::record('zone.updated', $location, "Changed settings of {$location->name}.", $location->farm_id, $changes);
        }

        return to_route('farm.locations.show', $location)->with('success', 'Zone settings saved.');
    }

    public function destroy(FarmLocation $location): RedirectResponse
    {
        Gate::authorize('manage', $location);

        $location->delete();
        AuditLog::record('zone.deleted', $location, "Deleted zone {$location->name} with its readings and watering history.", $location->farm_id);

        return to_route('farm.locations.index')->with('success', "{$location->name} removed.");
    }

    /**
     * Thresholds live in irrigation_settings; a crop change closes the old planting and starts a new one.
     */
    private function saveSettingsAndCrop(FarmLocation $location, LocationRequest $request): IrrigationSetting
    {
        $setting = $location->irrigationSetting()->updateOrCreate([], [
            ...$request->safe()->only(['dry_threshold', 'wet_threshold', 'max_runtime_seconds']),
            'weather_aware' => $request->boolean('weather_aware', true),
        ]);

        $active = $location->activeCrop()->first();
        $cropId = $request->integer('crop_id') ?: null;

        if ($active && $active->crop_id === $cropId) {
            $active->update($request->safe()->only(['planting_date', 'growth_stage']));

            return $setting;
        }

        $location->locationCrops()->update(['is_active' => false]);

        if ($cropId) {
            $location->locationCrops()->create([
                'crop_id' => $cropId,
                'planting_date' => $request->validated('planting_date'),
                'growth_stage' => $request->validated('growth_stage'),
                'is_active' => true,
            ]);
        }

        return $setting;
    }

    /**
     * @return array{crops: mixed, modes: list<array{value: string, label: string}>}
     */
    private function formOptions(): array
    {
        return [
            'crops' => Crop::orderBy('name')->get(['id', 'name', 'default_dry_threshold', 'default_wet_threshold']),
            'modes' => array_map(fn (IrrigationMode $mode) => ['value' => $mode->value, 'label' => $mode->label()], IrrigationMode::cases()),
        ];
    }
}
