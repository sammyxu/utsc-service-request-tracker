<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

// T-122 | Could | M3 | R7.11
// The api limiter: 60 calls a minute per user on every v1 route except token
// issuance (04 API Design, Throttling).
test('T-122 the general API limiter answers the 61st call in a minute with the 429 envelope and Retry-After', function () {
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    foreach (range(1, 60) as $call) {
        $response = apiAs($avery)->getJson('/api/v1/me')->assertOk();

        expect($response->headers->get('X-RateLimit-Limit'))->toBe('60')
            ->and($response->headers->get('X-RateLimit-Remaining'))->toBe((string) (60 - $call));
    }

    $this->travel(30)->seconds();

    $throttled = apiAs($avery)->getJson('/api/v1/me');

    expect($throttled)->toBeApiError(429, 'rate_limited', 'Too many requests. Try again in 30 seconds.')
        ->and(array_keys($throttled->json()))->toBe(['message', 'code', 'retry_after', 'correlation_id'])
        ->and($throttled->json('retry_after'))->toBe(30)
        ->and($throttled->headers->get('Retry-After'))->toBe('30')
        ->and($throttled->headers->get('X-RateLimit-Limit'))->toBe('60')
        ->and($throttled->headers->get('X-RateLimit-Remaining'))->toBe('0');

    // The limit is per user: another agent is not held back.
    apiAs($alex)->getJson('/api/v1/me')->assertOk();

    // Once the minute is over, the first agent's calls are accepted again.
    $this->travel(31)->seconds();

    apiAs($avery)->getJson('/api/v1/me')->assertOk();
})->group('f7');

// T-122 | Could | M3 | R7.11
test('T-122 with one second left, the 429 message says 1 second', function () {
    $avery = User::factory()->agent()->create();

    foreach (range(1, 60) as $ignored) {
        apiAs($avery)->getJson('/api/v1/requests')->assertOk();
    }

    $this->travel(59)->seconds();

    $throttled = apiAs($avery)->getJson('/api/v1/requests');

    expect($throttled)->toBeApiError(429, 'rate_limited', 'Too many requests. Try again in 1 second.')
        ->and($throttled->json('retry_after'))->toBe(1)
        ->and($throttled->headers->get('Retry-After'))->toBe('1');
})->group('f7');
