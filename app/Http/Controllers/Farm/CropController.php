<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\CropRequest;
use App\Models\Crop;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Crop profiles with default moisture thresholds (farmflow.md §3 module 03).
 */
class CropController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('farm/crops/index', [
            'crops' => Crop::withCount(['plantings as active_zones' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(CropRequest $request): RedirectResponse
    {
        $crop = Crop::create($request->validated());

        return back()->with('success', "{$crop->name} added.");
    }

    public function update(CropRequest $request, Crop $crop): RedirectResponse
    {
        $crop->update($request->validated());

        return back()->with('success', "{$crop->name} updated.");
    }

    public function destroy(Crop $crop): RedirectResponse
    {
        if ($crop->plantings()->exists()) {
            return back()->withErrors(['crop' => "{$crop->name} is assigned to a zone. Change the zone's crop first."]);
        }

        $crop->delete();

        return back()->with('success', "{$crop->name} deleted.");
    }
}
