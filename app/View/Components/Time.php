<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Support\DisplayTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * <x-time :at="$date" />: one moment in the one display format, in Toronto time,
 * inside <time datetime="...Z"> holding the UTC instant (03 Domain and Data
 * Design, Display Format): <time datetime="2026-12-06T19:30:00Z">6 Dec 2026,
 * 2:30 p.m.</time>. Lists, details, History and the error pages' Reference line
 * all use it.
 */
final class Time extends Component
{
    /** The UTC instant with seconds and Z, for the datetime attribute. */
    public readonly string $datetime;

    /** The Toronto display text. */
    public readonly string $text;

    public function __construct(public DateTimeInterface $at)
    {
        $this->datetime = DateTimeImmutable::createFromInterface($at)
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s\Z');
        $this->text = DisplayTime::format($at);
    }

    public function render(): View
    {
        return view('components.time');
    }
}
