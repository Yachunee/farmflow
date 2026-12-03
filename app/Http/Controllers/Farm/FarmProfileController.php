<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\FarmProfileRequest;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Farm profile and GPS coordinates (farmflow.md §3 module 03).
 */
class FarmProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('farm/profile', [
            'profile' => $request->user()->farm()->firstOrFail(),
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function update(FarmProfileRequest $request): RedirectResponse
    {
        $farm = $request->user()->farm()->firstOrFail();
        $farm->update($request->validated());

        if ($changes = AuditLog::changesOf($farm)) {
            AuditLog::record('farm.profile_updated', $farm, 'Changed the farm profile.', $farm->id, $changes);
        }

        return back()->with('success', 'Farm profile saved.');
    }
}
