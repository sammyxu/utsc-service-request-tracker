<?php

declare(strict_types=1);

use App\Actions\SubmitServiceRequest;
use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\ServiceRequestState;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\DetailPage;
use Tests\Support\LayoutPages;
use Tests\Support\PageShell;

/*
| S4 Request Detail, Requester View and S6 Request Detail, Agent View: what
| each viewer sees on GET /requests/{id}. The changes made through the page's
| forms are in RequestActionsTest.php, the confirm steps in ConfirmStepsTest.php.
*/

beforeEach(function () {
    $this->riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $this->avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $this->alex = User::factory()->agent()->create(['name' => 'Alex Agent']);
});

// T-141 | Must | M4 | R1.5, R4.2, R3.9
// The labels of every agent control on the detail pages (S6), so none can slip
// onto the requester's page under another form.
test('T-141 requesters see no agent controls on their request', function (string $state, bool $assigned) {
    $serviceRequest = DetailPage::arrange($state, $assigned, $this->riley, $this->avery);
    $agentLabels = ['Start Work', 'Put on Hold', 'Resume Work', 'Resolve Request', 'Close Request', 'Assign to Me', 'Take Over'];

    // Positive control: an agent sees agent controls on the same request, unless it is final.
    $agent = $assigned ? $this->alex : $this->avery;
    $agentPage = html($this->actingAs($agent)->get(route('requests.show', $serviceRequest))->assertOk());

    if ($state === 'closed') {
        expect(DetailPage::offered($agentPage))->toBe([]);
    } else {
        expect(DetailPage::offered($agentPage))->toContain($assigned ? 'take_over' : 'assign_to_me');
    }

    $page = html($this->actingAs($this->riley)->get(route('requests.show', $serviceRequest))->assertOk());
    $buttons = $page->filter('main button')->each(fn (Crawler $button): string => visibleText($button));

    expect(DetailPage::offered($page))->not->toContain('assign_to_me')
        ->and(DetailPage::offered($page))->not->toContain('take_over')
        ->and($page->filter('main input[name="form_id"][value="change"]'))->toHaveCount(0)
        ->and($page->filter('main input[name="_method"]'))->toHaveCount(0)
        ->and(array_intersect($buttons, $agentLabels))->toBe([]);
})->with([
    'new, unassigned' => ['new', false],
    'new, assigned' => ['new', true],
    'in progress' => ['in_progress', true],
    'on hold' => ['on_hold', true],
    'resolved' => ['resolved', true],
    'closed' => ['closed', true],
])->group('f1', 'f3', 'f4');

// T-141 | Must | M4 | R1.5, R4.2, R3.9
test('T-141 the take over step gives a requester the 403 page with the policy message', function () {
    $serviceRequest = assignToMe(submitRequest($this->riley), $this->avery);

    // Positive control: another agent opens the step.
    $this->actingAs($this->alex)->get(route('requests.assignee.confirm', $serviceRequest))
        ->assertOk()
        ->assertSee('<h1>Take Over This Request?</h1>', false);

    $page = html($this->actingAs($this->riley)->get(route('requests.assignee.confirm', $serviceRequest))->assertForbidden());

    expect($page->filter('main h1')->text())->toBe('You Do Not Have Access to This Page')
        ->and($page->filter('main > p')->eq(1)->text())->toBe('Only agents can assign requests. If you think this is a mistake, contact IT support and quote the reference below.');

    // The form's own target refuses too, and writes nothing.
    $before = snapshot($serviceRequest);
    $this->travel(5)->minutes();

    $denied = html($this->put(route('requests.assignee.update', $serviceRequest), [
        'take_over_from' => (string) $this->avery->id,
        'form_id' => 'take-over',
    ])->assertForbidden());

    expect($denied->filter('main > p')->eq(1)->text())->toBe('Only agents can assign requests. If you think this is a mistake, contact IT support and quote the reference below.')
        ->and(snapshot($serviceRequest))->toBe($before);
})->group('f1', 'f3', 'f4');

// T-144 | Must | M4 | R4.6, R5.5
// Fixture-driven: the request is brought to each state along the oracle's rows,
// and the page must offer exactly the oracle's changes for the viewer (a final
// target as a confirm step), plus Assign to Me or Take Over where the assignment
// rules give them. Every form that changes the state says which state the page
// showed, so the server can refuse a stale page.
test('T-144 the detail page renders exactly the allowed actions per state and viewer', function (string $state, bool $assigned, string $viewer) {
    $serviceRequest = DetailPage::arrange($state, $assigned, $this->riley, $this->avery);

    expect($serviceRequest->state->value)->toBe($state)
        ->and($serviceRequest->assigned_agent_id)->toBe($assigned ? $this->avery->id : null);

    $user = match ($viewer) {
        'RO' => $this->riley,
        'AA', 'AU' => $this->avery,
        'AO' => $this->alex,
    };

    $page = html($this->actingAs($user)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(DetailPage::offered($page))->toBe(DetailPage::expected($state, $viewer));

    $page->filter('main form')->each(function (Crawler $form) use ($state): void {
        if ($form->filter('button[name="to_state"]')->count() > 0) {
            expect($form->filter('input[name="expected_state"]')->attr('value'))->toBe($state)
                ->and($form->filter('input[name="form_id"]')->attr('value'))->not->toBeNull()
                ->and($form->filter('textarea[name="note"]'))->toHaveCount(1);
        }
    });
})->with(DetailPage::viewerCases())->group('f4', 'f5');

// T-145 | Should | M4 | R4.7, R4.8
test('T-145 another agent sees take over and no state buttons', function (string $state) {
    $serviceRequest = DetailPage::arrange($state, true, $this->riley, $this->avery);

    // Positive control: the assigned agent sees the state changes.
    $holderPage = html($this->actingAs($this->avery)->get(route('requests.show', $serviceRequest))->assertOk());

    expect($holderPage->filter('main button[name="to_state"], main form[method="GET"] button')->count())->toBeGreaterThan(0)
        ->and($holderPage->filter('main')->text())->not->toContain('Only the assigned agent can change the state of this request.');

    $page = html($this->actingAs($this->alex)->get(route('requests.show', $serviceRequest))->assertOk());
    $actions = $page->filter('main section.request-actions');

    expect(DetailPage::offered($page))->toBe(['take_over'])
        ->and($actions->filter('h2')->text())->toBe('Actions')
        ->and($actions->filter('p')->first()->text())->toBe('Only the assigned agent can change the state of this request.')
        ->and($actions->filter('button')->each(fn (Crawler $button): string => $button->text()))->toBe(['Take Over'])
        ->and($actions->filter('button')->attr('class'))->toBe('button button--primary')
        ->and($page->filter('main textarea'))->toHaveCount(0);
})->with([
    'new' => ['new'],
    'in progress' => ['in_progress'],
    'on hold' => ['on_hold'],
    'resolved' => ['resolved'],
])->group('f4');

// T-145 | Should | M4 | R4.7, R4.8
// A request in a final state has no Actions section for either role (DP-09):
// an agent reads "No further changes can be made." once, in the status line.
test('T-145 a closed request shows no actions', function () {
    $serviceRequest = DetailPage::arrange('resolved', true, $this->riley, $this->avery);

    // Positive control: while Resolved, the agent who holds it has an Actions section.
    $resolved = html($this->actingAs($this->avery)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(DetailPage::offered($resolved))->toBe(['confirm:closed'])
        ->and($resolved->filter('main section.request-actions h2')->text())->toBe('Actions');

    $serviceRequest = transition($serviceRequest, $this->riley, ServiceRequestState::Closed);

    // Once Closed, the agent who held it and another agent get nothing.
    foreach ([$this->avery, $this->alex] as $agent) {
        $page = html($this->actingAs($agent)->get(route('requests.show', $serviceRequest))->assertOk());

        expect(DetailPage::offered($page))->toBe([])
            ->and($page->filter('main section.request-actions'))->toHaveCount(0)
            ->and($page->filter('main h2')->each(fn (Crawler $h2): string => $h2->text()))->toBe(['Details', 'Description', 'History'])
            ->and($page->filter('main button, main textarea'))->toHaveCount(0)
            ->and($page->filter('#request-status .request-status__line')->text())->toBe('This request is closed. No further changes can be made.')
            ->and(substr_count($page->filter('main')->text(), 'No further changes can be made.'))->toBe(1);
    }

    $page = html($this->actingAs($this->riley)->get(route('requests.show', $serviceRequest))->assertOk());
    $line = $page->filter('#request-status .request-status__line');

    expect(DetailPage::offered($page))->toBe([])
        ->and($page->filter('main section.request-actions'))->toHaveCount(0)
        ->and($page->filter('main h2')->each(fn (Crawler $h2): string => $h2->text()))->toBe(['Details', 'Description', 'History'])
        ->and($line->text())->toBe('This request is closed. If you still need help, submit a new request.')
        ->and($line->filter('a')->text())->toBe('submit a new request')
        ->and($line->filter('a')->attr('href'))->toBe(route('requests.create'));
})->group('f4');

// T-148 | Must | M4 | R3.5, R3.6
// Every detail, in the order S4 gives, with Toronto times in <time datetime="...Z">.
test('T-148 the detail page shows every detail, the requester email to agents only and agent emails to nobody', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $serviceRequest = submitRequest($this->riley);
    $this->travel(5)->minutes();
    assignToMe($serviceRequest, $this->avery);
    $this->travel(5)->minutes();
    transition($serviceRequest, $this->avery, ServiceRequestState::InProgress);
    $this->travel(5)->minutes();
    transition($serviceRequest, $this->avery, ServiceRequestState::Resolved, 'Reset the access point.');
    $this->travel(5)->minutes();
    transition($serviceRequest, $this->riley, ServiceRequestState::Closed);
    $number = $serviceRequest->number;

    $dates = [
        'Submitted' => '1 Dec 2026, 9:00 a.m.',
        'Last Updated' => '1 Dec 2026, 9:20 a.m.',
        'Assigned' => '1 Dec 2026, 9:05 a.m.',
        'Resolved' => '1 Dec 2026, 9:15 a.m.',
        'Closed' => '1 Dec 2026, 9:20 a.m.',
    ];

    // The requester: agent names, never agent emails.
    $response = $this->actingAs($this->riley)->get(route('requests.show', $serviceRequest))->assertOk();
    $page = html($response);

    expect(visibleText($page->filter('main .eyebrow')))->toBe("{$number} | Network | High Priority")
        ->and($page->filter('main h1')->text())->toBe('My laptop will not connect to the Wi-Fi')
        ->and(visibleText($page->filter('#request-status .badge')))->toBe('Closed')
        ->and($page->filter('#request-status .badge .visually-hidden')->text())->toBe('State:')
        ->and(DetailPage::details($page))->toBe([
            'Number' => $number,
            'State' => 'Closed',
            'Priority' => 'High',
            'Category' => 'Network',
            'Requester' => 'Riley Requester (you)',
            'Assigned Agent' => 'Avery Agent',
            ...$dates,
        ])
        ->and($page->filter('main dl.details time')->each(fn (Crawler $time): string => (string) $time->attr('datetime')))->toBe([
            '2026-12-01T14:00:00Z', '2026-12-01T14:20:00Z', '2026-12-01T14:05:00Z', '2026-12-01T14:15:00Z', '2026-12-01T14:20:00Z',
        ])
        ->and($page->filter('main h2')->eq(1)->text())->toBe('Description')
        ->and($page->filter('main h2')->eq(1)->nextAll()->text(null, false))->toBe('Since this morning my laptop says it cannot connect to the campus Wi-Fi.');

    $response->assertDontSee($this->avery->email)->assertDontSee($this->alex->email)->assertDontSee('Requester Email');

    // An agent who does not hold it: the requester's email too, on a row of its own.
    $page = html($this->actingAs($this->alex)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(DetailPage::details($page))->toBe([
        'Number' => $number,
        'State' => 'Closed',
        'Priority' => 'High',
        'Category' => 'Network',
        'Requester' => 'Riley Requester',
        'Assigned Agent' => 'Avery Agent',
        'Requester Email' => $this->riley->email,
        ...$dates,
    ])->and($page->filter('main dl.details > div.details__item--wide dt')->text())->toBe('Requester Email');

    // The agent who holds it is "(you)".
    $page = html($this->actingAs($this->avery)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(DetailPage::details($page)['Assigned Agent'])->toBe('Avery Agent (you)');
})->group('f3');

// T-148 | Must | M4 | R3.5, R3.6
test('T-148 a new request shows Unassigned and only the dates it has', function () {
    $this->travelTo('2026-12-06 19:30:00');
    $serviceRequest = submitRequest($this->riley);

    $page = html($this->actingAs($this->avery)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(DetailPage::details($page))->toBe([
        'Number' => $serviceRequest->number,
        'State' => 'New',
        'Priority' => 'High',
        'Category' => 'Network',
        'Requester' => 'Riley Requester',
        'Assigned Agent' => 'Unassigned',
        'Requester Email' => $this->riley->email,
        'Submitted' => '6 Dec 2026, 2:30 p.m.',
        'Last Updated' => '6 Dec 2026, 2:30 p.m.',
    ]);
})->group('f3');

// T-149 | Must | M4 | R6.2, R6.4
// Every kind of entry, oldest first: who, their role at the time, when (Toronto
// time in <time datetime="...Z">), the sentence and the note as typed.
test('T-149 history shows every entry oldest first with actor, role, time, sentence and note', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $serviceRequest = submitRequest($this->riley);
    $this->travel(5)->minutes();
    assignToMe($serviceRequest, $this->alex);
    $this->travel(5)->minutes();
    transition($serviceRequest, $this->alex, ServiceRequestState::InProgress, 'Checking the access point.');
    $this->travel(5)->minutes();
    assignToMe($serviceRequest, $this->avery, $this->alex->id, 'Taking over while Alex is away.');
    $this->travel(5)->minutes();
    transition($serviceRequest, $this->avery, ServiceRequestState::Resolved, "Replaced the network card.\nRestart your laptop before you try again.");

    $expected = [
        ['meta' => 'Riley Requester | Requester | 1 Dec 2026, 9:00 a.m.', 'sentence' => 'Submitted the request in the New state.', 'note' => null],
        ['meta' => 'Alex Agent | Agent | 1 Dec 2026, 9:05 a.m.', 'sentence' => 'Assigned the request to themselves.', 'note' => null],
        ['meta' => 'Alex Agent | Agent | 1 Dec 2026, 9:10 a.m.', 'sentence' => 'Changed the state from New to In Progress.', 'note' => 'Checking the access point.'],
        ['meta' => 'Avery Agent | Agent | 1 Dec 2026, 9:15 a.m.', 'sentence' => 'Took over the request from Alex Agent.', 'note' => 'Taking over while Alex is away.'],
        ['meta' => 'Avery Agent | Agent | 1 Dec 2026, 9:20 a.m.', 'sentence' => 'Changed the state from In Progress to Resolved.', 'note' => "Replaced the network card.\nRestart your laptop before you try again."],
    ];

    // Everyone who can view the request sees the same History.
    foreach ([$this->riley, $this->avery, $this->alex] as $viewer) {
        $page = html($this->actingAs($viewer)->get(route('requests.show', $serviceRequest))->assertOk());
        $section = $page->filter('main h2')->reduce(fn (Crawler $h2): bool => $h2->text() === 'History')->closest('section');

        expect($section->filter('.history__count')->text())->toBe('5 entries, oldest first')
            ->and($section->filter('ol.history > li'))->toHaveCount(5)
            ->and(DetailPage::history($page))->toBe($expected)
            ->and($section->filter('li time')->each(fn (Crawler $time): string => (string) $time->attr('datetime')))->toBe([
                '2026-12-01T14:00:00Z', '2026-12-01T14:05:00Z', '2026-12-01T14:10:00Z', '2026-12-01T14:15:00Z', '2026-12-01T14:20:00Z',
            ])
            ->and($section->filter('.history__note-label')->each(fn (Crawler $label): string => $label->text()))->toBe(['Note', 'Note', 'Note']);

        // The note that set the current state, repeated under Latest Note.
        $latest = $page->filter('main .latest-note');

        expect($latest->filter('.panel__label')->text())->toBe('Latest Note')
            ->and(visibleText($latest->filter('.panel__meta')))->toBe('Avery Agent | 1 Dec 2026, 9:20 a.m.')
            ->and($latest->filter('.note-text')->text(null, false))->toBe("Replaced the network card.\nRestart your laptop before you try again.");
    }
})->group('f6');

// T-149 | Must | M4 | R6.2, R6.4
// The role beside each actor is the one recorded on the entry (actor_role),
// not the actor's role today: after Alex Agent's account becomes a requester
// account, Alex's entry still reads Agent.
test('T-149 history shows the role each actor had when the entry was written', function () {
    $this->travelTo('2026-12-01 14:00:00');
    $serviceRequest = submitRequest($this->riley);
    $this->travel(5)->minutes();
    assignToMe($serviceRequest, $this->alex);
    $this->travel(5)->minutes();
    assignToMe($serviceRequest, $this->avery, $this->alex->id);

    // role is not fillable (SD-11), so the change goes straight to the user's row.
    $this->alex->forceFill(['role' => Role::Requester])->save();

    expect($this->alex->refresh()->role)->toBe(Role::Requester);

    $page = html($this->actingAs($this->riley)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(array_column(DetailPage::history($page), 'meta'))->toBe([
        'Riley Requester | Requester | 1 Dec 2026, 9:00 a.m.',
        'Alex Agent | Agent | 1 Dec 2026, 9:05 a.m.',
        'Avery Agent | Agent | 1 Dec 2026, 9:10 a.m.',
    ]);
})->group('f6');

// T-149 | Must | M4 | R6.2, R6.4
test('T-149 a single entry reads 1 entry and a state without a note shows no latest note', function () {
    $serviceRequest = submitRequest($this->riley);

    $page = html($this->actingAs($this->riley)->get(route('requests.show', $serviceRequest))->assertOk());

    expect($page->filter('main .history__count')->text())->toBe('1 entry, oldest first')
        ->and($page->filter('main .latest-note'))->toHaveCount(0);
})->group('f6');

// T-150 | Must | M4 | RC.7
// Hostile text in the title, the description and a note shows as text on both
// detail pages and on a confirm step: Blade escapes it, nothing runs.
test('T-150 user content is escaped in title, description and note', function () {
    $script = '<script>alert(1)</script>';
    $image = '<img src=x onerror=alert(1)>';
    $serviceRequest = app(SubmitServiceRequest::class)->handle($this->riley, $script, "{$image} and {$script}", Category::Other, Priority::Low);
    transition($serviceRequest, $this->avery, ServiceRequestState::InProgress);
    transition($serviceRequest, $this->avery, ServiceRequestState::Resolved, "{$script}\n{$image}");

    $pages = [
        'requester detail' => $this->actingAs($this->riley)->get(route('requests.show', $serviceRequest)),
        'agent detail' => $this->actingAs($this->avery)->get(route('requests.show', $serviceRequest)),
        'confirm step' => $this->actingAs($this->riley)->get(route('requests.transitions.confirm', [$serviceRequest, 'closed'])),
    ];

    foreach ($pages as $name => $response) {
        $response->assertOk();
        $content = (string) $response->getContent();
        $page = html($response);

        expect($content)->not->toContain($script, $name)
            ->and($content)->not->toContain($image, $name)
            ->and($content)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
            ->and($page->filter('img'))->toHaveCount(0)
            ->and($page->filter('script')->each(fn (Crawler $tag): string => trim($tag->text())))->each->toBe('')
            ->and($page->filter('script:not([src])'))->toHaveCount(0);
    }

    // The detail pages' title carries the request title; the confirm step's names the number only.
    expect(html($pages['requester detail'])->filter('title')->text())->toBe("{$serviceRequest->number} | {$script} | Campus IT Service Request Tracker");

    $detail = html($pages['requester detail']);

    expect($detail->filter('main h1')->text())->toBe($script)
        ->and($detail->filter('main section .note-text')->first()->text())->toBe("{$image} and {$script}")
        ->and($detail->filter('main .latest-note .note-text')->text(null, false))->toBe("{$script}\n{$image}")
        ->and(DetailPage::history($detail)[3]['note'])->toBe("{$script}\n{$image}")
        ->and(visibleText(html($pages['confirm step'])->filter('main .eyebrow')))->toBe("{$serviceRequest->number} | {$script}");

    $pages['requester detail']->assertSee('&lt;img src=x onerror=alert(1)&gt; and &lt;script&gt;alert(1)&lt;/script&gt;', false);
})->group('f3', 'f6');

// T-182 | Could | M4 | R6.4
// On 1 Nov 2026 Toronto's clocks fall back from 2:00 a.m. EDT to 1:00 a.m.
// EST, so 1:00 to 2:00 a.m. happens twice. Three entries made 30 minutes apart
// read 1:30, 1:00 and 1:30 a.m.: sorting by the displayed text would put them
// out of order; History sorts by the stored UTC instants.
test('T-182 history order stays correct across the fall-back hour', function () {
    $this->travelTo('2026-11-01 05:30:00');
    $serviceRequest = submitRequest($this->riley);
    $this->travelTo('2026-11-01 06:00:00');
    assignToMe($serviceRequest, $this->avery);
    $this->travelTo('2026-11-01 06:30:00');
    transition($serviceRequest, $this->avery, ServiceRequestState::InProgress);

    $page = html($this->actingAs($this->riley)->get(route('requests.show', $serviceRequest))->assertOk());

    expect(array_column(DetailPage::history($page), 'meta'))->toBe([
        'Riley Requester | Requester | 1 Nov 2026, 1:30 a.m.',
        'Avery Agent | Agent | 1 Nov 2026, 1:00 a.m.',
        'Avery Agent | Agent | 1 Nov 2026, 1:30 a.m.',
    ])
        ->and(array_column(DetailPage::history($page), 'sentence'))->toBe([
            'Submitted the request in the New state.',
            'Assigned the request to themselves.',
            'Changed the state from New to In Progress.',
        ])
        ->and($page->filter('main ol.history time')->each(fn (Crawler $time): string => (string) $time->attr('datetime')))->toBe([
            '2026-11-01T05:30:00Z', '2026-11-01T06:00:00Z', '2026-11-01T06:30:00Z',
        ]);
})->group('f6');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
// The shared shell on S4 and S6, on the seeded requests the wireframes draw:
// each state, both views, another agent's request and the longest title.
test('T-151 the page shell is in place on the detail pages', function (string $email, int $id, string $title) {
    $this->seed(DatabaseSeeder::class);
    $user = User::query()->where('email', $email)->sole();
    $viewer = match ($email) {
        'riley.requester@example.com' => LayoutPages::REQUESTER,
        'avery.agent@example.com' => LayoutPages::AGENT,
        'alex.agent@example.com' => ['name' => 'Alex Agent', 'role' => 'agent', 'role_label' => 'Agent'],
    };

    PageShell::assert($this->actingAs($user)->get("/requests/{$id}"), 200, $title, $viewer);
})->with([
    'S4, new, unassigned' => ['riley.requester@example.com', 20, 'SR-0020 | My laptop will not connect to the Wi-Fi'],
    'S4, new, assigned' => ['riley.requester@example.com', 17, 'SR-0017 | Sign-in code never arrives on my phone'],
    'S4, on hold' => ['riley.requester@example.com', 5, 'SR-0005 | Wi-Fi keeps dropping in the library'],
    'S4, resolved' => ['riley.requester@example.com', 13, 'SR-0013 | Question about recycling an old desktop computer'],
    'S4, closed' => ['riley.requester@example.com', 1, 'SR-0001 | Cannot sign in to the learning portal'],
    'S6, unassigned' => ['avery.agent@example.com', 19, 'SR-0019 | I need access to a shared drive'],
    'S6, in progress' => ['avery.agent@example.com', 16, 'SR-0016 | Need a licence for a data analysis tool'],
    'S6, on hold' => ['avery.agent@example.com', 14, 'SR-0014 | Set up a laptop for a visiting researcher'],
    'S6, resolved' => ['avery.agent@example.com', 10, 'SR-0010 | Classroom computer will not start before my lecture'],
    'S6, closed' => ['avery.agent@example.com', 4, 'SR-0004 | Request a second monitor for my workstation'],
    'S6, another agent' => ['avery.agent@example.com', 15, 'SR-0015 | Cannot print to the colour printer on the second floor'],
    'S6, title cut to 60 characters' => ['alex.agent@example.com', 18, 'SR-0018 | Conference room display shows no signal from my laptop, even'],
])->group('f1', 'f3', 'f10');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 a rejected change keeps the page shell with an error title', function () {
    $this->seed(DatabaseSeeder::class);
    $avery = User::query()->where('email', 'avery.agent@example.com')->sole();
    $this->actingAs($avery);

    DetailPage::submit($this, $this->get('/requests/16'), 'Resolve Request')->assertRedirect('/requests/16');

    PageShell::assert($this->get('/requests/16'), 200, 'Error: SR-0016 | Need a licence for a data analysis tool', LayoutPages::AGENT);
})->group('f1', 'f3', 'f10');
