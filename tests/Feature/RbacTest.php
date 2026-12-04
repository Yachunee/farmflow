<?php

use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('farm admin is forbidden from admin pages', function (string $routeName) {
    $user = User::factory()->farmAdmin()->create();

    $this->actingAs($user)->get(route($routeName))->assertForbidden();
})->with(['admin.dashboard', 'admin.users.index', 'admin.devices.index']);

test('system admin is forbidden from farm pages, even with a farm assigned', function (string $routeName) {
    $user = User::factory()->systemAdmin()->create(['farm_id' => Farm::factory()]);

    $this->actingAs($user)->get(route($routeName))->assertForbidden();
})->with(['farm.dashboard', 'farm.profile.edit', 'farm.locations.index', 'farm.locations.create', 'farm.crops.index', 'farm.weather.index', 'farm.reports.index', 'devices.status']);

test('system admin cannot open a zone, even one on their own farm', function () {
    $zone = FarmLocation::factory()->create();
    $user = User::factory()->systemAdmin()->create(['farm_id' => $zone->farm_id]);

    $this->actingAs($user)->get(route('farm.locations.show', $zone))->assertForbidden();
});

test('only the farm admin views device status', function () {
    $user = User::factory()->farmAdmin()->create(['farm_id' => Farm::factory()]);

    $this->actingAs($user)->get(route('devices.status'))->assertOk();
});

test('farm admin cannot open a zone of another farm', function () {
    $user = User::factory()->farmAdmin()->create(['farm_id' => Farm::factory()]);
    $foreign = FarmLocation::factory()->create();

    $this->actingAs($user)->get(route('farm.locations.show', $foreign))->assertForbidden();
    $this->actingAs($user)->delete(route('farm.locations.destroy', $foreign))->assertForbidden();
    expect($foreign->fresh())->not->toBeNull();
});

test('shared props expose permissions for the signed-in role', function () {
    $farm = Farm::factory()->create();
    $user = User::factory()->farmAdmin()->create(['farm_id' => $farm->id]);

    $this->actingAs($user)->get(route('farm.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('farm/dashboard')
            // Permission names contain dots, so they cannot be addressed by dot path.
            ->where('auth.can', fn ($can) => $can['locations.manage'] === true && $can['users.manage'] === false)
            ->where('auth.home', route('farm.dashboard', absolute: false))
            ->where('farm.name', $farm->name));
});
