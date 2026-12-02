<?php

use App\Enums\DeviceType;
use App\Models\Device;
use App\Models\Reading;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01T14:30:00Z'));
});

test('it seeds two accounts: three devices for Sanne, one for Tom', function () {
    $this->seed(DemoSeeder::class);

    expect(User::where('email', 'sanne@example.com')->firstOrFail()->devices)->toHaveCount(3)
        ->and(User::where('email', 'tom@example.com')->firstOrFail()->devices)->toHaveCount(1);
});

test('readings run up to the last hour that has ended', function () {
    $this->seed(DemoSeeder::class);

    $battery = Device::where('type', DeviceType::Battery)->firstOrFail();

    expect($battery->readings()->max('hour_start'))->toStartWith('2026-12-01 13:00:00');
});

test('the DST day is seeded in full, even outside the 30-day window', function () {
    $this->seed(DemoSeeder::class);

    $battery = Device::where('type', DeviceType::Battery)->firstOrFail();

    $hours = $battery->readings()
        ->where('hour_start', '>=', '2026-10-24T22:00:00Z')
        ->where('hour_start', '<', '2026-10-25T23:00:00Z')
        ->whereNotNull('energy')
        ->count();

    expect($hours)->toBe(25);
});

test('the EV charger has offline hours and idle hours', function () {
    $this->seed(DemoSeeder::class);

    $charger = Device::where('type', DeviceType::EvCharger)->firstOrFail();

    expect($charger->readings()->whereNull('energy')->count())->toBeGreaterThan(24)
        ->and($charger->readings()->where('energy', 0)->count())->toBeGreaterThan(0);
});

test('the heat pump has no readings before the day it was installed', function () {
    $this->seed(DemoSeeder::class);

    $heatPump = Device::where('type', DeviceType::HeatPump)->firstOrFail();

    expect($heatPump->readings()->min('hour_start'))->toStartWith('2026-11-24 23:00:00');
});

test('seeding again keeps renamed devices and adds only the missing hours', function () {
    $this->seed(DemoSeeder::class);

    Device::where('type', DeviceType::Battery)->firstOrFail()->update(['name' => 'Batterij schuur']);
    $before = Reading::count();

    $this->travel(2)->hours();
    $this->seed(DemoSeeder::class);

    expect(Device::count())->toBe(4)
        ->and(Device::where('name', 'Batterij schuur')->exists())->toBeTrue()
        ->and(Reading::count())->toBe($before + 2 * 4);
});

test('the fill command tops up every device', function () {
    $this->seed(DemoSeeder::class);
    $before = Reading::count();

    $this->travel(3)->hours();

    $this->artisan('demo:fill-readings')->assertSuccessful();

    expect(Reading::count())->toBe($before + 3 * 4);
});
