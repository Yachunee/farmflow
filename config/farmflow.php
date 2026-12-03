<?php

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Seeded accounts
    |--------------------------------------------------------------------------
    |
    | First System Administrator and Farm Administrator created by
    | `php artisan db:seed`. An empty password falls back to "password"
    | in the local environment only.
    |
    */

    'seed_users' => [
        User::ROLE_SYSTEM_ADMIN => [
            'name' => env('SYSADMIN_NAME', 'System Administrator'),
            'email' => env('SYSADMIN_EMAIL', 'sysadmin@farmflow.test'),
            'password' => env('SYSADMIN_PASSWORD'),
        ],
        User::ROLE_FARM_ADMIN => [
            'name' => env('FARMADMIN_NAME', 'Farm Administrator'),
            'email' => env('FARMADMIN_EMAIL', 'farmadmin@farmflow.test'),
            'password' => env('FARMADMIN_PASSWORD'),
        ],
    ],

];
