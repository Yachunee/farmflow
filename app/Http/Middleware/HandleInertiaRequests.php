<?php

namespace App\Http\Middleware;

use App\Models\Device;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Spatie\Permission\Models\Permission;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user?->only(['id', 'name', 'email', 'status', 'last_login_at']),
                'roles' => $user?->getRoleNames() ?? [],
                'home' => $user ? route($user->homeRoute(), absolute: false) : null,
                'can' => fn () => $user ? $this->permissionMap($user) : [],
            ],
            'farm' => fn () => $user?->farm?->only(['id', 'name', 'address']),
            'deviceOnline' => fn () => $user?->farm_id ? $this->farmDeviceOnline($user->farm_id) : null,
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'deviceToken' => $request->session()->get('deviceToken'),
            ],
        ];
    }

    /**
     * Every permission name mapped to whether the user holds it; the UI hides what is false.
     *
     * @return array<string, bool>
     */
    private function permissionMap(User $user): array
    {
        $granted = $user->getAllPermissions()->pluck('name')->flip();

        return Permission::pluck('name')
            ->mapWithKeys(fn (string $name) => [$name => $granted->has($name)])
            ->all();
    }

    private function farmDeviceOnline(int $farmId): ?bool
    {
        $lastSeen = Device::where('farm_id', $farmId)->max('last_seen_at');

        return $lastSeen === null
            ? null
            : now()->subSeconds(Device::ONLINE_WINDOW_SECONDS)->lessThan($lastSeen);
    }
}
