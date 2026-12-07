<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
| POST /api/v1/tokens (04 API Design, Issuing a Token and Throttling). The two
| accounts copy the demo accounts' names, emails and published password, so the
| calls read like the README's Curl Walkthrough.
*/

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');

    $this->riley = User::factory()->requester()->create([
        'name' => 'Riley Requester',
        'email' => 'riley.requester@example.com',
        'password' => 'demo-password',
    ]);

    $this->avery = User::factory()->agent()->create([
        'name' => 'Avery Agent',
        'email' => 'avery.agent@example.com',
        'password' => 'demo-password',
    ]);
});

// T-070 | Must | M3 | R1.9, R7.12, RC.9
// Each role gets a working bearer token: srt_-prefixed, expiring 480 minutes after
// issue, never cached, with the user and their role beside it.
test('T-070 token issuance with demo credentials returns 201 with a bearer token, its expiry and the user with their role', function (string $who, string $role, string $roleLabel) {
    /** @var User $user */
    $user = $this->{$who};

    $response = $this->postJson('/api/v1/tokens', [
        'email' => $user->email,
        'password' => 'demo-password',
    ]);

    $response->assertCreated();

    $token = DB::table('personal_access_tokens')->sole();

    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and($response->headers->getCacheControlDirective('no-store'))->toBeTrue()
        ->and(array_keys($response->json('data')))->toBe(['token', 'token_type', 'expires_at', 'user'])
        ->and($response->json('data.token'))->toBeString()->toStartWith($token->id.'|srt_')
        ->and($response->json('data.token_type'))->toBe('Bearer')
        ->and($response->json('data.expires_at'))->toBe('2026-12-01T22:00:00Z')
        ->and($response->json('data.user'))->toBe([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role,
            'role_label' => $roleLabel,
        ]);

    // The token is the user's, with the default device name and the same expiry.
    expect($token->tokenable_id)->toBe($user->id)
        ->and($token->name)->toBe('api-client')
        ->and($token->expires_at)->toBe('2026-12-01 22:00:00');

    // And it works as a bearer token.
    withBearer($response->json('data.token'))->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role', $role);
})->with([
    'a requester' => ['riley', 'requester', 'Requester'],
    'an agent' => ['avery', 'agent', 'Agent'],
])->group('f1', 'f7');

// T-071 | Must | M3 | R1.2
// An unknown email and a wrong password give the same body, so the endpoint never
// reveals which accounts exist. Neither issues a token; the right password does.
test('T-071 a wrong password and an unknown email get identical 401 invalid_credentials bodies', function () {
    $wrongPassword = $this->postJson('/api/v1/tokens', [
        'email' => 'avery.agent@example.com',
        'password' => 'not-the-password',
    ]);

    $unknownEmail = $this->postJson('/api/v1/tokens', [
        'email' => 'nobody.here@example.com',
        'password' => 'not-the-password',
    ]);

    foreach ([$wrongPassword, $unknownEmail] as $response) {
        expect($response)->toBeApiError(401, 'invalid_credentials', 'Your email address or password is incorrect.');
    }

    expect(withoutCorrelationId($wrongPassword->json()))->toBe(withoutCorrelationId($unknownEmail->json()))
        ->and($wrongPassword->json())->toBe([
            'message' => 'Your email address or password is incorrect.',
            'code' => 'invalid_credentials',
            'correlation_id' => $wrongPassword->headers->get('X-Correlation-ID'),
        ])
        ->and($wrongPassword->headers->get('WWW-Authenticate'))->toBe($unknownEmail->headers->get('WWW-Authenticate'))
        ->and($wrongPassword->json('correlation_id'))->not->toBe($unknownEmail->json('correlation_id'))
        ->and(DB::table('personal_access_tokens')->count())->toBe(0);

    // Positive control: the same account with the right password gets its token.
    $this->postJson('/api/v1/tokens', [
        'email' => 'avery.agent@example.com',
        'password' => 'demo-password',
    ])->assertCreated();

    expect(DB::table('personal_access_tokens')->count())->toBe(1);
})->group('f1');

// T-072 | Should | M3 | R1.2
// The sign-in limiter allows five attempts a minute for one email from one address.
// The sixth is refused even with the right password, and before validation; another
// account from the same address is unaffected, and once Retry-After has passed the
// account works again.
test('T-072 the sixth token request in a minute gets 429 rate_limited with Retry-After', function () {
    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/tokens', [
            'email' => 'avery.agent@example.com',
            'password' => 'wrong-password-'.$attempt,
        ])->assertUnauthorized();
    }

    $sixth = $this->postJson('/api/v1/tokens', [
        'email' => 'avery.agent@example.com',
        'password' => 'demo-password',
    ]);

    expect($sixth)->toBeApiError(429, 'rate_limited', 'Too many sign-in attempts. Try again in 60 seconds.')
        ->and($sixth->json('retry_after'))->toBe(60)
        ->and($sixth->headers->get('Retry-After'))->toBe('60')
        ->and($sixth->headers->get('X-RateLimit-Limit'))->toBe('5')
        ->and($sixth->headers->get('X-RateLimit-Remaining'))->toBe('0')
        ->and(DB::table('personal_access_tokens')->count())->toBe(0);

    // Throttling comes before validation: a body with no password is still a 429, not a 422.
    expect($this->postJson('/api/v1/tokens', ['email' => 'avery.agent@example.com']))
        ->toBeApiError(429, 'rate_limited');

    // Positive controls: another account from the same address, now; this one, after Retry-After.
    $this->postJson('/api/v1/tokens', [
        'email' => 'riley.requester@example.com',
        'password' => 'demo-password',
    ])->assertCreated();

    $this->travel(60)->seconds();

    $this->postJson('/api/v1/tokens', [
        'email' => 'avery.agent@example.com',
        'password' => 'demo-password',
    ])->assertCreated();
})->group('f1');
