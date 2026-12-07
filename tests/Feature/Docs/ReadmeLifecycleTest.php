<?php

declare(strict_types=1);

use Tests\Support\LifecycleFixture;
use Tests\Support\ReadmeTable;

// T-166 | Should | M1 | R5.8, R10.9
// The README's rule table, read back through the only phrases it may use (F10
// README, The Lifecycle rule table), must equal the fixture's allowed rows, in
// order. A phrase outside these lists fails the test.
test('T-166 the README lifecycle table equals the fixture allowed rows', function () {
    $who = [
        'Requester (own request)' => 'requester',
        'Assigned agent' => 'assigned_agent',
        'Assigned agent, or any agent while unassigned, who becomes the assigned agent' => 'assigned_agent_or_any_if_unassigned',
        'Any agent' => 'any_agent',
    ];
    $noteRule = [
        'Required (hold reason)' => true,
        'Required (resolution notes)' => true,
        'Required (reason)' => true,
        'Optional' => false,
    ];

    // From and To are state labels; the fixture's codes are their snake_case form
    // (06 Test Strategy, Test Oracle: In Progress is in_progress).
    $code = fn (string $label): string => str_replace(' ', '_', strtolower($label));

    $rows = ReadmeTable::rows('lifecycle-table');
    $table = [];

    expect($rows)->not->toBe([])
        ->and(array_keys($rows[0]))->toBe(['From', 'To', 'Who', 'Note Rule']);

    foreach ($rows as $row) {
        expect($who)->toHaveKey($row['Who'])
            ->and($noteRule)->toHaveKey($row['Note Rule']);

        $table[] = [$code($row['From']), $code($row['To']), $who[$row['Who']], $noteRule[$row['Note Rule']]];
    }

    expect($table)->toBe(LifecycleFixture::allowed())
        // Below the table, the brief's last row, word for word.
        ->and(ReadmeTable::textAfter('lifecycle-table'))->toContain('Closed is final. No further changes are allowed.');
})->group('f5', 'f10');
