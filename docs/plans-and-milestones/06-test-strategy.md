# Test Strategy

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Related:** [Project Plan](02-project-plan.md) | [Domain and Data Design](03-domain-and-data-design.md) | [API Design](04-api-design.md) | [Milestones](07-milestones.md) | [F09 Automated Tests](../features/F09-automated-tests.md)

> **Settled 2026-12-06:** D-05 (provisional lifecycle) | Q-01 (official lifecycle table) | D-07 (assigned agent only) | D-15 and D-16 (422 and 404) | D-24 (Demo Accounts panel) | D-01 and D-02 (stack and test style) | Q-02 (the brief's section 5 on AI use) | Q-03 (time box and cut line). What each one changes in the suite: [How the Decisions Affect the Tests](#how-the-decisions-affect-the-tests).

## In Short

- Pest 4 on in-memory SQLite: `composer test` works offline straight after `composer install`, with no `.env` file, in about 6 to 10 seconds (about 3 with `--parallel`).
- The brief's three required tests are named in the brief's own words and live in `tests/Feature/Brief/BriefMinimumTest.php`, each with a web twin (T-001 to T-006); `composer test -- --group=brief` runs all seven cases (T-002 is a two-case dataset).
- Lifecycle behaviour is checked against `tests/Fixtures/lifecycle.php`, a fixture transcribed by hand and never generated from application code, so a wrong rule cannot pass its own test.
- The catalogue holds 152 default-suite test IDs (78 Must, 65 Should, 9 Could; about 335 cases once datasets expand) plus 5 opt-in browser tests. The Must tier alone proves every brief feature.
- CI requires `quality` and the PHP 8.3 `tests` leg from M0. The 85% line-coverage gate is enforced from M5. The PHP 8.4 and 8.5 legs, `readme-smoke` and `docker-smoke` join with the post-Must queue.
- Tests that depend on the lifecycle are marked PROVISIONAL; they would change only if the official table ever turned up (Q-01).

## Principles

Feature 9 of the brief sets the floor: "At minimum, test: a valid transition succeeds; an invalid transition is rejected; a requester cannot view another requester's request." The rest of the suite builds on it (R9.4).

1. **Test-first lifecycle.** The domain is proven by tests before any UI exists. In M1, Sam writes `tests/Fixtures/lifecycle.php` by hand, then T-010 and T-013, and watches them fail (red); only then come `ServiceRequestState`, `TransitionRule` and `Lifecycle` (green). If the official table (Q-01) has arrived by M1, it goes straight into the fixture and the provisional table is never built.
2. **An independent, hand-written fixture.** `ServiceRequestState` and `Lifecycle` are the only production code that names state pairs (D-06). Tests compare them with the fixture, which is transcribed by hand from the lifecycle table and never generated from application code. A mistyped rule therefore fails against the fixture instead of agreeing with itself. Limits (5, 120, 10, 5,000, 2,000) and copy are also literals in tests. The fixture and the three brief tests are hand-written, and the [AI usage log](../ai-usage-log.md) records them that way.
3. **The brief's tests, in the brief's own words.** The three required tests use the brief's exact words as names, share one file and carry the `brief` group, so reviewers find them by name and run them with one command (D-25).
4. **Every denial has a positive control.** The permitted actor succeeds on the same data, so a refusal cannot pass simply because the arrangement is broken.
5. **A rejection writes nothing.** Every rejection asserts that state, assigned agent, `updated_at` and history count are unchanged after moving the clock.
6. **Data comes through the actions.** Data for history and invariant tests is built through the actions, never with factories alone.
7. **Errors are asserted exactly.** Error tests assert the status, `code`, exact `message`, the absence of debug keys, and a `correlation_id` equal to the `X-Correlation-ID` header.
8. **Conflicts are tested deterministically.** T-033 arms a one-shot `DB::beforeExecuting()` hook that changes the row just before the compare-and-swap `UPDATE`; no test simulates parallel races ([Domain and Data Design](03-domain-and-data-design.md)).
9. **Must first.** Within each milestone, Must tests come first; Should items start only when that milestone's Must exit criteria are green. Each milestone ends with a green `composer ci` ([Milestones](07-milestones.md)).

## Tooling

### Runner and Libraries

- **Runner:** Pest `^4.7` with `pestphp/pest-plugin-laravel` `^4.1` (PHPUnit 12.5 underneath). Pest 5 needs PHP 8.4, and named datasets suit the transition matrix (D-25).
- **HTML queries:** `symfony/dom-crawler` and `symfony/css-selector` `^7.4` query HTML by label, heading and button name (8.x needs PHP 8.4.1).
- **Static analysis and style:** Larastan level 8 with no baseline, over `app`, `bootstrap/app.php`, `config`, `database` and `routes` (D-26); Pint with the `laravel` preset plus `declare_strict_types`; Pest arch tests in `tests/Arch/ArchTest.php`.
- Versions and the full dependency list are in the [Project Plan](02-project-plan.md).

### Database

In-memory SQLite with `RefreshDatabase`, applied once in `tests/Pest.php`:

```php
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
```

Never `DatabaseTruncation`: Laravel truncates SQLite with `DELETE FROM`, which the history triggers block.

### Application Setup

`Tests\TestCase::createApplication()` calls `parent::createApplication()`, then:

1. When `app.key` is blank, it sets an ephemeral key (`'base64:'.base64_encode(Encrypter::generateKey('aes-256-gcm'))`, then `$app->forgetInstance('encrypter')`), so `composer test` works straight after `composer install` and no key is ever committed.
2. It throws `RuntimeException('Tests must use an in-memory or test database; refusing to use '.$db.'.')` unless the default connection's database is `:memory:` or its name contains `test`.

The guard cannot live in `beforeRefreshingDatabase()`: `RefreshDatabase` declares that hook itself, and the trait method applied by Pest shadows a TestCase override. `TestCase::setUp()` calls `Sleep::fake()` after `parent::setUp()`.

### PHPUnit Configuration

`phpunit.xml` removes `BCRYPT_ROUNDS`; adds `ARGON_MEMORY=1024`, `ARGON_TIME=1`, `ARGON_THREADS=1`, `APP_DEBUG=false` and `LOG_CHANNEL=null`; sets no `APP_KEY`; keeps in-memory SQLite, `CACHE_STORE=array` and `SESSION_DRIVER=array`; turns on `failOnRisky`, `failOnWarning`, `failOnDeprecation`, `failOnEmptyTestSuite` and `beStrictAboutOutputDuringTests`; and defines the Unit, Feature and Arch suites ([Security and Privacy Design](05-security-and-privacy-design.md) lists every configuration change).

### Speed

- The cheap Argon2id cost in `phpunit.xml` makes hashing take about 0.5 ms instead of about 160 ms, while the driver stays Argon2id.
- `Sleep::fake()` stops the 400 ms sign-in timebox from really sleeping in failed-credential tests; the framework's own tests cover the timing defence.
- The default suite needs only PHP 8.3+ with `pdo_sqlite`: no network, Node or database server. Expected runtime is about 6 to 10 seconds serial, about 3 seconds with `--parallel`.

### Determinism

Frozen time (`$this->travelTo('2026-12-01 14:00:00')`, then `travel(5)->minutes()` between steps; SQLite stores whole seconds); `id` tie-breaks; no sleeps; `Http::preventStrayRequests()` in `TestCase`; random order in CI on PHP 8.4 and 8.5.

### Coverage Drivers

PCOV in CI. Locally, Xdebug stays off (`XDEBUG_MODE=off`) for speed; `composer test:coverage` sets `XDEBUG_MODE=coverage` itself, so it works with Xdebug or PCOV.

### Groups

| Group | Contains | Example |
|---|---|---|
| `brief` | The three required tests and their web twins | `composer test -- --group=brief` runs the seven brief cases |
| `f1` to `f10` | Every test, by feature: each test carries its feature group | `composer test -- --group=f5` runs the lifecycle tests |

### Helpers

All in `tests/Pest.php`.

| Helper | Notes |
|---|---|
| `apiAs(User $user)` | Wraps `Sanctum::actingAs()` |
| `submitRequest()`, `assignToMe()`, `transition()` | Arrangement helpers named for the three write paths |
| `toBeApiError(int $status, string $code, ?string $message = null)` | Status, `code` and, when given, the exact `message` |
| `toHaveFieldError(string $field, string $message)` | One field's validation message |
| `snapshot(ServiceRequest $request)` | State, agent, `updated_at` and history count |
| `withoutCorrelationId(array $json)` | Drops `correlation_id` before comparing bodies |
| `html(TestResponse $response)` | DomCrawler over the response |
| `withBearer(string $token)` | Calls `$this->app['auth']->forgetGuards()`, then sends `Authorization: Bearer` (see [Gotchas](#gotchas)) |

### Test Oracle

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

`tests/Fixtures/lifecycle.php` is transcribed by hand and never generated from application code. Tests read it through `Tests\Support\LifecycleFixture`, which provides two datasets: `'state pairs'` (36 cases) and `'allowed rules'` (14 cases). Each allowed row is `[from, to, actor, note_required]`, and the actor column (`requester`, `assigned_agent` or `any_agent`) lets the oracle express either answer to Q-05.

```php
<?php

// TEST ORACLE: transcribed by hand from the lifecycle table. Never generated from application code.
// PROVISIONAL: the copy of the brief I received had no lifecycle table (README > Assumptions, A-01).
// To replace it, see README > Lifecycle > How to Replace the Lifecycle.
return [
    'states' => ['new', 'in_progress', 'on_hold', 'resolved', 'closed', 'cancelled'],
    'initial' => 'new',
    'final' => ['closed', 'cancelled'],
    // [from, to, actor (requester | assigned_agent | any_agent), note_required]
    'allowed' => [
        ['new', 'in_progress', 'assigned_agent', false],
        ['in_progress', 'on_hold', 'assigned_agent', true],
        ['on_hold', 'in_progress', 'assigned_agent', false],
        ['in_progress', 'resolved', 'assigned_agent', true],
        ['resolved', 'closed', 'assigned_agent', false],
        ['resolved', 'closed', 'requester', false],
        ['resolved', 'in_progress', 'assigned_agent', true],
        ['resolved', 'in_progress', 'requester', true],
        ['new', 'cancelled', 'assigned_agent', true],
        ['in_progress', 'cancelled', 'assigned_agent', true],
        ['on_hold', 'cancelled', 'assigned_agent', true],
        ['new', 'cancelled', 'requester', false],
        ['in_progress', 'cancelled', 'requester', false],
        ['on_hold', 'cancelled', 'requester', false],
    ],
];
```

### Suite Layout

Tests live in `tests/Unit`, `tests/Arch` and `tests/Feature`; the feature tests are split into `Brief`, `Api`, `Domain`, `Web`, `Platform`, `Database` and `Docs`. The file-by-file tree is in the [Project Plan](02-project-plan.md).

## The Three Brief Tests

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

The example pairs and copy in T-001, T-002, T-004 and T-005 come from the provisional lifecycle and are re-picked from the official table. T-003 and T-006 do not depend on the lifecycle.

All six live in `tests/Feature/Brief/BriefMinimumTest.php`. The three API tests (M3) use the brief's exact words as test names and carry the groups `brief` and `f9` plus their feature groups; the web twins (M4) carry `brief`, and their names end with " in the web UI".

### T-001: `a valid transition succeeds`

API | groups `brief`, `f4`, `f5`, `f6`, `f9`

**Arrange.** `travelTo('2026-12-01 14:00:00')` (UTC). Riley Requester submits a request through `SubmitServiceRequest`; Avery Agent assigns it to themselves (`AssignServiceRequest`) and starts work (`TransitionServiceRequest` to `in_progress`). Then `travel(5)->minutes()`.

**Act.** As Avery (`apiAs`), `POST /api/v1/requests/{id}/transitions` with:

```json
{"to_state": "resolved", "note": "  Replaced the network card.  ", "expected_state": "in_progress"}
```

**Assert.**

| Check | Expected |
|---|---|
| Response | 200 JSON with `X-Correlation-ID` |
| `data.state` and `data.state_label` | `resolved` and `Resolved` |
| `data.updated_at` and `data.resolved_at` | `2026-12-01T14:05:00Z` |
| `data.assigned_agent.id` | Avery's id |
| Database row | `resolved` |
| History | Exactly one new entry: `event` `state_changed`, `from_state` `in_progress`, `to_state` `resolved`, actor Avery, `actor_role` `agent`, `note` "Replaced the network card." (trimmed), `created_at` `2026-12-01T14:05:00Z` |
| Position | The new entry is the last item of `data.history` |
| Re-read | A fresh `GET` agrees |

### T-002: `an invalid transition is rejected`

API | groups `brief`, `f5`, `f9` | runs with `APP_DEBUG=true`

A dataset of two cases. The actor is always the assigned agent, and every attempt carries a note.

| Case | Arrange | Payload | Expected |
|---|---|---|---|
| `from a final state` | A Closed request, built through the actions | `{"to_state": "in_progress", "note": "Trying again."}` | 409 `invalid_transition`; message "SR-000N is Closed, a final state, so its state cannot change." (number from `$request->number`); `current_state` `closed`; `requested_state` `in_progress`; `allowed_next_states` `[]` |
| `skipping a step` | A New request assigned to Avery | `{"to_state": "resolved", "note": "Done."}` | 409 `invalid_transition`; message "SR-000N cannot move from New to Resolved. Allowed next states: In Progress \| Cancelled."; `allowed_next_states` `["in_progress", "cancelled"]` |

Both cases also assert that state, assigned agent, `updated_at` and history count are unchanged after `travel(5)->minutes()`; that the body has no `exception`, `file`, `line` or `trace` keys; and that `correlation_id` equals `X-Correlation-ID`.

### T-003: `a requester cannot view another requester's request`

API | groups `brief`, `f3`, `f9`

1. **Arrange:** a request submitted by Riley; a request submitted by Robin; Avery Agent; a missing id (the highest id plus 1,000).
2. **Positive controls:** Riley and Avery each get 200 for `GET /api/v1/requests/{id}`.
3. **Act and assert:**
   - Robin gets 404 `request_not_found` with the message "Request not found."
   - That body equals the body Robin gets for the missing id, once `correlation_id` is removed.
   - The body contains none of the title, description, number, "Riley" or any email.
   - Robin's `GET /api/v1/requests` returns exactly Robin's request id, with `meta.total` 1.
   - Robin also gets 404, not 403, for `GET .../history`, `POST .../transitions` and `PUT .../assignee` on that id.
   - After those attempts, Riley's request keeps its state, assigned agent, `updated_at` and history count.

### Web Twins: T-004 to T-006

| ID | Steps and Assertions |
|---|---|
| T-004 | Avery posts the detail-page form (`to_state` `resolved`, a note, hidden `expected_state` `in_progress`); the response redirects to `requests.show`; the page shows "SR-000N is now resolved. The requester can confirm the fix or reopen it.", the Resolved badge and the note in History. |
| T-005 | A forged post with `to_state` `closed` on a New request assigned to Avery; the response redirects to the detail page; the error summary contains the 409 message; nothing is written. |
| T-006 | Robin gets the 404 page ("Page Not Found") for Riley's request URL, without the title; Riley gets 200; Robin's My Requests lists exactly one row, Robin's own request, and not Riley's. |

## Test Catalogue

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

Every test has a stable ID: new tests are added at the end of their sequence, and nothing is renumbered. Requirement IDs are defined in the [Requirements Review](01-requirements-review.md); each feature's acceptance criteria are in its spec ([F01](../features/F01-sign-in-and-roles.md) to [F10](../features/F10-readme.md)).

### How to Read the Catalogue

- **Layer:** U unit (no database) | INT feature without HTTP | API JSON over HTTP | WEB HTML over HTTP | CLI Artisan and seeders | DOC README checks | STATIC arch rules and source scans | BR browser (opt-in).
- **Tier:** Must (proves a brief feature or a visible constraint) | Should (builds reviewer trust) | Could (Stretch).
- **Milestone:** the milestone whose test list includes the test. "M5" on T-079 means the post-Must queue; "Stretch" means the opt-in browser suite.
- **PROVISIONAL:** at the start of an intent, flags a test whose expectations come from the fixture, or whose arrangement or copy names provisional states, rules or labels. 42 of the 157 rows carry it; see [Provisional Rows and the Official Table](#provisional-rows-and-the-official-table).

### Totals and Coverage of the Brief

78 Must, 65 Should and 9 Could tests make up the default suite (152 IDs, about 335 cases once datasets expand), plus 5 opt-in browser tests. The Must tier alone proves every brief feature. Every explicit (E) requirement has a Must test except the README prose items (RG.1, R10.1, R10.3 to R10.6), which are checked manually or by `readme-smoke`.

| Milestone | Must | Should | Could | Total |
|---|---|---|---|---|
| M0 | 3 | 2 | 0 | 5 |
| M1 | 5 | 14 | 2 | 21 |
| M2 | 8 | 7 | 0 | 15 |
| M3 | 46 | 29 | 3 | 78 |
| M4 | 16 | 11 | 3 | 30 |
| M5 (with the post-Must queue) | 0 | 2 | 1 | 3 |
| **Default suite** | **78** | **65** | **9** | **152** |
| Stretch (opt-in browser suite) | 0 | 0 | 5 | 5 |

### Brief Tests and Web Twins (T-001 to T-006)

Arrangements and assertions: [The Three Brief Tests](#the-three-brief-tests).

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-001 | API | **PROVISIONAL:** `a valid transition succeeds` (see [The Three Brief Tests](#the-three-brief-tests)) | R9.1, R5.1, R4.5, R6.1, R6.2, R6.3, R6.8 | Must | M3 |
| T-002 | API | **PROVISIONAL:** `an invalid transition is rejected` (see [The Three Brief Tests](#the-three-brief-tests)) | R9.2, R5.2, R5.3, RC.6 | Must | M3 |
| T-003 | API | `a requester cannot view another requester's request` (see [The Three Brief Tests](#the-three-brief-tests)) | R9.3, R3.1, R3.2, R7.3 | Must | M3 |
| T-004 | WEB | **PROVISIONAL:** `a valid transition succeeds in the web UI` | R9.1, R4.5, R6.4, RG.4 | Must | M4 |
| T-005 | WEB | **PROVISIONAL:** `an invalid transition is rejected in the web UI` | R9.2, R5.3 | Must | M4 |
| T-006 | WEB | `a requester cannot view another requester's request in the web UI` | R9.3, R3.2 | Must | M4 |

### Lifecycle Definition (T-010 to T-017)

Unit tests comparing `ServiceRequestState`, `TransitionRule` and `Lifecycle` with the fixture; T-010 and T-013 come first in M1.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-010 | U | **PROVISIONAL:** state codes equal the fixture's states, in order | R5.5 | Must | M1 |
| T-011 | U | **PROVISIONAL:** state labels are the exact Title Case copy | R3.5, RC.12 | Should | M1 |
| T-012 | U | **PROVISIONAL:** final states equal the fixture's final states | R5.2, RG.7 | Should | M1 |
| T-013 | U | **PROVISIONAL:** the rule table allows exactly the fixture's (from, to, actor) rows over every ordered pair and role (72 cases); each agent rule's `assignedAgentOnly` matches its actor (`assigned_agent` or `any_agent`) | R5.1, R5.2, R5.5 | Must | M1 |
| T-014 | U | **PROVISIONAL:** `availableTo()` per state for owner, assigned agent, other agent and unassigned agent matches the fixture's actor column (see [Domain and Data Design](03-domain-and-data-design.md)) | R4.6, R5.5 | Should | M1 |
| T-015 | U | **PROVISIONAL:** the note requirement of each rule matches the fixture | R6.3 | Should | M1 |
| T-016 | U | **PROVISIONAL:** definition integrity: known states, no self-loops, no duplicates, reachability, exits, agent-required entry rule, note messages, Title Case labels, action keys | R5.5 | Should | M1 |
| T-017 | U | **PROVISIONAL:** `TransitionRule::permits()` for the owning requester, another requester, the assigned agent, another agent, and a synthetic any-agent rule, driven by the fixture's actor column | R4.7, R5.7 | Must | M1 |

### Transitions and Assignment (T-020 to T-047)

`POST .../transitions` and `PUT .../assignee`, plus domain tests without HTTP (T-033 to T-036). T-021, T-022 and T-024 reuse T-020's matrix file and arrangement as extra datasets.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-020 | API | **PROVISIONAL:** transition matrix over HTTP: every ordered pair as the assigned agent and every requester rule as the owner; allowed → 200 and one entry; same state and others → 409 `invalid_transition`; rejections write nothing | R5.1, R5.2, R7.5 | Must | M3 |
| T-021 | API | **PROVISIONAL:** another agent is refused on each `assigned_agent` rule of the fixture (403 `not_assignee`, take-over message); the assigned agent then succeeds | R4.7, R5.7, RC.6 | Must | M3 |
| T-022 | API | **PROVISIONAL:** an agent cannot use an `assigned_agent` rule on an unassigned request (403 `not_assignee`, "Assign SR-000N to yourself before changing its state.") | R4.7 | Must | M3 |
| T-023 | API | **PROVISIONAL:** the owning requester is refused on agent-only pairs (403 `forbidden`, "Only the assigned agent can move SR-000N to In Progress.") and allowed on requester rules | R1.5, R5.7 | Must | M3 |
| T-024 | API | **PROVISIONAL:** another requester gets 404 for every transition and assignment call | R3.2 | Should | M3 |
| T-025 | API | **PROVISIONAL:** note-required rules refuse a missing or whitespace-only note (422 on `note`, the rule's message, nothing written) for rules 2, 4, 7, 8, 9, 10, 11 | R6.3, R5.1 | Must | M3 |
| T-026 | API | **PROVISIONAL:** note-optional rules succeed without a note; the entry's note is null | R6.3 | Should | M3 |
| T-027 | API | note length: 2,000 characters accepted, 2,001 refused | R6.3 | Should | M3 |
| T-028 | API | **PROVISIONAL:** unknown or malformed `to_state` (`done`, `IN_PROGRESS`, `In Progress`, empty, `42`, an array) → 422, never 500 | R5.4 | Must | M3 |
| T-029 | API | **PROVISIONAL:** same-state copy: "SR-000N is already In Progress." | R5.3 | Should | M3 |
| T-030 | API | **PROVISIONAL:** combined errors follow the documented precedence (see [API Design](04-api-design.md)) | R5.3, R7.7 | Should | M3 |
| T-031 | API | `expected_state`: stale → 409 `stale_state` with `current_state`; matching → 200 | R5.6 | Should | M3 |
| T-032 | API | double submit: the second identical call → 409; exactly one history entry | R5.6, R6.1 | Should | M3 |
| T-033 | INT | **PROVISIONAL:** compare-and-swap: a one-shot `DB::beforeExecuting()` hook sets the row to On Hold just before the `UPDATE` of an In Progress to Resolved change sent without `expected_state` → `StaleStateException` naming On Hold; after the rollback, state, `updated_at` and history count equal the snapshot; an assignment twin covers row 8 of the assignment rules, a concurrent change (see [Domain and Data Design](03-domain-and-data-design.md)) | R5.6 | Must | M1 |
| T-034 | INT | atomicity: a failing history insert rolls the state change back | R6.1, RC.5 | Should | M1 |
| T-035 | INT | **PROVISIONAL:** timestamps: `resolved_at` set on Resolved and cleared on reopen; `closed_at` set on Closed and Cancelled; `assigned_at` on assignment | R3.6 | Should | M1 |
| T-036 | INT | **PROVISIONAL:** the invariants in [Domain and Data Design](03-domain-and-data-design.md) hold after every rule and assignment command | R6.9, R5.1 | Should | M1 |
| T-037 | API | **PROVISIONAL:** requester rules: Confirm Resolution, Reopen Request (note required) and Cancel Request succeed for the owner; entries have `actor_role` `requester` | R5.1 | Should | M3 |
| T-040 | API | an agent assigns an unassigned request to themselves: 200; `assigned_agent` and `assigned_at` set; `assignee_changed` entry | R4.1, R7.9, R6.7 | Must | M3 |
| T-041 | API | assigning yourself again: 200, no change, no new entry | R4.1, R7.6 | Should | M3 |
| T-042 | API | Take Over with `take_over_from`: 200; the entry records previous and new agent and the note | R4.4, R6.7 | Must | M3 |
| T-043 | API | an `agent_id` field is ignored; the caller becomes the assigned agent | R4.3 | Should | M3 |
| T-044 | API | owning requester → 403 `forbidden`; another requester → 404 | R4.2, R3.2 | Must | M3 |
| T-045 | API | **PROVISIONAL:** final-state requests cannot be assigned (409 `request_in_final_state`) | R4.8 | Must | M3 |
| T-046 | API | held by another agent without `take_over_from` → 409 `already_assigned`; a stale `take_over_from` → 409 with the stale take-over message | R4.4 | Should | M3 |
| T-047 | API | unauthenticated assignment → 401 | R1.9 | Must | M3 |

### Submitting, Viewing and Listing Requests (T-050 to T-064, T-085 to T-096)

T-054 to T-060 extend T-053's validation dataset.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-050 | API | **PROVISIONAL:** a requester creates a request: 201, `Location`, number, New, requester = self, unassigned, dates, one `created` entry | R2.1, R2.7, R2.8, R2.10, R7.4 | Must | M3 |
| T-051 | API | `GET /api/v1/requests/{id}` as the owner and as an agent: 200 with `number`, `title`, `description`, `category` and `category_label`, `priority` and `priority_label`, `state` and `state_label`, `requester`, `assigned_agent`, `created_at`, `updated_at`, `assigned_at`, `resolved_at`, `closed_at`, `actions` and `history` (oldest first); the `Location` URL from create returns the same resource | R7.3, R7.4, R3.5 | Must | M3 |
| T-052 | API | server-owned fields (`state`, `requester_id`, `assigned_agent_id`, `id`, `number`, `created_at`) are ignored | R2.7 | Must | M3 |
| T-053 | API | each required field missing → 422 with its message; nothing written | R2.5, R2.6, RC.6 | Must | M3 |
| T-054 | API | whitespace-only title and description → the required message | R2.5 | Must | M3 |
| T-055 | API | wrong types (array, number, boolean) on create, and `email[]` on `POST /api/v1/tokens` → 422, never 500 | R2.5, R1.2 | Should | M3 |
| T-056 | API | invalid category and priority values (`printer`, `HARDWARE`, the label "Account & Access", `urgent`, `Low`) → 422 listing the codes | R2.3, R2.4 | Must | M3 |
| T-057 | API | length boundaries: title 4 refused, 5 and 120 accepted, 121 refused; description 9 refused, 10 and 5,000 accepted, 5,001 refused | R2.11 | Must | M3 |
| T-058 | API | lengths count characters, not bytes (120 × "é" accepted) | R2.11 | Should | M3 |
| T-059 | API | surrounding whitespace trimmed; accents and emoji round-trip | R2.11 | Should | M3 |
| T-060 | API | several invalid fields → every error at once | R2.6 | Should | M3 |
| T-061 | API | an agent cannot create (403 `forbidden`, "Only requesters can submit requests.") | R2.9, R1.5 | Must | M3 |
| T-062 | API | malformed JSON, a non-object body and a JSON-looking body sent without a JSON `Content-Type` → 400 `malformed_json` with the matching message | R7.7, R7.11 | Must | M3 |
| T-063 | U | request numbers format as SR-0001 and SR-12345 | R3.5 | Should | M1 |
| T-064 | API | control characters in the title → "Remove unsupported characters from the title." | R2.5 | Should | M3 |
| T-085 | API | a requester's list holds only their own requests; totals count only theirs | R3.1, R7.2 | Must | M3 |
| T-086 | API | an agent's list holds every request | R3.3 | Must | M3 |
| T-087 | API | **PROVISIONAL:** agents filter by each state | R3.4 | Must | M3 |
| T-088 | API | **PROVISIONAL:** an invalid state filter (`done`, `NEW`, `In Progress`, `state[]=new`) → 400 `invalid_query_parameter` listing the valid states, never 500 | R3.4, R7.7 | Must | M3 |
| T-089 | API | requesters cannot widen scope with `requester_id` or `assigned_agent_id` parameters; their state filter stays scoped | R3.1 | Must | M3 |
| T-090 | API | list items carry number, title, state, priority, requester, assigned agent and dates | R3.5 | Must | M3 |
| T-091 | API | pagination: `meta` and `links` keep filters; `per_page` default 15, maximum 100 (101 → 400); a page past the end → empty `data` | R3.7 | Should | M3 |
| T-092 | API | sorted by `updated_at` descending with `id` tie-break, stable when timestamps are equal | R3.7 | Should | M3 |
| T-093 | API | the query count does not grow with the number of rows | R3.7 | Could | M3 |
| T-094 | API | an empty list → 200 with `data: []` | R3.8 | Should | M3 |
| T-096 | API | `assigned=me` and `assigned=unassigned` filters | R3.10 | Should | M3 |

### Authentication, Tokens and Policy (T-070 to T-079)

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-070 | API | token issuance with demo credentials: 201; `token`, `token_type` Bearer, `expires_at` about 8 hours ahead, user with role | R1.9, R7.12, RC.9 | Must | M3 |
| T-071 | API | wrong password and unknown email → identical 401 `invalid_credentials` bodies | R1.2 | Must | M3 |
| T-072 | API | token endpoint throttled: the sixth attempt in a minute → 429 `rate_limited` with `Retry-After` | R1.2 | Should | M3 |
| T-073 | API | every protected endpoint without a token → 401 `unauthenticated` with `WWW-Authenticate: Bearer` | R1.9, R7.7 | Must | M3 |
| T-074 | API | garbage, revoked and expired (`travel(481)->minutes()`) tokens → 401 | R1.9 | Must | M3 |
| T-075 | INT | tokens are stored as digests (the plaintext never appears in the database) | R7.12 | Could | M3 |
| T-076 | API | `GET /api/v1/me` returns id, name, email, role and role label | R7.13 | Should | M3 |
| T-077 | INT | policy matrix: `viewAny`, `view`, `create`, `assign`, `transition` for owner, other requester and agent | R1.5, R3.1 | Should | M1 |
| T-078 | API | `DELETE /api/v1/tokens/current` → 204; the token then gets 401 | R7.12, R7.6 | Must | M3 |
| T-079 | API | **PROVISIONAL:** `GET /api/v1/meta` returns states, rules (equal to the fixture, `assigned_agent_only` from its actor column), categories, priorities and roles | R7.13 | Should | M5 |

### History (T-100 to T-107)

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-100 | API | **PROVISIONAL:** creation is recorded: no previous state, then New, by the requester | R2.8, R6.7 | Must | M3 |
| T-101 | API | assignment and take-over entries record previous and new agent and the actor | R6.7 | Should | M3 |
| T-102 | API | **PROVISIONAL:** entries run oldest first with `id` tie-break across a scripted lifecycle | R6.4, R6.5 | Must | M3 |
| T-103 | API | each entry exposes actor, actor role, time, previous state, new state and note | R6.2, R6.3, R6.5, R6.8 | Must | M3 |
| T-104 | API | the owning requester reads the history, agent notes included; `GET .../history` equals the embedded list | R6.4, R6.5 | Must | M3 |
| T-105 | API | no route changes history: `PUT`, `PATCH`, `DELETE` → 405 | R6.6 | Should | M3 |
| T-106 | INT | the history model is append-only: `update()` and `delete()` throw | R6.6 | Must | M1 |
| T-107 | INT | SQLite triggers refuse raw `UPDATE` and `DELETE` on `history_entries` | R6.6, R8.3 | Should | M1 |

### API Contract and Error Handling (T-110 to T-123)

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-110 | API | a client sending `Accept: */*` gets a JSON 401, not a redirect | R7.1, RG.3 | Must | M3 |
| T-111 | API | the same client gets a JSON 422 for validation, not a redirect | R7.1 | Must | M3 |
| T-112 | API | unknown API route → JSON 404 `not_found`; wrong method → JSON 405 with `Allow` (and the transitions hint for `PATCH` on a request) | R7.6, R7.7 | Must | M3 |
| T-113 | API | non-numeric and out-of-range ids → 404, never 500 | R7.3 | Should | M3 |
| T-114 | API | one envelope (`message`, `code`, `correlation_id`) for 400, 401, 403, 404, 405, 409, 422 and 429 | R7.11, R7.7 | Must | M3 |
| T-115 | API | every response carries `X-Correlation-ID`; error bodies repeat it as `correlation_id` | R7.11, RC.5 | Must | M3 |
| T-116 | API | inbound `X-Correlation-ID` and `X-Request-Id` headers are ignored and replaced | RC.5 | Should | M3 |
| T-117 | API | an unexpected exception → 500 with the generic message and correlation ID even with `APP_DEBUG=true`; no message, class, SQL, path or trace in the body; reported with the same ID; with T-034's failing history insert and the note `SENTINEL-NOTE-42`, the log record carries the correlation ID but no request body, password, token, email or `SENTINEL-NOTE-42` | RC.5, R7.11 | Must | M3 |
| T-118 | API | 404, 409 and 422 bodies carry no debug keys with `APP_DEBUG=true` | RC.5 | Should | M3 |
| T-119 | API | resources never expose `password`, `remember_token` or hashes; `email` only for agent callers | R7.3 | Must | M3 |
| T-120 | API | timestamps are UTC ISO 8601 with `Z` | R7.3 | Should | M3 |
| T-121 | API | `Content-Type: application/json`, `nosniff`, and no CORS allow-origin for a foreign origin | R7.1 | Could | M5 |
| T-122 | API | the general API limiter returns the 429 envelope with `Retry-After` | R7.11 | Could | M3 |
| T-123 | API | a signed-in web session (after `POST /sign-in`) gets 401 `unauthenticated` from `GET /api/v1/requests` and `POST /api/v1/requests` (the API ignores session cookies, SD-18) | R1.9, R7.1 | Should | M3 |

### Web UI (T-130 to T-159)

Pages are queried with DomCrawler by label, heading and button name; screens are in the [Wireframes](../wireframes/README.md).

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-130 | WEB | Sign In page: H1 "Sign In", labelled Email Address and Password, "Sign In" button; no Register or Forgot Password | R1.1, R1.10, RC.9 | Must | M2 |
| T-131 | WEB | requesters land on My Requests, agents on Request Queue; the header shows the user's name and role | R1.1, R1.4 | Must | M2 |
| T-132 | WEB | failed sign-in: the same generic message for a wrong password and an unknown email, on Email Address; email kept, password cleared; an `email[]` array gives the field error, never a 500 | R1.2 | Must | M2 |
| T-133 | WEB | sign-in throttling: the sixth attempt in a minute is refused even with the right password, with the throttle message; afterwards no rate-limiter cache key contains the email, the IP or a 32-hex-character MD5 value | R1.2 | Should | M2 |
| T-134 | WEB | Sign Out (POST only) ends the session and regenerates the session id at sign-in; the session config is lifetime 60, encrypted, HttpOnly, SameSite Lax, secure outside `local` and `testing`, and the session cookie carries no `Expires` or `Max-Age` | R1.3 | Should | M2 |
| T-135 | WEB | guests are redirected to Sign In from every protected page, with "Sign in to continue." | R1.3, RG.8 | Must | M2 |
| T-136 | WEB | My Requests lists only the requester's requests with Number, Title, State, Priority, Requester, Assigned Agent, Submitted, Last Updated | R3.1, R3.5, RG.5 | Must | M4 |
| T-137 | WEB | My Requests empty state | R3.8 | Could | M4 |
| T-138 | WEB | New Request form: labelled fields; categories exactly Hardware, Software, Account & Access, Network, Other; priorities Low, Medium, High; none preselected; an agent's `GET /requests/new` gets the 403 page showing "Only requesters can submit requests." | R2.2, R2.3, R2.4, R2.9 | Must | M4 |
| T-139 | WEB | a valid submission redirects to the new request with the success message | R2.1, RG.4, RG.5 | Must | M4 |
| T-140 | WEB | an invalid submission shows each message beside its field (`aria-invalid`, `aria-describedby`), an error summary linking to the fields, keeps input and prefixes the title with "Error: "; a `title[]=x` post shows "Title must be text." in the error summary, never a 500 | R2.6, RC.11 | Must | M4 |
| T-141 | WEB | requesters see no agent controls on their request, and the Take Over confirm page gives them the 403 page showing "Only agents can assign requests." | R1.5, R4.2, R3.9 | Must | M4 |
| T-142 | WEB | Request Queue lists every request with the Requester column and "Unassigned" when no agent | R3.3, R3.5, RG.6 | Must | M4 |
| T-143 | WEB | **PROVISIONAL:** the State filter offers All States plus each state; it is applied and kept; an invalid value (including `state[]=new`) is ignored with a 200 | R3.4 | Must | M4 |
| T-144 | WEB | **PROVISIONAL:** the detail page renders exactly the allowed actions per state and viewer (fixture-driven; see [Domain and Data Design](03-domain-and-data-design.md)) | R4.6, R5.5 | Must | M4 |
| T-145 | WEB | **PROVISIONAL:** another agent sees Take Over and no state buttons; final-state requests show no actions | R4.7, R4.8 | Should | M4 |
| T-146 | WEB | Assign to Me through the form: success message, Assigned Agent updated, entry in History | R4.1, RG.6 | Must | M4 |
| T-147 | WEB | **PROVISIONAL:** a note-required change without a note: message beside Note, nothing written, typed text kept | R6.3 | Should | M4 |
| T-148 | WEB | the detail page shows number, title, description, category, state, priority, requester, assigned agent and dates; agents also see the requester email; requesters never see agent emails | R3.5, R3.6 | Must | M4 |
| T-149 | WEB | History shows entries oldest first with actor, role, Toronto time, the change sentence and the note | R6.2, R6.4 | Must | M4 |
| T-150 | WEB | user content is escaped in title, description and note (`<script>alert(1)</script>`, `<img src=x onerror=alert(1)>`) | RC.7 | Must | M4 |
| T-151 | WEB | page shell on each page: `lang="en-CA"`, the title pattern, one H1, the skip link, labelled controls, `th scope`, and `<x-meta>` separators with the visually hidden comma | RC.11, RG.10, R1.4 | Should | M4 |
| T-152 | WEB | 404 and 500 pages are generic; the 500 page shows the reference and never the exception message; the 419 page renders (through `abort(419)`) | RC.5 | Should | M4 |
| T-153 | WEB | badges always carry text (state never conveyed by colour alone) | RC.11 | Could | M4 |
| T-154 | INT | `PreventRequestForgery` is in the `web` middleware group (feature tests skip CSRF checks) | R1.3 | Should | M2 |
| T-155 | WEB | **PROVISIONAL:** confirm pages for Cancel Request, Close Request, Confirm Resolution and Take Over render and post the right fields and `form_id`; non-final targets are 404; an agent's cancel without a reason returns to the confirm page with the message on Reason for Cancelling; a confirm page for a change no longer available, or a Take Over that no longer applies, redirects to the detail page with its information message | R4.4, R5.1 | Should | M4 |
| T-156 | WEB | a stale `expected_state` shows the stale message in the error summary and keeps the typed note | R5.6 | Should | M4 |
| T-157 | WEB | Demo Accounts panel: hidden with the flag off; hidden outside `local` even with the flag on; visible locally with the flag; each button posts to `/sign-in` | R1.7 | Should | M2 |
| T-158 | WEB | Take Over through the confirm page reassigns the request with the success message | R4.4 | Should | M4 |
| T-159 | WEB | **PROVISIONAL:** requester changes in the browser: Cancel Request (confirm step), Confirm Resolution (confirm step), Reopen Request (note required) | R5.1 | Should | M4 |

### Database, Seeders and README (T-160 to T-169)

DOC tests read README tables between HTML comment markers such as `<!-- demo-accounts:start -->` (T-165), `<!-- lifecycle-table:start -->` (T-166) and `<!-- api-endpoints:start -->` (T-167), each with its `:end` partner, through `tests/Support/ReadmeTable.php`, which normalizes `\r\n` to `\n` first.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-160 | CLI | demo seeding creates the four documented accounts with the right roles | R1.6, R8.4 | Must | M2 |
| T-161 | CLI | seeding twice (`$this->seed(DatabaseSeeder::class)` twice; never `migrate:fresh` inside a test) creates no duplicates and passwords still work | R8.5 | Should | M2 |
| T-162 | CLI | `DemoSeeder` refuses outside `local` and `testing`, even with `--force`; nothing written | R1.8, RC.4 | Must | M2 |
| T-163 | CLI | seeded and factory-made people use `example.com` only; no identifier-like values | RC.10 | Should | M2 |
| T-164 | CLI | **PROVISIONAL:** every seeded history is a legal fixture path ending at the current state; seeds cover every state, category and priority (see [Domain and Data Design](03-domain-and-data-design.md)) | R6.9, R8.6, RG.12 | Should | M2 |
| T-165 | DOC | each README demo account signs in with its documented role | R1.7, R10.2 | Must | M2 |
| T-166 | DOC | **PROVISIONAL:** the README lifecycle table equals the fixture | R5.8, R10.9 | Should | M1 |
| T-167 | DOC | the README endpoint table lists exactly the `api/*` routes | R7.8, R10.7 | Must | M3 |
| T-168 | CLI | migrations roll back and re-run cleanly (`migrate:rollback` then `migrate` inside the test; never `migrate:fresh`) | R8.3, R8.1, RG.2 | Must | M2 |
| T-169 | INT | foreign keys are enforced (a request with history cannot be deleted) | R8.3 | Could | M1 |

### Platform Security and Static Rules (T-170 to T-179)

Several mirror the [Guard Greps](#guard-greps).

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-170 | INT | the hash driver is `argon2id`; new hashes start with `$argon2id$` | RC.1 | Must | M0 |
| T-171 | INT | the cipher is AES-256-GCM; an encrypted payload carries a GCM tag | RC.2 | Must | M0 |
| T-172 | STATIC | Pest `arch()->preset()->security()` plus no `dd`, `dump`, `ray`, `var_dump` | RC.7 | Must | M0 |
| T-173 | STATIC | custom arch and route audit: controllers do not use `DB` or call `ServiceRequest::find*()`; `App\Lifecycle` uses no HTTP or `DB`; actions are final and use no `Request` or `Auth`; no `env()` outside `config/`; every route except `home` (GET /, redirect only), `login`, `login.store`, the token-issuance route and `health` (/up) carries `auth` or `auth:sanctum`; no route name starts with `storage.` or `sanctum.`; every route whose URI contains `requests/{` names the parameter `serviceRequest` | R1.5, R5.5, R7.10, RG.8 | Should | M1 |
| T-174 | STATIC | weak-crypto scan: the case-insensitive patterns in `.github/guards/weak-crypto.txt` (MD5, SHA-1, DES, 3DES, RC4, ECB, AES-CBC) find nothing in project code | RC.1, RC.2 | Should | M0 |
| T-175 | STATIC | Blade views contain no `{!! !!}`, and no `HtmlString` appears in `app` or `resources/views` | RC.7 | Should | M4 |
| T-176 | STATIC | `public/js` and `resources` contain no `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `eval` or `new Function` | RC.7 | Should | M4 |
| T-177 | STATIC | `.env.example` has an empty `APP_KEY`, `APP_DEBUG=false` and no secret values; no tracked file contains an app key literal (`phpunit.xml`, `compose.yaml`, `.github/` and tests included); `.dockerignore`, once it exists, lists `.env` and `database/*.sqlite*` | RC.3 | Should | M0 |
| T-178 | INT | strict models outside production (lazy loading and missing attributes throw) | R2.7 | Could | M1 |
| T-179 | WEB | security headers on an HTML page, a JSON response and a 404; the CSP has no `unsafe-eval` or `unsafe-inline`; `/up` returns JSON with no third-party URLs | RC.7 | Should | M5 |

### Dates, Times and Session Time-Out (T-180 to T-183)

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-180 | U | the Toronto display format across the display-format fixtures in [Domain and Data Design](03-domain-and-data-design.md) | R3.5 | Should | M1 |
| T-181 | WEB | pages render Toronto time inside `<time datetime="...Z">` | R3.5 | Should | M4 |
| T-182 | WEB | history order stays correct across the fall-back hour | R6.4 | Could | M4 |
| T-183 | WEB | session time-out warning: signed-in pages render `#session-timeout` with the configured lifetime and the CSRF meta tag, and guests get neither; `POST /session/keep-alive` returns 204 with `Cache-Control: no-store` when signed in and never 204 when signed out | RC.11 | Must | M4 |

### Browser Suite, Opt-In (T-190 to T-194)

Stretch only, never part of `composer test`. Until it exists, the manual accessibility pass covers axe DevTools on every screen.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-190 | BR | smoke: every page loads with no JavaScript errors (opt-in suite) | RC.7 | Could | Stretch |
| T-191 | BR | axe: no violations on every page (`assertNoAccessibilityIssues`) | RC.11 | Could | Stretch |
| T-192 | BR | requester journey: sign in, submit, see it in My Requests | R2.1, R3.1 | Could | Stretch |
| T-193 | BR | **PROVISIONAL:** agent journey: filter the queue, Assign to Me, resolve with a note, History updated | R4.1, R4.5 | Could | Stretch |
| T-194 | BR | keyboard only: complete and submit New Request; focus lands on the error summary on failure | RC.11 | Could | Stretch |

### Provisional Rows and the Official Table

A row carries the PROVISIONAL prefix when its expectations come from the fixture, or when its arrangement or expected copy names provisional states, rules or labels. If the official table ever turns up:

1. Sam transcribes it by hand into `tests/Fixtures/lifecycle.php` and runs `composer test -- --group=f5`; the failures show every place production differs. The production, seed, copy and documentation edits that follow are listed in [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).
2. The procedure names these test edits: re-pick the example pairs and expected copy in T-001, T-002, T-023 and T-029, and in the web twins T-004 and T-005; update T-016's action-key list. T-166 then compares the updated README Lifecycle table with the fixture.
3. Rows that read the fixture (for example T-010, T-013, T-020, T-079, T-144 and T-164) follow it once it is transcribed again; the procedure names no separate edits for them.
4. The other marked rows name provisional states, rules or labels in their arrangement or copy (for example T-025's rule numbers and T-037's requester rules), so review them in the same pass.
5. If requesters lose the right to cancel, confirm a resolution and reopen (Q-04), the tests that use those five rules are deleted with them (D-05).

### How the Decisions Affect the Tests

Sam confirmed every item below on 2026-12-06. The table records what each one fixes in the suite, in case one is ever revisited.

| Item | What the Suite Follows | Tests That Depend on It | Notes |
|---|---|---|---|
| D-05, Q-01 | The provisional six-state lifecycle with 14 rules | Every row marked PROVISIONAL | Only if the official table ever turns up: transcribe it into the fixture, then follow [Provisional Rows and the Official Table](#provisional-rows-and-the-official-table) |
| D-07 (Q-05) | Only the assigned agent makes agent changes | T-013, T-014, T-017, T-021, T-022, T-145 | The fixture's actor column can say `any_agent`; T-017 already covers a synthetic any-agent rule |
| D-15 (Q-06) | 422 `validation_failed` for invalid fields; 400 for malformed JSON and query parameters | Field-validation rows such as T-025, T-028, T-053, T-055, T-056 and T-111 | One constant, `ApiErrorResponse::VALIDATION_STATUS = 422`, switches field validation to 400 |
| D-16 (Q-06) | 404, identical to a missing id, for another requester's request | T-003, T-006, T-024, T-044 | A one-line switch (Q-06); the brief test T-003 and its twin assert the chosen status |
| D-24 (Q-10) | A local-only Demo Accounts panel behind two guards | T-157 | Without the panel, T-157 goes and the README table (T-165) remains |
| D-01, D-02 (Q-03, Q-07) | Laravel 13 on PHP 8.3+; server-rendered Blade with no Node build | The tooling; every WEB row | Pest 4 follows from the PHP 8.3 floor; WEB rows read server-rendered HTML with DomCrawler, so one test style covers web and API |
| Q-02 | An AI-assisted build, fully disclosed; fixture and brief tests hand-written | `tests/Fixtures/lifecycle.php`, T-001 to T-003 | Section 5 cannot be obtained, so this default stands |
| Q-03 | About 30 hours or more of focused work, as Sam confirmed | Should and Could rows | The cut line (next section) still applies if M3 has not exited by hour 20 |

Q-06 puts the assertions affected by the two status-code switches at about 60.

### Tiers and the Cut Line

The cut line ([Milestones](07-milestones.md)) keeps the three brief tests with their web twins, the lifecycle matrix (T-013, T-020), the security configuration and the session time-out warning (T-183); Should-tier tests not yet written are dropped last, after the post-Must queue and the optional panels. Under 10 hours, the minimal lifecycle keeps T-001 to T-006, T-013, T-020, T-050, T-053, T-061, T-073, T-085, T-087, T-088, T-160, T-162, T-170, T-171 and T-183, and T-003 skips its `/history` call.

## Coverage and CI Gates

### Gates

| Gate | Rule | In Force |
|---|---|---|
| Milestone exit | A green `composer ci` ends every milestone | From M0 |
| Required to merge | CI `quality` and `tests` on PHP 8.3 (see [Workflow and Jobs](#workflow-and-jobs)) | From M0 |
| Required to merge, later | The PHP 8.4 and 8.5 legs, `readme-smoke` and `docker-smoke` (required whenever the Docker path ships, and dropped with it) | Once the post-Must queue adds them |
| Status codes | 200, 201, 400, 401, 403 and 404 each appear in a passing test | M3 exit |
| Coverage | `php artisan test --coverage --min=85` on PHP 8.3 with PCOV, lines on `app/`; the aim for `app/Lifecycle` is 100% | Enforced from M5; earlier runs report coverage only |
| Mutation | `vendor/bin/pest --mutate --parallel --class=App\\Lifecycle --min=90`; the result goes into AI Usage as evidence that AI-assisted tests were checked | Stretch |
| Browser and axe | Opt-in `composer test:browser` (Playwright), never part of `composer test` | Stretch |

Larastan stays at level 8 because level 9 costs time on Eloquent `mixed` types; 85% coverage is meaningful without testing framework glue (D-26).

### Workflow and Jobs

`.github/workflows/ci.yml` runs on push to `main`, pull requests and manual dispatch, with `permissions: contents: read`, a concurrency group with cancel-in-progress, `ubuntu-24.04`, actions pinned to commit SHAs and `persist-credentials: false`.

| Job | PHP | Steps |
|---|---|---|
| `quality` | 8.3, from M0 | `composer validate --strict`; `composer install`; `composer audit`; `vendor/bin/pint --test`; `vendor/bin/phpstan analyse --no-progress --error-format=github`; the guard greps below; `test -z "$(git ls-files .env)"`; gitleaks (a pinned, checksum-verified release binary) scans the full history with `--redact`, and any finding fails the job |
| `tests` | 8.3 from M0; 8.4 and 8.5 in the post-Must queue | `composer install` only: no `.env` and no `key:generate`, so the job proves R9.5. On 8.3, `php artisan test --ci --parallel --coverage --min=85` (PCOV, JUnit report; the minimum is enforced from M5, and earlier runs only report coverage). On 8.4 and 8.5, `php artisan test --ci --parallel --order-by=random` |
| `readme-smoke` | 8.3, post-Must queue | `composer setup`; `php artisan migrate:fresh --seed` again (repeatability); `php artisan serve` in the background; wait for `/up`; read the first requester's email and the demo password from the README Demo Accounts table (between the markers, not hard-coded in the workflow); `POST /api/v1/tokens` returns 201; `GET /api/v1/requests` with the token returns 200 and a non-empty `data`; `GET /sign-in` returns 200; `curl -sI http://127.0.0.1:8000/sign-in` shows no `X-Powered-By` header |
| `docker-smoke` | n/a; post-Must queue, shipping with the Docker path | `docker compose up -d --build`; wait for `/up`; `curl -fsS http://localhost:8000/sign-in`; `docker compose run --rm app php artisan test` |

### Guard Greps

Any match fails the `quality` job.

| Fails On | Scope or Command |
|---|---|
| `{!!` | `resources/views` |
| `HtmlString` | `app` and `resources/views` |
| `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `new Function`, `eval(` | `public/js` and `resources` |
| Inline `<script>` without `src`, `on*=` attributes or `style=` | Views |
| Weak crypto | `! grep -rniE -f .github/guards/weak-crypto.txt app bootstrap config database routes` |
| TLS verification turned off | `! grep -rniE -f .github/guards/tls-off.txt app bootstrap config database routes docker .github/workflows composer.json` |
| A committed `->only(` | `! grep -rnE -- '->only\(' tests/` |
| A committed app key | `! git grep -nE 'base64:[A-Za-z0-9+/]{43}=' -- . ':!*.md'` |

T-174 reads the same weak-crypto pattern file, and T-175, T-176 and T-177 make similar view, script and key-literal checks inside the suite, so `composer test` catches these problems before CI does. Each pattern file holds one extended regular expression per line, and both run with `-i` because Laravel writes cipher names in capitals (`'AES-256-CBC'`).

`.github/guards/weak-crypto.txt`:

```text
\b(md5|sha1)(_file)?\s*\(
hash(_hmac|_file)?\s*\(\s*['"](md5|sha1)['"]
['"](des|des-[a-z0-9-]+|rc4[a-z0-9-]*|[a-z0-9-]+-ecb|aes-(128|192|256)-cbc)['"]
```

`.github/guards/tls-off.txt`:

```text
withoutVerifying
['"]verify['"]\s*=>\s*false
CURLOPT_SSL_VERIFY(PEER|HOST)
verify_peer['"]\s*=>\s*false
--insecure
disable-tls
secure-http['"]?\s*:\s*false
```

### Repository Settings

- **Dependabot:** weekly, for Composer, GitHub Actions and Docker, with minor and patch updates grouped.
- **Secret scanning:** enable secret scanning and push protection if the plan offers them (verify at M0; private repositories on personal accounts usually cannot). The gitleaks step is the control that always runs.
- **Stretch jobs:** MySQL 8.4, PostgreSQL 17, browser and axe, mutation. The README carries a badge for the workflow.

## Gotchas

| Trap | How the Suite Handles It |
|---|---|
| `getJson()` sends `Accept: application/json` and hides the redirect-to-Sign-In bug | T-110 and T-111 send `Accept: */*` |
| Feature tests skip CSRF checks | T-154 asserts that the middleware is registered instead |
| `Sanctum::actingAs()` skips token parsing | T-073, T-074 and T-123 use real tokens or a real session |
| Laravel's `RequestGuard` caches the resolved user for the rest of the test, and Sanctum's request refresh does not clear it | Before any request that must be authenticated by a different, revoked or expired bearer token, call `$this->app['auth']->forgetGuards()`; the `withBearer(string $token)` helper does this |
| A bcrypt hash literal fails Argon2id verification, and a production-cost Argon2id literal fails the cheap-cost configuration check | Never paste password-hash literals into tests |
| A cached config could leak into tests | `composer test` runs `config:clear` first |
| CI runs Pest with `--ci`, which ignores `->only()` instead of failing | The `quality` job fails if any test file contains `->only(` |
| The 400 ms sign-in timebox would really sleep | Timebox sleeps are faked (`Sleep::fake()` in `TestCase::setUp()`) |
| On in-memory SQLite, `db:wipe` runs `VACUUM` inside the test transaction and fails | Never call `migrate:fresh` or `db:wipe` inside a test. T-161 seeds twice with `$this->seed(DatabaseSeeder::class)`; T-168 runs `migrate:rollback` then `migrate` (SQLite DDL is transactional); `readme-smoke` and probe 17 ([Milestones](07-milestones.md)) check that `migrate:fresh --seed` repeats on a file database |

## How to Run

On a fresh clone, `composer install` then `composer test` is enough: no `.env`, no `composer setup` (which is a full reset for running the app: new key, rebuilt database).

| Command | What It Runs | Notes |
|---|---|---|
| `composer test` | `php artisan config:clear --ansi`, then `php artisan test` | Extra arguments reach `php artisan test` only: `@no_additional_args` keeps them off `config:clear` |
| `composer test -- --group=brief` | The seven brief cases (T-001 to T-006) | The quickest proof of the brief's three tests |
| `composer test -- --group=f5` | The lifecycle tests | The first run after transcribing the official table; any group from `f1` to `f10` works the same way |
| `composer test -- --parallel` | The whole suite in parallel | About 3 seconds instead of about 6 to 10 |
| `composer test:coverage` | `config:clear`, `@putenv XDEBUG_MODE=coverage`, then `php artisan test --coverage --min=85` | Needs PCOV or Xdebug |
| `composer lint` | `pint --test` | Style check only |
| `composer format` | `pint` | Rewrites files |
| `composer analyse` | `phpstan analyse --memory-limit=1G --no-progress` | Larastan level 8 |
| `composer ci` | `composer validate --strict`, `lint`, `analyse`, `test`, then `composer audit` | Ends every milestone |

**With Docker** (post-Must queue): `docker compose run --rm app php artisan test`. Keep the variables that `phpunit.xml` sets out of the container environment, so tests still use in-memory SQLite: even `force="true"` cannot beat a container variable.

### Stretch Suites

Only after everything in scope is done: first the opt-in browser and axe suite (`pestphp/pest-plugin-browser`, run with `composer test:browser`), then mutation testing. Both commands are in [Gates](#gates).
