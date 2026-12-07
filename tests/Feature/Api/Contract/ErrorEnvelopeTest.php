<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Foundation\ArrayMaintenanceMode;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

/*
| One error envelope (04 API Design, Error Envelope): message, code and
| correlation_id always; errors only for 422 and 400 invalid_query_parameter;
| each code's own extensions; nothing else.
*/

// T-114 | Must | M3 | R7.11, R7.7
test('T-114 400, 401, 403, 404, 405, 409, 413, 422, 429 and 503 share one envelope of message, code and correlation_id', function (TestResponse $response, int $status, string $code, string $message, array $members) {
    expect($response)->toBeApiError($status, $code, $message);

    $json = $response->json();

    expect(array_keys($json))->toEqualCanonicalizing(['message', 'code', ...$members, 'correlation_id'])
        ->and($json['message'])->toBeString()->not->toBe('')
        ->and(Str::isUlid($json['correlation_id']))->toBeTrue();
})->with([
    '400 malformed_json' => function () {
        $riley = User::factory()->requester()->create();

        return [
            apiAs($riley)->call('POST', '/api/v1/requests', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], content: '{"title": '),
            400, 'malformed_json', 'The request body is not valid JSON.', [],
        ];
    },
    '400 invalid_query_parameter' => function () {
        $avery = User::factory()->agent()->create();
        $response = apiAs($avery)->getJson('/api/v1/requests?state=done');

        expect($response->json('errors'))->toBe(['state' => ['Choose a valid state: new | in_progress | on_hold | resolved | closed.']]);

        return [$response, 400, 'invalid_query_parameter', '1 query parameter is invalid: state.', ['errors']];
    },
    '401 unauthenticated' => fn () => [
        $this->getJson('/api/v1/requests'),
        401, 'unauthenticated', 'Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.', [],
    ],
    '401 invalid_credentials' => function () {
        $riley = User::factory()->requester()->create();

        return [
            $this->postJson('/api/v1/tokens', ['email' => $riley->email, 'password' => 'not-the-password']),
            401, 'invalid_credentials', 'Your email address or password is incorrect.', [],
        ];
    },
    '403 forbidden' => function () {
        $avery = User::factory()->agent()->create();

        $response = apiAs($avery)->postJson('/api/v1/requests', [
            'title' => 'Request a docking station for my laptop',
            'description' => 'I need a docking station so I can use two monitors at my desk.',
            'category' => 'hardware',
            'priority' => 'low',
        ]);

        expect(DB::table('service_requests')->count())->toBe(0);

        return [$response, 403, 'forbidden', 'Only requesters can submit requests.', []];
    },
    '403 not_assignee' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $alex = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        transition($serviceRequest, $alex, ServiceRequestState::InProgress);

        // A rejection writes nothing.
        $before = snapshot($serviceRequest);
        $this->travel(5)->minutes();

        $response = apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'on_hold', 'note' => 'Waiting for a part.']);

        expect(snapshot($serviceRequest))->toBe($before)
            ->and($response->json('assigned_agent'))->toBe(['id' => $alex->id, 'name' => $alex->name, 'role' => 'agent']);

        return [
            $response, 403, 'not_assignee',
            "Only the assigned agent can change the state of {$serviceRequest->number}. It is assigned to {$alex->name}. Take it over if you need to work on it.",
            ['assigned_agent'],
        ];
    },
    '404 request_not_found' => function () {
        $avery = User::factory()->agent()->create();

        return [apiAs($avery)->getJson('/api/v1/requests/999'), 404, 'request_not_found', 'Request not found.', []];
    },
    '404 not_found' => function () {
        $avery = User::factory()->agent()->create();

        return [apiAs($avery)->getJson('/api/v1/nothing-here'), 404, 'not_found', 'No API endpoint exists at this URL.', []];
    },
    '405 method_not_allowed' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);

        // A rejection writes nothing.
        $before = snapshot($serviceRequest);
        $this->travel(5)->minutes();

        $response = apiAs($avery)->deleteJson("/api/v1/requests/{$serviceRequest->id}");

        expect(snapshot($serviceRequest))->toBe($before)
            ->and($response->json('allowed_methods'))->toBe(['GET', 'HEAD']);

        return [$response, 405, 'method_not_allowed', 'The DELETE method is not allowed here. Allowed methods: GET | HEAD.', ['allowed_methods']];
    },
    '409 invalid_transition' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        assignToMe($serviceRequest, $avery);

        // A rejection writes nothing.
        $before = snapshot($serviceRequest);
        $this->travel(5)->minutes();

        $response = apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'closed']);

        expect(snapshot($serviceRequest))->toBe($before)
            ->and($response->json())->toMatchArray([
                'current_state' => 'new',
                'requested_state' => 'closed',
                'allowed_next_states' => ['in_progress'],
            ]);

        return [
            $response, 409, 'invalid_transition',
            "{$serviceRequest->number} cannot move from New to Closed. Allowed next states: In Progress.",
            ['current_state', 'requested_state', 'allowed_next_states'],
        ];
    },
    '409 stale_state' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        transition($serviceRequest, $avery, ServiceRequestState::InProgress);
        transition($serviceRequest, $avery, ServiceRequestState::OnHold, 'Waiting for a part.');

        // A rejection writes nothing.
        $before = snapshot($serviceRequest);
        $this->travel(5)->minutes();

        $response = apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", [
            'to_state' => 'resolved', 'note' => 'Replaced the network card.', 'expected_state' => 'in_progress',
        ]);

        expect(snapshot($serviceRequest))->toBe($before)
            ->and($response->json())->toMatchArray(['expected_state' => 'in_progress', 'current_state' => 'on_hold']);

        return [
            $response, 409, 'stale_state',
            "{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now On Hold. Check the latest details, then try again.",
            ['expected_state', 'current_state'],
        ];
    },
    '409 already_assigned' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $alex = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        assignToMe($serviceRequest, $alex);

        // A rejection writes nothing.
        $before = snapshot($serviceRequest);
        $this->travel(5)->minutes();

        $response = apiAs($avery)->putJson("/api/v1/requests/{$serviceRequest->id}/assignee");

        expect(snapshot($serviceRequest))->toBe($before)
            ->and($response->json('assigned_agent'))->toBe(['id' => $alex->id, 'name' => $alex->name, 'role' => 'agent']);

        return [
            $response, 409, 'already_assigned',
            "{$serviceRequest->number} is already assigned to {$alex->name}. Take it over if you need to work on it.",
            ['assigned_agent'],
        ];
    },
    '409 request_in_final_state' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        transition($serviceRequest, $avery, ServiceRequestState::InProgress);
        transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.');
        transition($serviceRequest, $riley, ServiceRequestState::Closed);

        // A rejection writes nothing.
        $before = snapshot($serviceRequest);
        $this->travel(5)->minutes();

        $response = apiAs($avery)->putJson("/api/v1/requests/{$serviceRequest->id}/assignee");

        expect(snapshot($serviceRequest))->toBe($before)
            ->and($response->json('current_state'))->toBe('closed');

        return [
            $response, 409, 'request_in_final_state',
            "{$serviceRequest->number} is Closed, a final state, so its assignment cannot change.",
            ['current_state'],
        ];
    },
    '413 payload_too_large' => function () {
        $riley = User::factory()->requester()->create();
        $body = json_encode([
            'title' => 'Request a docking station for my laptop',
            'description' => 'I need a docking station so I can use two monitors at my desk.',
            'category' => 'hardware',
            'priority' => 'low',
        ], JSON_THROW_ON_ERROR);
        $limit = ini_parse_quantity((string) ini_get('post_max_size'));

        expect($limit)->toBeGreaterThan(0);

        // A Content-Length one byte over PHP's post_max_size: Laravel's ValidatePostSize
        // refuses it before the body is read, so nothing is written.
        $response = apiAs($riley)->call('POST', '/api/v1/requests', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_LENGTH' => (string) ($limit + 1),
        ], content: $body);

        expect($response->json())->toBe([
            'message' => 'The request body is too large.',
            'code' => 'payload_too_large',
            'correlation_id' => $response->headers->get('X-Correlation-ID'),
        ])
            ->and(DB::table('service_requests')->count())->toBe(0);

        // Positive control: the same body, sent with its own length, is accepted.
        apiAs($riley)->call('POST', '/api/v1/requests', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_LENGTH' => (string) strlen($body),
        ], content: $body)->assertCreated();

        return [$response, 413, 'payload_too_large', 'The request body is too large.', []];
    },
    '422 validation_failed' => function () {
        $riley = User::factory()->requester()->create();

        // 04 API Design's own example.
        $response = apiAs($riley)->postJson('/api/v1/requests', [
            'description' => 'I need a docking station so I can use two monitors at my desk.',
            'category' => 'Account & Access',
            'priority' => 'low',
        ]);

        expect($response->json('errors'))->toBe([
            'title' => ['Enter a title.'],
            'category' => ['Select a valid category: hardware | software | account_access | network | other.'],
        ])
            ->and(DB::table('service_requests')->count())->toBe(0);

        return [$response, 422, 'validation_failed', '2 fields are invalid: title | category.', ['errors']];
    },
    '429 rate_limited' => function () {
        $riley = User::factory()->requester()->create();
        $attempt = ['email' => $riley->email, 'password' => 'not-the-password'];

        // The sign-in limiter allows five attempts a minute for one email from one address.
        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/v1/tokens', $attempt)->assertUnauthorized();
        }

        $response = $this->postJson('/api/v1/tokens', $attempt);

        expect($response->json('retry_after'))->toBe(60)
            ->and($response->headers->get('Retry-After'))->toBe('60');

        return [$response, 429, 'rate_limited', 'Too many sign-in attempts. Try again in 60 seconds.', ['retry_after']];
    },
    '503 service_unavailable' => function () {
        $riley = User::factory()->requester()->create();

        // php artisan down with no options, kept in memory rather than in
        // storage/framework/down, which every other test process would also see.
        $maintenance = new ArrayMaintenanceMode;
        $this->app->instance(MaintenanceMode::class, $maintenance);
        $maintenance->activate([
            'except' => app(PreventRequestsDuringMaintenance::class)->getExcludedPaths(),
            'redirect' => null,
            'retry' => null,
            'refresh' => null,
            'secret' => null,
            'status' => 503,
            'template' => null,
        ]);

        $response = apiAs($riley)->getJson('/api/v1/requests');

        expect($response->json())->toBe([
            'message' => 'The tracker is down for maintenance. Try again in a few minutes.',
            'code' => 'service_unavailable',
            'correlation_id' => $response->headers->get('X-Correlation-ID'),
        ]);

        // The health check alone keeps answering while the tracker is down.
        expect(app(PreventRequestsDuringMaintenance::class)->getExcludedPaths())->toBe(['/up']);

        $this->getJson('/up')->assertOk()->assertExactJson(['status' => 'up']);

        // Positive control: once the tracker is back up, the same call succeeds.
        $maintenance->deactivate();

        apiAs($riley)->getJson('/api/v1/requests')->assertOk();

        return [$response, 503, 'service_unavailable', 'The tracker is down for maintenance. Try again in a few minutes.', []];
    },
])->group('f7');

/*
| With APP_DEBUG=true, Laravel's own renderer would add exception, file, line
| and trace and use the exception's message. The envelope must not change.
*/

// T-118 | Should | M3 | RC.5
test('T-118 404, 409 and 422 bodies carry no debug keys with APP_DEBUG=true', function (int $status, string $code, string $message, Closure $send) {
    config(['app.debug' => true]);

    $response = $send();
    $body = (string) $response->getContent();

    expect($response)->toBeApiError($status, $code, $message);

    expect(array_keys($response->json()))->each->toBeIn(['message', 'code', 'errors', 'current_state', 'requested_state', 'allowed_next_states', 'expected_state', 'correlation_id']);

    expect($body)->not->toContain('Illuminate')
        ->not->toContain('Symfony')
        ->not->toContain('App\\\\')
        ->not->toContain('No query results')
        ->not->toContain('.php')
        ->not->toContain(base_path())
        ->not->toContain('#0');

    // The same body with debugging off, apart from the correlation ID.
    config(['app.debug' => false]);

    expect(withoutCorrelationId($send()->json()))->toBe(withoutCorrelationId($response->json()));
})->with([
    '404 for a missing id' => function () {
        $avery = User::factory()->agent()->create();

        return [404, 'request_not_found', 'Request not found.', fn () => apiAs($avery)->getJson('/api/v1/requests/999')];
    },
    "404 for another requester's request" => function () {
        $riley = User::factory()->requester()->create();
        $robin = User::factory()->requester()->create();
        $serviceRequest = submitRequest($riley);

        return [404, 'request_not_found', 'Request not found.', fn () => apiAs($robin)->getJson("/api/v1/requests/{$serviceRequest->id}/history")];
    },
    '404 for an unknown route' => function () {
        $avery = User::factory()->agent()->create();

        return [404, 'not_found', 'No API endpoint exists at this URL.', fn () => apiAs($avery)->getJson('/api/v1/nothing-here')];
    },
    '409 from a final state' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        transition($serviceRequest, $avery, ServiceRequestState::InProgress);
        transition($serviceRequest, $avery, ServiceRequestState::Resolved, 'Replaced the network card.');
        transition($serviceRequest, $avery, ServiceRequestState::Closed);

        return [
            409, 'invalid_transition', "{$serviceRequest->number} is Closed, a final state, so its state cannot change.",
            fn () => apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'in_progress', 'note' => 'Trying again.']),
        ];
    },
    '409 for a stale expected state' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        transition($serviceRequest, $avery, ServiceRequestState::InProgress);

        return [
            409, 'stale_state', "{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now In Progress. Check the latest details, then try again.",
            fn () => apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'in_progress', 'expected_state' => 'new']),
        ];
    },
    '422 for invalid fields' => function () {
        $riley = User::factory()->requester()->create();

        return [
            422, 'validation_failed', '3 fields are invalid: title | description | priority.',
            fn () => apiAs($riley)->postJson('/api/v1/requests', ['title' => 'Help', 'description' => 'Broken.', 'category' => 'hardware', 'priority' => 'urgent']),
        ];
    },
    '422 for a missing required note' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        transition($serviceRequest, $avery, ServiceRequestState::InProgress);

        return [
            422, 'validation_failed', '1 field is invalid: note.',
            fn () => apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'resolved']),
        ];
    },
])->group('f7');
