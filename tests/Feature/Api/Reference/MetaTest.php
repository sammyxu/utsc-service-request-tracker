<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Lifecycle\Lifecycle;
use App\Models\User;
use Tests\Support\LifecycleFixture;

/*
| GET /api/v1/meta: the reference data a client builds its forms and buttons from
| (04 API Design, The /me and /meta Endpoints). The states and rules are checked
| against the test oracle, never against the application's own lists, and the
| reply is the same whoever asks. The 401 without a token is T-073's.
*/

// T-079 | Should | M5 | R7.13
// The states are the fixture's, in its order, with its final states; the rules are
// exactly the fixture's rows, each with the role and the two flags its actor column
// means (06 Test Strategy, Test Oracle). The fixture lists rules in the brief's
// order, not the lifecycle's, so the two lists are compared sorted.
test('T-079 GET /api/v1/meta returns the states and rules of the lifecycle, equal to the fixture', function (string $role) {
    $user = User::factory()->{$role}()->create();

    $response = apiAs($user)->getJson('/api/v1/meta');

    $response->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and(array_keys($response->json()))->toBe(['data'])
        ->and(array_keys($response->json('data')))->toBe(['states', 'transitions', 'categories', 'priorities', 'roles']);

    // States: the fixture's codes in order, final where the fixture says so. Each
    // label is the state's own, whose exact copy T-011 checks.
    $states = $response->json('data.states');

    expect(array_column($states, 'code'))->toBe(LifecycleFixture::states());

    foreach ($states as $state) {
        expect(array_keys($state))->toBe(['code', 'label', 'final'])
            ->and($state['final'])->toBe(in_array($state['code'], LifecycleFixture::final(), true))
            ->and($state['label'])->toBe(ServiceRequestState::from($state['code'])->label());
    }

    // Rules: exactly the fixture's rows, read through its actor column.
    $transitions = $response->json('data.transitions');
    $key = fn (array $rule): string => "{$rule['from_state']} to {$rule['to_state']} by {$rule['role']}";

    $expected = [];

    foreach (LifecycleFixture::allowed() as [$from, $to, $actor, $noteRequired]) {
        $meaning = LifecycleFixture::actor($actor);

        $expected[] = [
            'from_state' => $from,
            'to_state' => $to,
            'role' => $meaning['role'],
            'note_required' => $noteRequired,
            'assigned_agent_only' => $meaning['assignedAgentOnly'],
            'assigns_if_unassigned' => $meaning['assignsIfUnassigned'],
        ];
    }

    $actual = array_map(fn (array $rule): array => [
        'from_state' => $rule['from_state'],
        'to_state' => $rule['to_state'],
        'role' => $rule['role'],
        'note_required' => $rule['note_required'],
        'assigned_agent_only' => $rule['assigned_agent_only'],
        'assigns_if_unassigned' => $rule['assigns_if_unassigned'],
    ], $transitions);

    usort($expected, fn (array $a, array $b): int => strcmp($key($a), $key($b)));
    usort($actual, fn (array $a, array $b): int => strcmp($key($a), $key($b)));

    expect($actual)->toBe($expected)
        ->and($transitions)->toHaveCount(count(LifecycleFixture::allowed()));

    // Each rule carries the action key and button label of the lifecycle's rule for
    // the same pair and role: the reply is the lifecycle, not a copy of it.
    foreach ($transitions as $rule) {
        $lifecycleRule = Lifecycle::ruleFor(
            ServiceRequestState::from($rule['from_state']),
            ServiceRequestState::from($rule['to_state']),
            Role::from($rule['role']),
        );

        expect(array_keys($rule))->toBe(['from_state', 'to_state', 'role', 'action', 'label', 'note_required', 'assigned_agent_only', 'assigns_if_unassigned'])
            ->and($lifecycleRule)->not->toBeNull()
            ->and($rule['action'])->toBe($lifecycleRule?->action)
            ->and($rule['label'])->toBe($lifecycleRule?->label);
    }
})->with([
    'a requester' => ['requester'],
    'an agent' => ['agent'],
])->group('f7');

// T-079 | Should | M5 | R7.13
// The codes the API accepts, each with the label it shows, in the order of 04 API
// Design, Codes and Labels.
test('T-079 GET /api/v1/meta returns the categories, priorities and roles with their labels', function (string $role) {
    $user = User::factory()->{$role}()->create();

    $response = apiAs($user)->getJson('/api/v1/meta');

    $response->assertOk();

    expect($response->json('data.categories'))->toBe([
        ['code' => 'hardware', 'label' => 'Hardware'],
        ['code' => 'software', 'label' => 'Software'],
        ['code' => 'account_access', 'label' => 'Account & Access'],
        ['code' => 'network', 'label' => 'Network'],
        ['code' => 'other', 'label' => 'Other'],
    ])->and($response->json('data.priorities'))->toBe([
        ['code' => 'low', 'label' => 'Low'],
        ['code' => 'medium', 'label' => 'Medium'],
        ['code' => 'high', 'label' => 'High'],
    ])->and($response->json('data.roles'))->toBe([
        ['code' => 'requester', 'label' => 'Requester'],
        ['code' => 'agent', 'label' => 'Agent'],
    ]);
})->with([
    'a requester' => ['requester'],
    'an agent' => ['agent'],
])->group('f7');
