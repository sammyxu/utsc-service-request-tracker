<?php

declare(strict_types=1);

use App\Actions\AssignServiceRequest;
use App\Actions\SubmitServiceRequest;
use App\Actions\TransitionServiceRequest;
use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\ExpectationFailedException;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\LifecycleFixture;
use Tests\TestCase;

/*
| Feature tests boot the application on a fresh in-memory SQLite database.
| Never use DatabaseTruncation: Laravel truncates SQLite with DELETE FROM,
| which the append-only history triggers block.
|
| Unit and Arch tests run without the application, on Pest's own test case.
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/*
| The lifecycle datasets, read from the test oracle (tests/Fixtures/lifecycle.php)
| through Tests\Support\LifecycleFixture, never from application code.
*/

dataset('state pairs', LifecycleFixture::statePairs());

dataset('allowed rules', LifecycleFixture::allowedRules());

/*
| Arrangement helpers, named for the three write paths (06 Test Strategy,
| Helpers). Test data for history and the invariants always comes through the
| actions, never from factories alone.
*/

function submitRequest(User $requester, string $title = 'My laptop will not connect to the Wi-Fi'): ServiceRequest
{
    return app(SubmitServiceRequest::class)->handle(
        $requester,
        $title,
        'Since this morning my laptop says it cannot connect to the campus Wi-Fi.',
        Category::Network,
        Priority::High,
    );
}

/**
 * Assign to Me, or Take Over when $takeOverFrom names the agent who holds the request.
 */
function assignToMe(ServiceRequest $serviceRequest, User $agent, ?int $takeOverFrom = null, ?string $note = null): ServiceRequest
{
    return app(AssignServiceRequest::class)->handle($serviceRequest, $agent, $takeOverFrom, $note);
}

function transition(
    ServiceRequest $serviceRequest,
    User $actor,
    ServiceRequestState $to,
    ?string $note = null,
    ?ServiceRequestState $expectedState = null,
): ServiceRequest {
    return app(TransitionServiceRequest::class)->handle($serviceRequest, $actor, $to, $note, $expectedState);
}

/**
 * What a rejection must leave unchanged: the state, the assigned agent, updated_at
 * and the number of history entries, read straight from the database.
 *
 * @return array{state: mixed, assigned_agent_id: mixed, updated_at: mixed, history_count: int}
 */
function snapshot(ServiceRequest $serviceRequest): array
{
    $row = DB::table('service_requests')->where('id', $serviceRequest->id)->first();

    return [
        'state' => $row?->state,
        'assigned_agent_id' => $row?->assigned_agent_id,
        'updated_at' => $row?->updated_at,
        'history_count' => DB::table('history_entries')->where('service_request_id', $serviceRequest->id)->count(),
    ];
}

/**
 * DomCrawler over an HTML response, so web tests query pages by label, heading
 * and button name.
 */
function html(TestResponse $response): Crawler
{
    return new Crawler((string) $response->getContent(), 'http://localhost');
}

/**
 * The text a sighted user reads: the nodes' text without anything inside
 * .visually-hidden, with whitespace collapsed. Inline items separated the
 * <x-meta> way therefore read "Riley Requester | Requester".
 */
function visibleText(Crawler $nodes): string
{
    $copy = new Crawler('<div>'.$nodes->outerHtml().'</div>');

    foreach ($copy->filter('.visually-hidden') as $hidden) {
        $hidden->parentNode?->removeChild($hidden);
    }

    return $copy->filter('div')->first()->text();
}

/**
 * Runs the callback and returns what it throws, so a test can assert the
 * exception's class, message and details exactly. Fails if nothing is thrown.
 */
function caught(Closure $callback): Throwable
{
    try {
        $callback();
    } catch (Throwable $exception) {
        return $exception;
    }

    throw new ExpectationFailedException('Expected the callback to throw, but it returned normally.');
}
