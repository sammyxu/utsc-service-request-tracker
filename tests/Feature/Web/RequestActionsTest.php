<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\User;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\DetailPage;

/*
| The changes made through the detail pages' own forms (S4, S6): each test
| loads the page, submits the form that holds the button as a browser would
| (DetailPage::submit), and reads the page the redirect lands on.
*/

beforeEach(function () {
    $this->riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $this->avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $this->alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
});

// T-146 | Must | M4 | R4.1, RG.6
test('T-146 assign to me through the form shows the success message, the assigned agent and the history entry', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $serviceRequest = submitRequest($this->riley);
    $this->travel(5)->minutes();
    $this->actingAs($this->avery);

    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();
    $form = html($page)->filter('main form')->reduce(fn (Crawler $form): bool => $form->attr('action') === route('requests.assignee.update', $serviceRequest));

    // The button names the request after its visible label (S6), and its PUT form
    // posts only form_id assign-to-me (DP-08): no note and no take_over_from.
    expect($form)->toHaveCount(1)
        ->and($form->filter('button')->text())->toBe("Assign to Me ({$serviceRequest->number})")
        ->and($form->attr('method'))->toBe('POST')
        ->and(DetailPage::hiddenFields($form))->toBe(['_method' => 'PUT', 'form_id' => 'assign-to-me'])
        ->and($form->filter('textarea, select, input:not([type="hidden"])'))->toHaveCount(0);

    DetailPage::submit($this, $page, 'Assign to Me')->assertRedirect(route('requests.show', $serviceRequest));

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());
    $message = $page->filter('main > .message--success');

    expect(visibleText($message))->toBe("{$serviceRequest->number} is now assigned to you.")
        ->and($message->attr('tabindex'))->toBe('-1')
        ->and($message->attr('autofocus'))->not->toBeNull()
        ->and($page->filter('main > .error-summary'))->toHaveCount(0)
        ->and(DetailPage::details($page))->toMatchArray([
            'State' => 'New',
            'Assigned Agent' => 'Avery Agent (you)',
            'Assigned' => '1 Dec 2026, 9:05 a.m.',
        ])
        ->and($page->filter('#request-status .request-status__line')->text())->toBe('Assigned to you. Start work when you are ready.')
        ->and(DetailPage::history($page))->toHaveCount(2)
        ->and(DetailPage::history($page)[1])->toBe([
            'meta' => 'Avery Agent | Agent | 1 Dec 2026, 9:05 a.m.',
            'sentence' => 'Assigned the request to themselves.',
            'note' => null,
        ])
        // Assign to Me is done; Start Work remains.
        ->and(DetailPage::offered($page))->toBe(['change:in_progress']);

    expect($serviceRequest->refresh()->assigned_agent_id)->toBe($this->avery->id)
        ->and($serviceRequest->state)->toBe(ServiceRequestState::New);
})->group('f4', 'f6');

// T-147 | Should | M4 | R6.3
// Each note-required change, sent with a blank note from its own form (the S6
// shared note or the S4 reopen form): the rule's message beside that form's
// Note and in the error summary, nothing written, and the form refilled with
// what was sent, so only that form shows the error.
test('T-147 a note-required change without a note shows the message beside the note and writes nothing', function (string $state, string $viewer, string $button, string $field, string $message) {
    $serviceRequest = DetailPage::arrange($state, true, $this->riley, $this->avery);
    $this->actingAs($viewer === 'requester' ? $this->riley : $this->avery);
    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();

    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    DetailPage::submit($this, $page, $button, ['note' => "   \n  "])->assertRedirect(route('requests.show', $serviceRequest));

    expect(snapshot($serviceRequest))->toBe($before);

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());
    $textarea = $page->filter("#{$field}");

    expect($page->filter('title')->text())->toStartWith('Error: ')
        ->and($page->filter('main > .error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]))->toBe([["#{$field}", $message]])
        ->and(visibleText($page->filter("#{$field}-error")))->toBe($message)
        ->and($page->filter("#{$field}-error .visually-hidden")->text())->toBe('Error:')
        ->and($textarea->attr('aria-invalid'))->toBe('true')
        ->and($textarea->attr('aria-describedby'))->toBe("{$field}-hint {$field}-error")
        ->and($textarea->text(null, false))->toBe('')
        ->and($page->filter('main .field__error'))->toHaveCount(1)
        ->and($page->filter('main .unsaved-note'))->toHaveCount(0);
})->with([
    'put on hold, shared note' => ['in_progress', 'agent', 'Put on Hold', 'note', 'Enter a note explaining why the request is on hold.'],
    'resolve request, shared note' => ['in_progress', 'agent', 'Resolve Request', 'note', 'Enter a note explaining what was done to resolve the request.'],
    'reopen request, reopen form' => ['resolved', 'requester', 'Reopen Request', 'reopen-note', 'Enter a note explaining what is still not working.'],
])->group('f6');

// T-147 | Should | M4 | R6.3
// Positive control: the same change with a note succeeds, and the note is stored
// and shown as typed, line breaks kept.
test('T-147 the same change with a note succeeds and shows the note', function () {
    $serviceRequest = DetailPage::arrange('in_progress', true, $this->riley, $this->avery);
    $this->actingAs($this->avery);
    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();

    DetailPage::submit($this, $page, 'Put on Hold', ['note' => "Waiting for a part.\r\nIt ships on Friday."])
        ->assertRedirect(route('requests.show', $serviceRequest));

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());

    expect(visibleText($page->filter('main > .message--success')))->toBe("{$serviceRequest->number} is now on hold.")
        ->and(array_slice(DetailPage::history($page), -1)[0])->toMatchArray([
            'sentence' => 'Changed the state from In Progress to On Hold.',
            'note' => "Waiting for a part.\nIt ships on Friday.",
        ]);
})->group('f6');

// T-156 | Should | M4 | R5.6
// The page still shows In Progress, but the request was put on hold in another
// tab: Resolve Request is refused with the stale message, nothing is written,
// and the typed note is refilled in the shared form, which the On Hold page
// still has. Positive control: the change the page now offers succeeds.
test('T-156 a stale page shows the stale message and refills the typed note', function () {
    $serviceRequest = DetailPage::arrange('in_progress', true, $this->riley, $this->avery);
    $this->actingAs($this->avery);
    $stalePage = $this->get(route('requests.show', $serviceRequest))->assertOk();

    transition($serviceRequest, $this->avery, ServiceRequestState::OnHold, 'Waiting for the vendor.');
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    DetailPage::submit($this, $stalePage, 'Resolve Request', ['note' => 'Replaced the network card.'])
        ->assertRedirect(route('requests.show', $serviceRequest));

    expect(snapshot($serviceRequest))->toBe($before);

    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();
    $crawler = html($page);

    expect($crawler->filter('main > .error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]))->toBe([
        ['#request-status', "{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now On Hold. Check the latest details, then try again."],
    ])
        ->and($crawler->filter('#request-status .badge__text')->text())->toBe('On Hold')
        ->and($crawler->filter('#note')->text(null, false))->toBe('Replaced the network card.')
        ->and($crawler->filter('main .unsaved-note'))->toHaveCount(0)
        ->and(DetailPage::offered($crawler))->toBe(['change:in_progress']);

    DetailPage::submit($this, $page, 'Resume Work', ['note' => ''])->assertRedirect(route('requests.show', $serviceRequest));

    expect(visibleText(html($this->get(route('requests.show', $serviceRequest)))->filter('main > .message--success')))
        ->toBe("{$serviceRequest->number} moved from On Hold to In Progress.");
})->group('f5');

// T-156 | Should | M4 | R5.6
// The S4 wireframe's rejected change: the request was closed while the reopen
// note was being typed, so the reopen form is gone and the note is shown as
// text below the status line, ready to copy.
test('T-156 a stale page whose form is gone shows the typed note as text', function () {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);
    $this->actingAs($this->riley);
    $stalePage = $this->get(route('requests.show', $serviceRequest))->assertOk();

    transition($serviceRequest, $this->avery, ServiceRequestState::Closed);
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    DetailPage::submit($this, $stalePage, 'Reopen Request', ['note' => "The service counter could not take it today.\nWhere else can I drop it off?"])
        ->assertRedirect(route('requests.show', $serviceRequest));

    expect(snapshot($serviceRequest))->toBe($before);

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());
    $unsaved = $page->filter('main .unsaved-note');

    expect($page->filter('main > .error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]))->toBe([
        ['#request-status', "{$serviceRequest->number} changed while you were viewing it, so your change was not made. It is now Closed. Check the latest details, then try again."],
    ])
        ->and($page->filter('main section.request-actions'))->toHaveCount(0)
        ->and($page->filter('main textarea'))->toHaveCount(0)
        ->and($unsaved->filter('.unsaved-note__label')->text())->toBe('Your note was not saved. Copy it if you still need it:')
        ->and($unsaved->filter('.note-text')->text(null, false))->toBe("The service counter could not take it today.\nWhere else can I drop it off?")
        // Directly below the status line, before Latest Note and Details.
        ->and($page->filter('#request-status + .unsaved-note'))->toHaveCount(1);
})->group('f5');

// T-199 | Should | M4 | R4.9, RG.6
// The brief's row 1: Start Work on an unassigned request assigns it to the
// agent who starts it, so History records the assignment, then the state change.
test('T-199 start work on an unassigned request through the form assigns it and starts it', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $serviceRequest = submitRequest($this->riley);
    $this->travel(5)->minutes();
    $this->actingAs($this->avery);

    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();
    $startWork = html($page)->filter('main')->selectButton('Start Work');

    // Start Work is the primary button, and its hint says it assigns the request.
    expect($startWork->attr('class'))->toBe('button button--primary')
        ->and(html($page)->filter('#'.$startWork->attr('aria-describedby'))->text())->toBe('Starting work assigns this request to you.')
        ->and(html($page)->filter('main')->selectButton('Assign to Me')->attr('class'))->toBe('button button--secondary');

    DetailPage::submit($this, $page, 'Start Work')->assertRedirect(route('requests.show', $serviceRequest));

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());

    expect(visibleText($page->filter('main > .message--success')))->toBe("{$serviceRequest->number} is now assigned to you and in progress.")
        ->and(DetailPage::details($page))->toMatchArray([
            'State' => 'In Progress',
            'Assigned Agent' => 'Avery Agent (you)',
            'Assigned' => '1 Dec 2026, 9:05 a.m.',
        ])
        ->and(array_slice(DetailPage::history($page), 1))->toBe([
            ['meta' => 'Avery Agent | Agent | 1 Dec 2026, 9:05 a.m.', 'sentence' => 'Assigned the request to themselves.', 'note' => null],
            ['meta' => 'Avery Agent | Agent | 1 Dec 2026, 9:05 a.m.', 'sentence' => 'Changed the state from New to In Progress.', 'note' => null],
        ]);
})->group('f4', 'f5', 'f6');
