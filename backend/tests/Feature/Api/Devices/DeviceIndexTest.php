<?php

use App\Enums\DeviceType;
use App\Models\Device;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('guests cannot list devices', function () {
    $this->getJson(route('v1.devices.index'))->assertUnauthorized();
});

test('a user sees their own devices in the documented shape', function () {
    $user = User::factory()->create();
    $device = Device::factory()->for($user)->create([
        'name'         => 'Thuisbatterij',
        'type'         => DeviceType::Battery,
        'online'       => true,
        'installed_at' => '2026-10-12T08:30:00Z',
    ]);

    Sanctum::actingAs($user);

    $this->getJson(route('v1.devices.index'))
        ->assertSuccessful()
        ->assertExactJson(['data' => [
            [
                'id'           => $device->id,
                'name'         => 'Thuisbatterij',
                'type'         => 'battery',
                'online'       => true,
                'installed_at' => '2026-10-12T08:30:00Z',
            ],
        ]]);
});

test('devices of other users are not listed', function () {
    $user = User::factory()->create();
    Device::factory()->for($user)->count(2)->create();
    Device::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson(route('v1.devices.index'))
        ->assertSuccessful()
        ->assertJsonCount(2, 'data');
});

test('a user without devices gets an empty list', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson(route('v1.devices.index'))
        ->assertSuccessful()
        ->assertExactJson(['data' => []]);
});
