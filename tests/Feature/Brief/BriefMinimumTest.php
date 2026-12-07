<?php

declare(strict_types=1);

use App\Enums\HistoryEvent;
use App\Enums\ServiceRequestState;
use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Symfony\Component\DomCrawler\Crawler;

/*
| The brief's three minimum tests (feature 9): "a valid transition succeeds",
| "an invalid transition is rejected" and "a requester cannot view another
| requester's request" (06 Test Strategy, The Three Brief Tests).
|
| T-001 to T-003, the API tests named in the brief's exact words, are written
| by hand by Sam and go above the web twins.
|
| T-004 to T-006 below are their web twins: the same three checks made through
| the server-rendered pages, as a browser makes them.
*/

/**
 * The error summary's links on a page, as [href, text] pairs.
 *
 * @return list<array{0: string|null, 1: string}>
 */
function briefErrorSummaryLinks(Crawler $page): array
{
    return $page->filter('main > .error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]);
}

/**
 * The <main> of a 404 page without its Reference line, which carries a new
 * correlation ID and time on every response.
 */
function briefNotFoundMain(TestResponse $response): string
{
    $main = html($response)->filter('main');

    foreach ($main->filter('.reference') as $reference) {
        $reference->parentNode?->removeChild($reference);
    }

    return $main->html();
}

// T-004 | Must | M4 | R9.1, R4.5, R6.4, RG.4
test('a valid transition succeeds in the web UI', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);

    $this->travelTo('2026-12-01 14:00:00');
    $serviceRequest = submitRequest($riley);
    $serviceRequest = assignToMe($serviceRequest, $avery);
    $serviceRequest = transition($serviceRequest, $avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    $historyBefore = HistoryEntry::query()->where('service_request_id', $serviceRequest->id)->count();

    $page = $this->actingAs($avery)->get(route('requests.show', $serviceRequest))->assertOk();

    // The S6 shared form: Resolve Request sends to_state, and the hidden
    // expected_state is the state the page showed.
    $form = html($page)->filter('main')->selectButton('Resolve Request')->form(['note' => '  Replaced the network card.  ']);

    expect($form->getMethod())->toBe('POST')
        ->and($form->getUri())->toBe(route('requests.transitions.store', $serviceRequest))
        ->and(Arr::except($form->getValues(), '_token'))->toEqual([
            'to_state' => 'resolved',
            'expected_state' => 'in_progress',
            'form_id' => 'change',
            'note' => '  Replaced the network card.  ',
        ]);

    $this->post($form->getUri(), $form->getPhpValues())
        ->assertRedirect(route('requests.show', $serviceRequest));

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());
    $lastEntry = $page->filter('main .history__item')->last();

    expect(visibleText($page->filter('main > .message--success')))->toBe("{$serviceRequest->number} is now resolved. The requester can confirm the fix or reopen it.")
        ->and($page->filter('main > .error-summary'))->toHaveCount(0)
        ->and($page->filter('#request-status .badge')->attr('data-state'))->toBe('resolved')
        ->and($page->filter('#request-status .badge__text')->text())->toBe('Resolved')
        // History lists every entry, oldest first, and the new one last.
        ->and($page->filter('main .history__item .history__sentence')->each(fn (Crawler $sentence): string => $sentence->text()))->toBe([
            'Submitted the request in the New state.',
            'Assigned the request to themselves.',
            'Changed the state from New to In Progress.',
            'Changed the state from In Progress to Resolved.',
        ])
        ->and(visibleText($lastEntry->filter('.history__meta')))->toBe('Avery Agent | Agent | 1 Dec 2026, 9:05 a.m.')
        ->and($lastEntry->filter('.history__note .note-text')->text(null, false))->toBe('Replaced the network card.');

    // Saved: the state, the same assigned agent and exactly one new entry.
    $serviceRequest->refresh();
    $entry = HistoryEntry::query()->where('service_request_id', $serviceRequest->id)->latest('id')->firstOrFail();

    expect($serviceRequest->state)->toBe(ServiceRequestState::Resolved)
        ->and($serviceRequest->assigned_agent_id)->toBe($avery->id)
        ->and(HistoryEntry::query()->where('service_request_id', $serviceRequest->id)->count())->toBe($historyBefore + 1)
        ->and($entry->event)->toBe(HistoryEvent::StateChanged)
        ->and($entry->from_state)->toBe('in_progress')
        ->and($entry->to_state)->toBe('resolved')
        ->and($entry->actor_id)->toBe($avery->id)
        ->and($entry->note)->toBe('Replaced the network card.');
})->group('brief', 'f4', 'f5', 'f6');

// T-005 | Must | M4 | R9.2, R5.3
test('an invalid transition is rejected in the web UI', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);

    $serviceRequest = assignToMe(submitRequest($riley), $avery);
    $this->actingAs($avery);

    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();

    // The page offers no way to close a New request, so the post below is forged.
    expect(html($page)->filter('main button[name="to_state"][value="closed"]'))->toHaveCount(0)
        ->and(html($page)->filter('main form[action$="/transitions/closed"]'))->toHaveCount(0);

    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    $this->post(route('requests.transitions.store', $serviceRequest), [
        'to_state' => 'closed',
        'expected_state' => 'new',
        'form_id' => 'change',
        'note' => 'Done.',
    ])->assertRedirect(route('requests.show', $serviceRequest));

    // Nothing written: state, assigned agent, updated_at and history count.
    expect(snapshot($serviceRequest))->toBe($before);

    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();
    $crawler = html($page);

    expect(briefErrorSummaryLinks($crawler))->toBe([
        ['#request-status', "{$serviceRequest->number} cannot move from New to Closed. Allowed next states: In Progress."],
    ])
        ->and($crawler->filter('title')->text())->toStartWith('Error: ')
        ->and($crawler->filter('main > .message--success'))->toHaveCount(0)
        ->and($crawler->filter('#request-status .badge__text')->text())->toBe('New')
        // The typed note is kept in the form it came from.
        ->and($crawler->filter('#note')->text(null, false))->toBe('Done.');

    // Positive control: the change the page offers from New succeeds.
    $form = $crawler->filter('main')->selectButton('Start Work')->form(['note' => '']);

    $this->post($form->getUri(), $form->getPhpValues())
        ->assertRedirect(route('requests.show', $serviceRequest));

    expect(visibleText(html($this->get(route('requests.show', $serviceRequest)))->filter('main > .message--success')))
        ->toBe("{$serviceRequest->number} moved from New to In Progress.")
        ->and($serviceRequest->refresh()->state)->toBe(ServiceRequestState::InProgress);
})->group('brief', 'f5');

// T-006 | Must | M4 | R9.3, R3.2
test('a requester cannot view another requester\'s request in the web UI', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $robin = User::factory()->requester()->create(['name' => 'Robin Requester']);

    $rileys = submitRequest($riley, 'My laptop will not connect to the Wi-Fi');
    $robins = submitRequest($robin, 'I need access to a shared drive');
    $missingId = (int) ServiceRequest::query()->max('id') + 1000;

    // Positive control: Riley opens her own request.
    $this->actingAs($riley)->get(route('requests.show', $rileys))
        ->assertOk()
        ->assertSee($rileys->title);

    // Robin gets the 404 page for Riley's request, with nothing of it on the page.
    $this->actingAs($robin);
    $response = $this->get(route('requests.show', $rileys))->assertNotFound();
    $page = html($response);
    $content = (string) $response->getContent();

    expect($page->filter('title')->text())->toBe('Page Not Found | Campus IT Service Request Tracker')
        ->and($page->filter('main h1')->text())->toBe('Page Not Found')
        ->and($content)->not->toContain($rileys->title)
        ->and($content)->not->toContain($rileys->number)
        ->and($content)->not->toContain($rileys->description)
        ->and($content)->not->toContain('Riley');

    // The same page as for a request that does not exist.
    $missing = $this->get(route('requests.show', $missingId))->assertNotFound();

    expect(briefNotFoundMain($response))->toBe(briefNotFoundMain($missing))
        ->and(html($missing)->filter('title')->text())->toBe('Page Not Found | Campus IT Service Request Tracker');

    // Robin's My Requests lists exactly one row: Robin's own request.
    $list = $this->get(route('requests.index'))->assertOk();
    $rows = html($list)->filter('main table tbody tr');

    expect($rows)->toHaveCount(1)
        ->and($rows->filter('th[scope="row"] a')->attr('href'))->toBe(route('requests.show', $robins))
        ->and($rows->children()->first()->text())->toBe($robins->number)
        ->and((string) $list->getContent())->not->toContain($rileys->title)
        ->and((string) $list->getContent())->not->toContain($rileys->number);
})->group('brief', 'f3');
