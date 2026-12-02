<?php

namespace App\Actions\Api\Devices;

use App\Data\Devices\HourlyReadingData;
use App\Models\Device;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GetDeviceReadingsAction
{
    /**
     * One entry per hour of [day] (a day in Europe/Amsterdam), oldest first.
     *
     * Every hour gets an entry, also when nothing was stored for it: a missing
     * reading means the device sent nothing, which is reported as `null`, never
     * as zero. Today stops at the last hour that has ended, and a day before
     * the device was installed has no hours at all.
     *
     * The hours are walked in UTC, so a day has 23 or 25 of them when daylight
     * saving time starts or ends.
     *
     * @return Collection<int, HourlyReadingData>
     */
    public function execute(Device $device, CarbonImmutable $day): Collection
    {
        $start = $day->setTimezone(LocalTime::TIMEZONE)->startOfDay();

        $installedOn = $device->installed_at->setTimezone(LocalTime::TIMEZONE)->startOfDay();
        if ($start->lessThan($installedOn)) {
            return collect();
        }

        // addDay() keeps the wall-clock time, so this is the next local
        // midnight: 23 or 25 hours away on a DST change.
        $end = $start->addDay()->utc();
        $lastEndedHour = CarbonImmutable::now()->utc()->startOfHour();
        $until = $end->min($lastEndedHour);

        $stored = $device->readings()
            ->where('hour_start', '>=', $start->utc())
            ->where('hour_start', '<', $until)
            ->get()
            ->mapWithKeys(fn ($reading) => [$reading->hour_start->getTimestamp() => $reading->energy]);

        $hours = collect();
        for ($hour = $start->utc(); $hour->lessThan($until); $hour = $hour->addHour()) {
            $hours->push(new HourlyReadingData(
                hourStart: $hour,
                energy: $stored->get($hour->getTimestamp()),
            ));
        }

        return $hours;
    }
}
