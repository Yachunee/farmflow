<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\FarmProfileRequest;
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
        $request->user()->farm()->firstOrFail()->update($request->validated());

        return back()->with('success', 'Farm profile saved.');
    }
}
