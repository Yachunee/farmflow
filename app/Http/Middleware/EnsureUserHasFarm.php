<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Farm pages need a farm: an account without one sees a friendly page instead of a 404 or a database error.
 */
class EnsureUserHasFarm
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null && $request->user()->farm_id === null) {
            return Inertia::render('farm/unassigned')->toResponse($request);
        }

        return $next($request);
    }
}
