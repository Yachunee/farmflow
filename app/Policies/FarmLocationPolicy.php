<?php

namespace App\Policies;

use App\Models\FarmLocation;
use App\Models\User;

/**
 * Locations are managed only by Farm Admins of the farm that owns them.
 */
class FarmLocationPolicy
{
    public function view(User $user, FarmLocation $location): bool
    {
        return $user->can('farm.view') && $user->farm_id === $location->farm_id;
    }

    public function manage(User $user, FarmLocation $location): bool
    {
        return $user->can('locations.manage') && $user->farm_id === $location->farm_id;
    }
}
