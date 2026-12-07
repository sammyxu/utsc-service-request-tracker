<?php

declare(strict_types=1);

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/*
| Bearer authentication on every protected endpoint (04 API Design,
| Authentication; SD-06). These tests send real tokens, never Sanctum::actingAs(),
| which skips token parsing (06 Test Strategy, Gotchas).
*/

$unauthenticated = 'Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.';

/*
| Every protected endpoint: [method, route name, takes the request id, body,
| who succeeds with a real token, and with which status]. The second T-073 test
| keeps this list equal to the API's routes.
*/
$protectedEndpoints = [
    'DELETE /tokens/current' => ['DELETE', 'api.v1.tokens.destroy', false, [], 'avery', 204],
    'GET /me' => ['GET', 'api.v1.me.show', false, [], 'avery', 200],
    'GET /meta' => ['GET', 'api.v1.meta.show', false, [], 'avery', 200],
    'GET /requests' => ['GET', 'api.v1.requests.index', false, [], 'avery', 200],
    'POST /requests' => ['POST', 'api.v1.requests.store', false, [
        'title' => 'Request a docking station for my laptop',
        'description' => 'I need a docking station so I can use two monitors at my desk.',
        'category' => 'hardware',
        'priority' => 'low',
    ], 'riley', 201],
    'GET /requests/{id}' => ['GET', 'api.v1.requests.show', true, [], 'avery', 200],
    'GET /requests/{id}/history' => ['GET', 'api.v1.requests.history.index', true, [], 'avery', 200],
    'PUT /requests/{id}/assignee' => ['PUT', 'api.v1.requests.assignee.update', true, [], 'avery', 200],
    'POST /requests/{id}/transitions' => ['POST', 'api.v1.requests.transitions.store', true, ['to_state' => 'in_progress'], 'avery', 200],
];

/**
 * A response's WWW-Authenticate header, which every API 401 carries.
 */
$challenge = fn (TestResponse $response): ?string => $response->headers->get('WWW-Authenticate');

// T-073 | Must | M3 | R1.9, R7.7
// The same call with no token is a 401 and changes nothing; with a real token it
// succeeds, so the refusal is about the missing token and nothing else.
test('T-073 every protected endpoint without a token gets 401 unauthenticated with WWW-Authenticate: Bearer', function (
    string $method, string $routeName, bool $takesRequest, array $body, string $actor, int $successStatus,
) use ($unauthenticated, $challenge) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    $uri = route($routeName, $takesRequest ? [$serviceRequest] : []);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = $this->json($method, $uri, $body);

    expect($response)->toBeApiError(401, 'unauthenticated', $unauthenticated)
        ->and($challenge($response))->toBe('Bearer')
        ->and(snapshot($serviceRequest))->toBe($before)
        ->and(ServiceRequest::query()->count())->toBe(1);

    // Positive control: the same call with a real token gets through.
    $user = ['riley' => $riley, 'avery' => $avery][$actor];
    $token = $user->createToken('api-client')->plainTextToken;

    withBearer($token)->json($method, $uri, $body)->assertStatus($successStatus);
})->with($protectedEndpoints)->group('f1', 'f7');

// T-073 | Must | M3 | R1.9, R7.7
// "Every protected endpoint" stays true: the list above must name every API route
// except token issuance, the one endpoint that works without a token.
test('T-073 the protected endpoint list covers every API route except token issuance', function () use ($protectedEndpoints) {
    $apiRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route): bool => str_starts_with($route->uri(), 'api/'))
        ->reject(fn (RouteDefinition $route): bool => $route->getName() === 'api.v1.tokens.store')
        ->map(fn (RouteDefinition $route): string => implode('|', array_diff($route->methods(), ['HEAD'])).' '.$route->getName())
        ->sort()
        ->values()
        ->all();

    $listed = collect($protectedEndpoints)
        ->map(fn (array $endpoint): string => $endpoint[0].' '.$endpoint[1])
        ->sort()
        ->values()
        ->all();

    expect($apiRoutes)->toBe($listed);
})->group('f1', 'f7');

// T-074 | Must | M3 | R1.9
// Strings that are not a live token. One reuses the real token's id with a wrong
// secret, and one the real secret with another id; the real token then works.
test('T-074 a garbage token gets 401 unauthenticated', function (string $kind) use ($unauthenticated, $challenge) {
    $avery = User::factory()->agent()->create();
    $real = $avery->createToken('api-client')->plainTextToken;
    [$id, $secret] = explode('|', $real, 2);

    $garbage = match ($kind) {
        'not a token at all' => 'garbage',
        'the real id with a wrong secret' => $id.'|srt_'.str_repeat('x', 40),
        'the real secret with another id' => ((int) $id + 1000).'|'.$secret,
        'a token-shaped string that was never issued' => 'srt_'.str_repeat('a', 40),
    };

    $response = withBearer($garbage)->getJson('/api/v1/me');

    expect($response)->toBeApiError(401, 'unauthenticated', $unauthenticated)
        ->and($challenge($response))->toBe('Bearer');

    // Positive control: the real token works.
    withBearer($real)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $avery->id);
})->with([
    'not a token at all',
    'the real id with a wrong secret',
    'the real secret with another id',
    'a token-shaped string that was never issued',
])->group('f1');

// T-074 | Must | M3 | R1.9
// A token works until it is revoked, then never again. (T-078 revokes through
// DELETE /api/v1/tokens/current; here the token's record is deleted, as revoking
// every token of an account would.)
test('T-074 a revoked token gets 401 unauthenticated', function () use ($unauthenticated, $challenge) {
    $avery = User::factory()->agent()->create(['password' => 'demo-password']);
    $token = $this->postJson('/api/v1/tokens', ['email' => $avery->email, 'password' => 'demo-password'])
        ->assertCreated()
        ->json('data.token');

    withBearer($token)->getJson('/api/v1/me')->assertOk();

    $avery->tokens()->delete();

    $response = withBearer($token)->getJson('/api/v1/me');

    expect($response)->toBeApiError(401, 'unauthenticated', $unauthenticated)
        ->and($challenge($response))->toBe('Bearer');
})->group('f1');

// T-074 | Must | M3 | R1.9
// Tokens expire 480 minutes after issue: still valid at 479 minutes, refused at 481.
test('T-074 an expired token gets 401 unauthenticated', function () use ($unauthenticated, $challenge) {
    $this->travelTo('2026-12-01 14:00:00');
    $avery = User::factory()->agent()->create(['password' => 'demo-password']);
    $token = $this->postJson('/api/v1/tokens', ['email' => $avery->email, 'password' => 'demo-password'])
        ->assertCreated()
        ->json('data.token');

    withBearer($token)->getJson('/api/v1/me')->assertOk();

    $this->travel(479)->minutes();
    withBearer($token)->getJson('/api/v1/me')->assertOk();

    $this->travel(2)->minutes(); // 481 minutes after issue

    $response = withBearer($token)->getJson('/api/v1/me');

    expect($response)->toBeApiError(401, 'unauthenticated', $unauthenticated)
        ->and($challenge($response))->toBe('Bearer')
        ->and(DB::table('personal_access_tokens')->count())->toBe(1); // expired, not deleted: pruning is the scheduler's job
})->group('f1');
