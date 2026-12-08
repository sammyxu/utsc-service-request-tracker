<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;

// T-104 | Must | M3 | R6.4, R6.5
// Avery works Riley's request, leaving notes, and resolves it through the API.
// Riley reads every entry, Avery's notes included, with Avery's name but never an
// email. GET .../history equals the list embedded in the request, for the owner
// and the agent alike, and equals the history the transition response returned.
test('T-104 the owning requester reads the history with agent notes, and GET history equals the embedded list', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);

    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::InProgress, 'Looking at it now.');

    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::OnHold, 'Waiting for a replacement network card.');

    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::InProgress);

    $this->travel(5)->minutes();
    $resolved = apiAs($avery)->postJson("/api/v1/requests/{$serviceRequest->id}/transitions", [
        'to_state' => 'resolved',
        'note' => 'Replaced the network card.',
    ])->assertOk();

    $historyUrl = "/api/v1/requests/{$serviceRequest->id}/history";
    $requestUrl = "/api/v1/requests/{$serviceRequest->id}";

    // The owner.
    $ownerResponse = apiAs($riley)->getJson($historyUrl)->assertOk();
    $ownerHistory = $ownerResponse->json('data');

    expect(array_column($ownerHistory, 'note'))->toBe([
        null,
        null, // the assignment that Start Work made
        'Looking at it now.',
        'Waiting for a replacement network card.',
        null,
        'Replaced the network card.',
    ])
        ->and(array_column(array_column($ownerHistory, 'actor'), 'name'))
        ->toBe([$riley->name, $avery->name, $avery->name, $avery->name, $avery->name, $avery->name])
        ->and(apiAs($riley)->getJson($requestUrl)->assertOk()->json('data.history'))->toBe($ownerHistory);

    // No person in the history carries an email, so neither address appears.
    foreach ($ownerHistory as $entry) {
        foreach (['actor', 'from_agent', 'to_agent'] as $key) {
            expect($entry[$key] === null ? [] : array_keys($entry[$key]))->not->toContain('email');
        }
    }

    expect($ownerResponse->getContent())->not->toContain($avery->email)->not->toContain($riley->email);

    // The agent reads the same list, and so did the transition's response.
    $agentHistory = apiAs($avery)->getJson($historyUrl)->assertOk()->json('data');

    expect($agentHistory)->toBe($ownerHistory)
        ->and(apiAs($avery)->getJson($requestUrl)->assertOk()->json('data.history'))->toBe($agentHistory)
        ->and($resolved->json('data.history'))->toBe($agentHistory);
})->group('f6');
