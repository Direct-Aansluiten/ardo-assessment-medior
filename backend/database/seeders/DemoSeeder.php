<?php

namespace Database\Seeders;

use App\Demo\DemoReadings;
use App\Enums\DeviceType;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Database\Seeder;

/**
 * The two demo accounts and their devices. Only fictitious names and data.
 *
 * Safe to run again: accounts and devices that already exist are left as they
 * are (a renamed device keeps its new name), and readings are only added for
 * hours that are missing.
 */
class DemoSeeder extends Seeder
{
    public function run(DemoReadings $readings): void
    {
        $sanne = User::firstOrCreate(
            ['email' => 'sanne@example.com'],
            ['name' => 'Sanne Jansen', 'password' => 'password'],
        );

        // A home battery with complete data, also on the DST day.
        $sanne->devices()->firstOrCreate(
            ['type' => DeviceType::Battery],
            ['name' => 'Thuisbatterij', 'online' => true, 'installed_at' => '2026-03-12T08:30:00Z'],
        );

        // An EV charger with loose offline hours and one day fully offline.
        $sanne->devices()->firstOrCreate(
            ['type' => DeviceType::EvCharger],
            ['name' => 'Laadpaal', 'online' => true, 'installed_at' => '2026-09-03T13:15:00Z'],
        );

        // A heat pump installed last week: earlier days have no readings.
        $sanne->devices()->firstOrCreate(
            ['type' => DeviceType::HeatPump],
            ['name' => 'Warmtepomp', 'online' => true, 'installed_at' => LocalTime::today()->subDays(6)->setTime(10, 30)->utc()],
        );

        // A second account, to check that one user cannot reach another's device.
        $tom = User::firstOrCreate(
            ['email' => 'tom@example.com'],
            ['name' => 'Tom Bakker', 'password' => 'password'],
        );

        $tom->devices()->firstOrCreate(
            ['type' => DeviceType::Battery],
            ['name' => 'Thuisbatterij', 'online' => true, 'installed_at' => '2026-05-20T09:00:00Z'],
        );

        foreach ([$sanne, $tom] as $user) {
            $user->devices->each(fn ($device) => $readings->fill($device));
        }
    }
}
