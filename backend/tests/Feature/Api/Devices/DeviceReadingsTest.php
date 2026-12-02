<?php

use App\Models\Device;
use App\Models\Reading;
use App\Models\User;
use Carbon\CarbonImmutable;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    // 1 December 2026, 15:30 in Amsterdam (winter time, UTC+1).
    $this->travelTo(CarbonImmutable::parse('2026-12-01T14:30:00Z'));

    $this->user = User::factory()->create();
    $this->device = Device::factory()->for($this->user)->create([
        'installed_at' => '2026-03-12T08:30:00Z',
    ]);
});

function readingsUrl(Device $device, ?string $date): string
{
    return route('v1.devices.readings', array_filter([
        'device' => $device,
        'date'   => $date,
    ]));
}

test('guests cannot read readings', function () {
    $this->getJson(readingsUrl($this->device, '2026-11-30'))->assertUnauthorized();
});

test('a device of another user is a 404, not a 403', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson(readingsUrl($this->device, '2026-11-30'))->assertNotFound();
});

test('a device that does not exist is a 404', function () {
    Sanctum::actingAs($this->user);

    $this->getJson(route('v1.devices.readings', ['device' => 999999, 'date' => '2026-11-30']))
        ->assertNotFound();
});

test('the date is required and must be a YYYY-MM-DD day that is not in the future', function (?string $date) {
    Sanctum::actingAs($this->user);

    $this->getJson(readingsUrl($this->device, $date))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['date']);
})->with([
    'missing'      => [null],
    'dutch format' => ['30-11-2026'],
    'not a day'    => ['2026-13-01'],
    'with a time'  => ['2026-11-30T00:00:00'],
    'tomorrow'     => ['2026-12-02'],
]);

test('a day has an entry for every hour, starting at local midnight in UTC', function () {
    Reading::factory()->for($this->device)->create(['hour_start' => '2026-11-29T23:00:00Z', 'energy' => 412]);
    Reading::factory()->for($this->device)->create(['hour_start' => '2026-11-30T01:00:00Z', 'energy' => 0]);

    Sanctum::actingAs($this->user);

    $response = $this->getJson(readingsUrl($this->device, '2026-11-30'))
        ->assertSuccessful()
        ->assertJsonCount(24, 'data');

    expect($response->json('data.0'))->toBe(['hour_start' => '2026-11-29T23:00:00Z', 'energy' => 412])
        // Nothing stored for that hour: the device was offline.
        ->and($response->json('data.1'))->toBe(['hour_start' => '2026-11-30T00:00:00Z', 'energy' => null])
        // Online and consumed nothing: zero, not null.
        ->and($response->json('data.2'))->toBe(['hour_start' => '2026-11-30T01:00:00Z', 'energy' => 0])
        ->and($response->json('data.23.hour_start'))->toBe('2026-11-30T22:00:00Z');
});

test('readings of the neighbouring days are left out', function () {
    Reading::factory()->for($this->device)->create(['hour_start' => '2026-11-29T22:00:00Z', 'energy' => 111]);
    Reading::factory()->for($this->device)->create(['hour_start' => '2026-11-30T23:00:00Z', 'energy' => 222]);

    Sanctum::actingAs($this->user);

    $energy = collect($this->getJson(readingsUrl($this->device, '2026-11-30'))->json('data'))->pluck('energy');

    expect($energy->filter()->all())->toBe([]);
});

test('today stops at the last hour that has ended', function () {
    Sanctum::actingAs($this->user);

    $response = $this->getJson(readingsUrl($this->device, '2026-12-01'))->assertSuccessful();

    // 00:00–15:00 local have ended at 15:30; the hour from 15:00 has not.
    expect($response->json('data'))->toHaveCount(15)
        ->and($response->json('data.14.hour_start'))->toBe('2026-12-01T13:00:00Z');
});

test('today is today in Amsterdam, not in UTC', function () {
    // 00:30 on 2 December in Amsterdam, still 1 December in UTC.
    $this->travelTo(CarbonImmutable::parse('2026-12-01T23:30:00Z'));

    Sanctum::actingAs($this->user);

    // Not in the future, but no hour of it has ended yet.
    $this->getJson(readingsUrl($this->device, '2026-12-02'))
        ->assertSuccessful()
        ->assertExactJson(['data' => []]);
});

test('a day has 25 hours when summer time ends and 23 when it starts', function (string $date, int $hours, string $first, string $last) {
    Sanctum::actingAs($this->user);

    $response = $this->getJson(readingsUrl($this->device, $date))
        ->assertSuccessful()
        ->assertJsonCount($hours, 'data');

    expect($response->json('data.0.hour_start'))->toBe($first)
        ->and($response->json('data.' . ($hours - 1) . '.hour_start'))->toBe($last);
})->with([
    'end of summer time'   => ['2026-10-25', 25, '2026-10-24T22:00:00Z', '2026-10-25T22:00:00Z'],
    'start of summer time' => ['2026-03-29', 23, '2026-03-28T23:00:00Z', '2026-03-29T21:00:00Z'],
]);

test('a day before the device was installed is an empty list', function () {
    Sanctum::actingAs($this->user);

    $this->getJson(readingsUrl($this->device, '2026-03-11'))
        ->assertSuccessful()
        ->assertExactJson(['data' => []]);

    $this->getJson(readingsUrl($this->device, '2026-03-12'))
        ->assertSuccessful()
        ->assertJsonCount(24, 'data');
});
