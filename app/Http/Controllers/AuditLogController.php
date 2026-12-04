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
        $isPlatform = $user->isSystemAdmin();
        $farmId = $isPlatform ? ($validated['farm_id'] ?? null) : $user->farm_id;

        $logs = AuditLog::query()
            ->with(['user:id,name', 'farm:id,name'])
            // A Farm Admin without a farm sees nothing rather than every farm.
            ->when(! $isPlatform && $farmId === null, fn (Builder $query) => $query->whereRaw('1 = 0'))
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
            'filters' => ['farm_id' => $isPlatform ? $farmId : null, 'group' => $validated['group'] ?? null],
            'groups' => AuditLog::GROUPS,
            'farms' => $isPlatform ? Farm::orderBy('name')->get(['id', 'name']) : [],
        ]);
    }
}
