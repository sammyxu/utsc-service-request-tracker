<?php

declare(strict_types=1);

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

// T-077 | Should | M1 | R1.5, R3.1
// Each ability for the owner, another requester and an agent, on a request Riley
// submitted. Every denial sits beside the actor the same ability allows, so a
// refusal cannot pass because the arrangement is broken. The messages are the
// ones the 403 page and the API show, so they are asserted exactly.
test('T-077 the policy allows and denies each ability by role, with its message', function (string $ability, string $who, bool $allowed, ?string $message) {
    $riley = User::factory()->requester()->create();
    $robin = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);

    $user = ['owner' => $riley, 'other requester' => $robin, 'agent' => $avery][$who];
    $arguments = in_array($ability, ['viewAny', 'create'], true) ? ServiceRequest::class : $serviceRequest;

    $response = Gate::forUser($user)->inspect($ability, $arguments);

    expect($response->allowed())->toBe($allowed)
        ->and($response->message())->toBe($message);
})->with([
    'viewAny, owner' => ['viewAny', 'owner', true, null],
    'viewAny, other requester' => ['viewAny', 'other requester', true, null],
    'viewAny, agent' => ['viewAny', 'agent', true, null],

    'view, owner' => ['view', 'owner', true, null],
    'view, other requester' => ['view', 'other requester', false, 'Your account does not have permission to do this.'],
    'view, agent' => ['view', 'agent', true, null],

    'create, owner' => ['create', 'owner', true, null],
    'create, other requester' => ['create', 'other requester', true, null],
    'create, agent' => ['create', 'agent', false, 'Only requesters can submit requests.'],

    'assign, owner' => ['assign', 'owner', false, 'Only agents can assign requests.'],
    'assign, other requester' => ['assign', 'other requester', false, 'Only agents can assign requests.'],
    'assign, agent' => ['assign', 'agent', true, null],

    // The owner may ask: the lifecycle has requester rules. Which change, and when, is the lifecycle's call.
    'transition, owner' => ['transition', 'owner', true, null],
    'transition, other requester' => ['transition', 'other requester', false, 'Only agents can change the state of a request.'],
    'transition, agent' => ['transition', 'agent', true, null],
])->group('f1', 'f3');
