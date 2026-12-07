<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Requests\Support;

use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/**
 * Send a POST /api/v1/requests body and check the outcome exactly, for the
 * validation tests (04 API Design, Submit a Request). The copy is final, so
 * messages are literals here, never read from the application.
 */
final class Submission
{
    public const CATEGORY_CODES = 'Select a valid category: hardware | software | account_access | network | other.';

    public const PRIORITY_CODES = 'Select a valid priority: low | medium | high.';

    // The three 400 malformed_json messages (04 API Design, Error Envelope).
    public const NOT_VALID_JSON = 'The request body is not valid JSON.';

    public const NOT_AN_OBJECT = 'The request body must be a JSON object.';

    public const NOT_LABELLED_AS_JSON = 'The request body looks like JSON, but the Content-Type header is not application/json. Send it with Content-Type: application/json.';

    /**
     * A new requester submits the body.
     *
     * @param  array<string, mixed>  $body
     */
    public static function asRequester(array $body): TestResponse
    {
        return apiAs(User::factory()->requester()->create())->postJson('/api/v1/requests', $body);
    }

    /**
     * A 422 validation_failed whose errors member is exactly these messages, whose
     * top-level message names the fields in order, and nothing was written.
     *
     * @param  array<string, list<string>>  $errors
     */
    public static function expectRefused(TestResponse $response, array $errors): void
    {
        $fields = array_keys($errors);
        $message = count($fields) === 1
            ? "1 field is invalid: {$fields[0]}."
            : count($fields).' fields are invalid: '.implode(' | ', $fields).'.';

        expect($response)->toBeApiError(422, 'validation_failed', $message)
            ->and($response->json('errors'))->toBe($errors)
            ->and(ServiceRequest::query()->count())->toBe(0)
            ->and(HistoryEntry::query()->count())->toBe(0);
    }

    /**
     * A 201, and both the response and the stored request hold these values.
     *
     * @param  array<string, string>  $stored
     */
    public static function expectAccepted(TestResponse $response, array $stored): void
    {
        $response->assertCreated();
        $serviceRequest = ServiceRequest::query()->sole();

        foreach ($stored as $field => $value) {
            expect($response->json("data.{$field}"))->toBe($value)
                ->and($serviceRequest->getAttribute($field))->toBe($value);
        }
    }
}
