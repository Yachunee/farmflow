<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\IrrigationRecommendation;
use App\Services\IrrigationEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecommendationController extends Controller
{
    /**
     * Accept (start the suggested run) or dismiss a pending recommendation.
     */
    public function update(Request $request, IrrigationRecommendation $recommendation, IrrigationEngine $engine): RedirectResponse
    {
        abort_unless($request->user()->farm_id !== null && $recommendation->location?->farm_id === $request->user()->farm_id, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in([IrrigationRecommendation::STATUS_ACCEPTED, IrrigationRecommendation::STATUS_DISMISSED])],
        ]);

        if ($recommendation->status !== IrrigationRecommendation::STATUS_PENDING) {
            return back()->withErrors(['recommendation' => 'This recommendation was already handled.']);
        }

        if ($validated['status'] === IrrigationRecommendation::STATUS_DISMISSED) {
            $recommendation->update(['status' => IrrigationRecommendation::STATUS_DISMISSED]);
            AuditLog::record('recommendation.dismissed', $recommendation, 'Dismissed the '.str_replace('_', ' ', $recommendation->recommendation)." recommendation for {$recommendation->location->name}.", $recommendation->location->farm_id);

            return back()->with('success', 'Recommendation dismissed.');
        }

        if ($recommendation->recommendation === IrrigationRecommendation::TYPE_DEVICE_OFFLINE
            || ! ($engine->accept($recommendation, $request->user()))) {
            return back()->withErrors(['recommendation' => 'Could not start watering: the zone is busy or has no controller.']);
        }

        AuditLog::record('recommendation.accepted', $recommendation, 'Accepted the '.str_replace('_', ' ', $recommendation->recommendation)." recommendation and started watering {$recommendation->location->name}.", $recommendation->location->farm_id);

        return back()->with('success', "Watering {$recommendation->location->name}. The valve opens when the controller next checks in.");
    }
}
