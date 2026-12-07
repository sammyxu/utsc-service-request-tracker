<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Lifecycle\Lifecycle;
use App\Lifecycle\TransitionRule;
use Tests\Support\LifecycleFixture;

// T-013 | Must | M1 | R5.1, R5.2, R5.5
// 25 ordered pairs x 2 roles = 50 cases. For each, the rules the lifecycle has for
// that pair and role must be exactly the fixture's rows for them, and each rule's
// two flags must say what its fixture actor says.
test('T-013 the rule table allows exactly the fixture rows for every ordered pair and role', function (string $from, string $to, string $role) {
    $expected = [];

    foreach (LifecycleFixture::rowsBetween($from, $to) as $row) {
        $actor = LifecycleFixture::actor($row[2]);

        if ($actor['role'] === $role) {
            $expected[] = $actor;
        }
    }

    $actual = [];

    foreach (Lifecycle::rulesBetween(ServiceRequestState::from($from), ServiceRequestState::from($to)) as $rule) {
        if ($rule->role->value === $role) {
            $actual[] = [
                'role' => $rule->role->value,
                'assignedAgentOnly' => $rule->assignedAgentOnly,
                'assignsIfUnassigned' => $rule->assignsIfUnassigned,
            ];
        }
    }

    $ruleFor = Lifecycle::ruleFor(ServiceRequestState::from($from), ServiceRequestState::from($to), Role::from($role));

    expect($actual)->toBe($expected)
        ->and($ruleFor === null)->toBe($expected === []);
})->with('state pairs')->with(['requester', 'agent'])->group('f5');

// T-015 | Should | M1 | R6.3
test('T-015 the note requirement of each rule matches the fixture', function (string $from, string $to, string $actor, bool $noteRequired) {
    $role = Role::from(LifecycleFixture::actor($actor)['role']);
    $rule = Lifecycle::ruleFor(ServiceRequestState::from($from), ServiceRequestState::from($to), $role);

    expect($rule)->not->toBeNull()
        ->and($rule?->noteRequired)->toBe($noteRequired);
})->with('allowed rules')->group('f5', 'f6');

/*
| T-016: integrity checks on the definition itself (03 Domain and Data Design,
| Rules as Code). They read only the application's rules, not the fixture.
*/

// T-016 | Should | M1 | R5.5
test('T-016 every rule uses known states and none loops to its own state', function () {
    foreach (Lifecycle::rules() as $rule) {
        expect(ServiceRequestState::cases())->toContain($rule->from, $rule->to)
            ->and($rule->to)->not->toBe($rule->from);
    }
})->group('f5');

// T-016 | Should | M1 | R5.5
test('T-016 no two rules share a from, to and role', function () {
    $keys = array_map(
        fn (TransitionRule $rule): string => "{$rule->from->value} to {$rule->to->value} by {$rule->role->value}",
        Lifecycle::rules(),
    );

    expect($keys)->toHaveCount(7)
        ->and(array_unique($keys))->toBe($keys);
})->group('f5');

// T-016 | Should | M1 | R5.5
test('T-016 every state is reachable from the initial state and every non-final state has an exit', function () {
    $reached = [Lifecycle::initialState()];
    $queue = [Lifecycle::initialState()];

    while ($queue !== []) {
        $state = array_shift($queue);

        foreach (Lifecycle::targetsFrom($state) as $next) {
            if (! in_array($next, $reached, true)) {
                $reached[] = $next;
                $queue[] = $next;
            }
        }
    }

    expect($reached)->toHaveCount(count(ServiceRequestState::cases()));

    foreach (ServiceRequestState::cases() as $state) {
        expect(Lifecycle::targetsFrom($state) !== [])->toBe(! $state->isFinal());
    }
})->group('f5');

// T-016 | Should | M1 | R5.5
test('T-016 a rule into a state that needs an assigned agent, from one that does not, is an assigned-agent rule', function () {
    $entering = 0;

    foreach (Lifecycle::rules() as $rule) {
        if ($rule->to->requiresAssignedAgent() && ! $rule->from->requiresAssignedAgent()) {
            $entering++;

            expect($rule->role)->toBe(Role::Agent)
                ->and($rule->assignedAgentOnly)->toBeTrue();
        }
    }

    // Start Work is the only way out of New, so the check above must have run.
    expect($entering)->toBeGreaterThan(0);
})->group('f5');

// T-016 | Should | M1 | R5.5
test('T-016 assignsIfUnassigned appears only on such an entry rule', function () {
    $assigning = array_values(array_filter(Lifecycle::rules(), fn (TransitionRule $rule): bool => $rule->assignsIfUnassigned));

    expect($assigning)->toHaveCount(1);

    foreach ($assigning as $rule) {
        expect($rule->role)->toBe(Role::Agent)
            ->and($rule->assignedAgentOnly)->toBeTrue()
            ->and($rule->to->requiresAssignedAgent())->toBeTrue()
            ->and($rule->from->requiresAssignedAgent())->toBeFalse();
    }
})->group('f5');

// T-016 | Should | M1 | R5.5
test('T-016 every rule that needs a note has a message, and no other rule has one', function () {
    foreach (Lifecycle::rules() as $rule) {
        if ($rule->noteRequired) {
            expect($rule->noteRequiredMessage)->toBeString()->not->toBe('')->toEndWith('.');
        } else {
            expect($rule->noteRequiredMessage)->toBeNull();
        }
    }
})->group('f5');

// T-016 | Should | M1 | R5.5, RC.12
test('T-016 every label is Title Case', function () {
    // Each significant word starts with a capital; short prepositions, articles and
    // conjunctions stay lowercase mid-phrase; the first and last word are capitalized.
    $isTitleCase = function (string $label): bool {
        $small = ['a', 'an', 'and', 'as', 'at', 'but', 'by', 'for', 'in', 'of', 'on', 'or', 'the', 'to', 'with'];
        $words = explode(' ', $label);

        foreach ($words as $index => $word) {
            $middle = $index > 0 && $index < count($words) - 1;

            if ($middle && in_array(strtolower($word), $small, true)) {
                if ($word !== strtolower($word)) {
                    return false;
                }

                continue;
            }

            if (preg_match('/^\p{Lu}/u', $word) !== 1) {
                return false;
            }
        }

        return true;
    };

    // The check itself must tell the two apart, or a pass would prove nothing.
    expect($isTitleCase('Put on Hold'))->toBeTrue()
        ->and($isTitleCase('Put On Hold'))->toBeFalse()
        ->and($isTitleCase('Resolve request'))->toBeFalse();

    foreach (Lifecycle::rules() as $rule) {
        expect($isTitleCase($rule->label))->toBeTrue("\"{$rule->label}\" is not Title Case");
    }
})->group('f5');

// T-016 | Should | M1 | R5.5
test('T-016 every action key is one of the six', function () {
    $actions = array_map(fn (TransitionRule $rule): string => $rule->action, Lifecycle::rules());

    expect($actions)->each->toBeIn(['start', 'hold', 'resume', 'resolve', 'close', 'reopen']);
})->group('f5');
