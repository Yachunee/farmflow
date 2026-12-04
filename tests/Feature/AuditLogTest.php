<?php

use App\Models\AuditLog;
use App\Models\Device;
use App\Models\DeviceSensor;
use App\Models\Farm;
use App\Models\FarmLocation;
use App\Models\IrrigationRecommendation;
use App\Models\User;

beforeEach(function () {
    $this->farm = Farm::factory()->create();
    $this->user = User::factory()->farmAdmin()->create(['farm_id' => $this->farm->id]);
    $this->admin = User::factory()->systemAdmin()->create();
    $this->device = Device::factory()->online()->create(['farm_id' => $this->farm->id]);
    $this->zone = FarmLocation::factory()->create(['farm_id' => $this->farm->id, 'name' => 'North', 'irrigation_mode' => 'manual']);
    $this->zone->irrigationSetting()->create(['dry_threshold' => 40, 'wet_threshold' => 60, 'max_runtime_seconds' => 600]);
    DeviceSensor::factory()->create(['device_id' => $this->device->id, 'location_id' => $this->zone->id, 'channel_number' => 1]);
});

function zonePayload(FarmLocation $zone, array $overrides = []): array
{
    return [
        'name' => $zone->name,
        'code' => $zone->code,
        'irrigation_mode' => $zone->irrigation_mode->value,
        'dry_threshold' => 40,
        'wet_threshold' => 60,
        'max_runtime_seconds' => 600,
        'weather_aware' => true,
        ...$overrides,
    ];
}

test('manual watering start and stop are audited with the user', function () {
    $this->actingAs($this->user)->post(route('farm.locations.watering.start', $this->zone), ['duration_minutes' => 5])->assertSessionHasNoErrors();
    $this->actingAs($this->user)->delete(route('farm.locations.watering.stop', $this->zone))->assertSessionHasNoErrors();

    $entries = AuditLog::orderBy('id')->get();
    expect($entries->pluck('action')->all())->toBe(['watering.started', 'watering.stopped'])
        ->and($entries->pluck('user_id')->unique()->all())->toBe([$this->user->id])
        ->and($entries->pluck('farm_id')->unique()->all())->toBe([$this->farm->id])
        ->and($entries[0]->description)->toBe('Started watering North for 5 min.')
        ->and($entries[0]->subject_id)->toBe($this->zone->id);
});

test('threshold changes are audited with old and new values; unchanged saves are not', function () {
    $this->actingAs($this->user)->put(route('farm.locations.update', $this->zone), zonePayload($this->zone, ['dry_threshold' => 35, 'irrigation_mode' => 'auto']))
        ->assertSessionHasNoErrors();

    $entry = AuditLog::sole();
    expect($entry->action)->toBe('zone.updated')
        ->and($entry->changes['dry_threshold'])->toEqual(['from' => 40, 'to' => 35])
        ->and($entry->changes['irrigation_mode'])->toBe(['from' => 'manual', 'to' => 'auto'])
        ->and($entry->changes)->not->toHaveKey('updated_at');

    $this->actingAs($this->user)->put(route('farm.locations.update', $this->zone->fresh()), zonePayload($this->zone->fresh(), ['dry_threshold' => 35]))
        ->assertSessionHasNoErrors();
    expect(AuditLog::count())->toBe(1);
});

test('token rotation and password resets are audited without secrets', function () {
    $this->actingAs($this->admin)->post(route('admin.devices.token', $this->device))->assertRedirect();
    $this->actingAs($this->admin)->put(route('admin.users.update', $this->user), [
        'name' => $this->user->name,
        'email' => $this->user->email,
        'status' => 'active',
        'farm_id' => $this->farm->id,
        'password' => 'a-new-Password-123!',
        'password_confirmation' => 'a-new-Password-123!',
    ])->assertSessionHasNoErrors();

    $rotation = AuditLog::where('action', 'device.token_rotated')->sole();
    $reset = AuditLog::where('action', 'user.updated')->sole();

    expect($rotation->farm_id)->toBe($this->farm->id)
        ->and($rotation->changes)->toBeNull()
        ->and($reset->description)->toContain('reset their password')
        ->and(json_encode($reset->changes))->not->toContain('password')
        ->and(AuditLog::pluck('user_id')->unique()->all())->toBe([$this->admin->id]);
});

test('dismissing a recommendation is audited', function () {
    $recommendation = IrrigationRecommendation::factory()->create(['location_id' => $this->zone->id]);

    $this->actingAs($this->user)->put(route('farm.recommendations.update', $recommendation), ['status' => 'dismissed'])->assertSessionHasNoErrors();

    expect(AuditLog::sole()->action)->toBe('recommendation.dismissed');
});

test('farm admins see only their farm; system admins see every farm and can filter', function () {
    AuditLog::factory()->create(['farm_id' => $this->farm->id, 'action' => 'zone.updated']);
    AuditLog::factory()->create(['farm_id' => $this->farm->id, 'action' => 'watering.started']);
    $other = AuditLog::factory()->create(['action' => 'zone.updated']);

    $farmView = $this->actingAs($this->user)->get(route('audit.index', ['farm_id' => $other->farm_id]))->assertOk()->viewData('page')['props'];
    expect($farmView['logs']['total'])->toBe(2)->and($farmView['farms'])->toBeEmpty();

    $this->actingAs($this->admin)->get(route('audit.index'))->assertOk()->assertInertia(fn ($page) => $page->component('audit/index')->where('logs.total', 3));
    $this->actingAs($this->admin)->get(route('audit.index', ['farm_id' => $other->farm_id]))->assertInertia(fn ($page) => $page->where('logs.total', 1));
    $this->actingAs($this->admin)->get(route('audit.index', ['group' => 'zone']))->assertInertia(fn ($page) => $page->where('logs.total', 2));
    $this->actingAs($this->admin)->get(route('audit.index', ['group' => 'nope']))->assertSessionHasErrors('group');
});

test('audit scope follows the role, not whether the account has a farm', function () {
    AuditLog::factory()->create(['farm_id' => $this->farm->id]);
    AuditLog::factory()->create();
    $adminWithFarm = User::factory()->systemAdmin()->create(['farm_id' => $this->farm->id]);
    $farmlessFarmAdmin = User::factory()->farmAdmin()->create(['farm_id' => null]);

    $this->actingAs($adminWithFarm)->get(route('audit.index'))
        ->assertInertia(fn ($page) => $page->where('logs.total', 2)->has('farms', 2));
    $this->actingAs($farmlessFarmAdmin)->get(route('audit.index'))
        ->assertInertia(fn ($page) => $page->where('logs.total', 0)->where('farms', []));
});

test('the audit log needs the audit permission', function () {
    $this->get(route('audit.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('audit.index'))->assertForbidden();
});
