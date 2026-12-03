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

    /*
    |--------------------------------------------------------------------------
    | Irrigation
    |--------------------------------------------------------------------------
    |
    | Drip-line flow per zone valve, used to estimate liters per watering run.
    |
    */

    'flow_rate_lpm' => (float) env('FARMFLOW_FLOW_RATE_LPM', 8),

    /*
    |--------------------------------------------------------------------------
    | Weather (Open-Meteo)
    |--------------------------------------------------------------------------
    |
    | Weather-aware zones skip watering when the next `lookahead_hours` hold at
    | least `rain_skip_mm` of rain or a `rain_skip_probability` % chance of it.
    |
    */

    'weather' => [
        'lookahead_hours' => 12,
        'rain_skip_mm' => 2.0,
        'rain_skip_probability' => 70,
        'frost_celsius' => 2,
        'heat_celsius' => 35,
        'heavy_rain_mm' => 20,
        'stale_after_hours' => 3,
    ],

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
