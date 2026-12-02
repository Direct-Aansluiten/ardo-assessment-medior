<?php

namespace App\Demo;

use App\Enums\DeviceType;
use App\Models\Device;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;

/**
 * Generates believable, deterministic hourly readings for the demo devices and
 * keeps them topped up to the last hour that has ended, so "today" always has
 * data, also days after the database was seeded.
 *
 * Nothing here is part of the API: it only fills the `readings` table.
 */
class DemoReadings
{
    /** How far back the history reaches. */
    public const HISTORY_DAYS = 30;

    /**
     * A day with a daylight saving time change that is always seeded, even
     * when it falls outside the history window: 25 October 2026 has 25 hours.
     */
    public const DST_DAY = '2026-10-25';

    /**
     * Writes every hour that is missing for [device], from where its history
     * starts (or right after its newest stored hour) up to the last hour that
     * has ended. Existing rows are never touched, so this is safe to run as
     * often as you like.
     *
     * @return int The number of hours written.
     */
    public function fill(Device $device): int
    {
        $newest = $device->readings()->max('hour_start');

        $from = is_string($newest)
            ? CarbonImmutable::parse($newest)->utc()->addHour()
            : $this->historyStart($device)->utc();
        $until = CarbonImmutable::now()->utc()->startOfHour();

        $rows = [];
        for ($hour = $from; $hour->lessThan($until); $hour = $hour->addHour()) {
            $rows[] = [
                'device_id'  => $device->id,
                'hour_start' => $hour->toIso8601ZuluString(),
                'energy'     => $this->energy($device, $hour),
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            $device->readings()->insertOrIgnore($chunk);
        }

        return count($rows);
    }

    /**
     * Local midnight of the first day with readings: the oldest of the history
     * window and the DST day, but never before the day the device was
     * installed.
     */
    private function historyStart(Device $device): CarbonImmutable
    {
        $window = LocalTime::today()->subDays(self::HISTORY_DAYS)
            ->min(LocalTime::startOfDay(self::DST_DAY));

        $installedOn = $device->installed_at->setTimezone(LocalTime::TIMEZONE)->startOfDay();

        return $window->max($installedOn);
    }

    /**
     * Watt-hours for one hour, or null when the device was offline.
     */
    private function energy(Device $device, CarbonImmutable $hourStart): ?int
    {
        // Hours of the installation day before the device was installed.
        if ($hourStart->addHour()->lessThanOrEqualTo($device->installed_at)) {
            return null;
        }

        $local = $hourStart->setTimezone(LocalTime::TIMEZONE);
        $noise = $this->noise($device, $hourStart);

        return match ($device->type) {
            DeviceType::Battery   => $this->battery($local->hour, $noise),
            DeviceType::EvCharger => $this->evCharger($device, $local, $noise),
            DeviceType::HeatPump  => $this->heatPump($local->hour, $noise),
        };
    }

    /**
     * Charges on the midday solar surplus, trickles the rest of the day.
     */
    private function battery(int $hour, int $noise): int
    {
        return match (true) {
            $hour >= 10 && $hour < 16 => 900 + $noise % 1600,
            $hour >= 17 && $hour < 22 => 120 + $noise % 380,
            default                   => $noise % 7 === 0 ? 0 : 20 + $noise % 90,
        };
    }

    /**
     * Mostly idle (0 Wh), charges a car on most evenings, and drops off the
     * network now and then: loose offline hours, and one whole day.
     */
    private function evCharger(Device $device, CarbonImmutable $local, int $noise): ?int
    {
        if ($local->isSameDay($this->evChargerOfflineDay($device)) || $noise % 13 === 0) {
            return null;
        }

        $chargesTonight = $this->noise($device, $local->startOfDay()) % 10 < 7;
        if ($chargesTonight && $local->hour >= 18 && $local->hour < 22) {
            return 7000 + $noise % 4000;
        }

        return 0;
    }

    /**
     * Fixed per device: four days before the demo data was first created, so
     * it is always a recent day you can navigate to.
     */
    private function evChargerOfflineDay(Device $device): CarbonImmutable
    {
        return $device->created_at->setTimezone(LocalTime::TIMEZONE)->startOfDay()->subDays(4);
    }

    /**
     * Works hardest in the cold early morning and evening.
     */
    private function heatPump(int $hour, int $noise): int
    {
        return match (true) {
            $hour >= 5 && $hour < 9   => 1400 + $noise % 900,
            $hour >= 17 && $hour < 23 => 1100 + $noise % 800,
            default                   => 350 + $noise % 500,
        };
    }

    /**
     * A stable pseudo-random number per device and hour, so a reseed produces
     * the same values.
     */
    private function noise(Device $device, CarbonImmutable $hour): int
    {
        return crc32($device->id . '|' . $hour->getTimestamp());
    }
}
