<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;

/*
| The correlation ID (D-19, SD-20): a new ULID for every request, sent as
| X-Correlation-ID on every response, web and API, errors included, and
| repeated as correlation_id in every error body.
*/

// T-115 | Must | M3 | R7.11, RC.5
test('T-115 every response carries a ULID X-Correlation-ID header', function (TestResponse $response, int $status) {
    $response->assertStatus($status);

    expect($response->headers->get('X-Correlation-ID'))->toBeString()
        ->and(Str::isUlid((string) $response->headers->get('X-Correlation-ID')))->toBeTrue();
})->with([
    '200 from the API' => function () {
        $avery = User::factory()->agent()->create();

        return [apiAs($avery)->getJson('/api/v1/requests'), 200];
    },
    '201 from the API' => function () {
        $riley = User::factory()->requester()->create();

        return [apiAs($riley)->postJson('/api/v1/requests', [
            'title' => 'Request a docking station for my laptop',
            'description' => 'I need a docking station so I can use two monitors at my desk.',
            'category' => 'hardware',
            'priority' => 'low',
        ]), 201];
    },
    '204 with no body' => function () {
        $riley = User::factory()->requester()->create();
        $token = $riley->createToken('test', ['*'], now()->addMinutes(480))->plainTextToken;

        return [withBearer($token)->deleteJson('/api/v1/tokens/current'), 204];
    },
    '401 from the API' => fn () => [$this->getJson('/api/v1/requests'), 401],
    '404 from the API' => function () {
        $avery = User::factory()->agent()->create();

        return [apiAs($avery)->getJson('/api/v1/requests/999'), 404];
    },
    'the health check' => fn () => [$this->getJson('/up'), 200],
    'a web redirect' => fn () => [$this->get('/'), 302],
    'a web 404' => fn () => [$this->get('/no-such-page'), 404],
])->group('f7');

// T-115 | Must | M3 | R7.11, RC.5
test('T-115 error bodies repeat the X-Correlation-ID header as correlation_id', function (TestResponse $response, int $status, string $code, string $message) {
    // toBeApiError() checks that correlation_id equals the X-Correlation-ID header.
    expect($response)->toBeApiError($status, $code, $message)
        ->and(Str::isUlid((string) $response->json('correlation_id')))->toBeTrue();
})->with([
    '400' => function () {
        $avery = User::factory()->agent()->create();

        return [apiAs($avery)->getJson('/api/v1/requests?per_page=500'), 400, 'invalid_query_parameter', '1 query parameter is invalid: per_page.'];
    },
    '401' => fn () => [
        $this->getJson('/api/v1/me'),
        401, 'unauthenticated', 'Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.',
    ],
    '403' => function () {
        $riley = User::factory()->requester()->create();
        $serviceRequest = submitRequest($riley);

        return [apiAs($riley)->putJson("/api/v1/requests/{$serviceRequest->id}/assignee"), 403, 'forbidden', 'Only agents can assign requests.'];
    },
    '404' => function () {
        $avery = User::factory()->agent()->create();

        return [apiAs($avery)->getJson('/api/v1/requests/999/history'), 404, 'request_not_found', 'Request not found.'];
    },
    '405' => fn () => [
        $this->getJson('/api/v1/tokens'),
        405, 'method_not_allowed', 'The GET method is not allowed here. Allowed methods: POST.',
    ],
    '409' => function () {
        $riley = User::factory()->requester()->create();
        $avery = User::factory()->agent()->create();
        $serviceRequest = submitRequest($riley);
        transition($serviceRequest, $avery, ServiceRequestState::InProgress);

        return [
            apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'in_progress']),
            409, 'invalid_transition', "{$serviceRequest->number} is already In Progress.",
        ];
    },
    '422' => function () {
        $riley = User::factory()->requester()->create();

        return [
            apiAs($riley)->postJson('/api/v1/requests', []),
            422, 'validation_failed', '4 fields are invalid: title | description | category | priority.',
        ];
    },
])->group('f7');

// T-115 | Must | M3 | R7.11, RC.5
test('T-115 each request gets its own correlation ID', function () {
    $avery = User::factory()->agent()->create();

    $ids = [
        apiAs($avery)->getJson('/api/v1/requests')->headers->get('X-Correlation-ID'),
        apiAs($avery)->getJson('/api/v1/requests')->headers->get('X-Correlation-ID'),
        apiAs($avery)->getJson('/api/v1/requests/999')->json('correlation_id'),
        $this->getJson('/up')->headers->get('X-Correlation-ID'),
    ];

    expect($ids)->each->toBeString()
        ->and(array_unique($ids))->toHaveCount(4);
})->group('f7');

// T-116 | Should | M3 | RC.5
// A client's own correlation header is never read, echoed or logged: the server
// always makes a new ID, which keeps client-chosen text out of the logs.
test('T-116 inbound X-Correlation-ID and X-Request-Id headers are ignored and replaced', function (array $inbound) {
    config([
        'logging.channels.correlation-test' => ['driver' => 'monolog', 'handler' => TestHandler::class, 'level' => 'debug'],
        'logging.default' => 'correlation-test',
    ]);
    $handler = Log::channel('correlation-test')->getLogger()->getHandlers()[0];

    $avery = User::factory()->agent()->create();

    $responses = [
        apiAs($avery)->withHeaders($inbound)->getJson('/api/v1/requests'),
        apiAs($avery)->withHeaders($inbound)->getJson('/api/v1/requests/999'),
        // An agent submitting is denied, and the denial is logged (authz.denied).
        apiAs($avery)->withHeaders($inbound)->postJson('/api/v1/requests', [
            'title' => 'Request a docking station for my laptop',
            'description' => 'I need a docking station so I can use two monitors at my desk.',
            'category' => 'hardware',
            'priority' => 'low',
        ]),
    ];

    $responses[0]->assertOk();
    expect($responses[1])->toBeApiError(404, 'request_not_found', 'Request not found.')
        ->and($responses[2])->toBeApiError(403, 'forbidden', 'Only requesters can submit requests.');

    foreach ($responses as $response) {
        $id = (string) $response->headers->get('X-Correlation-ID');

        expect(Str::isUlid($id))->toBeTrue()
            ->and($inbound)->not->toContain($id)
            ->and($response->headers->has('X-Request-Id'))->toBeFalse();
    }

    $denial = collect($handler->getRecords())->first(fn (LogRecord $record): bool => $record->message === 'authz.denied');

    expect($denial)->toBeInstanceOf(LogRecord::class)
        ->and($denial->extra['correlation_id'] ?? null)->toBe($responses[2]->headers->get('X-Correlation-ID'));

    foreach ($handler->getRecords() as $record) {
        foreach ($inbound as $value) {
            expect(json_encode([$record->context, $record->extra], JSON_THROW_ON_ERROR))->not->toContain($value);
        }
    }
})->with([
    'a client X-Correlation-ID' => [['X-Correlation-ID' => 'client-chosen-correlation-id']],
    'a client X-Correlation-ID that is a valid ULID' => [['X-Correlation-ID' => '01KC2Z8Q4N6V3J5T7W9X1Y2Z3A']],
    'a client X-Request-Id' => [['X-Request-Id' => 'client-chosen-request-id']],
    'both headers' => [['X-Correlation-ID' => 'client-chosen-correlation-id', 'X-Request-Id' => 'client-chosen-request-id']],
])->group('f7');
