<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

// T-112 | Must | M3 | R7.6, R7.7
// Sent like a browser would (Laravel's test client sends Accept: text/html by
// default): an unknown URL under /api is still answered in JSON.
test('T-112 an unknown API route is a JSON 404 not_found', function (string $method, string $uri) {
    $avery = User::factory()->agent()->create();

    $response = apiAs($avery)->call($method, $uri);

    expect($response)->toBeApiError(404, 'not_found', 'No API endpoint exists at this URL.')
        ->and(array_keys($response->json()))->toBe(['message', 'code', 'correlation_id']);
})->with([
    'an unknown v1 path' => ['GET', '/api/v1/nothing-here'],
    'a POST to an unknown v1 path' => ['POST', '/api/v1/request'],
    'another API version' => ['GET', '/api/v2/requests'],
    "the skeleton's removed user stub" => ['GET', '/api/user'],
    'the API root' => ['GET', '/api'],
])->group('f7');

// T-112 | Must | M3 | R7.6, R7.7
test('T-112 a known API URL with the wrong method is a JSON 405 with Allow', function (string $method, string $path, array $allowed, bool $hint) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);
    $uri = '/api/v1/'.str_replace('{id}', (string) $serviceRequest->id, $path);

    $response = apiAs($avery)->json($method, $uri);

    $message = "The {$method} method is not allowed here. Allowed methods: ".implode(' | ', $allowed).'.';

    if ($hint) {
        $message .= " To change a request's state, send POST /api/v1/requests/{$serviceRequest->id}/transitions.";
    }

    expect($response)->toBeApiError(405, 'method_not_allowed', $message)
        ->and($response->headers->get('Allow'))->toBe(implode(', ', $allowed))
        ->and($response->json('allowed_methods'))->toBe($allowed)
        ->and(snapshot($serviceRequest))->toBe($before);
})->with([
    'PUT on a request' => ['PUT', 'requests/{id}', ['GET', 'HEAD'], true],
    'PATCH on a request' => ['PATCH', 'requests/{id}', ['GET', 'HEAD'], true],
    'DELETE on a request' => ['DELETE', 'requests/{id}', ['GET', 'HEAD'], false],
    'POST on the history' => ['POST', 'requests/{id}/history', ['GET', 'HEAD'], false],
    'GET on transitions' => ['GET', 'requests/{id}/transitions', ['POST'], false],
    'GET on the assignee' => ['GET', 'requests/{id}/assignee', ['PUT'], false],
    'POST on the assignee' => ['POST', 'requests/{id}/assignee', ['PUT'], false],
    'DELETE on the assignee' => ['DELETE', 'requests/{id}/assignee', ['PUT'], false],
    'PUT on the list' => ['PUT', 'requests', ['GET', 'HEAD', 'POST'], false],
    'DELETE on the list' => ['DELETE', 'requests', ['GET', 'HEAD', 'POST'], false],
    'GET on tokens' => ['GET', 'tokens', ['POST'], false],
    'GET on the current token' => ['GET', 'tokens/current', ['DELETE'], false],
    'POST on me' => ['POST', 'me', ['GET', 'HEAD'], false],
    'OPTIONS on a request' => ['OPTIONS', 'requests/{id}', ['GET', 'HEAD'], false],
])->group('f7');

// T-112 | Must | M3 | R7.6, R7.7
// The router answers OPTIONS by itself, outside the api group, with an empty
// text/html 200. Sent the way curl -X OPTIONS sends it (Accept */*, no token), it
// still gets the JSON 405 that any other unsupported method gets.
test('T-112 a plain OPTIONS on a known API URL is a JSON 405 with Allow', function (string $path, array $allowed) {
    $riley = User::factory()->requester()->create();
    $serviceRequest = submitRequest($riley);
    $uri = '/api/v1/'.str_replace('{id}', (string) $serviceRequest->id, $path);

    $response = $this->call('OPTIONS', $uri, server: ['HTTP_ACCEPT' => '*/*']);

    expect($response)->toBeApiError(405, 'method_not_allowed', 'The OPTIONS method is not allowed here. Allowed methods: '.implode(' | ', $allowed).'.')
        ->and($response->headers->get('Allow'))->toBe(implode(', ', $allowed))
        ->and($response->json('allowed_methods'))->toBe($allowed);

    // A CORS preflight is not a plain OPTIONS: HandleCors still answers it, with no
    // Access-Control-Allow-Origin, since the API allows no other origin.
    $preflight = $this->call('OPTIONS', $uri, server: [
        'HTTP_ORIGIN' => 'https://elsewhere.example.com',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ]);

    expect($preflight->getStatusCode())->toBe(204)
        ->and($preflight->headers->has('Access-Control-Allow-Origin'))->toBeFalse();
})->with([
    'a request' => ['requests/{id}', ['GET', 'HEAD']],
    'its history' => ['requests/{id}/history', ['GET', 'HEAD']],
    'its assignee' => ['requests/{id}/assignee', ['PUT']],
    'its transitions' => ['requests/{id}/transitions', ['POST']],
    'the list' => ['requests', ['GET', 'HEAD', 'POST']],
    'tokens' => ['tokens', ['POST']],
    'the current token' => ['tokens/current', ['DELETE']],
    'me' => ['me', ['GET', 'HEAD']],
])->group('f7');

// T-112 | Must | M3 | R7.6, R7.7
test('T-112 the allowed methods on a request URL succeed', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);

    // Positive control for the 405s above: GET and HEAD, which Allow names, work.
    apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}")->assertOk();
    apiAs($avery)->call('HEAD', "/api/v1/requests/{$serviceRequest->id}")->assertOk();
})->group('f7');

// T-113 | Should | M3 | R7.3
// The parameter is digits only, so these match no route at all.
test('T-113 a non-numeric request id is a 404, never a 500', function (string $id) {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    submitRequest($riley);

    $responses = [
        apiAs($avery)->getJson("/api/v1/requests/{$id}"),
        apiAs($avery)->getJson("/api/v1/requests/{$id}/history"),
        apiAs($avery)->putJson("/api/v1/requests/{$id}/assignee"),
        apiAs($avery)->postJson("/api/v1/requests/{$id}/transitions", ['to_state' => 'in_progress']),
    ];

    foreach ($responses as $response) {
        expect($response)->toBeApiError(404, 'not_found', 'No API endpoint exists at this URL.');
    }

    expect(DB::table('history_entries')->count())->toBe(1);
})->with([
    'letters' => 'abc',
    'the display number' => 'SR-0001',
    'a negative number' => '-1',
    'a decimal' => '1.5',
    'an exponent' => '1e3',
    'hexadecimal' => '0x1',
])->group('f7');

// T-113 | Should | M3 | R7.3
// Digits that name no request, including ones too large for a 64-bit integer:
// the same 404 as any missing id.
test('T-113 an out-of-range request id is a 404, never a 500', function (string $id) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $responses = [
        apiAs($avery)->getJson("/api/v1/requests/{$id}"),
        apiAs($avery)->getJson("/api/v1/requests/{$id}/history"),
        apiAs($avery)->putJson("/api/v1/requests/{$id}/assignee"),
        apiAs($avery)->postJson("/api/v1/requests/{$id}/transitions", ['to_state' => 'in_progress']),
    ];

    foreach ($responses as $response) {
        expect($response)->toBeApiError(404, 'request_not_found', 'Request not found.');
    }

    expect(snapshot($serviceRequest))->toBe($before);
})->with([
    'zero' => '0',
    'one past the largest 64-bit integer' => '9223372036854775808',
    'a 30-digit id' => '999999999999999999999999999999',
])->group('f7');

// T-113 | Should | M3 | R7.3
test('T-113 the real id of the same request is found', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);

    // Positive control for the 404s above.
    apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $serviceRequest->id);

    apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}/history")
        ->assertOk()
        ->assertJsonCount(1, 'data');
})->group('f7');
