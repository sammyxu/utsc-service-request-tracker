<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\AssignServiceRequest;
use App\Actions\SubmitServiceRequest;
use App\Actions\TransitionServiceRequest;
use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\Role;
use App\Lifecycle\Lifecycle;
use App\Lifecycle\TransitionRule;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;

/**
 * The demo data in 03 Domain and Data Design, Seed Data: four fictional accounts
 * and 20 sample requests. Each request's story is replayed step by step through
 * the three actions, with the clock set to the step's time, so every seeded
 * history is a legal path of the lifecycle and a step it does not allow fails
 * loudly. Each request's whole story is replayed before the next is submitted,
 * so request numbers and history ids follow the table's order.
 *
 * It runs only in the local and testing environments: the passwords are
 * published in the README (SD-24).
 */
class DemoSeeder extends Seeder
{
    /**
     * The one demo password, hashed with Argon2id at seed time. It appears only in
     * the README Demo Accounts table, the local-only Demo Accounts panel, the README
     * Curl Walkthrough and tests.
     */
    public const PASSWORD = 'demo-password';

    /**
     * The four fictional accounts, in seed order (ids 1 to 4 on a fresh database).
     * The README Demo Accounts table lists exactly these (T-165), and the Demo
     * Accounts panel on Sign In is rendered from them.
     */
    public const ACCOUNTS = [
        'riley' => ['name' => 'Riley Requester', 'email' => 'riley.requester@example.com', 'role' => Role::Requester],
        'robin' => ['name' => 'Robin Requester', 'email' => 'robin.requester@example.com', 'role' => Role::Requester],
        'avery' => ['name' => 'Avery Agent', 'email' => 'avery.agent@example.com', 'role' => Role::Agent],
        'alex' => ['name' => 'Alex Agent', 'email' => 'alex.agent@example.com', 'role' => Role::Agent],
    ];

    /**
     * The moment seeding started; every story time counts back from it.
     */
    private CarbonImmutable $seededAt;

    public function __construct(
        private readonly SubmitServiceRequest $submit,
        private readonly AssignServiceRequest $assign,
        private readonly TransitionServiceRequest $transition,
    ) {}

    public function run(): void
    {
        // An allowlist, so production, staging and a mistyped environment are all refused,
        // and --force cannot get round it.
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DemoSeeder creates accounts with published passwords and runs only in the local or testing environment.');
        }

        $users = $this->seedAccounts();

        // The sample requests go only into an empty table, so seeding twice changes nothing.
        if (ServiceRequest::query()->exists()) {
            return;
        }

        // All 20 requests or none.
        DB::transaction(fn () => $this->seedRequests($users));
    }

    /**
     * Each account is found by email, or created. Its password is hashed again only
     * when the account is new or no longer has the demo password, so a second run
     * leaves every row exactly as it was.
     *
     * @return array<string, User> keyed like ACCOUNTS
     */
    private function seedAccounts(): array
    {
        $users = [];

        foreach (self::ACCOUNTS as $key => $account) {
            $user = User::query()->firstOrNew(['email' => $account['email']]);
            $user->name = $account['name'];
            $user->role = $account['role'];

            if (! $user->exists || ! Hash::check(self::PASSWORD, $user->password)) {
                $user->password = Hash::make(self::PASSWORD);
            }

            $user->save();
            $users[$key] = $user;
        }

        return $users;
    }

    /**
     * @param  array<string, User>  $users
     */
    private function seedRequests(array $users): void
    {
        $this->seededAt = CarbonImmutable::now()->startOfSecond();

        // The clock is moved for each step and put back afterwards, as it was: a test
        // that froze time before seeding keeps its frozen time.
        $clock = Date::getTestNow();

        try {
            foreach (self::requests() as $story) {
                $this->replay($story, $users);
            }
        } finally {
            Date::setTestNow($clock);
        }
    }

    /**
     * @param  array{requester: string, title: string, description: string, category: Category, priority: Priority, submitted: string, steps: list<array{0: string, 1: string, 2: string, 3?: string}>}  $story
     * @param  array<string, User>  $users
     */
    private function replay(array $story, array $users): void
    {
        Date::setTestNow($this->at($story['submitted']));

        $serviceRequest = $this->submit->handle(
            $users[$story['requester']],
            $story['title'],
            $story['description'],
            $story['category'],
            $story['priority'],
        );

        foreach ($story['steps'] as $step) {
            [$who, $action, $when] = $step;
            $note = $step[3] ?? null;
            $actor = $users[$who];

            Date::setTestNow($this->at($when));

            $serviceRequest = match ($action) {
                'assign' => $this->assign->handle($serviceRequest, $actor),
                // Take Over names the agent who holds the request, as the confirm step does.
                'take_over' => $this->assign->handle($serviceRequest, $actor, $serviceRequest->assigned_agent_id, $note),
                // Any other step is a lifecycle action key, such as "resolve" for Resolve Request.
                default => $this->transition->handle($serviceRequest, $actor, $this->rule($serviceRequest, $actor, $action)->to, $note),
            };
        }
    }

    /**
     * The rule behind the button the actor presses. The lifecycle decides where it
     * leads, so the stories name buttons, never pairs of states.
     */
    private function rule(ServiceRequest $serviceRequest, User $actor, string $action): TransitionRule
    {
        foreach (Lifecycle::availableTo($actor, $serviceRequest) as $rule) {
            if ($rule->action === $action) {
                return $rule;
            }
        }

        throw new RuntimeException("{$serviceRequest->number}: {$actor->name} has no {$action} action in the {$serviceRequest->state->label()} state.");
    }

    /**
     * A story time as 03 writes it, returned in UTC, the zone every timestamp is
     * stored in: "D-21 09:15" is 21 days before the seeding date at 09:15 Toronto
     * time (a day offset, not decision D-21), and "now -2 h" is two hours before
     * seeding.
     */
    private function at(string $when): CarbonImmutable
    {
        if (preg_match('/^D-(\d+) (\d{2}):(\d{2})$/', $when, $parts) === 1) {
            return $this->seededAt
                ->setTimezone((string) config('app.display_timezone'))
                ->startOfDay()
                ->subDays((int) $parts[1])
                ->setTime((int) $parts[2], (int) $parts[3])
                ->utc();
        }

        if (preg_match('/^now -(\d+) h$/', $when, $parts) === 1) {
            return $this->seededAt->subHours((int) $parts[1]);
        }

        throw new InvalidArgumentException("Unknown story time: {$when}.");
    }

    /**
     * The 20 sample requests, oldest first, as 03 Domain and Data Design lists them
     * under Sample Requests. Each step is [who, action, when] or [who, action, when,
     * note]: "assign" is Assign to Me, "take_over" is Take Over, and every other
     * action is the lifecycle action key of the button pressed.
     *
     * @return list<array{requester: string, title: string, description: string, category: Category, priority: Priority, submitted: string, steps: list<array{0: string, 1: string, 2: string, 3?: string}>}>
     */
    private static function requests(): array
    {
        return [
            // SR-0001: Closed (Riley confirmed), Alex
            [
                'requester' => 'riley',
                'title' => 'Cannot sign in to the learning portal',
                'description' => 'I get an "invalid session" message every time I sign in to the learning portal, in any browser.',
                'category' => Category::AccountAccess,
                'priority' => Priority::High,
                'submitted' => 'D-21 09:15',
                'steps' => [
                    ['alex', 'assign', 'D-21 09:40'],
                    ['alex', 'start', 'D-21 09:45'],
                    ['alex', 'resolve', 'D-20 14:30', 'Reset the portal account link. Please try signing in again.'],
                    ['riley', 'close', 'D-19 10:05', 'Works now, thank you.'],
                ],
            ],
            // SR-0002: Resolved (no longer needed), Avery
            [
                'requester' => 'robin',
                'title' => 'Printer on the third floor keeps jamming',
                'description' => 'The printer on the third floor jams on almost every print job, usually on the second page.',
                'category' => Category::Hardware,
                'priority' => Priority::Low,
                'submitted' => 'D-20 11:00',
                'steps' => [
                    ['avery', 'start', 'D-20 13:15'],
                    ['avery', 'resolve', 'D-18 09:30', 'You let us know the printer works again after a restart, so no repair is needed.'],
                ],
            ],
            // SR-0003: Closed (agent closed), Avery
            [
                'requester' => 'riley',
                'title' => 'Book a laptop loan for a three-day workshop',
                'description' => 'I am running a three-day workshop next month and need to borrow one laptop for a guest speaker.',
                'category' => Category::Other,
                'priority' => Priority::Low,
                'submitted' => 'D-19 10:20',
                'steps' => [
                    ['avery', 'assign', 'D-19 11:00'],
                    ['avery', 'start', 'D-19 11:05'],
                    ['avery', 'resolve', 'D-18 15:45', 'A loan laptop is reserved for you. Pick it up at the IT service counter.'],
                    ['avery', 'close', 'D-10 09:00', 'Riley returned the laptop after the workshop and confirmed it worked, so this request is closed.'],
                ],
            ],
            // SR-0004: Closed (Robin confirmed), Alex
            [
                'requester' => 'robin',
                'title' => 'Request a second monitor for my workstation',
                'description' => 'I would like a second monitor so I can compare documents side by side.',
                'category' => Category::Hardware,
                'priority' => Priority::Low,
                'submitted' => 'D-17 14:00',
                'steps' => [
                    ['alex', 'start', 'D-17 14:20'],
                    ['alex', 'resolve', 'D-17 16:30', 'Connected a spare monitor from the IT store to your workstation.'],
                    ['robin', 'close', 'D-16 08:50'],
                ],
            ],
            // SR-0005: On Hold, Alex
            [
                'requester' => 'riley',
                'title' => 'Wi-Fi keeps dropping in the library',
                'description' => 'My laptop loses the Wi-Fi connection every few minutes when I work in the library.',
                'category' => Category::Network,
                'priority' => Priority::Medium,
                'submitted' => 'D-16 09:30',
                'steps' => [
                    ['alex', 'assign', 'D-16 10:00'],
                    ['alex', 'start', 'D-16 10:10'],
                    ['alex', 'hold', 'D-12 16:20', 'Waiting for the network team to replace the library access point.'],
                ],
            ],
            // SR-0006: In Progress (reopened by Robin), Avery
            [
                'requester' => 'robin',
                'title' => 'Email client crashes when opening attachments',
                'description' => 'The email client closes without warning whenever I open an attachment.',
                'category' => Category::Software,
                'priority' => Priority::Medium,
                'submitted' => 'D-15 08:45',
                'steps' => [
                    ['avery', 'assign', 'D-15 09:30'],
                    ['avery', 'start', 'D-15 09:35'],
                    ['avery', 'resolve', 'D-13 11:00', 'Reinstalled the mail client and cleared its cache.'],
                    ['robin', 'reopen', 'D-12 09:15', 'It still crashes when I open PDF attachments.'],
                ],
            ],
            // SR-0007: Closed (Riley confirmed), Avery
            [
                'requester' => 'riley',
                'title' => 'Install statistics software on my office computer',
                'description' => 'Please install the statistics software our department licenses on my office computer.',
                'category' => Category::Software,
                'priority' => Priority::Low,
                'submitted' => 'D-14 13:30',
                'steps' => [
                    ['avery', 'assign', 'D-14 14:00'],
                    ['avery', 'start', 'D-14 14:05'],
                    ['avery', 'resolve', 'D-13 10:00', 'Installed. Restart your computer before first use.'],
                    ['riley', 'close', 'D-12 08:30'],
                ],
            ],
            // SR-0008: Resolved, Alex
            [
                'requester' => 'robin',
                'title' => 'Shared calendar does not sync on my phone',
                'description' => 'My shared team calendar stopped syncing to my phone last week.',
                'category' => Category::Software,
                'priority' => Priority::Medium,
                'submitted' => 'D-13 10:10',
                'steps' => [
                    ['alex', 'assign', 'D-13 11:30'],
                    ['alex', 'start', 'D-13 11:35'],
                    ['alex', 'resolve', 'D-2 15:00', 'Removed and re-added the calendar account on your phone. It syncs now.'],
                ],
            ],
            // SR-0009: On Hold, Alex
            [
                'requester' => 'riley',
                'title' => 'Need access to the department budget spreadsheet',
                'description' => 'I need read access to the department budget spreadsheet for the planning meeting.',
                'category' => Category::AccountAccess,
                'priority' => Priority::Medium,
                'submitted' => 'D-12 09:00',
                'steps' => [
                    ['alex', 'start', 'D-12 09:25'],
                    ['alex', 'hold', 'D-9 14:40', 'Waiting for approval from your department manager.'],
                ],
            ],
            // SR-0010: Resolved, Avery
            [
                'requester' => 'robin',
                'title' => 'Classroom computer will not start before my lecture',
                'description' => 'The classroom computer does not turn on, and my lecture starts in an hour.',
                'category' => Category::Hardware,
                'priority' => Priority::High,
                'submitted' => 'D-11 08:05',
                'steps' => [
                    ['avery', 'assign', 'D-11 08:10'],
                    ['avery', 'start', 'D-11 08:12'],
                    ['avery', 'resolve', 'D-11 09:40', 'Replaced the power supply. The computer starts normally now.'],
                ],
            ],
            // SR-0011: Closed (agent closed, duplicate), Alex
            [
                'requester' => 'riley',
                'title' => 'Wi-Fi drops in the library study area',
                'description' => 'The Wi-Fi in the library study area keeps dropping during the afternoon.',
                'category' => Category::Network,
                'priority' => Priority::Low,
                'submitted' => 'D-10 15:00',
                'steps' => [
                    ['alex', 'start', 'D-10 15:30'],
                    ['alex', 'resolve', 'D-10 15:35', 'This is the same problem as SR-0005, which tracks the library Wi-Fi. Follow SR-0005 for updates.'],
                    ['alex', 'close', 'D-10 15:40', 'Riley agreed to follow SR-0005 instead, so this duplicate is closed.'],
                ],
            ],
            // SR-0012: In Progress (taken over), Avery
            [
                'requester' => 'robin',
                'title' => 'VPN disconnects every few minutes',
                'description' => 'The VPN disconnects every few minutes when I work from home.',
                'category' => Category::Network,
                'priority' => Priority::High,
                'submitted' => 'D-9 09:10',
                'steps' => [
                    ['alex', 'assign', 'D-9 09:30'],
                    ['alex', 'start', 'D-9 09:40'],
                    ['avery', 'take_over', 'D-3 08:30', 'Taking over while Alex is away this week.'],
                ],
            ],
            // SR-0013: Resolved, Alex
            [
                'requester' => 'riley',
                'title' => 'Question about recycling an old desktop computer',
                'description' => 'I have an old desktop computer to recycle. What is the right way to do it?',
                'category' => Category::Other,
                'priority' => Priority::Low,
                'submitted' => 'D-7 11:20',
                'steps' => [
                    ['alex', 'assign', 'D-7 13:00'],
                    ['alex', 'start', 'D-7 13:05'],
                    ['alex', 'resolve', 'D-1 10:45', 'Bring it to the IT service counter. We will erase the drive before it is recycled.'],
                ],
            ],
            // SR-0014: On Hold, Avery
            [
                'requester' => 'robin',
                'title' => 'Set up a laptop for a visiting researcher',
                'description' => 'A visiting researcher starts next month and needs a laptop with the standard software.',
                'category' => Category::Hardware,
                'priority' => Priority::Medium,
                'submitted' => 'D-6 10:00',
                'steps' => [
                    ['avery', 'assign', 'D-6 10:30'],
                    ['avery', 'start', 'D-6 10:35'],
                    ['avery', 'hold', 'D-5 14:00', 'Waiting for the laptop to arrive from the vendor.'],
                ],
            ],
            // SR-0015: In Progress, Alex
            [
                'requester' => 'riley',
                'title' => 'Cannot print to the colour printer on the second floor',
                'description' => 'Print jobs to the colour printer on the second floor stay in the queue and never print.',
                'category' => Category::Hardware,
                'priority' => Priority::Medium,
                'submitted' => 'D-5 09:45',
                'steps' => [
                    ['alex', 'assign', 'D-5 10:15'],
                    ['alex', 'start', 'D-5 10:20', 'Checking the print queue on the server.'],
                ],
            ],
            // SR-0016: In Progress, Avery
            [
                'requester' => 'robin',
                'title' => 'Need a licence for a data analysis tool',
                'description' => 'I need a licence for a data analysis tool for a research project.',
                'category' => Category::Software,
                'priority' => Priority::Medium,
                'submitted' => 'D-4 13:15',
                'steps' => [
                    ['avery', 'assign', 'D-4 14:00'],
                    ['avery', 'start', 'D-4 14:05', 'Checking which licences your department already has.'],
                ],
            ],
            // SR-0017: New (assigned, not started), Avery
            [
                'requester' => 'riley',
                'title' => 'Sign-in code never arrives on my phone',
                'description' => 'When I sign in, the sign-in code is never sent to my phone.',
                'category' => Category::AccountAccess,
                'priority' => Priority::High,
                'submitted' => 'D-3 08:30',
                'steps' => [
                    ['avery', 'assign', 'D-3 09:00'],
                ],
            ],
            // SR-0018: New (assigned, not started), Alex. A 119-character title and a
            // three-line description, written with \n escapes so a CRLF checkout cannot add \r.
            [
                'requester' => 'robin',
                'title' => 'Conference room display shows no signal from my laptop, even though the same cable works with other laptops in the room',
                'description' => "The display in the conference room on the fourth floor shows \"No signal\" when I connect my laptop.\nThe same HDMI cable works with other laptops in the room.\nI have restarted the laptop and tried both HDMI ports.",
                'category' => Category::Hardware,
                'priority' => Priority::Low,
                'submitted' => 'D-2 10:00',
                'steps' => [
                    ['alex', 'assign', 'D-2 11:00'],
                ],
            ],
            // SR-0019: New, unassigned. The brief's example, word for word.
            [
                'requester' => 'robin',
                'title' => 'I need access to a shared drive',
                'description' => 'I need access to the shared drive my team uses for project files.',
                'category' => Category::AccountAccess,
                'priority' => Priority::Medium,
                'submitted' => 'now -5 h',
                'steps' => [],
            ],
            // SR-0020: New, unassigned. The brief's other example, word for word.
            [
                'requester' => 'riley',
                'title' => 'My laptop will not connect to the Wi-Fi',
                'description' => 'Since this morning my laptop says it cannot connect to the campus Wi-Fi. My phone connects fine from the same spot.',
                'category' => Category::Network,
                'priority' => Priority::High,
                'submitted' => 'now -2 h',
                'steps' => [],
            ],
        ];
    }
}
