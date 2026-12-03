<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\DeviceSensorController;
use App\Http\Controllers\Admin\FarmController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DeviceStatusController;
use App\Http\Controllers\Farm\CropController;
use App\Http\Controllers\Farm\FarmDashboardController;
use App\Http\Controllers\Farm\FarmProfileController;
use App\Http\Controllers\Farm\LocationController;
use App\Http\Controllers\Farm\RecommendationController;
use App\Http\Controllers\Farm\ReportController;
use App\Http\Controllers\Farm\WateringController;
use App\Http\Controllers\Farm\WateringScheduleController;
use App\Http\Controllers\Farm\WeatherController;
use App\Http\Middleware\EnsureUserHasFarm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Signed-in users land on their role's dashboard; guests go to the login page. */
$home = fn (Request $request) => $request->user()
    ? to_route($request->user()->homeRoute())
    : to_route('login');

Route::get('/', $home)->name('home');

Route::middleware('auth')->group(function () use ($home) {
    Route::get('dashboard', $home)->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

        Route::middleware('permission:users.manage')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        });

        Route::middleware('permission:farms.manage')->group(function () {
            Route::get('farms', [FarmController::class, 'index'])->name('farms.index');
            Route::post('farms', [FarmController::class, 'store'])->name('farms.store');
            Route::put('farms/{farm}', [FarmController::class, 'update'])->name('farms.update');
        });

        Route::middleware('permission:devices.manage')->group(function () {
            Route::resource('devices', DeviceController::class)->only(['index', 'store', 'show', 'update']);
            Route::post('devices/{device}/token', [DeviceController::class, 'regenerateToken'])->name('devices.token');
            Route::scopeBindings()->group(fn () => Route::resource('devices.sensors', DeviceSensorController::class)->only(['store', 'update', 'destroy']));
        });
    });

    Route::prefix('farm')->name('farm.')->middleware(EnsureUserHasFarm::class)->group(function () {
        Route::get('/', FarmDashboardController::class)->middleware('permission:farm.view')->name('dashboard');

        Route::middleware('permission:farm.manage')->group(function () {
            Route::get('profile', [FarmProfileController::class, 'edit'])->name('profile.edit');
            Route::put('profile', [FarmProfileController::class, 'update'])->name('profile.update');
        });

        Route::resource('locations', LocationController::class)->middleware('permission:locations.manage');

        Route::middleware('permission:irrigation.manual')->group(function () {
            Route::post('locations/{location}/watering', [WateringController::class, 'start'])->name('locations.watering.start');
            Route::delete('locations/{location}/watering', [WateringController::class, 'stop'])->name('locations.watering.stop');
        });

        Route::resource('locations.schedules', WateringScheduleController::class)
            ->only(['store', 'update', 'destroy'])
            ->middleware('permission:schedules.manage');

        Route::put('recommendations/{recommendation}', [RecommendationController::class, 'update'])
            ->middleware('permission:irrigation.manage')
            ->name('recommendations.update');

        Route::middleware('permission:weather.view')->group(function () {
            Route::get('weather', [WeatherController::class, 'index'])->name('weather.index');
            Route::post('weather/refresh', [WeatherController::class, 'refresh'])->middleware('throttle:6,1')->name('weather.refresh');
        });

        Route::middleware('permission:reports.view')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
        });

        Route::resource('crops', CropController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:crops.manage');
    });

    Route::get('devices', DeviceStatusController::class)->middleware('permission:devices.view')->name('devices.status');
    Route::get('audit', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::inertia('profile', 'settings/profile')->name('profile');
        Route::inertia('password', 'settings/password')->name('password');
        Route::inertia('appearance', 'settings/appearance')->name('appearance');
    });
});
