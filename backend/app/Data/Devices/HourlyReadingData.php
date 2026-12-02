<?php

namespace App\Data\Devices;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * One hour of one device's day, as the readings endpoint reports it.
 */
class HourlyReadingData extends Data
{
    public function __construct(
        /** Start of the hour, in UTC. */
        public CarbonImmutable $hourStart,
        /** Watt-hours consumed in that hour; null when nothing was measured. */
        public ?int $energy,
    ) {
    }
}
