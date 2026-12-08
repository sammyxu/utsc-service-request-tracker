<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Support\Facades\Config;

/**
 * The one date format people see: "6 Dec 2026, 2:30 p.m.", in the display time
 * zone (Toronto). Times are stored in UTC (D-13). It uses PHP's own date format
 * rather than ICU, so the output is the same on every PHP build.
 */
final class DisplayTime
{
    public static function format(DateTimeInterface $at): string
    {
        $local = DateTimeImmutable::createFromInterface($at)
            ->setTimezone(new DateTimeZone(Config::string('app.display_timezone')));

        $meridiem = $local->format('A') === 'AM' ? 'a.m.' : 'p.m.';

        return $local->format('j M Y, g:i').' '.$meridiem;
    }
}
