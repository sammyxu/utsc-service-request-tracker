<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Lifecycle\Lifecycle;
use App\Lifecycle\TransitionRule;
use App\Models\ServiceRequest;
use App\Models\User;
use Tests\Support\LifecycleFixture;

/*
| Unit tests: the people and requests below are built in memory and never saved.
| Riley (1) owns every request; Robin (2) is another requester; Avery (3) is the
| assigned agent, or the agent looking at an unassigned request; Alex (4) is
| another agent.
*/

const RILEY = 1;
const ROBIN = 2;
const AVERY = 3;
const ALEX = 4;

function whoMayActPerson(int $id, Role $role): User
{
    $user = new User;
    $user->id = $id;
    $user->role = $role;

    return $user;
}

/**
 * Each viewer: who is looking, and the request they are looking at.
 *
 * @return array<string, array{0: User, 1: ServiceRequest}>
 */
function whoMayActViewers(ServiceRequestState $state): array
{
    $request = function (?int $assignedAgentId) use ($state): ServiceRequest {
        $serviceRequest = new ServiceRequest;
        $serviceRequest->id = 42;
        $serviceRequest->requester_id = RILEY;
        $serviceRequest->assigned_agent_id = $assignedAgentId;
        $serviceRequest->state = $state;

        return $serviceRequest;
    };

    return [
        'owner' => [whoMayActPerson(RILEY, Role::Requester), $request(AVERY)],
        'other requester' => [whoMayActPerson(ROBIN, Role::Requester), $request(AVERY)],
        'assigned agent' => [whoMayActPerson(AVERY, Role::Agent), $request(AVERY)],
        'other agent' => [whoMayActPerson(ALEX, Role::Agent), $request(AVERY)],
        'agent, request unassigned' => [whoMayActPerson(AVERY, Role::Agent), $request(null)],
    ];
}

/**
 * Who each value of the fixture's actor column lets act (03 Domain and Data
 * Design, Transition Rules and Every Ordered Pair by Caller).
 *
 * @return array<string, array<string, bool>>
 */
function whoMayActMatrix(): array
{
    return [
        'requester' => ['owner' => true, 'other requester' => false, 'assigned agent' => false, 'other agent' => false, 'agent, request unassigned' => false],
        'assigned_agent' => ['owner' => false, 'other requester' => false, 'assigned agent' => true, 'other agent' => false, 'agent, request unassigned' => false],
        'assigned_agent_or_any_if_unassigned' => ['owner' => false, 'other requester' => false, 'assigned agent' => true, 'other agent' => false, 'agent, request unassigned' => true],
        'any_agent' => ['owner' => false, 'other requester' => false, 'assigned agent' => true, 'other agent' => true, 'agent, request unassigned' => true],
    ];
}

// T-017 | Must | M1 | R4.7, R5.7
// One rule per value of the actor vocabulary, built from the fixture's reading of
// it; any_agent is the synthetic rule no official row uses.
test('T-017 permits() lets in exactly the callers each actor names', function (string $actor) {
    $flags = LifecycleFixture::actor($actor);
    $rule = new TransitionRule(
        ServiceRequestState::Resolved,
        ServiceRequestState::Closed,
        Role::from($flags['role']),
        'close',
        'Close Request',
        assignedAgentOnly: $flags['assignedAgentOnly'],
        assignsIfUnassigned: $flags['assignsIfUnassigned'],
    );

    foreach (whoMayActViewers(ServiceRequestState::Resolved) as $viewer => [$person, $serviceRequest]) {
        expect($rule->permits($person, $serviceRequest))->toBe(whoMayActMatrix()[$actor][$viewer], "{$actor} rule, {$viewer}");
    }
})->with(LifecycleFixture::actorVocabulary())->group('f4', 'f5');

// T-017 | Must | M1 | R4.7, R5.7
test('T-017 permits() on each lifecycle rule follows its fixture actor', function (string $from, string $to, string $actor) {
    $rule = Lifecycle::ruleFor(
        ServiceRequestState::from($from),
        ServiceRequestState::from($to),
        Role::from(LifecycleFixture::actor($actor)['role']),
    );

    expect($rule)->not->toBeNull();

    foreach (whoMayActViewers(ServiceRequestState::from($from)) as $viewer => [$person, $serviceRequest]) {
        expect($rule?->permits($person, $serviceRequest))->toBe(whoMayActMatrix()[$actor][$viewer], $viewer);
    }

    // Only Start Work on an unassigned request makes the actor the assigned agent.
    [, $unassigned] = whoMayActViewers(ServiceRequestState::from($from))['agent, request unassigned'];
    [, $assigned] = whoMayActViewers(ServiceRequestState::from($from))['assigned agent'];

    expect($rule?->assignsActor($unassigned))->toBe(LifecycleFixture::actor($actor)['assignsIfUnassigned'])
        ->and($rule?->assignsActor($assigned))->toBeFalse();
})->with('allowed rules')->group('f4', 'f5');

// T-014 | Should | M1 | R4.6, R5.5
// For every state and viewer, availableTo() offers exactly the fixture rows from
// that state whose actor lets the viewer act.
test('T-014 availableTo() offers each viewer exactly the rules the fixture gives them', function (string $state, string $viewer) {
    [$person, $serviceRequest] = whoMayActViewers(ServiceRequestState::from($state))[$viewer];

    $expected = [];

    foreach (LifecycleFixture::allowed() as [$from, $to, $actor]) {
        if ($from === $state && whoMayActMatrix()[$actor][$viewer]) {
            $expected[] = $to.' by '.LifecycleFixture::actor($actor)['role'];
        }
    }

    $actual = array_map(
        fn (TransitionRule $rule): string => $rule->to->value.' by '.$rule->role->value,
        Lifecycle::availableTo($person, $serviceRequest),
    );

    sort($expected);
    sort($actual);

    expect($actual)->toBe($expected);
})->with(LifecycleFixture::states())
    ->with(['owner', 'other requester', 'assigned agent', 'other agent', 'agent, request unassigned'])
    ->group('f4', 'f5');

// T-014 | Should | M1 | R4.6, R5.5, R4.9
test('T-014 an agent looking at an unassigned New request is offered Start Work', function () {
    [$avery, $unassigned] = whoMayActViewers(ServiceRequestState::New)['agent, request unassigned'];
    [$alex, $averys] = whoMayActViewers(ServiceRequestState::New)['other agent'];

    $labels = fn (array $rules): array => array_map(fn (TransitionRule $rule): string => $rule->label, $rules);

    expect($labels(Lifecycle::availableTo($avery, $unassigned)))->toBe(['Start Work'])
        ->and($labels(Lifecycle::availableTo($alex, $averys)))->toBe([]);
})->group('f4', 'f5');
