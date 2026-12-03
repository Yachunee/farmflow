<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FarmRequest;
use App\Models\AuditLog;
use App\Models\Farm;
use App\Services\FarmSetup;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Partner farms: created by the System Administrator before their Farm Admin and controller are added.
 */
class FarmController extends Controller
{
    public function index(FarmSetup $setup): Response
    {
        return Inertia::render('admin/farms/index', [
            'farms' => Farm::withCount(['locations', 'devices', 'users'])->orderBy('name')->get()
                ->map(fn (Farm $farm) => [
                    ...$farm->only(['id', 'name', 'address', 'latitude', 'longitude', 'timezone', 'description']),
                    'zones' => $farm->locations_count,
                    'devices' => $farm->devices_count,
                    'admins' => $farm->users_count,
                    'setup' => $setup->progress($farm),
                ]),
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function store(FarmRequest $request, WeatherService $weather): RedirectResponse
    {
        $farm = Farm::create($request->validated());
        AuditLog::record('farm.created', $farm, "Created partner farm {$farm->name}.", $farm->id);

        try {
            $weather->fetch($farm);
        } catch (Throwable $exception) {
            // The hourly job retries; the farm is usable without a forecast.
            report($exception);
        }

        return back()->with('success', "{$farm->name} created. Next: add its Farm Admin and register its ESP32.");
    }

    public function update(FarmRequest $request, Farm $farm): RedirectResponse
    {
        $farm->update($request->validated());

        if ($changes = AuditLog::changesOf($farm)) {
            AuditLog::record('farm.updated', $farm, "Changed partner farm {$farm->name}.", $farm->id, $changes);
        }

        return back()->with('success', "{$farm->name} saved.");
    }
}
