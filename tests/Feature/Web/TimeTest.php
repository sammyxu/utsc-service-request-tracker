<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Symfony\Component\DomCrawler\Crawler;

/*
| Every date people see is Toronto time in the one display format, inside
| <time datetime="...Z"> holding the UTC instant (03 Domain and Data Design,
| Display Format; D-13). The expected values are the display-format fixtures,
| written out as literals, never computed with application code.
*/

// T-181 | Should | M4 | R3.5
test('T-181 <x-time> renders the Toronto time inside <time datetime> holding the UTC instant', function (string $stored, string $displayed) {
    $html = Blade::render('<x-time :at="$at" />', ['at' => CarbonImmutable::parse($stored)]);

    expect($html)->toBe('<time datetime="'.$stored.'">'.$displayed.'</time>');
})->with([
    'standard time' => ['2026-12-06T19:30:00Z', '6 Dec 2026, 2:30 p.m.'],
    'daylight time' => ['2026-07-01T18:30:00Z', '1 Jul 2026, 2:30 p.m.'],
    'noon' => ['2026-12-06T17:00:00Z', '6 Dec 2026, 12:00 p.m.'],
    'midnight' => ['2026-05-02T04:00:00Z', '2 May 2026, 12:00 a.m.'],
    'before clocks fall back' => ['2026-11-01T05:30:00Z', '1 Nov 2026, 1:30 a.m.'],
    'the repeated hour after falling back' => ['2026-11-01T06:30:00Z', '1 Nov 2026, 1:30 a.m.'],
    'before clocks spring forward' => ['2026-03-08T06:59:00Z', '8 Mar 2026, 1:59 a.m.'],
    'after clocks spring forward' => ['2026-03-08T07:00:00Z', '8 Mar 2026, 3:00 a.m.'],
    'a UTC date that differs from the local date' => ['2026-12-07T03:15:00Z', '6 Dec 2026, 10:15 p.m.'],
])->group('f3');

// T-181 | Should | M4 | R3.5
// A date that arrives in another time zone still gives the UTC instant, and
// other attributes pass through to the element.
test('T-181 <x-time> gives the UTC instant whatever time zone the date arrives in', function () {
    $html = Blade::render('<x-time :at="$at" class="tabular-nums" />', ['at' => CarbonImmutable::parse('2026-12-06 14:30:00', 'America/Toronto')]);

    expect($html)->toBe('<time datetime="2026-12-06T19:30:00Z" class="tabular-nums">6 Dec 2026, 2:30 p.m.</time>');
})->group('f3');

// T-181 | Should | M4 | R3.5, SD-20
// The Reference line on the error pages, on both layouts: the correlation ID,
// then the time of the failure (S8).
test('T-181 the error page Reference line gives the time inside <time datetime>', function (string $uri, int $status) {
    $this->travelTo(CarbonImmutable::parse('2026-12-07T03:15:00Z'));

    Route::middleware('web')->get('/test-only/denied', function () {
        Context::addIf('correlation_id', '01KC2Z8Q4N6V3J5T7W9X1Y2Z3A');

        abort(403);
    });
    Route::middleware('web')->get('/test-only/missing', function () {
        Context::addIf('correlation_id', '01KC2Z8Q4N6V3J5T7W9X1Y2Z3A');

        abort(404);
    });
    Route::get('/test-only/server-error', function () {
        Context::addIf('correlation_id', '01KC2Z8Q4N6V3J5T7W9X1Y2Z3A');

        throw new RuntimeException('Not for the page');
    });

    $reference = html($this->get($uri)->assertStatus($status))->filter('main .reference');
    $time = $reference->filter('time');

    expect($time)->toHaveCount(1)
        ->and($time->attr('datetime'))->toBe('2026-12-07T03:15:00Z')
        ->and($time->text())->toBe('6 Dec 2026, 10:15 p.m.')
        ->and(visibleText($reference))->toMatch('/^Reference: [0-9A-HJKMNP-TV-Z]{26} \| 6 Dec 2026, 10:15 p\.m\.$/');
})->with([
    '403, app layout' => ['/test-only/denied', 403],
    '404, app layout' => ['/test-only/missing', 404],
    '500, minimal layout' => ['/test-only/server-error', 500],
])->group('f3');

// T-181 | Should | M4 | R3.5
// One list and one detail page for each role. Every date on them is the
// submission time here, so each <time> holds that instant, and no date shows
// outside a <time> element.
test('T-181 the request lists and the detail page show their dates in Toronto time inside <time datetime>', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07T03:15:00Z'));

    $requester = User::factory()->requester()->create();
    $agent = User::factory()->agent()->create();
    $serviceRequest = submitRequest($requester);

    $pages = [
        'My Requests' => [$requester, '/requests'],
        'Request Queue' => [$agent, '/requests'],
        'the requester view of the detail page' => [$requester, "/requests/{$serviceRequest->id}"],
        'the agent view of the detail page' => [$agent, "/requests/{$serviceRequest->id}"],
    ];

    foreach ($pages as $name => [$viewer, $uri]) {
        $main = html($this->actingAs($viewer)->get($uri)->assertOk())->filter('main');
        $times = $main->filter('time');

        expect($times->count())->toBeGreaterThan(0, "No <time> on {$name}")
            ->and($times->each(fn (Crawler $time): array => [$time->attr('datetime'), $time->text()]))
            ->each->toBe(['2026-12-07T03:15:00Z', '6 Dec 2026, 10:15 p.m.'])
            ->and(substr_count($main->text(), '6 Dec 2026, 10:15 p.m.'))->toBe($times->count(), "A date outside <time> on {$name}");
    }
})->group('f3');
