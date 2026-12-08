<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Blade;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The state and priority badges, for the badge tests. The codes, labels and
 * tones follow the Badge Colours table in docs/wireframes/README.md and are
 * written out here rather than read from the application, so a changed
 * mapping fails the tests. "waiting_for_parts" stands for a state with no
 * mapping yet.
 */
final class Badges
{
    /** @var array<string, array{0: 'state'|'priority', 1: string, 2: string, 3: string|null}> name => [kind, code, label, tone] */
    public const ROWS = [
        'New' => ['state', 'new', 'New', 'blue'],
        'In Progress' => ['state', 'in_progress', 'In Progress', 'amber'],
        'On Hold' => ['state', 'on_hold', 'On Hold', 'grey'],
        'Resolved' => ['state', 'resolved', 'Resolved', 'green'],
        'Closed' => ['state', 'closed', 'Closed', 'slate'],
        'an unmapped state' => ['state', 'waiting_for_parts', 'Waiting for Parts', null],
        'High' => ['priority', 'high', 'High', 'magenta'],
        'Medium' => ['priority', 'medium', 'Medium', 'amber'],
        'Low' => ['priority', 'low', 'Low', 'grey'],
    ];

    /**
     * Renders one badge component and returns its root element.
     */
    public static function render(string $kind, string $code, string $label, bool $prefix = true): Crawler
    {
        $html = Blade::render(
            '<x-dynamic-component :component="$component" :'.$kind.'="$code" :label="$label" :prefix="$prefix" />',
            ['component' => 'badge.'.$kind, 'code' => $code, 'label' => $label, 'prefix' => $prefix],
        );

        return (new Crawler('<!DOCTYPE html><html><body>'.$html.'</body></html>'))->filter('body > span.badge');
    }
}
