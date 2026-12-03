<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\AuditLog;
use App\Models\Farm;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Farm Administrator accounts, managed by the System Administrator (farmflow.md §4.1).
 */
class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/users/index', [
            'users' => User::role(User::ROLE_FARM_ADMIN)
                ->with('farm:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'status', 'farm_id', 'last_login_at', 'created_at']),
            'farms' => Farm::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                ...$request->validated(),
            ]);

            return $user->assignRole(User::ROLE_FARM_ADMIN);
        });

        AuditLog::record('user.created', $user, "Created Farm Admin {$user->name} ({$user->email}).", $user->farm_id);

        return back()->with('success', "{$user->name} can now sign in.");
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->hasRole(User::ROLE_FARM_ADMIN), 403);

        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        if (($changes = AuditLog::changesOf($user)) || $user->wasChanged('password')) {
            AuditLog::record('user.updated', $user, "Changed Farm Admin {$user->name}".($user->wasChanged('password') ? ' and reset their password' : '').'.', $user->farm_id, $changes);
        }

        return back()->with('success', "{$user->name} updated.");
    }
}
