<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The time zone a "day" means for the customer. The API stores and returns
 * instants in UTC, but a calendar day — the `date` the readings endpoint takes,
 * or "today" — is always a day in the Netherlands.
 */
final class LocalTime
{
    public const TIMEZONE = 'Europe/Amsterdam';

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /**
     * Midnight at the start of [date] (`YYYY-MM-DD`) in the Netherlands.
     */
    public static function startOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, self::TIMEZONE)
            ?: throw new InvalidArgumentException("Not a YYYY-MM-DD date: {$date}");
    }
}
