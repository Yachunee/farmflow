<?php

namespace App\Http\Controllers\Farm;

use App\Enums\IrrigationMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\LocationRequest;
use App\Models\Crop;
use App\Models\FarmLocation;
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

        return to_route('farm.locations.show', $location)->with('success', "{$location->name} created.");
    }

    public function show(FarmLocation $location): Response
    {
        Gate::authorize('view', $location);

        $location->load(['activeCrop.crop', 'irrigationSetting', 'sensors.latestReading', 'sensors.device:id,device_code']);

        return Inertia::render('farm/locations/show', [
            'zone' => $location->summary(),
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
            'wateringLogs' => $location->wateringLogs()->latest('start_time')->limit(10)->get()
                ->map(fn ($log) => [
                    'id' => $log->id,
                    'start_time' => $log->start_time->toIso8601String(),
                    'end_time' => $log->end_time?->toIso8601String(),
                    'mode' => $log->mode->label(),
                    'status' => $log->status,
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
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(LocationRequest $request, FarmLocation $location): RedirectResponse
    {
        Gate::authorize('manage', $location);

        DB::transaction(function () use ($request, $location) {
            $location->update($request->safe()->only(['name', 'code', 'description', 'latitude', 'longitude', 'irrigation_mode']));

            $this->saveSettingsAndCrop($location, $request);
        });

        return to_route('farm.locations.show', $location)->with('success', 'Zone settings saved.');
    }

    public function destroy(FarmLocation $location): RedirectResponse
    {
        Gate::authorize('manage', $location);

        $location->delete();

        return to_route('farm.locations.index')->with('success', "{$location->name} removed.");
    }

    /**
     * Thresholds live in irrigation_settings; a crop change closes the old planting and starts a new one.
     */
    private function saveSettingsAndCrop(FarmLocation $location, LocationRequest $request): void
    {
        $location->irrigationSetting()->updateOrCreate([], $request->safe()->only(['dry_threshold', 'wet_threshold', 'max_runtime_seconds']));

        $active = $location->activeCrop()->first();
        $cropId = $request->integer('crop_id') ?: null;

        if ($active && $active->crop_id === $cropId) {
            $active->update($request->safe()->only(['planting_date', 'growth_stage']));

            return;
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
