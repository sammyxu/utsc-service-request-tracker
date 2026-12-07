<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Tests\Feature\Api\Transitions\Support\Cast;
use Tests\Feature\Api\Transitions\Support\Expected;
use Tests\Feature\Api\Transitions\Support\Responses;

/*
| Notes on state changes (03 Domain and Data Design, Transition Rules; 04 API
| Design, Change State): rules 2, 4 and 7 need one, the others take one if it is
| given, and every note is at most 2,000 characters. Riley owns every request;
| Avery is its assigned agent.
*/

beforeEach(function () {
    $this->travelTo('2026-12-01 14:00:00');
});

/**
 * Each note-required rule: the state it leaves, the state it enters, who uses
 * it ('owner' or 'agent') and its own message.
 *
 * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
 */
function transitionNotesRequiredRules(): array
{
    return [
        'rule 2, Put on Hold' => ['in_progress', 'on_hold', 'agent', 'Enter a note explaining why the request is on hold.'],
        'rule 4, Resolve Request' => ['in_progress', 'resolved', 'agent', 'Enter a note explaining what was done to resolve the request.'],
        'rule 7, Reopen Request' => ['resolved', 'in_progress', 'owner', 'Enter a note explaining what is still not working.'],
    ];
}

// T-025 | Must | M3 | R6.3, R5.1
test('T-025 a note-required rule refuses a missing or blank note', function (string $from, string $to, string $by, string $message, array $note) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($from);
    $actor = $by === 'owner' ? $cast->riley : $cast->avery;
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($actor)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, ...$note]);

    Responses::rejected($response, 422, Expected::invalidField('note', $message), $serviceRequest, $before);

    // Positive control: the same change with a note succeeds.
    $response = apiAs($actor)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, 'note' => 'Here is the note this change needs.']);

    Responses::stateChanged($response, $serviceRequest, $actor, $from, $to, 'Here is the note this change needs.', $before['history_count']);
})->with(transitionNotesRequiredRules())->with([
    'missing' => [[]],
    'empty' => [['note' => '']],
    'whitespace only' => [['note' => " \t\n  \r\n "]],
])->group('f5', 'f6');

// T-026 | Should | M3 | R6.3
test('T-026 a note-optional rule succeeds without a note, and its entry has no note', function (string $from, string $to, string $by, array $note) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn($from);
    $actor = $by === 'owner' ? $cast->riley : $cast->avery;
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($actor)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => $to, ...$note]);

    Responses::stateChanged($response, $serviceRequest, $actor, $from, $to, null, $before['history_count']);
})->with([
    'rule 1, Start Work' => ['new', 'in_progress', 'agent'],
    'rule 3, Resume Work' => ['on_hold', 'in_progress', 'agent'],
    'rule 5, Close Request' => ['resolved', 'closed', 'agent'],
    'rule 6, Confirm Resolution' => ['resolved', 'closed', 'owner'],
])->with([
    'no note field' => [[]],
    'an empty note' => [['note' => '']],
])->group('f6');

// T-027 | Should | M3 | R6.3
test('T-027 a state-change note of 2,000 characters is accepted and one of 2,001 is refused', function (string $character) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), [
        'to_state' => 'on_hold',
        'note' => str_repeat($character, 2001),
    ]);

    Responses::rejected($response, 422, Expected::invalidField('note', 'Note must be 2,000 characters or fewer.'), $serviceRequest, $before);

    $note = str_repeat($character, 2000);
    $response = apiAs($cast->avery)->postJson(Responses::transitionsUri($serviceRequest), ['to_state' => 'on_hold', 'note' => $note]);

    Responses::stateChanged($response, $serviceRequest, $cast->avery, 'in_progress', 'on_hold', $note, $before['history_count']);

    // Lengths count characters, not bytes.
    expect(mb_strlen((string) $response->json('data.history.'.$before['history_count'].'.note')))->toBe(2000);
})->with([
    'plain letters' => ['a'],
    'accented letters' => ['é'],
])->group('f6');

// T-027 | Should | M3 | R6.3
test('T-027 a take-over note of 2,000 characters is accepted and one of 2,001 is refused', function (string $character) {
    $cast = Cast::create();
    $serviceRequest = $cast->requestIn('in_progress');
    $this->travel(5)->minutes();
    $before = snapshot($serviceRequest);

    $response = apiAs($cast->alex)->putJson(Responses::assigneeUri($serviceRequest), [
        'take_over_from' => $cast->avery->id,
        'note' => str_repeat($character, 2001),
    ]);

    Responses::rejected($response, 422, Expected::invalidField('note', 'Note must be 2,000 characters or fewer.'), $serviceRequest, $before);

    $note = str_repeat($character, 2000);
    $response = apiAs($cast->alex)->putJson(Responses::assigneeUri($serviceRequest), ['take_over_from' => $cast->avery->id, 'note' => $note]);

    $response->assertOk()->assertJsonPath('data.assigned_agent.id', $cast->alex->id);

    $entries = Responses::entries($serviceRequest);

    expect($entries)->toHaveCount($before['history_count'] + 1)
        ->and(end($entries)['event'])->toBe('assignee_changed')
        ->and(end($entries)['note'])->toBe($note)
        ->and(DB::table('service_requests')->where('id', $serviceRequest->id)->value('assigned_agent_id'))->toBe($cast->alex->id);
})->with([
    'plain letters' => ['a'],
    'accented letters' => ['é'],
])->group('f6');
