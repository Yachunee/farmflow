<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Farm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Audit trail. Farm users see their own farm; platform users see every farm and can filter by one.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $validated = $request->validate([
            'farm_id' => ['nullable', 'integer', 'exists:farms,id'],
            'group' => ['nullable', Rule::in(AuditLog::GROUPS)],
        ]);
        $farmId = $user->farm_id ?? ($validated['farm_id'] ?? null);

        $logs = AuditLog::query()
            ->with(['user:id,name', 'farm:id,name'])
            ->when($farmId, fn (Builder $query, int $id) => $query->where('farm_id', $id))
            ->when($validated['group'] ?? null, fn (Builder $query, string $group) => $query->where('action', 'like', "{$group}.%"))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'changes' => $log->changes,
                'user' => $log->user?->name,
                'farm' => $log->farm?->name,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at->toIso8601String(),
            ]);

        return Inertia::render('audit/index', [
            'logs' => $logs,
            'filters' => ['farm_id' => $user->farm_id ? null : $farmId, 'group' => $validated['group'] ?? null],
            'groups' => AuditLog::GROUPS,
            'farms' => $user->farm_id ? [] : Farm::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
