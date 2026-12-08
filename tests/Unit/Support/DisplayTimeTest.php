<?php

declare(strict_types=1);

use App\Support\DisplayTime;
use Tests\TestCase;

// The display time zone comes from config/app.php, so this file boots the
// application (with no database) to read it.
pest()->extend(TestCase::class);

// T-180 | Should | M1 | R3.5
// The fixtures in 03 Domain and Data Design, Display Format.
test('T-180 times show in Toronto time in the one display format', function (string $storedUtc, string $displayed) {
    expect(config('app.display_timezone'))->toBe('America/Toronto')
        ->and(DisplayTime::format(new DateTimeImmutable($storedUtc)))->toBe($displayed);
})->with([
    'standard time' => ['2026-12-06T19:30:00Z', '6 Dec 2026, 2:30 p.m.'],
    'daylight time' => ['2026-07-01T18:30:00Z', '1 Jul 2026, 2:30 p.m.'],
    'noon' => ['2026-12-06T17:00:00Z', '6 Dec 2026, 12:00 p.m.'],
    'midnight' => ['2026-05-02T04:00:00Z', '2 May 2026, 12:00 a.m.'],
    'before clocks fall back' => ['2026-11-01T05:30:00Z', '1 Nov 2026, 1:30 a.m.'],
    'repeated hour after falling back' => ['2026-11-01T06:30:00Z', '1 Nov 2026, 1:30 a.m.'],
    'before clocks spring forward' => ['2026-03-08T06:59:00Z', '8 Mar 2026, 1:59 a.m.'],
    'after clocks spring forward' => ['2026-03-08T07:00:00Z', '8 Mar 2026, 3:00 a.m.'],
    'UTC date differs from local date' => ['2026-12-07T03:15:00Z', '6 Dec 2026, 10:15 p.m.'],
])->group('f3');
