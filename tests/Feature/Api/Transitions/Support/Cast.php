<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Transitions\Support;

use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use LogicException;
use Tests\Support\LifecycleFixture;

/**
 * The people in the transition and assignment API tests, and the requests they
 * work on. Riley Requester owns every request; Robin Requester is another
 * requester; Avery Agent is the assigned agent; Alex Agent is another agent.
 *
 * Requests are built through the M1 actions (the arrangement helpers in
 * tests/Pest.php), never with factories alone, and reach their state along the
 * test oracle's own rows (tests/Fixtures/lifecycle.php), so the arrangement
 * follows the fixture if the lifecycle is ever transcribed again.
 */
final class Cast
{
    /** The note on every arrangement step whose rule needs one. */
    public const ARRANGEMENT_NOTE = 'Recorded while arranging the test.';

    private function __construct(
        public readonly User $riley,
        public readonly User $robin,
        public readonly User $avery,
        public readonly User $alex,
    ) {}

    public static function create(): self
    {
        return new self(
            User::factory()->requester()->create(['name' => 'Riley Requester', 'email' => 'riley.requester@example.com']),
            User::factory()->requester()->create(['name' => 'Robin Requester', 'email' => 'robin.requester@example.com']),
            User::factory()->agent()->create(['name' => 'Avery Agent', 'email' => 'avery.agent@example.com']),
            User::factory()->agent()->create(['name' => 'Alex Agent', 'email' => 'alex.agent@example.com']),
        );
    }

    /**
     * A request Riley submitted, brought to $state through the actions. When
     * $assigned, Avery assigns it to themselves first and makes every agent step;
     * Riley makes every requester step. Only the initial state can be unassigned.
     */
    public function requestIn(string $state, bool $assigned = true): ServiceRequest
    {
        $serviceRequest = submitRequest($this->riley);

        if (! $assigned) {
            if ($state !== LifecycleFixture::initial()) {
                throw new LogicException("Only a request in the initial state can be unassigned, not one in {$state}.");
            }

            return $serviceRequest;
        }

        assignToMe($serviceRequest, $this->avery);

        foreach (self::pathTo($state) as [, $to, $actor, $noteRequired]) {
            $by = LifecycleFixture::actor($actor)['role'] === 'requester' ? $this->riley : $this->avery;

            transition($serviceRequest, $by, ServiceRequestState::from($to), $noteRequired ? self::ARRANGEMENT_NOTE : null);
        }

        return $serviceRequest;
    }

    /**
     * The fixture's shortest path of allowed rows from the initial state to
     * $state, searched breadth first in the fixture's row order.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: bool}>
     */
    private static function pathTo(string $state): array
    {
        $paths = [LifecycleFixture::initial() => []];
        $queue = [LifecycleFixture::initial()];

        while ($queue !== []) {
            $from = array_shift($queue);

            foreach (LifecycleFixture::allowed() as $row) {
                if ($row[0] === $from && ! array_key_exists($row[1], $paths)) {
                    $paths[$row[1]] = [...$paths[$from], $row];
                    $queue[] = $row[1];
                }
            }
        }

        return $paths[$state] ?? throw new LogicException("The lifecycle fixture has no path to {$state}.");
    }
}
