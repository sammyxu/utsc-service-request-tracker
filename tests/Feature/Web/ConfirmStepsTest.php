<?php

declare(strict_types=1);

use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\DetailPage;
use Tests\Support\LayoutPages;
use Tests\Support\PageShell;

/*
| S7 Confirm Steps: Close Request (the assigned agent), Confirm Resolution (the
| requester) and Take Over (another agent). Each step is opened from its
| trigger on the detail page and confirmed through its own form.
*/

beforeEach(function () {
    $this->riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $this->avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $this->alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
});

// T-155 | Should | M4 | R4.4, R5.1
// From the detail page's trigger to the step: its copy (S7), and a form that
// posts to_state, expected_state, form_id "confirm-closed" and the optional note
// "close-note" to requests.transitions.store, danger "Yes" first, then Go Back.
test('T-155 the close request and confirm resolution steps render and post the right fields', function (string $viewer, string $trigger, array $copy) {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);
    $number = $serviceRequest->number;
    $this->actingAs($viewer === 'requester' ? $this->riley : $this->avery);

    $step = DetailPage::submit($this, $this->get(route('requests.show', $serviceRequest)), $trigger)->assertOk();
    $page = html($step);
    $form = $page->filter('main form');
    $note = $form->filter('textarea');

    expect($page->filter('title')->text())->toBe(str_replace(':number', $number, $copy['title']).' | Campus IT Service Request Tracker')
        ->and($page->filter('main .back-link')->text())->toBe("Back to {$number}")
        ->and($page->filter('main .back-link')->attr('href'))->toBe(route('requests.show', $serviceRequest))
        ->and(visibleText($page->filter('main .eyebrow')))->toBe("{$number} | My laptop will not connect to the Wi-Fi")
        ->and($page->filter('main h1')->text())->toBe($copy['heading'])
        ->and($page->filter('main .confirm-step__body')->text())->toBe(str_replace(':number', $number, $copy['body']))
        ->and($form)->toHaveCount(1)
        ->and($form->attr('method'))->toBe('POST')
        ->and($form->attr('action'))->toBe(route('requests.transitions.store', $serviceRequest))
        ->and(DetailPage::hiddenFields($form))->toBe(['to_state' => 'closed', 'expected_state' => 'resolved', 'form_id' => 'confirm-closed'])
        ->and($note->attr('id'))->toBe('close-note')
        ->and($note->attr('name'))->toBe('note')
        ->and($note->attr('autofocus'))->toBeNull()
        ->and($page->filter('label[for="close-note"]')->text())->toBe($copy['field'])
        ->and($page->filter('#close-note-hint')->text())->toBe($copy['hint'])
        ->and($form->filter('.button-group > *')->each(fn (Crawler $control): array => [$control->nodeName(), $control->text(), (string) $control->attr('class')]))->toBe([
            ['button', $copy['button'], 'button button--danger'],
            ['a', 'Go Back', 'button-group__link'],
        ])
        ->and($form->filter('.button-group a')->attr('href'))->toBe(route('requests.show', $serviceRequest));
})->with([
    'close request, assigned agent' => ['agent', 'Close Request', [
        'title' => 'Close :number?',
        'heading' => 'Close This Request?',
        'body' => ':number will be closed. Closed requests cannot be reopened.',
        'field' => 'Closing Note (Optional)',
        'hint' => 'The requester can see this note. Up to 2,000 characters.',
        'button' => 'Yes, Close Request',
    ]],
    'confirm resolution, requester' => ['requester', 'Confirm Resolution', [
        'title' => 'Confirm Resolution of :number?',
        'heading' => 'Confirm the Resolution?',
        'body' => 'Confirming the resolution closes :number. If the problem comes back, you will need to submit a new request.',
        'field' => 'Anything to Add? (Optional)',
        'hint' => 'The agent can see this note. Up to 2,000 characters.',
        'button' => 'Yes, Confirm Resolution',
    ]],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
test('T-155 the take over step renders and posts the right fields', function () {
    $serviceRequest = DetailPage::arrange('in_progress', true, $this->riley, $this->alex);
    $number = $serviceRequest->number;
    $this->actingAs($this->avery);

    $page = html(DetailPage::submit($this, $this->get(route('requests.show', $serviceRequest)), 'Take Over')->assertOk());
    $form = $page->filter('main form');

    expect($page->filter('title')->text())->toBe("Take Over {$number}? | Campus IT Service Request Tracker")
        ->and($page->filter('main .back-link')->text())->toBe("Back to {$number}")
        ->and(visibleText($page->filter('main .eyebrow')))->toBe("{$number} | My laptop will not connect to the Wi-Fi")
        ->and($page->filter('main h1')->text())->toBe('Take Over This Request?')
        ->and($page->filter('main .confirm-step__body')->text())->toBe("{$number} is assigned to Alex Agent. Taking over assigns it to you and is recorded in the history.")
        ->and($form->attr('method'))->toBe('POST')
        ->and($form->attr('action'))->toBe(route('requests.assignee.update', $serviceRequest))
        ->and(DetailPage::hiddenFields($form))->toBe(['_method' => 'PUT', 'take_over_from' => (string) $this->alex->id, 'form_id' => 'take-over'])
        ->and($form->filter('textarea')->attr('id'))->toBe('take-over-note')
        ->and($page->filter('label[for="take-over-note"]')->text())->toBe('Note (Optional)')
        ->and($page->filter('#take-over-note-hint')->text())->toBe('The requester can see this note. Up to 2,000 characters.')
        ->and($form->filter('.button-group > *')->each(fn (Crawler $control): string => $control->text()))->toBe(['Yes, Take Over', 'Go Back'])
        ->and($form->filter('button')->attr('class'))->toBe('button button--danger');
})->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// Only a change into a final state has a confirm step. Positive control: the
// same viewer opens the step for Closed.
test('T-155 a confirm step for a state that is not final is not found', function (string $state) {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);
    $this->actingAs($this->riley);

    $this->get(route('requests.transitions.confirm', [$serviceRequest, 'closed']))->assertOk();

    $page = html($this->get("/requests/{$serviceRequest->id}/transitions/{$state}")->assertNotFound());

    expect($page->filter('main h1')->text())->toBe('Page Not Found');
})->with([
    'new' => ['new'],
    'in progress, offered on the page' => ['in_progress'],
    'on hold' => ['on_hold'],
    'resolved, the current state' => ['resolved'],
    'unknown code, as there is no cancellation (A-24)' => ['cancelled'],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// Validation errors from a confirm step come back to that step (form_id), with
// the message on its note field, the typed text kept and "Error: " in the title.
// Positive control: a note of exactly 2,000 characters goes through.
test('T-155 a note over 2,000 characters returns to the confirm step with its message', function (string $viewer, string $trigger, string $confirm, string $field, string $title) {
    $holder = $viewer === 'other agent' ? $this->alex : $this->avery;
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $holder);
    $this->actingAs($viewer === 'requester' ? $this->riley : $this->avery);
    $stepUrl = $trigger === 'Take Over'
        ? route('requests.assignee.confirm', $serviceRequest)
        : route('requests.transitions.confirm', [$serviceRequest, 'closed']);

    $step = DetailPage::submit($this, $this->get(route('requests.show', $serviceRequest)), $trigger)->assertOk();
    $tooLong = str_repeat('a', 1999)."\r\nb";
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    DetailPage::submit($this, $step, $confirm, ['note' => $tooLong])->assertRedirect($stepUrl);

    expect(snapshot($serviceRequest))->toBe($before);

    $page = html($this->get($stepUrl)->assertOk());

    expect($page->filter('title')->text())->toBe('Error: '.str_replace(':number', $serviceRequest->number, $title).' | Campus IT Service Request Tracker')
        ->and($page->filter('main > .error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]))->toBe([["#{$field}", 'Note must be 2,000 characters or fewer.']])
        ->and(visibleText($page->filter("#{$field}-error")))->toBe('Note must be 2,000 characters or fewer.')
        ->and($page->filter("#{$field}")->attr('aria-invalid'))->toBe('true')
        ->and($page->filter("#{$field}")->text(null, false))->toBe(str_repeat('a', 1999)."\nb");

    // Positive control: 2,000 characters is the limit, and it passes.
    $step = $this->get($stepUrl)->assertOk();

    DetailPage::submit($this, $step, $confirm, ['note' => str_repeat('a', 2000)])->assertRedirect(route('requests.show', $serviceRequest));

    expect(snapshot($serviceRequest)['history_count'])->toBe($before['history_count'] + 1);
})->with([
    'close request' => ['assigned agent', 'Close Request', 'Yes, Close Request', 'close-note', 'Close :number?'],
    'confirm resolution' => ['requester', 'Confirm Resolution', 'Yes, Confirm Resolution', 'close-note', 'Confirm Resolution of :number?'],
    'take over' => ['other agent', 'Take Over', 'Yes, Take Over', 'take-over-note', 'Take Over :number?'],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// A step opened, then overtaken (after Back or a reload): the detail page with
// the information message, in place of a step that no longer applies.
test('T-155 a confirm step that is no longer available redirects with its information message', function (Closure $arrange, Closure $overtake, string $viewer, string $step, string $message) {
    /** @var ServiceRequest $serviceRequest */
    $serviceRequest = $arrange->call($this);
    $url = $step === 'take over'
        ? route('requests.assignee.confirm', $serviceRequest)
        : route('requests.transitions.confirm', [$serviceRequest, 'closed']);
    $this->actingAs($this->{$viewer});

    // Positive control: the step opens while it applies.
    $this->get($url)->assertOk();

    $overtake->call($this, $serviceRequest);

    $this->get($url)->assertRedirect(route('requests.show', $serviceRequest));

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());

    expect(visibleText($page->filter('main > .message--information')))->toBe(str_replace(':number', $serviceRequest->number, $message))
        ->and($page->filter('main > .message--information .visually-hidden')->text())->toBe('Information:');
})->with([
    'confirm resolution, closed by the agent meanwhile' => [
        fn () => DetailPage::arrange('resolved', true, $this->riley, $this->avery),
        fn (ServiceRequest $serviceRequest) => transition($serviceRequest, $this->avery, ServiceRequestState::Closed),
        'riley', 'close', ':number is now Closed, so that change is no longer available.',
    ],
    'close request, reopened by the requester meanwhile' => [
        fn () => DetailPage::arrange('resolved', true, $this->riley, $this->avery),
        fn (ServiceRequest $serviceRequest) => transition($serviceRequest, $this->riley, ServiceRequestState::InProgress, 'It is still broken.'),
        'avery', 'close', ':number is now In Progress, so that change is no longer available.',
    ],
    'take over, taken over in another tab' => [
        fn () => DetailPage::arrange('in_progress', true, $this->riley, $this->alex),
        fn (ServiceRequest $serviceRequest) => assignToMe($serviceRequest, $this->avery, $this->alex->id),
        'avery', 'take over', ':number is no longer assigned to another agent, so there is nothing to take over.',
    ],
    'take over, closed meanwhile' => [
        fn () => DetailPage::arrange('resolved', true, $this->riley, $this->alex),
        fn (ServiceRequest $serviceRequest) => transition($serviceRequest, $this->riley, ServiceRequestState::Closed),
        'avery', 'take over', ':number is now Closed, so that change is no longer available.',
    ],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// The same steps as dialogs (07 Post-Must Queue, item 2). Each trigger names its
// dialog, and the detail page carries it after <main>, in a template that
// confirm-dialog.js clones: the confirm page's heading (an H2 that takes focus),
// body, form, fields and copy, and a Go Back that closes the dialog. The trigger
// still opens the page without JavaScript, and the dialog's form posts as the
// page's does: a note over 2,000 characters returns to the confirm page, and a
// valid one makes the change.
test('T-155 the detail page carries each confirm step as a dialog with the confirm page form', function (string $viewer, string $trigger, string $dialogId, string $success) {
    $holder = $viewer === 'other agent' ? $this->alex : $this->avery;
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $holder);
    $this->actingAs($viewer === 'requester' ? $this->riley : $this->avery);
    $detailUrl = route('requests.show', $serviceRequest);
    $stepUrl = $trigger === 'Take Over'
        ? route('requests.assignee.confirm', $serviceRequest)
        : route('requests.transitions.confirm', [$serviceRequest, 'closed']);

    $page = html($this->get($detailUrl)->assertOk());
    $step = html($this->get($stepUrl)->assertOk());
    $opener = $page->filter("main form[data-confirm-dialog=\"{$dialogId}\"]");
    $template = $page->filter("body > template#{$dialogId}-template");
    $dialog = $template->filter("dialog#{$dialogId}");
    $form = $dialog->filter('form');
    $stepForm = $step->filter('main form');
    $noteId = (string) $stepForm->filter('textarea')->attr('id');
    $yes = $stepForm->filter('button')->text();

    // The trigger still opens the confirm page, and the dialog and script come with it.
    expect($opener)->toHaveCount(1)
        ->and($opener->attr('method'))->toBe('GET')
        ->and($opener->attr('action'))->toBe($stepUrl)
        ->and($opener->filter('button')->text())->toBe($trigger)
        ->and($page->filter('main template, main dialog'))->toHaveCount(0)
        ->and($template)->toHaveCount(1)
        ->and($page->filter('script[src="'.asset('js/confirm-dialog.js').'"]'))->toHaveCount(1)
        // The dialog is named by its H2, which takes initial focus.
        ->and($dialog)->toHaveCount(1)
        ->and($dialog->attr('aria-labelledby'))->toBe("{$dialogId}-title")
        ->and($dialog->filter("h2#{$dialogId}-title")->text())->toBe($step->filter('main h1')->text())
        ->and($dialog->filter('h2')->attr('tabindex'))->toBe('-1')
        ->and($dialog->filter('h2')->attr('autofocus'))->not->toBeNull()
        ->and($dialog->filter('h1'))->toHaveCount(0)
        ->and($dialog->filter('.confirm-step__body')->text())->toBe($step->filter('main .confirm-step__body')->text())
        // Its form is the confirm page's form: target, method, token, fields and copy.
        ->and($form)->toHaveCount(1)
        ->and($form->attr('method'))->toBe('POST')
        ->and($form->attr('action'))->toBe($stepForm->attr('action'))
        ->and($form->filter('input[name="_token"]')->attr('value'))->toBe($stepForm->filter('input[name="_token"]')->attr('value'))
        ->and(DetailPage::hiddenFields($form))->toBe(DetailPage::hiddenFields($stepForm))
        ->and($form->filter('textarea')->attr('id'))->toBe($noteId)
        ->and($form->filter('textarea')->attr('name'))->toBe('note')
        ->and($dialog->filter("label[for=\"{$noteId}\"]")->text())->toBe($step->filter("label[for=\"{$noteId}\"]")->text())
        ->and($dialog->filter("#{$noteId}-hint")->text())->toBe($step->filter("#{$noteId}-hint")->text())
        // Yes first, in the danger style; Go Back closes the dialog and sends nothing.
        ->and($form->filter('.button-group > *')->each(fn (Crawler $control): array => [$control->nodeName(), $control->text(), (string) $control->attr('class'), $control->attr('formmethod')]))->toBe([
            ['button', $yes, 'button button--danger', null],
            ['button', 'Go Back', 'button button--secondary', 'dialog'],
        ]);

    // The dialog as confirm-dialog.js places it in the page, cloned out of its
    // template (a form inside a template has no fields until then).
    $placed = new Crawler('<!DOCTYPE html><html><body>'.$dialog->outerHtml().'</body></html>', 'http://localhost');
    $post = function (string $note) use ($placed, $yes) {
        $submitted = $placed->selectButton($yes)->form(['note' => $note]);

        return $this->call($submitted->getMethod(), $submitted->getUri(), $submitted->getPhpValues());
    };
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    $post(str_repeat('a', 2001))->assertRedirect($stepUrl);

    expect(snapshot($serviceRequest))->toBe($before)
        ->and(visibleText(html($this->get($stepUrl)->assertOk())->filter("#{$noteId}-error")))->toBe('Note must be 2,000 characters or fewer.');

    // Positive control: a valid note goes through, with the step's success message.
    $post('Done, thank you.')->assertRedirect($detailUrl);

    expect(visibleText(html($this->get($detailUrl)->assertOk())->filter('main > .message--success')))->toBe(str_replace(':number', $serviceRequest->number, $success))
        ->and(snapshot($serviceRequest)['history_count'])->toBe($before['history_count'] + 1);
})->with([
    'close request, assigned agent' => ['assigned agent', 'Close Request', 'confirm-closed-dialog', ':number is now closed.'],
    'confirm resolution, requester' => ['requester', 'Confirm Resolution', 'confirm-closed-dialog', 'Thanks for confirming. :number is now closed.'],
    'take over, another agent' => ['other agent', 'Take Over', 'take-over-dialog', ':number is now assigned to you instead of Alex Agent.'],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// The dialogs and confirm-dialog.js come only with a confirm-step trigger.
// Positive control: the assigned agent's page for a Resolved request has both.
test('T-155 a page without a confirm step trigger has no confirm dialog or its script', function (string $state, bool $assigned, string $viewer, string $page) {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);
    $this->actingAs($this->avery);

    expect(html($this->get(route('requests.show', $serviceRequest))->assertOk())->filter('body > template#confirm-closed-dialog-template, script[src$="/js/confirm-dialog.js"]'))->toHaveCount(2);

    $serviceRequest = DetailPage::arrange($state, $assigned, $this->riley, $this->avery);
    $this->actingAs($viewer === 'requester' ? $this->riley : $this->avery);
    $url = $page === 'confirm step'
        ? route('requests.transitions.confirm', [$serviceRequest, 'closed'])
        : route('requests.show', $serviceRequest);
    $html = html($this->get($url)->assertOk());

    expect($html->filter('template, dialog:not(#session-timeout), script[src$="/js/confirm-dialog.js"]'))->toHaveCount(0)
        ->and($html->filter('dialog#session-timeout'))->toHaveCount(1);
})->with([
    'new, unassigned, an agent: Start Work and Assign to Me' => ['new', false, 'agent', 'detail'],
    'in progress, the assigned agent: changes on the page only' => ['in_progress', true, 'agent', 'detail'],
    'in progress, the requester: no actions' => ['in_progress', true, 'requester', 'detail'],
    'closed, the assigned agent: the final-state notice' => ['closed', true, 'agent', 'detail'],
    'the confirm step itself' => ['resolved', true, 'requester', 'confirm step'],
])->group('f4', 'f5');

// T-158 | Should | M4 | R4.4
test('T-158 take over through the confirm step reassigns the request with the success message', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $serviceRequest = DetailPage::arrange('in_progress', true, $this->riley, $this->alex);
    $this->travel(5)->minutes();
    $this->actingAs($this->avery);

    $step = DetailPage::submit($this, $this->get(route('requests.show', $serviceRequest)), 'Take Over')->assertOk();

    DetailPage::submit($this, $step, 'Yes, Take Over', ['note' => 'Taking over while Alex is away this week.'])
        ->assertRedirect(route('requests.show', $serviceRequest));

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());

    expect(visibleText($page->filter('main > .message--success')))->toBe("{$serviceRequest->number} is now assigned to you instead of Alex Agent.")
        ->and(DetailPage::details($page))->toMatchArray([
            'State' => 'In Progress',
            'Assigned Agent' => 'Avery Agent (you)',
            'Assigned' => '1 Dec 2026, 9:05 a.m.',
        ])
        ->and(array_slice(DetailPage::history($page), -1))->toBe([[
            'meta' => 'Avery Agent | Agent | 1 Dec 2026, 9:05 a.m.',
            'sentence' => 'Took over the request from Alex Agent.',
            'note' => 'Taking over while Alex is away this week.',
        ]])
        // The request is Avery's now: the state changes, and no Take Over.
        ->and(DetailPage::offered($page))->toBe(['change:on_hold', 'change:resolved']);

    expect($serviceRequest->refresh()->assigned_agent_id)->toBe($this->avery->id);
})->group('f4');

// T-159 | Should | M4 | R5.1
test('T-159 the requester confirms a resolution through its confirm step', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);
    $this->travel(5)->minutes();
    $this->actingAs($this->riley);

    $step = DetailPage::submit($this, $this->get(route('requests.show', $serviceRequest)), 'Confirm Resolution')->assertOk();

    DetailPage::submit($this, $step, 'Yes, Confirm Resolution', ['note' => 'Works now, thank you.'])
        ->assertRedirect(route('requests.show', $serviceRequest));

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());

    expect(visibleText($page->filter('main > .message--success')))->toBe("Thanks for confirming. {$serviceRequest->number} is now closed.")
        ->and($page->filter('#request-status .badge__text')->text())->toBe('Closed')
        ->and(array_slice(DetailPage::history($page), -1)[0])->toMatchArray([
            'meta' => 'Riley Requester | Requester | 1 Dec 2026, 9:05 a.m.',
            'sentence' => 'Changed the state from Resolved to Closed.',
            'note' => 'Works now, thank you.',
        ])
        ->and(DetailPage::details($page)['Closed'])->toBe('1 Dec 2026, 9:05 a.m.')
        ->and(DetailPage::offered($page))->toBe([]);

    expect($serviceRequest->refresh()->state)->toBe(ServiceRequestState::Closed);
})->group('f5');

// T-159 | Should | M4 | R5.1
// Reopen Request needs a reason: refused without one (nothing written), then
// accepted with one, keeping the assigned agent.
test('T-159 the requester reopens a resolved request with a note', function () {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);
    $this->actingAs($this->riley);
    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();

    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    DetailPage::submit($this, $page, 'Reopen Request')->assertRedirect(route('requests.show', $serviceRequest));

    expect(snapshot($serviceRequest))->toBe($before);

    $page = $this->get(route('requests.show', $serviceRequest))->assertOk();

    expect(visibleText(html($page)->filter('#reopen-note-error')))->toBe('Enter a note explaining what is still not working.');

    DetailPage::submit($this, $page, 'Reopen Request', ['note' => 'It still crashes when I open PDF attachments.'])
        ->assertRedirect(route('requests.show', $serviceRequest));

    $page = html($this->get(route('requests.show', $serviceRequest))->assertOk());

    expect(visibleText($page->filter('main > .message--success')))->toBe("{$serviceRequest->number} has been reopened and is back in progress.")
        ->and(DetailPage::details($page))->toMatchArray(['State' => 'In Progress', 'Assigned Agent' => 'Avery Agent'])
        ->and(array_slice(DetailPage::history($page), -1)[0])->toMatchArray([
            'sentence' => 'Changed the state from Resolved to In Progress.',
            'note' => 'It still crashes when I open PDF attachments.',
        ])
        ->and($page->filter('#request-status .request-status__line')->text())->toBe('Avery Agent is working on this request.');

    expect($serviceRequest->refresh()->state)->toBe(ServiceRequestState::InProgress)
        ->and($serviceRequest->assigned_agent_id)->toBe($this->avery->id)
        ->and($serviceRequest->resolved_at)->toBeNull();
})->group('f5');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
// The shared shell on the three S7 steps, on the seeded requests the Guided
// Tour uses.
test('T-151 the page shell is in place on the confirm steps', function (string $email, string $uri, string $title, array $viewer) {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(User::query()->where('email', $email)->sole());

    PageShell::assert($this->get($uri), 200, $title, $viewer);
})->with([
    'confirm resolution' => ['riley.requester@example.com', '/requests/13/transitions/closed', 'Confirm Resolution of SR-0013?', LayoutPages::REQUESTER],
    'close request' => ['avery.agent@example.com', '/requests/10/transitions/closed', 'Close SR-0010?', LayoutPages::AGENT],
    'take over' => ['avery.agent@example.com', '/requests/15/assignee/take-over', 'Take Over SR-0015?', LayoutPages::AGENT],
])->group('f1', 'f3');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 a confirm step that came back with an error keeps the page shell', function () {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(User::query()->where('email', 'riley.requester@example.com')->sole());

    DetailPage::submit($this, $this->get('/requests/13/transitions/closed'), 'Yes, Confirm Resolution', ['note' => str_repeat('a', 2001)])
        ->assertRedirect('/requests/13/transitions/closed');

    PageShell::assert($this->get('/requests/13/transitions/closed'), 200, 'Error: Confirm Resolution of SR-0013?', LayoutPages::REQUESTER);
})->group('f1', 'f3');
