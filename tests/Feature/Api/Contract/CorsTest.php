<?php

declare(strict_types=1);

use App\Models\User;

// JSON, nosniff and closed CORS on the API (R7.1; 05 Security and Privacy
// Design, SD-19). API clients are scripts and tools, and no browser
// application on another origin calls the API (A-19), so config/cors.php
// allows no origin. Laravel's HandleCors still runs on api/*: it answers
// preflights itself and would add Access-Control-Allow-Origin for an allowed
// origin, as the positive control shows. These tests send Accept: */*, so the
// JSON never comes from the client asking for it (06 Test Strategy, Gotchas).

const CORS_FOREIGN_ORIGIN = 'https://elsewhere.example.com';

// T-121 | Could | M5 | R7.1, SD-19
test('T-121 every API response is application/json with nosniff, and a foreign origin gets no CORS allow-origin', function (string $method, string $path, bool $withToken, array $body, int $status) {
    $riley = User::factory()->requester()->create(['email' => 'riley.requester@example.com']);
    submitRequest($riley);

    $client = $withToken
        ? withBearer($riley->createToken('test', ['*'], now()->addMinutes(480))->plainTextToken)
        : $this;

    $response = $client->json($method, $path, $body, ['Accept' => '*/*', 'Origin' => CORS_FOREIGN_ORIGIN]);

    $response->assertStatus($status);

    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->has('Access-Control-Allow-Origin'))->toBeFalse()
        ->and($response->headers->has('Access-Control-Allow-Credentials'))->toBeFalse();
})->with([
    'POST /tokens with valid credentials' => ['POST', '/api/v1/tokens', false, ['email' => 'riley.requester@example.com', 'password' => 'password'], 201],
    'GET /requests with a token' => ['GET', '/api/v1/requests', true, [], 200],
    'GET /requests without a token' => ['GET', '/api/v1/requests', false, [], 401],
    'POST /requests with invalid fields' => ['POST', '/api/v1/requests', true, ['category' => 'hardware'], 422],
    'GET an unknown endpoint' => ['GET', '/api/v1/no-such-endpoint', true, [], 404],
])->group('f7');

// T-121 | Could | M5 | R7.1, SD-19
// A browser asks first (a preflight) before a cross-origin call with a bearer token.
// HandleCors answers it with an empty 204 and no allow-origin, so the browser never
// sends the call.
test('T-121 a CORS preflight from a foreign origin gets no allow-origin', function () {
    expect(config('cors.allowed_origins'))->toBe([])
        ->and(config('cors.allowed_origins_patterns'))->toBe([])
        ->and(config('cors.supports_credentials'))->toBeFalse();

    $response = $this->call('OPTIONS', '/api/v1/requests', server: [
        'HTTP_ORIGIN' => CORS_FOREIGN_ORIGIN,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
    ]);

    $response->assertNoContent();

    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->has('Access-Control-Allow-Origin'))->toBeFalse()
        ->and($response->headers->has('Access-Control-Allow-Methods'))->toBeFalse()
        ->and($response->headers->has('Access-Control-Allow-Headers'))->toBeFalse()
        ->and($response->headers->has('Access-Control-Allow-Credentials'))->toBeFalse();
})->group('f7');

// T-121 | Could | M5 | R7.1, SD-19
// Positive control: the same preflight and call do get the allow-origin header once
// that origin is allowed, so the absence above comes from the closed configuration.
test('T-121 the same preflight and call get the allow-origin header once the origin is allowed', function () {
    config(['cors.allowed_origins' => [CORS_FOREIGN_ORIGIN]]);

    $riley = User::factory()->requester()->create();
    $token = $riley->createToken('test', ['*'], now()->addMinutes(480))->plainTextToken;

    $preflight = $this->call('OPTIONS', '/api/v1/requests', server: [
        'HTTP_ORIGIN' => CORS_FOREIGN_ORIGIN,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
    ]);
    $call = withBearer($token)->get('/api/v1/requests', ['Accept' => '*/*', 'Origin' => CORS_FOREIGN_ORIGIN]);

    $preflight->assertNoContent();
    $call->assertOk();

    expect($preflight->headers->get('Access-Control-Allow-Origin'))->toBe(CORS_FOREIGN_ORIGIN)
        ->and($call->headers->get('Access-Control-Allow-Origin'))->toBe(CORS_FOREIGN_ORIGIN);
})->group('f7');
