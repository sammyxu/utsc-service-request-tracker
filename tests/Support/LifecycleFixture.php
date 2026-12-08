<?php

declare(strict_types=1);

namespace Tests\Support;

use InvalidArgumentException;

/**
 * Reads the test oracle, tests/Fixtures/lifecycle.php. The fixture is transcribed
 * by hand from the brief's lifecycle table and never generated from application
 * code (D-06), so a mistyped rule in app/Lifecycle fails against it instead of
 * agreeing with itself. This class only reads the fixture; it never changes it.
 *
 * It provides the two datasets the lifecycle tests use (registered in
 * tests/Pest.php): 'state pairs' (every ordered pair of states, 25 cases) and
 * 'allowed rules' (one case per allowed row, 7 cases).
 */
final class LifecycleFixture
{
    /**
     * How the tests read the fixture's actor column (06 Test Strategy, Test Oracle).
     *
     * @var array<string, array{role: string, assignedAgentOnly: bool, assignsIfUnassigned: bool}>
     */
    private const ACTORS = [
        'requester' => ['role' => 'requester', 'assignedAgentOnly' => true, 'assignsIfUnassigned' => false],
        'assigned_agent' => ['role' => 'agent', 'assignedAgentOnly' => true, 'assignsIfUnassigned' => false],
        'assigned_agent_or_any_if_unassigned' => ['role' => 'agent', 'assignedAgentOnly' => true, 'assignsIfUnassigned' => true],
        'any_agent' => ['role' => 'agent', 'assignedAgentOnly' => false, 'assignsIfUnassigned' => false],
    ];

    /**
     * @return list<string> the state codes, in the order the table first names them
     */
    public static function states(): array
    {
        return self::read()['states'];
    }

    public static function initial(): string
    {
        return self::read()['initial'];
    }

    /**
     * @return list<string>
     */
    public static function final(): array
    {
        return self::read()['final'];
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: bool}> [from, to, actor, note_required]
     */
    public static function allowed(): array
    {
        return self::read()['allowed'];
    }

    /**
     * The allowed rows for one ordered pair, in the fixture's order.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: bool}>
     */
    public static function rowsBetween(string $from, string $to): array
    {
        $rows = [];

        foreach (self::allowed() as $row) {
            if ($row[0] === $from && $row[1] === $to) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * What one value of the actor column means: the rule's role and its two flags.
     * An actor outside the vocabulary fails loudly.
     *
     * @return array{role: string, assignedAgentOnly: bool, assignsIfUnassigned: bool}
     */
    public static function actor(string $actor): array
    {
        return self::ACTORS[$actor] ?? throw new InvalidArgumentException("Unknown actor in the lifecycle fixture: {$actor}.");
    }

    /**
     * @return list<string> the whole actor vocabulary, any_agent included
     */
    public static function actorVocabulary(): array
    {
        return array_keys(self::ACTORS);
    }

    /**
     * Dataset 'state pairs': every ordered pair of the fixture's states, as [from, to].
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function statePairs(): array
    {
        $pairs = [];

        foreach (self::states() as $from) {
            foreach (self::states() as $to) {
                $pairs["{$from} to {$to}"] = [$from, $to];
            }
        }

        return $pairs;
    }

    /**
     * Dataset 'allowed rules': each allowed row, as [from, to, actor, note_required].
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: bool}>
     */
    public static function allowedRules(): array
    {
        $rules = [];

        foreach (self::allowed() as $row) {
            $rules["{$row[0]} to {$row[1]} by {$row[2]}"] = $row;
        }

        return $rules;
    }

    /**
     * @return array{states: list<string>, initial: string, final: list<string>, allowed: list<array{0: string, 1: string, 2: string, 3: bool}>}
     */
    private static function read(): array
    {
        return require RepositoryFiles::root().'/tests/Fixtures/lifecycle.php';
    }
}
