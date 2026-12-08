<?php

declare(strict_types=1);

use Tests\Support\Badges;
use Tests\Support\RepositoryFiles;

// T-153 | Could | M4 | RC.11
// Colour never stands alone: every badge carries its label as text, a
// decorative icon and, outside tables, a visually hidden "State:" or
// "Priority:" prefix. An unmapped state still shows its text.
test('T-153 badges always carry text', function (string $kind, string $code, string $label) {
    $badge = Badges::render($kind, $code, $label);
    $prefix = $kind === 'state' ? 'State:' : 'Priority:';

    expect($badge)->toHaveCount(1)
        ->and($badge->attr('data-'.$kind))->toBe($code)
        ->and($badge->text())->toBe($prefix.' '.$label)
        ->and($badge->filter('.visually-hidden')->text())->toBe($prefix)
        ->and($badge->filter('svg'))->toHaveCount(1)
        ->and($badge->filter('svg')->attr('aria-hidden'))->toBe('true');

    // Inside a table the column header gives the context; the label stays.
    $inTable = Badges::render($kind, $code, $label, prefix: false);

    expect($inTable->text())->toBe($label)
        ->and($inTable->filter('.visually-hidden'))->toHaveCount(0);
})->with(Badges::ROWS)->group('f3');

// T-153 | Could | M4 | RC.11
// Some badges share a tone (In Progress and Medium are amber; On Hold, Low and
// unmapped states are grey), so each state and priority has its own icon shape,
// and none is an upward chevron, the U of T caret.
test('T-153 badges that share a tone stay distinct by text and icon', function () {
    $css = RepositoryFiles::read('public/css/components.css');
    $icons = [];
    $tones = [];
    $expectedTones = [];

    foreach (Badges::ROWS as [$kind, $code, $label, $tone]) {
        $icons[$kind.':'.$code] = Badges::render($kind, $code, $label)->filter('svg path')->attr('d');

        // components.css maps the code to its tone pair, or leaves it on the grey default.
        $rule = '~\.badge\[data-'.$kind.'="'.preg_quote($code, '~').'"\]\s*\{\s*color: var\(--tone-([a-z]+)-ink\);\s*background-color: var\(--tone-\1-tint\);~';
        $tones[$kind.':'.$code] = preg_match($rule, $css, $match) === 1 ? $match[1] : null;
        $expectedTones[$kind.':'.$code] = $tone;
    }

    expect(preg_match('~\.badge\s*\{[^}]*color: var\(--tone-grey-ink\);\s*background-color: var\(--tone-grey-tint\);~', $css))->toBe(1)
        ->and($tones)->toBe($expectedTones)
        ->and(array_unique($icons))->toHaveCount(count($icons))
        ->and(glob(resource_path('views/components/icon/chevron-*up*.blade.php')))->toBe([]);
})->group('f3');
