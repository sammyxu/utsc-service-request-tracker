<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Invariants;
use Tests\Support\LifecycleFixture;

/*
| The demo seeders (F08; 03 Domain and Data Design, Seed Data). Seeding runs
| with the clock frozen at noon in Toronto on 6 Dec 2026, the seeding date the
| wireframes use, so every seeded time is fixed. Expected values are literals
| copied from 03, never read from the seeder.
*/

const SEEDED_AT = '2026-12-06 17:00:00'; // UTC: 12:00 p.m. in Toronto

/**
 * Every row of the three application tables, in id order.
 *
 * @return array<string, list<object>>
 */
function seededRows(): array
{
    return [
        'users' => DB::table('users')->orderBy('id')->get()->all(),
        'service_requests' => DB::table('service_requests')->orderBy('id')->get()->all(),
        'history_entries' => DB::table('history_entries')->orderBy('id')->get()->all(),
    ];
}

// T-160 | Must | M2 | R1.6, R8.4
test('T-160 demo seeding creates the four documented accounts with the right roles', function () {
    $this->seed(DatabaseSeeder::class);

    $accounts = DB::table('users')->orderBy('id')->get(['id', 'name', 'email', 'role'])
        ->map(fn (object $user): array => (array) $user)
        ->all();

    expect($accounts)->toBe([
        ['id' => 1, 'name' => 'Riley Requester', 'email' => 'riley.requester@example.com', 'role' => 'requester'],
        ['id' => 2, 'name' => 'Robin Requester', 'email' => 'robin.requester@example.com', 'role' => 'requester'],
        ['id' => 3, 'name' => 'Avery Agent', 'email' => 'avery.agent@example.com', 'role' => 'agent'],
        ['id' => 4, 'name' => 'Alex Agent', 'email' => 'alex.agent@example.com', 'role' => 'agent'],
    ]);

    // Each password is an Argon2id hash of the one demo password.
    foreach (DB::table('users')->pluck('password') as $hash) {
        expect($hash)->toStartWith('$argon2id$')
            ->and(Hash::check('demo-password', $hash))->toBeTrue();
    }
})->group('f1', 'f8');

// T-161 | Should | M2 | R8.5
test('T-161 seeding twice creates no duplicates, changes nothing, and the passwords still work', function () {
    $this->travelTo(SEEDED_AT);
    $this->seed(DatabaseSeeder::class);
    $first = seededRows();

    $this->travel(1)->hours();
    $this->seed(DatabaseSeeder::class);

    expect(seededRows())->toEqual($first)
        ->and($first['users'])->toHaveCount(4)
        ->and($first['service_requests'])->toHaveCount(20)
        ->and($first['history_entries'])->toHaveCount(74);

    foreach (['riley.requester@example.com', 'robin.requester@example.com', 'avery.agent@example.com', 'alex.agent@example.com'] as $email) {
        $this->post('/sign-in', ['email' => $email, 'password' => 'demo-password'])->assertRedirect('/requests');
        $this->assertAuthenticatedAs(User::query()->where('email', $email)->sole());
        $this->post('/sign-out');
    }
})->group('f8');

// T-161 | Should | M2 | R8.5
test('T-161 seeding again puts back a demo account that was changed, and adds no requests', function () {
    $this->seed(DatabaseSeeder::class);

    DB::table('users')->where('email', 'riley.requester@example.com')
        ->update(['name' => 'Someone Else', 'password' => Hash::make('another-password')]);

    $this->seed(DatabaseSeeder::class);

    $riley = DB::table('users')->where('email', 'riley.requester@example.com')->sole();

    expect($riley->name)->toBe('Riley Requester')
        ->and(Hash::check('demo-password', $riley->password))->toBeTrue()
        ->and(DB::table('users')->count())->toBe(4)
        ->and(DB::table('service_requests')->count())->toBe(20);
})->group('f8');

// T-162 | Must | M2 | R1.8, RC.4
test('T-162 DemoSeeder refuses outside local and testing, even with --force, and writes nothing', function (string $environment) {
    $this->app->detectEnvironment(fn (): string => $environment);

    // DatabaseSeeder skips it ...
    expect(Artisan::call('db:seed', ['--force' => true]))->toBe(0);

    // ... and called by name, it refuses.
    $refusal = caught(fn () => Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]));

    expect($refusal)->toBeInstanceOf(RuntimeException::class)
        ->and($refusal->getMessage())->toBe('DemoSeeder creates accounts with published passwords and runs only in the local or testing environment.')
        ->and(DB::table('users')->count())->toBe(0)
        ->and(DB::table('service_requests')->count())->toBe(0)
        ->and(DB::table('history_entries')->count())->toBe(0);

    // Positive control: the same command seeds in the local environment.
    $this->app->detectEnvironment(fn (): string => 'local');

    expect(Artisan::call('db:seed', ['--force' => true]))->toBe(0)
        ->and(DB::table('users')->count())->toBe(4);
})->with([
    'production' => 'production',
    'staging' => 'staging',
    'a mistyped environment' => 'locale',
])->group('f1', 'f8');

// T-163 | Should | M2 | RC.10
test('T-163 seeded and factory-made people use example.com only, and no seeded text looks like an identifier', function () {
    $this->seed(DatabaseSeeder::class);
    User::factory()->requester()->count(2)->create();
    User::factory()->agent()->count(2)->create();

    $people = DB::table('users')->get(['name', 'email']);

    expect($people)->toHaveCount(8);

    foreach ($people as $person) {
        expect($person->email)->toMatch('/^[a-z0-9.]+@example\.com$/');
    }

    $texts = [
        ...$people->pluck('name')->all(),
        ...$people->pluck('email')->all(),
        ...DB::table('service_requests')->pluck('title')->all(),
        ...DB::table('service_requests')->pluck('description')->all(),
        ...DB::table('history_entries')->whereNotNull('note')->pluck('note')->all(),
    ];

    // Patterns for the identifiers fictional data must never carry (05, Privacy).
    $identifiers = [
        'a student, employee or SIN-length number' => '/\d{5,}/',
        'a phone number' => '/\(?\b\d{3}\)?[\s.-]?\d{3}[\s.-]\d{4}\b/',
        'a SIN' => '/\b\d{3}[\s-]\d{3}[\s-]\d{3}\b/',
        'a room number' => '/\b(room|rm\.?|office)\s*#?\s*[A-Z]{0,3}\d+/i',
        'an asset tag' => '/\basset\b|\btag\s*#?\s*\d/i',
        'a UTORid or a U of T address' => '/utorid|utoronto/i',
    ];

    // The patterns catch what they guard against, or a clean result would prove nothing.
    expect('Student number 1004567890')->toMatch($identifiers['a student, employee or SIN-length number'])
        ->and('Call 416-555-0123')->toMatch($identifiers['a phone number'])
        ->and('SIN 046 454 286')->toMatch($identifiers['a SIN'])
        ->and('Room SW427')->toMatch($identifiers['a room number'])
        ->and('Asset tag 12')->toMatch($identifiers['an asset tag'])
        ->and('riley@mail.utoronto.ca')->toMatch($identifiers['a UTORid or a U of T address'])
        ->and('the conference room on the fourth floor')->not->toMatch($identifiers['a room number']);

    foreach ($texts as $text) {
        foreach ($identifiers as $kind => $pattern) {
            expect($text)->not->toMatch($pattern, "Seeded text holds {$kind}: {$text}");
        }
    }
})->group('f8');

// T-164 | Should | M2 | R6.9, R8.6, RG.12
test('T-164 every seeded history is a legal path of the lifecycle fixture, ending at the current state', function () {
    $this->seed(DatabaseSeeder::class);

    $requests = DB::table('service_requests')->orderBy('id')->get();

    expect($requests)->toHaveCount(20);

    foreach ($requests as $request) {
        $entries = DB::table('history_entries')->where('service_request_id', $request->id)
            ->orderBy('created_at')->orderBy('id')->get()->all();
        $label = "Request {$request->id}";

        // Submitted by its requester, in the initial state.
        $first = array_shift($entries);

        expect($first->event)->toBe('created')
            ->and($first->to_state)->toBe(LifecycleFixture::initial())
            ->and($first->actor_id)->toBe($request->requester_id);

        $state = LifecycleFixture::initial();
        $agent = null;

        foreach ($entries as $entry) {
            if ($entry->event === 'assignee_changed') {
                expect($entry->from_agent_id)->toBe($agent, "{$label}: an assignment that does not start from the previous agent")
                    ->and($entry->actor_id)->toBe($entry->to_agent_id, "{$label}: agents assign only themselves");
                $agent = $entry->to_agent_id;

                continue;
            }

            expect($entry->event)->toBe('state_changed')
                ->and($entry->from_state)->toBe($state, "{$label}: a change from a state the request was not in");

            // A fixture row for this pair whose actor matches who acted.
            $permitted = array_filter(LifecycleFixture::rowsBetween($state, $entry->to_state), function (array $row) use ($entry, $request, $agent): bool {
                [, , $actor, $noteRequired] = $row;

                $who = match ($actor) {
                    'requester' => $entry->actor_role === 'requester' && $entry->actor_id === $request->requester_id,
                    // Rule 1 on an unassigned request writes the assignment first, so the actor
                    // is the assigned agent by the time the state changes.
                    'assigned_agent', 'assigned_agent_or_any_if_unassigned' => $entry->actor_role === 'agent' && $entry->actor_id === $agent,
                    'any_agent' => $entry->actor_role === 'agent',
                };

                return $who && (! $noteRequired || ($entry->note !== null && trim($entry->note) !== ''));
            });

            expect($permitted)->not->toBe([], "{$label}: {$state} to {$entry->to_state} by user {$entry->actor_id} is not a fixture rule");

            $state = $entry->to_state;
        }

        expect($state)->toBe($request->state, "{$label}: the history ends in another state")
            ->and($agent)->toBe($request->assigned_agent_id, "{$label}: the history ends with another agent");

        Invariants::assertHold($request->id);
    }
})->group('f6', 'f8');

// T-164 | Should | M2 | R6.9, R8.6, RG.12
test('T-164 the seeds cover every state, category and priority, and both brief examples word for word', function () {
    $this->seed(DatabaseSeeder::class);

    $requests = DB::table('service_requests')->get();
    $count = fn (string $column): array => $requests->countBy($column)->sortKeys()->all();

    // 03, Coverage Check.
    expect($requests->pluck('state')->unique()->sort()->values()->all())->toBe(collect(LifecycleFixture::states())->sort()->values()->all())
        ->and($count('state'))->toBe(['closed' => 5, 'in_progress' => 4, 'new' => 4, 'on_hold' => 3, 'resolved' => 4])
        ->and($count('category'))->toBe(['account_access' => 4, 'hardware' => 6, 'network' => 4, 'other' => 2, 'software' => 4])
        ->and($count('priority'))->toBe(['high' => 5, 'low' => 7, 'medium' => 8])
        ->and($count('requester_id'))->toBe([1 => 10, 2 => 10])
        ->and($requests->whereNull('assigned_agent_id')->pluck('id')->sort()->values()->all())->toBe([19, 20])
        ->and($requests->whereNotNull('assigned_agent_id')->countBy('assigned_agent_id')->sortKeys()->all())->toBe([3 => 9, 4 => 9])
        ->and(DB::table('history_entries')->count())->toBe(74)
        // SR-0001 to SR-0011 write 50 entries, so SR-0012's are ids 51 to 54.
        ->and(DB::table('history_entries')->where('service_request_id', 12)->orderBy('id')->pluck('id')->all())->toBe([51, 52, 53, 54]);

    // The brief's two examples (RG.12).
    expect($requests->firstWhere('id', 19)->title)->toBe('I need access to a shared drive')
        ->and($requests->firstWhere('id', 20)->title)->toBe('My laptop will not connect to the Wi-Fi');

    // The edge case: a 119-character title and a three-line description with no \r.
    $edge = $requests->firstWhere('id', 18);

    expect(mb_strlen($edge->title))->toBe(119)
        ->and(substr_count($edge->description, "\n"))->toBe(2)
        ->and($edge->description)->not->toContain("\r");
})->group('f6', 'f8');

// T-164 | Should | M2 | R6.9, R8.6, RG.12
test('T-164 the seeded requests and their histories are the sample requests in 03, word for word', function () {
    $this->travelTo(SEEDED_AT);
    $this->seed(DatabaseSeeder::class);

    // 03 Domain and Data Design, Sample Requests, first table, cell for cell:
    // Number | Requester | Title | Category | Priority | Final State | Assigned Agent.
    $table = [
        ['SR-0001', 'Riley', 'Cannot sign in to the learning portal', 'Account & Access', 'High', 'Closed (Riley confirmed)', 'Alex'],
        ['SR-0002', 'Robin', 'Printer on the third floor keeps jamming', 'Hardware', 'Low', 'Resolved (no longer needed)', 'Avery'],
        ['SR-0003', 'Riley', 'Book a laptop loan for a three-day workshop', 'Other', 'Low', 'Closed (agent closed)', 'Avery'],
        ['SR-0004', 'Robin', 'Request a second monitor for my workstation', 'Hardware', 'Low', 'Closed (Robin confirmed)', 'Alex'],
        ['SR-0005', 'Riley', 'Wi-Fi keeps dropping in the library', 'Network', 'Medium', 'On Hold', 'Alex'],
        ['SR-0006', 'Robin', 'Email client crashes when opening attachments', 'Software', 'Medium', 'In Progress (reopened by Robin)', 'Avery'],
        ['SR-0007', 'Riley', 'Install statistics software on my office computer', 'Software', 'Low', 'Closed (Riley confirmed)', 'Avery'],
        ['SR-0008', 'Robin', 'Shared calendar does not sync on my phone', 'Software', 'Medium', 'Resolved', 'Alex'],
        ['SR-0009', 'Riley', 'Need access to the department budget spreadsheet', 'Account & Access', 'Medium', 'On Hold', 'Alex'],
        ['SR-0010', 'Robin', 'Classroom computer will not start before my lecture', 'Hardware', 'High', 'Resolved', 'Avery'],
        ['SR-0011', 'Riley', 'Wi-Fi drops in the library study area', 'Network', 'Low', 'Closed (agent closed, duplicate)', 'Alex'],
        ['SR-0012', 'Robin', 'VPN disconnects every few minutes', 'Network', 'High', 'In Progress (taken over)', 'Avery'],
        ['SR-0013', 'Riley', 'Question about recycling an old desktop computer', 'Other', 'Low', 'Resolved', 'Alex'],
        ['SR-0014', 'Robin', 'Set up a laptop for a visiting researcher', 'Hardware', 'Medium', 'On Hold', 'Avery'],
        ['SR-0015', 'Riley', 'Cannot print to the colour printer on the second floor', 'Hardware', 'Medium', 'In Progress', 'Alex'],
        ['SR-0016', 'Robin', 'Need a licence for a data analysis tool', 'Software', 'Medium', 'In Progress', 'Avery'],
        ['SR-0017', 'Riley', 'Sign-in code never arrives on my phone', 'Account & Access', 'High', 'New (assigned, not started)', 'Avery'],
        ['SR-0018', 'Robin', 'Conference room display shows no signal from my laptop, even though the same cable works with other laptops in the room', 'Hardware', 'Low', 'New (assigned, not started)', 'Alex'],
        ['SR-0019', 'Robin', 'I need access to a shared drive', 'Account & Access', 'Medium', 'New', 'Unassigned'],
        ['SR-0020', 'Riley', 'My laptop will not connect to the Wi-Fi', 'Network', 'High', 'New', 'Unassigned'],
    ];

    // The second table: Number => [Description (Seeded Text), History Path].
    $histories = [
        'SR-0001' => ['I get an "invalid session" message every time I sign in to the learning portal, in any browser.', 'Riley: submitted D-21 09:15 → Alex: Assign to Me D-21 09:40 → Alex: Start Work D-21 09:45 → Alex: Resolve Request D-20 14:30, "Reset the portal account link. Please try signing in again." → Riley: Confirm Resolution D-19 10:05, "Works now, thank you."'],
        'SR-0002' => ['The printer on the third floor jams on almost every print job, usually on the second page.', 'Robin: submitted D-20 11:00 → Avery: Start Work D-20 13:15 (unassigned, so it is assigned to Avery) → Avery: Resolve Request D-18 09:30, "You let us know the printer works again after a restart, so no repair is needed."'],
        'SR-0003' => ['I am running a three-day workshop next month and need to borrow one laptop for a guest speaker.', 'Riley: submitted D-19 10:20 → Avery: Assign to Me D-19 11:00 → Avery: Start Work D-19 11:05 → Avery: Resolve Request D-18 15:45, "A loan laptop is reserved for you. Pick it up at the IT service counter." → Avery: Close Request D-10 09:00, "Riley returned the laptop after the workshop and confirmed it worked, so this request is closed."'],
        'SR-0004' => ['I would like a second monitor so I can compare documents side by side.', 'Robin: submitted D-17 14:00 → Alex: Start Work D-17 14:20 (unassigned, so it is assigned to Alex) → Alex: Resolve Request D-17 16:30, "Connected a spare monitor from the IT store to your workstation." → Robin: Confirm Resolution D-16 08:50 (no note)'],
        'SR-0005' => ['My laptop loses the Wi-Fi connection every few minutes when I work in the library.', 'Riley: submitted D-16 09:30 → Alex: Assign to Me D-16 10:00 → Alex: Start Work D-16 10:10 → Alex: Put on Hold D-12 16:20, "Waiting for the network team to replace the library access point."'],
        'SR-0006' => ['The email client closes without warning whenever I open an attachment.', 'Robin: submitted D-15 08:45 → Avery: Assign to Me D-15 09:30 → Avery: Start Work D-15 09:35 → Avery: Resolve Request D-13 11:00, "Reinstalled the mail client and cleared its cache." → Robin: Reopen Request D-12 09:15, "It still crashes when I open PDF attachments."'],
        'SR-0007' => ['Please install the statistics software our department licenses on my office computer.', 'Riley: submitted D-14 13:30 → Avery: Assign to Me D-14 14:00 → Avery: Start Work D-14 14:05 → Avery: Resolve Request D-13 10:00, "Installed. Restart your computer before first use." → Riley: Confirm Resolution D-12 08:30 (no note)'],
        'SR-0008' => ['My shared team calendar stopped syncing to my phone last week.', 'Robin: submitted D-13 10:10 → Alex: Assign to Me D-13 11:30 → Alex: Start Work D-13 11:35 → Alex: Resolve Request D-2 15:00, "Removed and re-added the calendar account on your phone. It syncs now."'],
        'SR-0009' => ['I need read access to the department budget spreadsheet for the planning meeting.', 'Riley: submitted D-12 09:00 → Alex: Start Work D-12 09:25 (unassigned, so it is assigned to Alex) → Alex: Put on Hold D-9 14:40, "Waiting for approval from your department manager."'],
        'SR-0010' => ['The classroom computer does not turn on, and my lecture starts in an hour.', 'Robin: submitted D-11 08:05 → Avery: Assign to Me D-11 08:10 → Avery: Start Work D-11 08:12 → Avery: Resolve Request D-11 09:40, "Replaced the power supply. The computer starts normally now."'],
        'SR-0011' => ['The Wi-Fi in the library study area keeps dropping during the afternoon.', 'Riley: submitted D-10 15:00 → Alex: Start Work D-10 15:30 (unassigned, so it is assigned to Alex) → Alex: Resolve Request D-10 15:35, "This is the same problem as SR-0005, which tracks the library Wi-Fi. Follow SR-0005 for updates." → Alex: Close Request D-10 15:40, "Riley agreed to follow SR-0005 instead, so this duplicate is closed."'],
        'SR-0012' => ['The VPN disconnects every few minutes when I work from home.', 'Robin: submitted D-9 09:10 → Alex: Assign to Me D-9 09:30 → Alex: Start Work D-9 09:40 → Avery: Take Over D-3 08:30, "Taking over while Alex is away this week."'],
        'SR-0013' => ['I have an old desktop computer to recycle. What is the right way to do it?', 'Riley: submitted D-7 11:20 → Alex: Assign to Me D-7 13:00 → Alex: Start Work D-7 13:05 → Alex: Resolve Request D-1 10:45, "Bring it to the IT service counter. We will erase the drive before it is recycled."'],
        'SR-0014' => ['A visiting researcher starts next month and needs a laptop with the standard software.', 'Robin: submitted D-6 10:00 → Avery: Assign to Me D-6 10:30 → Avery: Start Work D-6 10:35 → Avery: Put on Hold D-5 14:00, "Waiting for the laptop to arrive from the vendor."'],
        'SR-0015' => ['Print jobs to the colour printer on the second floor stay in the queue and never print.', 'Riley: submitted D-5 09:45 → Alex: Assign to Me D-5 10:15 → Alex: Start Work D-5 10:20, "Checking the print queue on the server."'],
        'SR-0016' => ['I need a licence for a data analysis tool for a research project.', 'Robin: submitted D-4 13:15 → Avery: Assign to Me D-4 14:00 → Avery: Start Work D-4 14:05, "Checking which licences your department already has."'],
        'SR-0017' => ['When I sign in, the sign-in code is never sent to my phone.', 'Riley: submitted D-3 08:30 → Avery: Assign to Me D-3 09:00'],
        'SR-0018' => ['Multi-line text below.', 'Robin: submitted D-2 10:00 → Alex: Assign to Me D-2 11:00'],
        'SR-0019' => ['I need access to the shared drive my team uses for project files.', 'Robin: submitted now -5 h'],
        'SR-0020' => ['Since this morning my laptop says it cannot connect to the campus Wi-Fi. My phone connects fine from the same spot.', 'Riley: submitted now -2 h'],
    ];

    // SR-0018's description is printed below 03's table.
    $histories['SR-0018'][0] = "The display in the conference room on the fourth floor shows \"No signal\" when I connect my laptop.\nThe same HDMI cable works with other laptops in the room.\nI have restarted the laptop and tried both HDMI ports.";

    $categories = ['Hardware' => 'hardware', 'Software' => 'software', 'Account & Access' => 'account_access', 'Network' => 'network', 'Other' => 'other'];
    $firstNames = DB::table('users')->pluck('name', 'id')->map(fn (string $name): string => explode(' ', $name)[0])->all();

    // The button each state change in the seeds stands for (03, Transition Rules).
    $button = fn (object $entry): string => match ("{$entry->from_state} {$entry->to_state} {$entry->actor_role}") {
        'new in_progress agent' => 'Start Work',
        'in_progress on_hold agent' => 'Put on Hold',
        'on_hold in_progress agent' => 'Resume Work',
        'in_progress resolved agent' => 'Resolve Request',
        'resolved closed agent' => 'Close Request',
        'resolved closed requester' => 'Confirm Resolution',
        'resolved in_progress requester' => 'Reopen Request',
    };

    // A stored time as 03 writes it: "D-21 09:15" in Toronto time, days before the seeding
    // date, or "now -5 h" on the seeding date itself.
    $seededAt = CarbonImmutable::parse(SEEDED_AT, 'UTC');
    $seedDate = new DateTimeImmutable($seededAt->setTimezone('America/Toronto')->toDateString());
    $when = function (string $stored) use ($seededAt, $seedDate): string {
        $at = CarbonImmutable::parse($stored, 'UTC');
        $local = $at->setTimezone('America/Toronto');
        $days = $seedDate->diff(new DateTimeImmutable($local->toDateString()))->days;

        return $days === 0
            ? 'now -'.intdiv($seededAt->getTimestamp() - $at->getTimestamp(), 3600).' h'
            : "D-{$days} ".$local->format('H:i');
    };
    $note = fn (?string $note): string => $note === null ? '' : ", \"{$note}\"";

    foreach ($table as [$number, $requester, $title, $category, $priority, $finalState, $assignedAgent]) {
        $id = (int) substr($number, 3);
        $request = DB::table('service_requests')->where('id', $id)->sole();

        expect([
            'requester' => $firstNames[$request->requester_id],
            'title' => $request->title,
            'category' => $request->category,
            'priority' => $request->priority,
            'state' => $request->state,
            'assigned agent' => $request->assigned_agent_id === null ? 'Unassigned' : $firstNames[$request->assigned_agent_id],
            'description' => $request->description,
        ])->toBe([
            'requester' => $requester,
            'title' => $title,
            'category' => $categories[$category],
            'priority' => strtolower($priority),
            // "Closed (Riley confirmed)" is the state Closed, code closed.
            'state' => str_replace(' ', '_', strtolower((string) preg_replace('/ \(.*\)$/', '', $finalState))),
            'assigned agent' => $assignedAgent,
            'description' => $histories[$number][0],
        ], $number);

        // The history, written out the way 03 writes a History Path.
        $entries = DB::table('history_entries')->where('service_request_id', $id)->orderBy('created_at')->orderBy('id')->get()->all();
        $steps = [];

        // Start Work on an unassigned request writes two entries by one agent at one time:
        // taking the request, then the state change. 03 writes them as one step.
        $claims = fn (?object $assignment, ?object $change): bool => $assignment?->event === 'assignee_changed'
            && $assignment->from_agent_id === null
            && $change?->event === 'state_changed'
            && $change->created_at === $assignment->created_at
            && $change->actor_id === $assignment->actor_id;

        foreach ($entries as $index => $entry) {
            $actor = $firstNames[$entry->actor_id];
            $at = $when($entry->created_at);
            $previous = $entries[$index - 1] ?? null;
            $next = $entries[$index + 1] ?? null;

            $steps[] = match (true) {
                $entry->event === 'created' => "{$actor}: submitted {$at}",
                $claims($entry, $next) => null,
                $entry->event === 'assignee_changed' && $entry->from_agent_id === null => "{$actor}: Assign to Me {$at}".$note($entry->note),
                $entry->event === 'assignee_changed' => "{$actor}: Take Over {$at}".$note($entry->note),
                $claims($previous, $entry) => "{$actor}: {$button($entry)} {$at} (unassigned, so it is assigned to {$actor})".$note($entry->note),
                default => "{$actor}: {$button($entry)} {$at}".$note($entry->note),
            };
        }

        // 03 marks two confirmations "(no note)"; an entry without a note is written without one.
        expect(implode(' → ', array_filter($steps)))->toBe(str_replace(' (no note)', '', $histories[$number][1]), $number);
    }
})->group('f6', 'f8');
