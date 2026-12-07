<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\LogRecord;

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');

    // Debugging on, as on a developer's machine: the 500 must stay generic anyway (SD-20).
    config(['app.debug' => true]);

    // Every log record of the test, formatted the way the daily log file writes it
    // (Laravel's default line format, stack traces included), so the assertions
    // read exactly what would reach the logs.
    config([
        'logging.channels.server-error-test' => ['driver' => 'monolog', 'handler' => TestHandler::class, 'level' => 'debug'],
        'logging.default' => 'server-error-test',
    ]);
    $this->logs = Log::channel('server-error-test')->getLogger()->getHandlers()[0];
});

// T-117 | Must | M3 | RC.5, R7.11
test('T-117 an unexpected exception is a generic 500 with the correlation ID, even with APP_DEBUG=true', function () {
    $avery = User::factory()->agent()->create();
    submitRequest(User::factory()->requester()->create());

    // A failure the code does not expect, whose message holds a class, a path and SQL.
    DB::beforeExecuting(function (string $query): void {
        if (str_starts_with($query, 'select') && str_contains($query, '"service_requests"')) {
            throw new LogicException('Unexpected state in '.base_path('app/Queries/ListServiceRequests.php').' running '.$query);
        }
    });

    $response = apiAs($avery)->getJson('/api/v1/requests');
    $id = (string) $response->headers->get('X-Correlation-ID');
    $body = (string) $response->getContent();

    expect($response)->toBeApiError(500, 'server_error', "Something went wrong on our side. Try again in a few minutes. If it keeps happening, contact IT support and quote reference {$id}.")
        ->and(Str::isUlid($id))->toBeTrue()
        ->and(array_keys($response->json()))->toBe(['message', 'code', 'correlation_id']);

    foreach (['Unexpected state', 'LogicException', 'select', 'service_requests', base_path(), '.php', 'Illuminate', '#0', 'trace'] as $leak) {
        expect($body)->not->toContain($leak);
    }

    // Reported, with its stack trace, under the same correlation ID.
    $reported = collect($this->logs->getRecords())->filter(fn (LogRecord $record): bool => $record->level->isHigherThan(Level::Warning));

    expect($reported)->toHaveCount(1)
        ->and($reported->first()->context['exception'] ?? null)->toBeInstanceOf(LogicException::class)
        ->and($reported->first()->extra['correlation_id'] ?? null)->toBe($id)
        ->and($reported->first()->formatted)->toContain('[stacktrace]');
})->group('f7');

// T-117 | Must | M3 | RC.5, R7.11
// T-034's failing history insert, over HTTP: the database refuses the history
// row, as a full disk would. The exception is built the way Laravel's connection
// builds it, honouring the connection's mask_bindings_in_exception_messages
// setting (SD-21), so an unmasked note would reach the log through its message.
test('T-117 a failing history insert is a generic 500, and its log record carries the correlation ID but no body, password, token, email or note', function () {
    $password = 'SENTINEL-PASSWORD-42';
    $note = 'SENTINEL-NOTE-42';
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create(['password' => $password]);
    $serviceRequest = submitRequest($riley);
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();

    // A real token, issued over HTTP, so the password and the token both travel in this test.
    $token = (string) $this->postJson('/api/v1/tokens', ['email' => $avery->email, 'password' => $password])
        ->assertCreated()
        ->json('data.token');
    $before = snapshot($serviceRequest);

    DB::beforeExecuting(function (string $query, array $bindings, Connection $connection): void {
        if (str_starts_with($query, 'insert into "history_entries"')) {
            throw new QueryException(
                $connection->getName(),
                $query,
                $bindings,
                new PDOException('SQLSTATE[HY000]: General error: 13 database or disk is full'),
                maskBindings: (bool) $connection->getConfig('mask_bindings_in_exception_messages'),
            );
        }
    });

    $payload = ['to_state' => 'resolved', 'note' => $note, 'expected_state' => 'in_progress'];
    $response = withBearer($token)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", $payload);
    $id = (string) $response->headers->get('X-Correlation-ID');
    $body = (string) $response->getContent();

    expect($response)->toBeApiError(500, 'server_error', "Something went wrong on our side. Try again in a few minutes. If it keeps happening, contact IT support and quote reference {$id}.")
        ->and(array_keys($response->json()))->toBe(['message', 'code', 'correlation_id'])
        ->and(snapshot($serviceRequest))->toBe($before);

    foreach (['disk is full', 'SQLSTATE', 'QueryException', 'insert into', 'history_entries', base_path(), '.php', '#0', 'SENTINEL'] as $leak) {
        expect($body)->not->toContain($leak);
    }

    // The failure is reported once, as an error, under the response's correlation ID.
    $records = $this->logs->getRecords();
    $reported = collect($records)->filter(fn (LogRecord $record): bool => $record->level->isHigherThan(Level::Warning));

    expect($reported)->toHaveCount(1)
        ->and($reported->first()->context['exception'] ?? null)->toBeInstanceOf(QueryException::class)
        ->and($reported->first()->extra['correlation_id'] ?? null)->toBe($id)
        ->and($reported->first()->formatted)->toContain($id)
        ->toContain('[stacktrace]');

    // No record of the test holds the body, the password, the token, the email
    // or the note. Stack traces shorten long string arguments to 15 characters,
    // so the sentinels are matched by their prefix.
    [, $secret] = explode('|', $token, 2);

    expect($records)->not->toBe([]);

    foreach ($records as $record) {
        $logged = $record->formatted;

        expect($logged)->toBeString()
            ->not->toContain('SENTINEL-NOTE')
            ->not->toContain('SENTINEL-PASSWORD')
            ->not->toContain(substr($secret, 0, 12))
            ->not->toContain($avery->email)
            ->not->toContain($riley->email)
            ->not->toContain(json_encode($payload, JSON_THROW_ON_ERROR))
            ->not->toContain('"to_state":"resolved"');
    }
})->group('f6', 'f7');
