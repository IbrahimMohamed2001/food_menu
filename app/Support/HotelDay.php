<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Days on the hotel's clock, for queries on times, which are stored in UTC. A day starts at
 * midnight in APP_DISPLAY_TIMEZONE.
 */
final class HotelDay
{
    /**
     * When the date starts, in UTC.
     */
    public static function startOf(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, config('app.display_timezone'))->startOfDay()->utc();
    }

    /**
     * When the date ends and the next one starts, in UTC.
     */
    public static function endOf(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, config('app.display_timezone'))->startOfDay()->addDay()->utc();
    }

    /**
     * When the last so many days started, today included, in UTC. One day is today alone.
     */
    public static function startOfLastDays(int $days): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.display_timezone'))->startOfDay()->subDays($days - 1)->utc();
    }
}
