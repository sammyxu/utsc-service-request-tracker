<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Lifecycle\TransitionRule;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ConfirmStep;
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

    // One of Riley's requests, Resolved, with the viewer of one of its three
    // confirm steps signed in: the requester (Confirm Resolution), its assigned
    // agent Avery (Close Request), or Avery as another agent while Alex holds it
    // (Take Over). Returns the request and the step's confirm page.
    $this->arrangeStep = function (string $viewer): array {
        $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $viewer === 'other agent' ? $this->alex : $this->avery);
        $this->actingAs($viewer === 'requester' ? $this->riley : $this->avery);

        return [$serviceRequest, $viewer === 'other agent'
            ? route('requests.assignee.confirm', $serviceRequest)
            : route('requests.transitions.confirm', [$serviceRequest, 'closed'])];
    };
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
    [$serviceRequest, $stepUrl] = ($this->arrangeStep)($viewer);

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
// The same steps as dialogs on the detail page (07 Post-Must Queue, item 2).
// Each trigger is still a GET form to its confirm page, described by its hint,
// and its data-confirm-dialog names the step's dialog. The page carries that
// dialog after <main>, in a template for confirm-dialog.js, with the script: the
// confirm page's heading (an H2 that names the dialog and takes focus), body,
// form, fields and copy, an empty note, and a Go Back that closes the dialog.
// Placed in the page, its form posts as the page's does: a note over 2,000
// characters returns to the confirm page, and a valid one makes the change.
test('T-155 the detail page carries each confirm step as a dialog with the confirm page form', function (string $viewer, string $trigger, string $dialogId, ?string $hintId, array $hints, string $success) {
    [$serviceRequest, $stepUrl] = ($this->arrangeStep)($viewer);
    $detailUrl = route('requests.show', $serviceRequest);

    $detail = $this->get($detailUrl)->assertOk();
    $page = html($detail);
    $step = html($this->get($stepUrl)->assertOk());
    $opener = $page->filter("main form[data-confirm-dialog=\"{$dialogId}\"]");
    $dialog = $page->filter("body > template > dialog#{$dialogId}");
    $form = $dialog->filter('form');
    $note = $form->filter('textarea');
    $stepForm = $step->filter('main form');
    $noteId = (string) $stepForm->filter('textarea')->attr('id');
    $yes = $stepForm->filter('button')->text();

    // The trigger still opens the confirm page, and its hint describes it.
    expect($opener)->toHaveCount(1)
        ->and($opener->attr('method'))->toBe('GET')
        ->and($opener->attr('action'))->toBe($stepUrl)
        ->and($opener->filter('button')->text())->toBe($trigger)
        ->and($opener->filter('button')->attr('aria-describedby'))->toBe($hintId)
        ->and($page->filter('main .action-hint')->each(fn (Crawler $hint): array => [$hint->attr('id'), $hint->text()]))->toBe($hints)
        // One dialog for the one trigger, outside <main>, and the script once.
        ->and($page->filter('main template, main dialog'))->toHaveCount(0)
        ->and($page->filter('body > template'))->toHaveCount(1)
        ->and($page->filter('script[src="'.asset('js/confirm-dialog.js').'"]'))->toHaveCount(1)
        // The dialog is named by its H2, which takes initial focus; no page frame.
        ->and($dialog)->toHaveCount(1)
        ->and($dialog->attr('class'))->toBe('dialog')
        ->and($dialog->attr('aria-labelledby'))->toBe("{$dialogId}-title")
        ->and($dialog->filter('h2')->each(fn (Crawler $heading): array => [$heading->attr('id'), $heading->text(), $heading->attr('tabindex'), $heading->attr('autofocus')]))->toBe([
            ["{$dialogId}-title", $step->filter('main h1')->text(), '-1', ''],
        ])
        ->and($dialog->filter('h1, .back-link, .eyebrow'))->toHaveCount(0)
        ->and($dialog->filter('.confirm-step__body')->text())->toBe($step->filter('main .confirm-step__body')->text())
        // Its form is the confirm page's form: target, method, token, fields and copy.
        ->and($form)->toHaveCount(1)
        ->and($form->attr('method'))->toBe('POST')
        ->and($form->attr('action'))->toBe($stepForm->attr('action'))
        ->and($form->filter('input[name="_token"]')->attr('value'))->toBe($stepForm->filter('input[name="_token"]')->attr('value'))
        ->and(DetailPage::hiddenFields($form))->toBe(DetailPage::hiddenFields($stepForm))
        ->and($note->attr('id'))->toBe($noteId)
        ->and($note->attr('name'))->toBe('note')
        ->and($note->attr('aria-describedby'))->toBe("{$noteId}-hint")
        ->and($note->text(null, false))->toBe('')
        ->and($dialog->filter("label[for=\"{$noteId}\"]")->text())->toBe($step->filter("label[for=\"{$noteId}\"]")->text())
        ->and($dialog->filter("#{$noteId}-hint")->text())->toBe($step->filter("#{$noteId}-hint")->text())
        // Yes first, in the danger style; Go Back closes the dialog and sends nothing.
        ->and($form->filter('.button-group > *')->each(fn (Crawler $control): array => [$control->nodeName(), $control->text(), (string) $control->attr('class'), $control->attr('formmethod')]))->toBe([
            ['button', $yes, 'button button--danger', null],
            ['button', 'Go Back', 'button button--secondary', 'dialog'],
        ]);

    $placed = DetailPage::dialog($detail, $dialogId);
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    DetailPage::submit($this, $placed, $yes, ['note' => str_repeat('a', 2001)])->assertRedirect($stepUrl);

    expect(snapshot($serviceRequest))->toBe($before)
        ->and(visibleText(html($this->get($stepUrl)->assertOk())->filter("#{$noteId}-error")))->toBe('Note must be 2,000 characters or fewer.');

    // Positive control: a valid note goes through, with the step's success message.
    DetailPage::submit($this, $placed, $yes, ['note' => 'Done, thank you.'])->assertRedirect($detailUrl);

    $page = html($this->get($detailUrl)->assertOk());

    expect(visibleText($page->filter('main > .message--success')))->toBe(str_replace(':number', $serviceRequest->number, $success))
        ->and(array_slice(DetailPage::history($page), -1)[0]['note'])->toBe('Done, thank you.')
        ->and(snapshot($serviceRequest)['history_count'])->toBe($before['history_count'] + 1);
})->with([
    'close request, assigned agent' => ['assigned agent', 'Close Request', 'confirm-closed-dialog', 'confirm-closed-hint', [
        ['confirm-closed-hint', 'Close Request opens a confirm step with its own note field.'],
    ], ':number is now closed.'],
    'confirm resolution, requester' => ['requester', 'Confirm Resolution', 'confirm-closed-dialog', 'confirm-closed-hint', [
        ['confirm-closed-hint', 'Choose this if the problem is fixed. It closes the request.'],
    ], 'Thanks for confirming. :number is now closed.'],
    'take over, another agent' => ['other agent', 'Take Over', 'take-over-dialog', null, [], ':number is now assigned to you instead of Alex Agent.'],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// A dialog opened on a page that has since gone stale is refused as its page
// would be: another agent took the request over meanwhile, so 409 and nothing
// written. The detail page then shows the error and the typed note below the
// status line, and its dialog offers the step for the request as it now
// stands: Take Over from the new holder, with an empty note and no error.
// Positive control: that dialog takes the request over.
test('T-155 after a refused step the dialog shows the step for the request as it stands', function () {
    $blake = User::factory()->agent()->create(['name' => 'Blake Agent']);
    $serviceRequest = DetailPage::arrange('in_progress', true, $this->riley, $this->alex);
    $number = $serviceRequest->number;
    $detailUrl = route('requests.show', $serviceRequest);
    $this->actingAs($this->avery);
    $stale = DetailPage::dialog($this->get($detailUrl)->assertOk(), 'take-over-dialog');

    $serviceRequest = assignToMe($serviceRequest, $blake, $this->alex->id);
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    DetailPage::submit($this, $stale, 'Yes, Take Over', ['note' => 'Covering while Alex is away.'])->assertRedirect($detailUrl);

    expect(snapshot($serviceRequest))->toBe($before);

    $detail = $this->get($detailUrl)->assertOk();
    $page = html($detail);
    $dialog = $page->filter('body > template > dialog#take-over-dialog');
    $note = $dialog->filter('textarea');

    expect($page->filter('main > .error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]))->toBe([
        ['#request-status', "{$number} is now assigned to Blake Agent, so it was not taken over. Check the latest details, then try again."],
    ])
        ->and($page->filter('main .unsaved-note .note-text')->text(null, false))->toBe('Covering while Alex is away.')
        ->and(DetailPage::hiddenFields($dialog->filter('form')))->toBe(['_method' => 'PUT', 'take_over_from' => (string) $blake->id, 'form_id' => 'take-over'])
        ->and($dialog->filter('.confirm-step__body')->text())->toBe("{$number} is assigned to Blake Agent. Taking over assigns it to you and is recorded in the history.")
        ->and($note->text(null, false))->toBe('')
        ->and($note->attr('aria-invalid'))->toBeNull()
        ->and($note->attr('aria-describedby'))->toBe('take-over-note-hint')
        ->and($dialog->filter('.field__error'))->toHaveCount(0);

    DetailPage::submit($this, DetailPage::dialog($detail, 'take-over-dialog'), 'Yes, Take Over')->assertRedirect($detailUrl);

    expect(visibleText(html($this->get($detailUrl)->assertOk())->filter('main > .message--success')))->toBe("{$number} is now assigned to you instead of Blake Agent.")
        ->and($serviceRequest->refresh()->assigned_agent_id)->toBe($this->avery->id);
})->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// The dialogs and confirm-dialog.js come only with a confirm-step trigger.
// Positive control: the assigned agent's page for a Resolved request has both.
test('T-155 a page without a confirm step trigger has no confirm dialog or its script', function (string $state, bool $assigned, string $viewer, string $page) {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);
    $this->actingAs($this->avery);

    expect(html($this->get(route('requests.show', $serviceRequest))->assertOk())->filter('body > template > dialog#confirm-closed-dialog, script[src$="/js/confirm-dialog.js"]'))->toHaveCount(2);

    $serviceRequest = DetailPage::arrange($state, $assigned, $this->riley, $this->avery);
    $this->actingAs($viewer === 'requester' ? $this->riley : $this->avery);
    $url = $page === 'confirm step'
        ? route('requests.transitions.confirm', [$serviceRequest, 'closed'])
        : route('requests.show', $serviceRequest);
    $html = html($this->get($url)->assertOk());

    expect($html->filter('template, dialog:not(#session-timeout), [data-confirm-dialog], script[src$="/js/confirm-dialog.js"]'))->toHaveCount(0)
        ->and($html->filter('dialog#session-timeout'))->toHaveCount(1);
})->with([
    'new, unassigned, an agent: Start Work and Assign to Me' => ['new', false, 'agent', 'detail'],
    'in progress, the assigned agent: changes on the page only' => ['in_progress', true, 'agent', 'detail'],
    'in progress, the requester: no actions' => ['in_progress', true, 'requester', 'detail'],
    'closed, the assigned agent: the final-state notice' => ['closed', true, 'agent', 'detail'],
    'the confirm step itself' => ['resolved', true, 'requester', 'confirm step'],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// A tampered hidden field comes back to its confirm step like any validation
// error, and the error summary links it to the step's note field, so it never
// leaves a dead link (04 API Design, Where Messages Appear). Nothing is
// written. Positive control: the same form, untampered, goes through.
test('T-155 a tampered confirm step field links its error to the note field', function (string $viewer, string $confirm, array $tampered, string $field, string $message) {
    [$serviceRequest, $stepUrl] = ($this->arrangeStep)($viewer);
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    DetailPage::submit($this, $this->get($stepUrl)->assertOk(), $confirm, $tampered)->assertRedirect($stepUrl);

    expect(snapshot($serviceRequest))->toBe($before)
        ->and(html($this->get($stepUrl)->assertOk())->filter('main > .error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]))->toBe([["#{$field}", $message]]);

    DetailPage::submit($this, $this->get($stepUrl)->assertOk(), $confirm)->assertRedirect(route('requests.show', $serviceRequest));

    expect(snapshot($serviceRequest)['history_count'])->toBe($before['history_count'] + 1);
})->with([
    'close request, to_state' => ['assigned agent', 'Yes, Close Request', ['to_state' => 'archived'], 'close-note', 'Choose a valid state: new | in_progress | on_hold | resolved | closed.'],
    'confirm resolution, expected_state' => ['requester', 'Yes, Confirm Resolution', ['expected_state' => 'archived'], 'close-note', 'Choose a valid expected state: new | in_progress | on_hold | resolved | closed.'],
    'take over, take_over_from' => ['other agent', 'Yes, Take Over', ['take_over_from' => 'Alex Agent'], 'take-over-note', 'Enter the ID of the agent you are taking over from.'],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// Only a confirm step's own form_id brings a rejected post back to its confirm
// page; any other form_id, a confirm step's posted to the other endpoint
// included, goes back to the detail page. Nothing is written. Positive
// controls: confirm-closed and take-over.
test('T-155 only a confirm step form_id returns a rejected post to its confirm page', function (string $method, mixed $formId, string $back) {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->alex);
    $pages = [
        'detail' => route('requests.show', $serviceRequest),
        'close request' => route('requests.transitions.confirm', [$serviceRequest, 'closed']),
        'take over' => route('requests.assignee.confirm', $serviceRequest),
    ];
    [$actor, $target] = $method === 'POST'
        ? [$this->riley, route('requests.transitions.store', $serviceRequest)]
        : [$this->avery, route('requests.assignee.update', $serviceRequest)];
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    $this->actingAs($actor)->call($method, $target, [
        'to_state' => 'closed',
        'expected_state' => 'resolved',
        'take_over_from' => (string) $this->alex->id,
        'form_id' => $formId,
        'note' => str_repeat('a', 2001),
    ])->assertRedirect($pages[$back]);

    expect(snapshot($serviceRequest))->toBe($before);
})->with([
    'confirm-closed, the step for Closed' => ['POST', 'confirm-closed', 'close request'],
    'change, the S6 shared form' => ['POST', 'change', 'detail'],
    'confirm-in_progress, a state that is not final' => ['POST', 'confirm-in_progress', 'detail'],
    'confirm-archived, not a state' => ['POST', 'confirm-archived', 'detail'],
    'take-over, posted as a state change' => ['POST', 'take-over', 'detail'],
    'confirm-closed inside a list' => ['POST', ['confirm-closed'], 'detail'],
    'take-over, the Take Over step' => ['PUT', 'take-over', 'take over'],
    'assign-to-me' => ['PUT', 'assign-to-me', 'detail'],
    'confirm-closed, posted as an assignment' => ['PUT', 'confirm-closed', 'detail'],
])->group('f4', 'f5');

// T-155 | Should | M4 | R4.4, R5.1
// S7's fallback copy, for a change into a final state that
// lang/en/transitions.php has no copy for (a lifecycle change, 03 Changing the
// Lifecycle): the title, heading, body, field, button and trigger hint by the
// rule's label and target state, and the note hint by role. Its form and ids
// follow the target state and action key as Close Request's do.
test('T-155 a confirm step for a change without its own copy takes the S7 fallback', function (Role $role, string $hint) {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);
    $number = $serviceRequest->number;
    $step = ConfirmStep::transition($serviceRequest, new TransitionRule(ServiceRequestState::Resolved, ServiceRequestState::Closed, $role, 'archive', 'Archive Request'));

    expect([$step->title, $step->heading, $step->body, $step->field, $step->hint, $step->button, $step->triggerLabel, $step->triggerHint])->toBe([
        "Archive Request {$number}?",
        'Archive Request?',
        "{$number} will move to Closed. No further changes can be made after that.",
        'Note (Optional)',
        $hint,
        'Yes, Archive Request',
        'Archive Request',
        'Archive Request opens a confirm step with its own note field.',
    ])
        ->and([$step->formId, $step->noteId, $step->dialogId(), $step->headingId(), $step->hintId()])->toBe(['confirm-closed', 'archive-note', 'confirm-closed-dialog', 'confirm-closed-dialog-title', 'confirm-closed-hint'])
        ->and([$step->action, $step->method, $step->pageUrl, $step->detailUrl])->toBe([
            route('requests.transitions.store', $serviceRequest),
            'POST',
            route('requests.transitions.confirm', [$serviceRequest, 'closed']),
            route('requests.show', $serviceRequest),
        ])
        ->and($step->fields)->toBe(['to_state' => 'closed', 'expected_state' => 'resolved', 'form_id' => 'confirm-closed'])
        ->and($step->anchors())->toBe(['note' => 'archive-note', 'change' => 'archive-note', 'to_state' => 'archive-note', 'expected_state' => 'archive-note', 'form_id' => 'archive-note']);
})->with([
    'an agent rule' => [Role::Agent, 'The requester can see this note. Up to 2,000 characters.'],
    'a requester rule' => [Role::Requester, 'The agent can see this note. Up to 2,000 characters.'],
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
])->group('f1', 'f3', 'f10');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 a confirm step that came back with an error keeps the page shell', function () {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(User::query()->where('email', 'riley.requester@example.com')->sole());

    DetailPage::submit($this, $this->get('/requests/13/transitions/closed'), 'Yes, Confirm Resolution', ['note' => str_repeat('a', 2001)])
        ->assertRedirect('/requests/13/transitions/closed');

    PageShell::assert($this->get('/requests/13/transitions/closed'), 200, 'Error: Confirm Resolution of SR-0013?', LayoutPages::REQUESTER);
})->group('f1', 'f3', 'f10');
