<?php

use App\Models\Farm;
use App\Models\User;

test('guests are sent to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
    $this->get(route('farm.dashboard'))->assertRedirect(route('login'));
});

test('login page renders', function () {
    $this->get(route('login'))->assertOk();
});

test('farm admin signs in and lands on the farm dashboard', function () {
    $user = User::factory()->farmAdmin()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
    $this->get('/dashboard')->assertRedirect(route('farm.dashboard'));
});

test('system admin lands on the admin dashboard', function () {
    $user = User::factory()->systemAdmin()->create();

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
});

test('inactive accounts cannot sign in', function () {
    $user = User::factory()->farmAdmin()->inactive()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a session ends once the account is deactivated', function () {
    $user = User::factory()->farmAdmin()->create(['farm_id' => Farm::factory()]);

    $this->actingAs($user)->get(route('farm.dashboard'))->assertOk();

    $user->update(['status' => 'inactive']);

    $this->get(route('farm.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('wrong password is rejected', function () {
    $user = User::factory()->farmAdmin()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
