<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

/**
 * Every key of a decoded JSON body, at any depth.
 *
 * @param  array<mixed>  $json
 * @return list<string>
 */
function representationKeys(array $json): array
{
    $keys = [];

    foreach ($json as $key => $value) {
        if (is_string($key)) {
            $keys[] = $key;
        }

        if (is_array($value)) {
            array_push($keys, ...representationKeys($value));
        }
    }

    return $keys;
}

/**
 * Every value of a decoded JSON body under a key that ends in _at, at any depth.
 *
 * @param  array<mixed>  $json
 * @return array<string, mixed>
 */
function representationDates(array $json, string $path = ''): array
{
    $dates = [];

    foreach ($json as $key => $value) {
        $here = ltrim("{$path}.{$key}", '.');

        if (is_string($key) && str_ends_with($key, '_at')) {
            $dates[$here] = $value;
        }

        if (is_array($value)) {
            $dates = [...$dates, ...representationDates($value, $here)];
        }
    }

    return $dates;
}

// T-119 | Must | M3 | R7.3
test('T-119 no API response exposes a password, a remember token or a hash', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();

    foreach ([$riley, $avery, $alex] as $user) {
        $user->forceFill(['remember_token' => "remember-token-of-user-{$user->id}"])->save();
    }

    // A request with a requester, an assigned agent and a Take Over in its history.
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $alex);
    assignToMe($serviceRequest, $avery, $alex->id, 'Taking over while Alex is away this week.');
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);

    // Real tokens, so the token responses and the stored digests are covered too.
    $rileyToken = (string) $this->postJson('/api/v1/tokens', ['email' => $riley->email, 'password' => 'password'])->assertCreated()->json('data.token');
    $averyToken = (string) $this->postJson('/api/v1/tokens', ['email' => $avery->email, 'password' => 'password'])->assertCreated()->json('data.token');

    /** @var list<TestResponse> $responses */
    $responses = [
        $this->postJson('/api/v1/tokens', ['email' => $alex->email, 'password' => 'password'])->assertCreated(),
        withBearer($rileyToken)->getJson('/api/v1/me')->assertOk(),
        withBearer($rileyToken)->getJson('/api/v1/requests')->assertOk(),
        withBearer($rileyToken)->getJson("/api/v1/requests/{$serviceRequest->id}")->assertOk(),
        withBearer($rileyToken)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->assertOk(),
        withBearer($rileyToken)->postJson('/api/v1/requests', [
            'title' => 'Request a docking station for my laptop',
            'description' => 'I need a docking station so I can use two monitors at my desk.',
            'category' => 'hardware',
            'priority' => 'low',
        ])->assertCreated(),
        withBearer($averyToken)->getJson('/api/v1/me')->assertOk(),
        withBearer($averyToken)->getJson('/api/v1/requests')->assertOk(),
        withBearer($averyToken)->getJson("/api/v1/requests/{$serviceRequest->id}")->assertOk(),
        withBearer($averyToken)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->assertOk(),
        withBearer($averyToken)->putJson("/api/v1/requests/{$serviceRequest->id}/assignee")->assertOk(),
        withBearer($averyToken)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'on_hold', 'note' => 'Waiting for a part.'])->assertOk(),
    ];

    // Everything secret that the database holds about these people and tokens.
    $secrets = [
        ...DB::table('users')->pluck('password')->all(),
        ...DB::table('users')->pluck('remember_token')->all(),
        ...DB::table('personal_access_tokens')->pluck('token')->all(),
    ];

    expect($secrets)->toHaveCount(9)->each->toBeString();

    foreach ($responses as $response) {
        $body = (string) $response->getContent();

        expect(representationKeys($response->json()))->each->not->toMatch('/password|remember|hash|digest|secret/i')
            ->and($body)->not->toContain('$argon2id$');

        foreach ($secrets as $secret) {
            expect($body)->not->toContain($secret);
        }
    }
})->group('f7');

// T-119 | Must | M3 | R7.3
test('T-119 user summaries carry email only for agent callers, and history people never do', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $alex = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    assignToMe($serviceRequest, $alex);
    assignToMe($serviceRequest, $avery, $alex->id, 'Taking over while Alex is away this week.');
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);

    $summary = fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role->value];
    $withEmail = fn (User $user): array => [...$summary($user), 'email' => $user->email];

    // As the requester: names and roles only; no email anywhere, the agents' least of all (A-16).
    $asRiley = [
        apiAs($riley)->getJson("/api/v1/requests/{$serviceRequest->id}")->assertOk(),
        apiAs($riley)->getJson('/api/v1/requests')->assertOk(),
        apiAs($riley)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->assertOk(),
    ];

    expect($asRiley[0]->json('data.requester'))->toBe($summary($riley))
        ->and($asRiley[0]->json('data.assigned_agent'))->toBe($summary($avery))
        ->and($asRiley[1]->json('data.0.requester'))->toBe($summary($riley))
        ->and($asRiley[1]->json('data.0.assigned_agent'))->toBe($summary($avery));

    foreach ($asRiley as $response) {
        expect(representationKeys($response->json()))->not->toContain('email')
            ->and((string) $response->getContent())->not->toContain($avery->email)
            ->not->toContain($alex->email)
            ->not->toContain($riley->email);
    }

    // As an agent: the requester's and the assigned agent's email addresses.
    $asAvery = [
        apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}")->assertOk(),
        apiAs($avery)->getJson('/api/v1/requests')->assertOk(),
        apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->assertOk(),
    ];

    expect($asAvery[0]->json('data.requester'))->toBe($withEmail($riley))
        ->and($asAvery[0]->json('data.assigned_agent'))->toBe($withEmail($avery))
        ->and($asAvery[1]->json('data.0.requester'))->toBe($withEmail($riley))
        ->and($asAvery[1]->json('data.0.assigned_agent'))->toBe($withEmail($avery));

    // History people never carry email, whoever asks.
    $people = [];

    foreach ([$asRiley[0]->json('data.history'), $asRiley[2]->json('data'), $asAvery[0]->json('data.history'), $asAvery[2]->json('data')] as $history) {
        expect($history)->toHaveCount(4);

        foreach ($history as $entry) {
            $people = [...$people, $entry['actor'], ...array_filter([$entry['from_agent'], $entry['to_agent']])];
        }
    }

    expect($people)->toContain($summary($alex), $summary($avery), $summary($riley))
        ->each(fn ($person) => $person->toHaveKeys(['id', 'name', 'role'])->not->toHaveKey('email'));
})->group('f7');

// T-120 | Should | M3 | R7.3
test('T-120 timestamps are UTC ISO 8601 with seconds and Z', function () {
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();

    // 14:00 UTC is 09:00 in Toronto: a display time would show up as a different hour.
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    assignToMe($serviceRequest, $avery);
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.');
    $this->travel(5)->minutes();
    transition($serviceRequest, $riley, ServiceRequestState::Closed);
    $this->travel(5)->minutes();
    $fresh = submitRequest($riley, 'The printer on the third floor jams');

    $show = apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}")->assertOk();
    $new = apiAs($avery)->getJson("/api/v1/requests/{$fresh->id}")->assertOk();

    expect($show->json('data'))->toMatchArray([
        'created_at' => '2026-12-01T14:00:00Z',
        'assigned_at' => '2026-12-01T14:05:00Z',
        'resolved_at' => '2026-12-01T14:15:00Z',
        'closed_at' => '2026-12-01T14:20:00Z',
        'updated_at' => '2026-12-01T14:20:00Z',
    ])
        ->and(array_column($show->json('data.history'), 'created_at'))->toBe([
            '2026-12-01T14:00:00Z',
            '2026-12-01T14:05:00Z',
            '2026-12-01T14:10:00Z',
            '2026-12-01T14:15:00Z',
            '2026-12-01T14:20:00Z',
        ]);

    // Dates not reached yet are null, and their keys are still there.
    expect($new->json('data'))->toHaveKeys(['created_at', 'updated_at', 'assigned_at', 'resolved_at', 'closed_at'])
        ->toMatchArray([
            'created_at' => '2026-12-01T14:25:00Z',
            'updated_at' => '2026-12-01T14:25:00Z',
            'assigned_at' => null,
            'resolved_at' => null,
            'closed_at' => null,
        ]);

    // A token issued at 14:25 expires eight hours later.
    $token = $this->postJson('/api/v1/tokens', ['email' => $avery->email, 'password' => 'password'])->assertCreated();

    expect($token->json('data.expires_at'))->toBe('2026-12-01T22:25:00Z');

    // Every date in every kind of response has the one format.
    $responses = [
        $show,
        $new,
        $token,
        apiAs($avery)->getJson('/api/v1/requests')->assertOk(),
        apiAs($avery)->getJson("/api/v1/requests/{$serviceRequest->id}/history")->assertOk(),
    ];

    $dates = [];

    foreach ($responses as $response) {
        $dates = [...$dates, ...array_values(representationDates($response->json()))];
    }

    expect(array_filter($dates))->toHaveCount(26)
        ->each->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/');
})->group('f7');
