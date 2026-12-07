<?php

declare(strict_types=1);

use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Api\Requests\Support\Arrange;
use Tests\Feature\Api\Requests\Support\Submission;

/*
| A body that is not a JSON object, or JSON sent without a JSON Content-Type,
| is a 400 malformed_json before anything else (04 API Design, Error Envelope
| and Precedence). The three messages are final copy.
*/

// T-062 | Must | M3 | R7.7, R7.11
test('T-062 a malformed, non-object or unlabelled JSON body gets 400 malformed_json with the matching message', function (string $contentType, string $body, string $message) {
    $riley = User::factory()->requester()->create();
    $server = ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => $contentType];

    $response = apiAs($riley)->call('POST', '/api/v1/requests', [], [], [], $server, $body);

    expect($response)->toBeApiError(400, 'malformed_json', $message)
        ->and($response->json())->toHaveKeys(['message', 'code', 'correlation_id'])
        ->and($response->json())->toHaveCount(3)
        ->and(ServiceRequest::query()->count())->toBe(0)
        ->and(HistoryEntry::query()->count())->toBe(0);

    // Positive control: the same caller sending a valid JSON object succeeds.
    apiAs($riley)->postJson('/api/v1/requests', Arrange::body())->assertCreated();
})->with([
    'a truncated object' => ['application/json', '{"title": "Printer on the third floor jams", ', Submission::NOT_VALID_JSON],
    'single quotes' => ['application/json', "{'title': 'Printer on the third floor jams'}", Submission::NOT_VALID_JSON],
    'a trailing comma' => ['application/json', '{"title": "Printer on the third floor jams",}', Submission::NOT_VALID_JSON],
    'plain text' => ['application/json', 'title=Printer on the third floor jams', Submission::NOT_VALID_JSON],
    'a JSON array' => ['application/json', '[1, 2]', Submission::NOT_AN_OBJECT],
    'a JSON array of objects' => ['application/json', '[{"title": "Printer on the third floor jams"}]', Submission::NOT_AN_OBJECT],
    'a JSON string' => ['application/json', '"Printer on the third floor jams"', Submission::NOT_AN_OBJECT],
    'a JSON number' => ['application/json', '42', Submission::NOT_AN_OBJECT],
    'JSON null' => ['application/json', 'null', Submission::NOT_AN_OBJECT],
    'JSON true' => ['application/json', 'true', Submission::NOT_AN_OBJECT],
    'an object sent as a form' => ['application/x-www-form-urlencoded', json_encode(Arrange::body(), JSON_THROW_ON_ERROR), Submission::NOT_LABELLED_AS_JSON],
    'an object sent as text' => ['text/plain', json_encode(Arrange::body(), JSON_THROW_ON_ERROR), Submission::NOT_LABELLED_AS_JSON],
    // A blank header: the test client would otherwise fill in the form type for a POST.
    'an object with a blank Content-Type' => ['', json_encode(Arrange::body(), JSON_THROW_ON_ERROR), Submission::NOT_LABELLED_AS_JSON],
    'an array sent as text' => ['text/plain', '[{"title": "Printer on the third floor jams"}]', Submission::NOT_LABELLED_AS_JSON],
])->group('f7');

// T-062 | Must | M3 | R7.7, R7.11
// Positive control for the non-object bodies above: an empty body counts as {},
// and so does an empty JSON array, which is how PHP's json_encode() writes an
// empty payload (Laravel's own test client sends [] on every getJson(), putJson()
// or deleteJson() without data). Both get past the body check to validation.
test('T-062 an empty body and an empty JSON array count as {}, so they reach validation, not 400', function (string $body) {
    $riley = User::factory()->requester()->create();
    $server = ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'];

    $response = apiAs($riley)->call('POST', '/api/v1/requests', [], [], [], $server, $body);

    Submission::expectRefused($response, [
        'title' => ['Enter a title.'],
        'description' => ['Enter a description.'],
        'category' => ['Select a category.'],
        'priority' => ['Select a priority.'],
    ]);
})->with([
    'an empty body' => '',
    'an empty JSON array' => '[]',
    'an empty JSON array with spaces' => ' [ ] ',
])->group('f7');

// T-062 | Must | M3 | R7.7, R7.11
// The same check guards the other body endpoints. Each starts from a body it
// accepts, broken one of the three ways; the broken body gets 400 malformed_json
// with the matching message and writes nothing, and the unbroken body, labelled
// as JSON, succeeds (the positive control).
test('T-062 issuing a token, assigning and changing state each answer a broken body with 400 malformed_json and write nothing', function (string $endpoint, string $breakage) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();

    // A token needs no bearer token; the other two are sent as Avery.
    [$client, $method, $uri, $valid, $success] = match ($endpoint) {
        'POST /tokens' => [$this, 'POST', '/api/v1/tokens', ['email' => $avery->email, 'password' => 'password'], 201],
        'PUT /assignee' => [apiAs($avery), 'PUT', "/api/v1/requests/{$serviceRequest->id}/assignee", ['note' => 'Taking this one.'], 200],
        'POST /transitions' => [apiAs($avery), 'POST', "/api/v1/requests/{$serviceRequest->id}/transitions", ['to_state' => 'in_progress'], 200],
    };
    $json = json_encode($valid, JSON_THROW_ON_ERROR);

    [$contentType, $body, $message] = match ($breakage) {
        'truncated' => ['application/json', substr($json, 0, -1), Submission::NOT_VALID_JSON],
        'wrapped in an array' => ['application/json', "[{$json}]", Submission::NOT_AN_OBJECT],
        'sent as text' => ['text/plain', $json, Submission::NOT_LABELLED_AS_JSON],
    };

    $before = snapshot($serviceRequest);

    $response = $client->call($method, $uri, [], [], [], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => $contentType], $body);

    expect($response)->toBeApiError(400, 'malformed_json', $message)
        ->and(array_keys($response->json()))->toBe(['message', 'code', 'correlation_id'])
        ->and(snapshot($serviceRequest))->toBe($before)
        ->and(DB::table('personal_access_tokens')->count())->toBe(0);

    // Positive control: the same body, unbroken and labelled as JSON, succeeds.
    $client->call($method, $uri, [], [], [], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], $json)
        ->assertStatus($success);
})->with([
    'POST /tokens',
    'PUT /assignee',
    'POST /transitions',
])->with([
    'truncated',
    'wrapped in an array',
    'sent as text',
])->group('f7');
