<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// T-105 | Should | M3 | R6.6
// History is append-only, and no route can change it. Each method that would edit
// or delete it gets 405 with Allow: GET, HEAD, and nothing is written; GET on the
// same URL works.
test('T-105 PUT, PATCH and DELETE on a request\'s history get 405 and change nothing', function (string $method) {
    $this->travelTo('2026-12-01 14:00:00');
    $riley = User::factory()->requester()->create();
    $avery = User::factory()->agent()->create();
    $serviceRequest = submitRequest($riley);
    $this->travel(5)->minutes();
    transition($serviceRequest, $avery, ServiceRequestState::InProgress, 'Looking at it now.');
    $this->travel(5)->minutes();

    $url = "/api/v1/requests/{$serviceRequest->id}/history";
    $before = snapshot($serviceRequest);
    $entries = DB::table('history_entries')->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all();

    $response = apiAs($avery)->json($method, $url, ['note' => 'Rewriting history.']);

    expect($response)->toBeApiError(
        405,
        'method_not_allowed',
        "The {$method} method is not allowed here. Allowed methods: GET | HEAD.",
    )
        ->and($response->json('allowed_methods'))->toBe(['GET', 'HEAD'])
        ->and($response->headers->get('Allow'))->toBe('GET, HEAD')
        ->and(snapshot($serviceRequest))->toBe($before)
        ->and(DB::table('history_entries')->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all())->toBe($entries);

    // Positive control: the URL exists, and reading it works.
    apiAs($avery)->getJson($url)->assertOk()->assertJsonCount(3, 'data');
})->with(['PUT', 'PATCH', 'DELETE'])->group('f6');

// T-105 | Should | M3 | R6.6
// The same, read from the router: every route whose URI names history only reads.
test('T-105 every history route accepts only GET and HEAD', function () {
    $historyRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route): bool => str_contains($route->uri(), 'history'));

    expect($historyRoutes)->not->toBeEmpty();

    foreach ($historyRoutes as $route) {
        expect($route->methods())->toBe(['GET', 'HEAD'], "{$route->uri()} accepts more than GET and HEAD.");
    }
})->group('f6');
