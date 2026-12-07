<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Every API response is JSON, whatever the Accept header says, and never a
// redirect to Sign In or back to a form (R7.1; 04 API Design, Conventions).
// getJson() sends Accept: application/json and would hide a redirect, so these
// tests send Accept: */* instead (06 Test Strategy, Gotchas).

// T-110 | Must | M3 | R7.1, RG.3
test('T-110 a client sending Accept */* without a token gets a JSON 401, not a redirect', function (string $method, string $path, bool $hasBody) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $uri = '/api/v1/'.str_replace('{id}', (string) $serviceRequest->id, $path);

    // Any JSON body will do for the endpoints that take one: the 401 comes before it is read.
    $response = $hasBody
        ? $this->json($method, $uri, ['to_state' => 'in_progress'], ['Accept' => '*/*'])
        : $this->call($method, $uri, server: ['HTTP_ACCEPT' => '*/*']);

    expect($response)->toBeApiError(401, 'unauthenticated', 'Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.')
        ->and($response->headers->get('WWW-Authenticate'))->toBe('Bearer')
        ->and($response->headers->has('Location'))->toBeFalse()
        ->and(snapshot($serviceRequest))->toBe($before)
        ->and(DB::table('service_requests')->count())->toBe(1);
})->with([
    'GET /requests' => ['GET', 'requests', false],
    'POST /requests' => ['POST', 'requests', true],
    'GET /requests/{id}' => ['GET', 'requests/{id}', false],
    'GET /requests/{id}/history' => ['GET', 'requests/{id}/history', false],
    'PUT /requests/{id}/assignee' => ['PUT', 'requests/{id}/assignee', true],
    'POST /requests/{id}/transitions' => ['POST', 'requests/{id}/transitions', true],
    'GET /me' => ['GET', 'me', false],
    'DELETE /tokens/current' => ['DELETE', 'tokens/current', false],
])->group('f7');

// T-110 | Must | M3 | R7.1, RG.3
test('T-110 the same Accept */* client with a valid token gets JSON resources', function () {
    $riley = User::factory()->requester()->create();
    $serviceRequest = submitRequest($riley);
    $token = $riley->createToken('test', ['*'], now()->addMinutes(480))->plainTextToken;

    // Positive control for the 401s above: the same calls, now with a real token.
    $list = withBearer($token)->get('/api/v1/requests', ['Accept' => '*/*']);
    $show = withBearer($token)->get("/api/v1/requests/{$serviceRequest->id}", ['Accept' => '*/*']);

    $list->assertOk();
    $show->assertOk();

    expect($list->headers->get('Content-Type'))->toBe('application/json')
        ->and($list->json('data.0.id'))->toBe($serviceRequest->id)
        ->and($show->headers->get('Content-Type'))->toBe('application/json')
        ->and($show->json('data.number'))->toBe($serviceRequest->number);
})->group('f7');

// T-111 | Must | M3 | R7.1
test('T-111 an Accept */* client gets a JSON 422 for invalid fields, not a redirect', function () {
    $riley = User::factory()->requester()->create();

    $response = apiAs($riley)->json('POST', '/api/v1/requests', ['category' => 'hardware', 'priority' => 'low'], ['Accept' => '*/*']);

    expect($response)->toBeApiError(422, 'validation_failed', '2 fields are invalid: title | description.')
        ->and($response->json('errors'))->toBe([
            'title' => ['Enter a title.'],
            'description' => ['Enter a description.'],
        ])
        ->and($response->headers->has('Location'))->toBeFalse()
        ->and(DB::table('service_requests')->count())->toBe(0);
})->group('f7');

// T-111 | Must | M3 | R7.1
test('T-111 an Accept */* client gets a JSON 422 when a required note is missing, not a redirect', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($avery)->json('POST', "/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'on_hold'], ['Accept' => '*/*']);

    expect($response)->toBeApiError(422, 'validation_failed', '1 field is invalid: note.')
        ->and($response->json('errors'))->toBe(['note' => ['Enter a note explaining why the request is on hold.']])
        ->and($response->headers->has('Location'))->toBeFalse()
        ->and(snapshot($serviceRequest))->toBe($before);
})->group('f7');

// T-111 | Must | M3 | R7.1
test('T-111 the same Accept */* client gets 201 for valid fields', function () {
    $riley = User::factory()->requester()->create();

    // Positive control for the 422s above.
    $response = apiAs($riley)->json('POST', '/api/v1/requests', [
        'title' => 'Request a docking station for my laptop',
        'description' => 'I need a docking station so I can use two monitors at my desk.',
        'category' => 'hardware',
        'priority' => 'low',
    ], ['Accept' => '*/*']);

    $response->assertCreated();

    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and($response->json('data.state'))->toBe('new')
        ->and(DB::table('service_requests')->count())->toBe(1);
})->group('f7');

// T-123 | Should | M3 | R1.9, R7.1
// The web sign-in routes arrive with M2, so the session is signed in through the
// session guard itself, as POST /sign-in does once the password is checked, and
// its cookie is sent along. The API reads bearer tokens only (Sanctum guard [],
// SD-18), so the session must not count.
test('T-123 a signed-in web session gets 401 unauthenticated from GET and POST /api/v1/requests', function () {
    $riley = User::factory()->requester()->create();
    submitRequest($riley);

    Auth::guard('web')->login($riley);

    // The arrangement works: the web guard sees Riley signed in.
    expect(Auth::guard('web')->user()?->is($riley))->toBeTrue();

    $session = [(string) config('session.cookie') => session()->getId()];

    $list = $this->withCredentials()->withCookies($session)->getJson('/api/v1/requests');
    $create = $this->withCredentials()->withCookies($session)->postJson('/api/v1/requests', [
        'title' => 'Request a docking station for my laptop',
        'description' => 'I need a docking station so I can use two monitors at my desk.',
        'category' => 'hardware',
        'priority' => 'low',
    ]);

    $message = 'Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.';

    expect($list)->toBeApiError(401, 'unauthenticated', $message)
        ->and($create)->toBeApiError(401, 'unauthenticated', $message)
        ->and(DB::table('service_requests')->count())->toBe(1);

    // Positive control: a real token for the same person is accepted.
    $token = $riley->createToken('test', ['*'], now()->addMinutes(480))->plainTextToken;

    withBearer($token)->getJson('/api/v1/requests')->assertOk()->assertJsonPath('meta.total', 1);
})->group('f1', 'f7');
