<?php

use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('farm admin is forbidden from admin pages', function (string $routeName) {
    $user = User::factory()->farmAdmin()->create();

    $this->actingAs($user)->get(route($routeName))->assertForbidden();
})->with(['admin.dashboard', 'admin.users.index', 'admin.devices.index']);

test('system admin is forbidden from farm write pages', function (string $routeName) {
    $user = User::factory()->systemAdmin()->create();

    $this->actingAs($user)->get(route($routeName))->assertForbidden();
})->with(['farm.profile.edit', 'farm.locations.index', 'farm.locations.create', 'farm.crops.index']);

test('both roles can view device status', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get(route('devices.status'))->assertOk();
})->with(['systemAdmin', 'farmAdmin']);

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
