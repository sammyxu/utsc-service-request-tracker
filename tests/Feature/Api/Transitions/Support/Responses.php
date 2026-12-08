<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Transitions\Support;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * Checks shared by the transition and assignment API tests. Rows are read
 * straight from the database, so a cast cannot hide a bad value.
 */
final class Responses
{
    public static function transitionsUri(ServiceRequest|int $serviceRequest): string
    {
        return '/api/v1/requests/'.self::id($serviceRequest).'/transitions';
    }

    public static function assigneeUri(ServiceRequest|int $serviceRequest): string
    {
        return '/api/v1/requests/'.self::id($serviceRequest).'/assignee';
    }

    public static function showUri(ServiceRequest|int $serviceRequest): string
    {
        return '/api/v1/requests/'.self::id($serviceRequest);
    }

    /**
     * An id that no request has: the highest id plus 1,000.
     */
    public static function missingId(): int
    {
        return (int) DB::table('service_requests')->max('id') + 1000;
    }

    /**
     * A rejection: the exact error body (correlation_id apart, which must equal
     * the X-Correlation-ID header), no debug members, and nothing written.
     *
     * @param  array<string, mixed>  $body
     * @param  array{state: mixed, assigned_agent_id: mixed, updated_at: mixed, history_count: int}  $before
     */
    public static function rejected(TestResponse $response, int $status, array $body, ServiceRequest $serviceRequest, array $before): void
    {
        $message = $body['message'] ?? null;
        $code = $body['code'] ?? null;

        expect($code)->toBeString()
            ->and($message)->toBeString();

        expect($response)->toBeApiError($status, (string) $code, (string) $message)
            ->and(withoutCorrelationId((array) $response->json()))->toBe($body)
            ->and(snapshot($serviceRequest))->toBe($before);
    }

    /**
     * A state change that succeeded: 200 with the updated request, and exactly
     * one new entry, a state_changed entry by the actor, stamped now and last in
     * History, both in the database and in the response.
     */
    public static function stateChanged(
        TestResponse $response,
        ServiceRequest $serviceRequest,
        User $actor,
        string $from,
        string $to,
        ?string $note,
        int $historyCountBefore,
    ): void {
        $response->assertOk();

        $now = now()->toIso8601ZuluString();

        expect($response->headers->get('Content-Type'))->toBe('application/json')
            ->and($response->headers->get('X-Correlation-ID'))->toBeString()->not->toBe('')
            ->and($response->json('data.id'))->toBe($serviceRequest->id)
            ->and($response->json('data.state'))->toBe($to)
            ->and($response->json('data.state_label'))->toBe(Expected::label($to))
            ->and($response->json('data.updated_at'))->toBe($now)
            ->and(DB::table('service_requests')->where('id', $serviceRequest->id)->value('state'))->toBe($to);

        $entries = self::entries($serviceRequest);

        expect($entries)->toHaveCount($historyCountBefore + 1)
            ->and(end($entries))->toBe([
                'event' => 'state_changed',
                'actor_id' => $actor->id,
                'actor_role' => $actor->role->value,
                'from_state' => $from,
                'to_state' => $to,
                'from_agent_id' => null,
                'to_agent_id' => null,
                'note' => $note,
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]);

        $history = $response->json('data.history');

        expect($history)->toBeArray()->toHaveCount($historyCountBefore + 1);

        $last = end($history);

        expect($last)->toBeArray()
            ->and($last['event'] ?? null)->toBe('state_changed')
            ->and($last['actor'] ?? null)->toBe(['id' => $actor->id, 'name' => $actor->name, 'role' => $actor->role->value])
            ->and($last['actor_role'] ?? null)->toBe($actor->role->value)
            ->and($last['from_state'] ?? null)->toBe($from)
            ->and($last['to_state'] ?? null)->toBe($to)
            ->and($last['note'] ?? null)->toBe($note)
            ->and($last['created_at'] ?? null)->toBe($now);
    }

    /**
     * The request's history entries, oldest first (created_at, then id), as
     * plain arrays without their ids and request id.
     *
     * @return list<array<string, mixed>>
     */
    public static function entries(ServiceRequest $serviceRequest): array
    {
        return DB::table('history_entries')
            ->where('service_request_id', $serviceRequest->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['event', 'actor_id', 'actor_role', 'from_state', 'to_state', 'from_agent_id', 'to_agent_id', 'note', 'created_at'])
            ->map(fn (object $entry): array => (array) $entry)
            ->all();
    }

    private static function id(ServiceRequest|int $serviceRequest): int
    {
        return $serviceRequest instanceof ServiceRequest ? $serviceRequest->id : $serviceRequest;
    }
}
