# Test Strategy

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Related:** [Project Plan](02-project-plan.md) | [Domain and Data Design](03-domain-and-data-design.md) | [API Design](04-api-design.md) | [Milestones](07-milestones.md) | [F09 Automated Tests](../features/F09-automated-tests.md)

> **Settled 2026-12-06:** D-15 and D-16 (422 and 404) | D-24 (Demo Accounts panel) | D-01 and D-02 (stack and test style) | Q-02 (the brief's section 5 on AI use) | Q-03 (time box and cut line). What each one changes in the suite: [How the Decisions Affect the Tests](#how-the-decisions-affect-the-tests).

> **Settled 2026-12-07:** Q-01 (the official lifecycle table) | D-05 (the official lifecycle) | D-07 (assigned agent only, plus rule 1)

> **Settled 2026-12-08:** T-151 also carries the `f10` group (RG.10) | CI no longer builds the Docker image (`docker-smoke` removed after one passing run)

## In Short

- Pest 4 on in-memory SQLite: `composer test` works offline straight after `composer install`, with no `.env` file, in about 6 to 10 seconds (about 3 with `--parallel`).
- The brief's three required tests are named in the brief's own words and live in `tests/Feature/Brief/BriefMinimumTest.php`, each with a web twin (T-001 to T-006); `composer test -- --group=brief` runs all seven cases (T-002 is a two-case dataset).
- Lifecycle behaviour is checked against `tests/Fixtures/lifecycle.php`, a fixture transcribed independently from the brief's table and never generated from application code, so a wrong rule cannot pass its own test.
- The catalogue holds 156 default-suite test IDs (78 Must, 69 Should, 9 Could; about 300 cases once datasets expand) plus 5 opt-in browser tests. The Must tier alone proves every brief feature.
- CI requires `quality` and the PHP 8.3 `tests` leg from M0. The 85% line-coverage gate is enforced from M5 through `composer test:coverage`, whose `--min=85` is the one place the minimum is written. The PHP 8.4 and 8.5 legs and `readme-smoke` run from 2026-12-07 (post-Must queue item 1, built early). `docker-smoke` ran once, on 2026-12-08, and passed; Sam then removed it, so CI never builds the Docker image, and the Docker files are checked only statically (T-177 and the TLS-off guard).
- Lifecycle tests follow the brief's table, which Sam supplied on 2026-12-07 (Q-01), so the provisional lifecycle is never built or tested.

## Principles

Feature 9 of the brief sets the floor: "At minimum, test: a valid transition succeeds; an invalid transition is rejected; a requester cannot view another requester's request." The rest of the suite builds on it (R9.4).

1. **Test-first lifecycle.** The domain is proven by tests before any UI exists. Before M1, `tests/Fixtures/lifecycle.php` was transcribed from the brief's table (on 2026-12-07, drafted by an isolated agent and reviewed line by line by Sam); in M1, T-010 and T-013 come next and fail (red); only then come `ServiceRequestState`, `TransitionRule` and `Lifecycle` (green). The official table (Q-01, supplied on 2026-12-07) goes straight into the fixture, so the provisional table is never built.
2. **An independent, hand-written fixture.** `ServiceRequestState` and `Lifecycle` are the only production code that names state pairs (D-06). Tests compare them with the fixture, which is transcribed by hand from the brief's lifecycle table (never from 03's Transition Rules) and never generated from application code. A mistyped rule therefore fails against the fixture instead of agreeing with itself. Limits (5, 120, 10, 5,000, 2,000) and copy are also literals in tests. The fixture and the three brief tests are hand-written, and the [AI usage log](../ai-usage-log.md) records them that way.
3. **The brief's tests, in the brief's own words.** The three required tests use the brief's exact words as names, share one file and carry the `brief` group, so reviewers find them by name and run them with one command (D-25).
4. **Every denial has a positive control.** The permitted actor succeeds on the same data, so a refusal cannot pass simply because the arrangement is broken.
5. **A rejection writes nothing.** Every rejection asserts that state, assigned agent, `updated_at` and history count are unchanged after moving the clock.
6. **Data comes through the actions.** Data for history and invariant tests is built through the actions, never with factories alone.
7. **Errors are asserted exactly.** Error tests assert the status, `code`, exact `message`, the absence of debug keys, and a `correlation_id` equal to the `X-Correlation-ID` header.
8. **Conflicts are tested deterministically.** T-033 arms a one-shot `DB::beforeExecuting()` hook that changes the row just before the compare-and-swap `UPDATE` (or, in its two reload cases, just before the action's reload); no test simulates parallel races ([Domain and Data Design](03-domain-and-data-design.md)).
9. **Must first.** Within each milestone, Must tests come first; Should items start only when that milestone's Must exit criteria are green. Each milestone ends with a green `composer ci` ([Milestones](07-milestones.md)).

## Tooling

### Runner and Libraries

- **Runner:** Pest `^4.7` with `pestphp/pest-plugin-laravel` `^4.1` (PHPUnit 12.5 underneath). Pest 5 needs PHP 8.4, and named datasets suit the transition matrix (D-25).
- **HTML queries:** `symfony/dom-crawler` and `symfony/css-selector` `^7.4` query HTML by label, heading and button name (8.x needs PHP 8.4.1).
- **Static analysis and style:** Larastan level 8 with no baseline and no ignores, over `app`, `bootstrap/app.php`, `config`, `database` and `routes` (D-26); `phpstan.neon` sets Larastan's documented `parseModelCastsMethod: true`, so enum-cast attributes are typed from each model's `casts()` body rather than read as strings ([Configuration Changes](05-security-and-privacy-design.md#configuration-changes-from-laravel-defaults)); Pint with the `laravel` preset plus `declare_strict_types`; Pest arch tests in `tests/Arch/ArchTest.php`, with source scans in `tests/Arch/SourceScanTest.php`.
- Versions and the full dependency list are in the [Project Plan](02-project-plan.md).

### Database

In-memory SQLite with `RefreshDatabase`, applied once in `tests/Pest.php`:

```php
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
```

Never `DatabaseTruncation`: Laravel truncates SQLite with `DELETE FROM`, which the history triggers block.

### Application Setup

`Tests\TestCase::createApplication()` does not call `parent::createApplication()`, because the parent bootstraps the application, and so reads `.env`, before it returns. It repeats the framework's few bootstrap steps itself instead, always loading the committed, comments-only `tests/Fixtures/empty.env` in place of `.env`, so tests never need or read a `.env` file (a missing `.env` would otherwise print a WARN line on every feature test). Test settings live in `phpunit.xml`. The framework's optional `WithCachedConfig` and `WithCachedRoutes` steps are left out, because this project uses neither. Once the application is bootstrapped:

1. When `app.key` is blank, it sets an ephemeral key (`'base64:'.base64_encode(Encrypter::generateKey('aes-256-gcm'))`, then `$app->forgetInstance('encrypter')`), so `composer test` works straight after `composer install` and no key is ever committed.
2. It checks the effective database, read the way Laravel's `DatabaseManager` parses the default connection (through `ConfigurationUrlParser`, so a `DB_URL` is applied first), and throws `RuntimeException('Tests must use an in-memory or test database; refusing to use '.$database.'.')` unless that database is in-memory (`:memory:`) or its name (for SQLite, the file name, not a folder) contains `test`.

The guard cannot live in `beforeRefreshingDatabase()`: `RefreshDatabase` declares that hook itself, and the trait method applied by Pest shadows a TestCase override. `TestCase::setUp()` calls `Sleep::fake()` after `parent::setUp()`, then `Http::preventStrayRequests()`; `TestCase::tearDown()` calls `Request::setTrustedHosts([])` before `parent::tearDown()` ([Gotchas](#gotchas)).

### PHPUnit Configuration

`phpunit.xml` removes `BCRYPT_ROUNDS`; adds `ARGON_MEMORY=1024`, `ARGON_TIME=1`, `ARGON_THREADS=1`, `APP_DEBUG=false` and `LOG_CHANNEL='null'` (quoted: `env()` reads a bare `null` as PHP null, which names no channel and sends log lines to the emergency log); sets no `APP_KEY`; keeps in-memory SQLite, `CACHE_STORE=array` and `SESSION_DRIVER=array`; turns on `failOnRisky`, `failOnWarning`, `failOnDeprecation`, `failOnEmptyTestSuite` and `beStrictAboutOutputDuringTests`; and defines the Unit, Feature and Arch suites ([Security and Privacy Design](05-security-and-privacy-design.md) lists every configuration change).

A test that asserts log records points `logging.default` at a channel with a Monolog `TestHandler` for its own run and reads the records from it (T-116, T-117, T-152). The correlation ID is in each record's `extra` member, added by Laravel's `ContextLogProcessor`; Laravel's `MessageLogged` event carries only the context passed to the log call, so listening for it would miss the ID.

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

The functions and expectations are in `tests/Pest.php`, which also registers the two lifecycle datasets; the shared classes are in `tests/Support/`, and a feature folder may keep classes of its own in a `Support/` subfolder (the last two rows).

| Helper | Notes |
|---|---|
| `apiAs(User $user)` | Wraps `Sanctum::actingAs()` with every ability and returns the running test case, so a request can follow (`apiAs($avery)->getJson(...)`) |
| `submitRequest()`, `assignToMe()`, `transition()` | Arrangement helpers named for the three write paths |
| `toBeApiError(int $status, string $code, ?string $message = null)` | Status, `Content-Type: application/json`, `code` and, when given, the exact `message`; no `exception`, `file`, `line`, `trace` or `debug` member; and a `correlation_id` equal to the `X-Correlation-ID` header |
| `toHaveFieldError(string $field, string $message)` | That field's messages in `errors` are exactly `[$message]` |
| `snapshot(ServiceRequest $serviceRequest)` | State, agent, `updated_at` and history count |
| `caught(Closure $callback)` | Runs the callback and returns the exception it throws, so a test can assert its class, exact message and details; fails if nothing is thrown |
| `withoutCorrelationId(array $json)` | Drops `correlation_id` before comparing bodies |
| `html(TestResponse $response)` | DomCrawler over the response |
| `visibleText(Crawler $nodes)` | The text a sighted user reads: the nodes' text without anything inside `.visually-hidden`, so items separated through `<x-meta>` read "Riley Requester \| Requester" |
| `withBearer(string $token)` | Calls `$this->app['auth']->forgetGuards()`, then sends `Authorization: Bearer` and returns the running test case (see [Gotchas](#gotchas)) |
| `currentTest()` | The running feature test case, for helpers that send requests |
| `Tests\Support\LifecycleFixture` | Reads the test oracle, never changes it, and provides the `'state pairs'` and `'allowed rules'` datasets ([Test Oracle](#test-oracle)) |
| `Tests\Support\Invariants` | `assertHold(int $serviceRequestId)` checks the T-036 invariants on the raw rows, so a cast cannot hide a bad value; state codes come from the oracle or literals, never application code |
| `Tests\Support\ReadmeTable` | Reads a README table between its comment markers, normalizing `\r\n` first (T-165 to T-167) |
| `Tests\Support\GuardPatterns`, `Tests\Support\RepositoryFiles` | The source scans: the `.github/guards/` pattern files, read as CI's `grep -iE` reads them, and the committable files, worked out as git would by reading each folder's `.gitignore` on the way down (through `IgnorePatterns`) and never entering an ignored folder, without calling git, so the scans also work in a copy with no `.git`, such as the Docker image; `gitignores()` gives every `.gitignore` with its patterns |
| `Tests\Support\IgnorePatterns` | Ignore patterns in the one form `.gitignore` and `.dockerignore` can share (anchored at the root, `**` for any number of folders, `!` to take a path back): `fromGitignore()` translates one `.gitignore`, and `excludes()` applies a list as Docker's build context does (the last matching line wins, and a match on a folder covers everything in it), so `.gitignore` is the one source of what both leave out; a pattern it cannot translate fails loudly |
| `Tests\Support\DockerIgnore` | Reads `.dockerignore` as Docker does (T-177): `block()` is the part between its gitignore markers, `expectedBlock()` rebuilds that block from the `.gitignore` files `RepositoryFiles` reads, and `patterns()` lists its patterns, or only those outside the block |
| `Tests\Support\FolderFiles` | The committable files of any type under given folders, for the scans that read views, scripts and stylesheets (T-175, T-176, T-198) |
| `Tests\Support\RequestGuards` | The two global guards that refuse a request before the app reads it (T-114, T-152): `downForMaintenance(Application)` is `php artisan down` with no options, held in memory (`ArrayMaintenanceMode`) instead of in `storage/framework/down`, which every other test process would also see, and the returned mode's `deactivate()` is `php artisan up`; `contentLengthOverLimit()` is a `Content-Length` one byte over `post_max_size`, and fails if `post_max_size` sets no limit |
| `Tests\Support\LayoutPages` | Test-only pages on the two layouts, rendered inside the `web` group, with stand-in routes for the navigation and Sign Out only while the real ones do not exist, so the layout and component tests run before the screens (T-151, T-152, T-183) |
| `Tests\Support\Screens` | The pages a page-wide rule is checked on, written once so the tests that walk them cannot drift apart: `registerErrorPages()` adds a test-only route for each error page no real URL raises on its own (403 with the policy's message, 419, 429, a 405, 401, 402, 503, a 502 and an unexpected exception for the 500; T-151, T-179), and `signedIn()` lists the real screens on the seeded demo data for both roles, a Closed request and the 403 and 404 pages included (T-179, T-183) |
| `Tests\Support\Badges` | The badge rows of [Badge Colours](../wireframes/README.md#badge-colours) written out as literals (code, label, tone), never read from the application, and a renderer for one badge (T-153) |
| `Tests\Support\PageShell` | T-151's shell checks for one page, called from each screen's own test file: language, title pattern, one H1, skip link, the header for the expected viewer (name and role, the role's navigation in order and one Sign Out form, or the product name alone for a guest), labelled controls, named buttons, `th scope`, unique ids, exactly one CSRF field equal to the session token on every POST form and none on GET or `method="dialog"` forms, the `<x-meta>` separators and the footer |
| `Tests\Support\DetailPage` | The detail-page and confirm-step tests (S4, S6, S7): the actions a page offers and the ones the oracle expects for each viewer, a request brought to a state through the actions along the oracle's rows, a form on the page submitted as a browser would, and the Details and History readers; `dialog()` places a confirm-step dialog from its `<template>` into a page of its own, as `confirm-dialog.js` places it, and `submit()` also takes such a dialog |
| `Tests\Support\RequestLists` | The list tests (S2, S5): headers, rows, numbers, categories, the summary line, filter options and selected values, and link targets, read as a sighted user reads them (visible text only, whitespace collapsed) |
| `tests/Feature/Api/Requests/Support/`: `Arrange`, `Submission` | The submit, view and list tests: a valid create body (which T-114's 413 case also sends), the list URL, and a submission checked exactly against literal messages (the three `malformed_json` messages included) |
| `tests/Feature/Api/Transitions/Support/`: `Cast`, `Expected`, `Responses` | The transition and assignment tests: the four people and requests brought to a state through the actions along the oracle's rows; the expected error bodies, with literal copy and states named by the oracle; and the shared response and nothing-written checks |

### Test Oracle

`tests/Fixtures/lifecycle.php` is transcribed independently from the brief's table as quoted in [The Brief](01-requirements-review.md#lifecycle-table-supplied-2026-12-07), read with Sam's decisions printed under it, and from nothing else: not from the [Transition Rules](03-domain-and-data-design.md#transition-rules) in 03, which the rule files follow. A misreading of the brief in 03 therefore fails T-013 instead of agreeing with itself, and Sam checks the fixture line by line against The Brief (D-06). On 2026-12-07 it was drafted by an isolated agent that read only that table, Sam's decisions and the transcription rules below (never 03, the change specification or application code), and its values matched a separate derivation made while planning the change. It is never generated from application code. Tests read it through `Tests\Support\LifecycleFixture`, which provides two datasets: `'state pairs'` (25 cases) and `'allowed rules'` (7 cases). Its shape, with the header it must carry:

```php
<?php

// TEST ORACLE: transcribed from the brief's table "Lifecycle: allowed state transitions" (supplied by Sam on
// 2026-12-07; quoted in docs/plans-and-milestones/01-requirements-review.md, The Brief), read with Sam's
// decisions printed under it: "Agent" is the request's assigned agent (D-07), and in row 1 any agent may also
// start work on an unassigned request, which assigns it to them. Never generated from application code.
// To change it, see README > Lifecycle > Changing the Lifecycle.
return [
    'states' => [/* state codes, in the order the table first names them */],
    'initial' => '', // the one state no row enters
    'final' => [/* the states the table calls final */],
    // [from, to, actor (requester | assigned_agent | assigned_agent_or_any_if_unassigned | any_agent), note_required]
    'allowed' => [
        // one row per row of the table that names a To state, in the table's order
    ],
];
```

**Transcription rules** (from the table's words to the fixture):

- **States:** each state the table names, as a snake_case code of its label (In Progress is `in_progress`), in the order the table first names it.
- **Initial and final:** `initial` is the one state that no row enters; `final` lists the states the table calls final ("Closed is final. No further changes are allowed."), and no `allowed` row leaves them.
- **Rows:** one `[from, to, actor, note_required]` row for each row of the table that names a To state, in its order; a row whose Who names two actors gives two rows, the first-named actor first. A row with no To state (Closed's) gives none.
- **Actor** (the Who column, read with Sam's decisions): "Agent" on a row whose Rule is "Request becomes assigned to that agent if unassigned." is `assigned_agent_or_any_if_unassigned`; "Agent" on any other row is `assigned_agent` (D-07); "Requester (own request)" is `requester`. `any_agent` (any agent, whoever holds the request) is in the vocabulary for T-017's synthetic rule and later changes.
- **Note:** `note_required` is `true` where the Rule says a note, notes or a reason "is required" or "are required", otherwise `false`.

How the tests read the actor column (T-013, T-017 and T-079 assert it):

| Fixture Actor | `role` | `assignedAgentOnly` | `assignsIfUnassigned` | `:who` Phrase |
|---|---|---|---|---|
| `requester` | requester | true (unused for requesters) | false | "the requester" |
| `assigned_agent` | agent | true | false | "the assigned agent" |
| `assigned_agent_or_any_if_unassigned` | agent | true | true | "an agent" (request unassigned) or "the assigned agent" (assigned) |
| `any_agent` | agent | false | false | "an agent" |

### Suite Layout

Tests live in `tests/Unit`, `tests/Arch` and `tests/Feature`; the feature tests are split into `Brief`, `Api`, `Domain`, `Web`, `Platform`, `Database` and `Docs`. The [Project Plan](02-project-plan.md) shows where `tests/` sits in the repository; the files written so far (M0 to M5) are these, with the test IDs each holds:

| Folder | Files (Test IDs) |
|---|---|
| `tests/Unit` | `Lifecycle/StatesTest.php` (T-010 to T-012) \| `Lifecycle/RuleTableTest.php` (T-013, T-015, T-016) \| `Lifecycle/WhoMayActTest.php` (T-014, T-017) \| `Models/ServiceRequestNumberTest.php` (T-063) \| `Support/DisplayTimeTest.php` (T-180) |
| `tests/Arch` | `ArchTest.php` (T-172, T-173) \| `SourceScanTest.php` (T-173, T-174, T-177) \| `ViewAndScriptScanTest.php` (T-175, T-176, T-198) |
| `tests/Feature/Domain` | `CompareAndSwapTest.php` (T-033) \| `AtomicityTest.php` (T-034) \| `TimestampsTest.php` (T-035) \| `InvariantsTest.php` (T-036) \| `PolicyTest.php` (T-077) \| `AppendOnlyHistoryTest.php` (T-106, T-107) |
| `tests/Feature/Web` | `SignInTest.php` (T-130 to T-135, T-151) \| `DemoAccountsPanelTest.php` (T-157) \| `PageShellTest.php` (T-151) \| `ErrorPagesTest.php` (T-152) \| `BadgeTest.php` (T-153) \| `SessionTimeoutTest.php` (T-183) \| `MyRequestsTest.php` (T-136, T-137, T-151) \| `RequestQueueTest.php` (T-142, T-143, T-151) \| `NewRequestTest.php` (T-138 to T-140, T-151) \| `RequestDetailTest.php` (T-141, T-144, T-145, T-148 to T-151, T-182) \| `RequestActionsTest.php` (T-146, T-147, T-156, T-199) \| `ConfirmStepsTest.php` (T-151, T-155, T-158, T-159) \| `TimeTest.php` (T-181) |
| `tests/Feature/Platform` | `CryptographyTest.php` (T-170, T-171) \| `StrictModelsTest.php` (T-178) \| `TrustedHostsTest.php` (T-178) \| `RouteAuditTest.php` (T-173) \| `CsrfTest.php` (T-154) \| `SecurityHeadersTest.php` (T-179) |
| `tests/Feature/Database` | `ForeignKeysTest.php` (T-169) \| `MigrationsTest.php` (T-168) \| `SeederTest.php` (T-160 to T-164) |
| `tests/Feature/Docs` | `ReadmeLifecycleTest.php` (T-166) \| `ReadmeDemoAccountsTest.php` (T-165) \| `ReadmeEndpointsTest.php` (T-167) |
| `tests/Feature/Api/Auth` | `TokenIssuanceTest.php` (T-070 to T-072) \| `BearerAuthenticationTest.php` (T-073, T-074) \| `TokenStorageTest.php` (T-075) \| `CurrentUserTest.php` (T-076) \| `TokenRevocationTest.php` (T-078) |
| `tests/Feature/Api/Requests` | `SubmitRequestTest.php` (T-050, T-052, T-061) \| `ViewRequestTest.php` (T-051) \| `SubmitValidationTest.php` (T-053 to T-060, T-064) \| `MalformedJsonTest.php` (T-062) \| `ListRequestsTest.php` (T-085, T-086, T-089, T-090, T-094) \| `ListFiltersTest.php` (T-087, T-088, T-096) \| `ListPaginationTest.php` (T-091 to T-093) \| `Support/` (`Arrange`, `Submission`) |
| `tests/Feature/Api/Transitions` | `TransitionMatrixTest.php` (T-020, T-021, T-024) \| `WhoMayTransitionTest.php` (T-023, T-037, T-196, T-197) \| `TransitionNotesTest.php` (T-025 to T-027) \| `TransitionRejectionsTest.php` (T-028, T-029, T-031, T-032) \| `PrecedenceTest.php` (T-030) \| `AssigneeTest.php` (T-040 to T-047) \| `StartWorkTest.php` (T-195) \| `Support/` (`Cast`, `Expected`, `Responses`) |
| `tests/Feature/Api/History` | `HistoryEntriesTest.php` (T-100, T-101, T-103) \| `HistoryOrderTest.php` (T-102) \| `HistoryVisibilityTest.php` (T-104) \| `HistoryMethodsTest.php` (T-105) |
| `tests/Feature/Api/Contract` | `JsonOnlyTest.php` (T-110, T-111, T-123) \| `RoutingErrorsTest.php` (T-112, T-113) \| `ErrorEnvelopeTest.php` (T-114, T-118) \| `CorrelationIdTest.php` (T-115, T-116) \| `ServerErrorTest.php` (T-117) \| `RepresentationTest.php` (T-119, T-120) \| `RateLimitTest.php` (T-122) \| `CorsTest.php` (T-121) |
| `tests/Feature/Api/Reference` | `MetaTest.php` (T-079) |
| `tests/Feature/Brief` | `BriefMinimumTest.php` (T-004 to T-006, the web twins, M4); T-001 to T-003, which Sam writes by hand (M3), go above them |

## The Three Brief Tests

The example pairs in T-001, T-002, T-004 and T-005 come from the brief's lifecycle table; T-003 and T-006 do not depend on the lifecycle.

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
| `from a final state` | A Closed request, built through the actions | `{"to_state": "in_progress", "note": "Trying again."}` | 409 `invalid_transition`; message "SR-000N is Closed, a final state, so its state cannot change." (number from `$serviceRequest->number`); `current_state` `closed`; `requested_state` `in_progress`; `allowed_next_states` `[]` |
| `skipping a step` | A New request assigned to Avery | `{"to_state": "resolved", "note": "Done."}` | 409 `invalid_transition`; message "SR-000N cannot move from New to Resolved. Allowed next states: In Progress."; `allowed_next_states` `["in_progress"]` |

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
| T-005 | A forged post with `to_state` `closed` on a New request assigned to Avery; the response redirects to the detail page (a 302: the web never answers 409); the error summary shows the `invalid_transition` message, linked to `#request-status`; nothing is written. |
| T-006 | Robin gets the 404 page ("Page Not Found") for Riley's request URL, without the title; Riley gets 200; Robin's My Requests lists exactly one row, Robin's own request, and not Riley's. |

Groups: T-004 `brief`, `f4`, `f5`, `f6` | T-005 `brief`, `f5` | T-006 `brief`, `f3`. The twins do not carry `f9`, which only the three API tests carry.

## Test Catalogue

Every test has a stable ID: new tests are added at the end of their sequence, and nothing is renumbered. Requirement IDs are defined in the [Requirements Review](01-requirements-review.md); each feature's acceptance criteria are in its spec ([F01](../features/F01-sign-in-and-roles.md) to [F10](../features/F10-readme.md)).

### How to Read the Catalogue

- **Layer:** U unit (no database) | INT feature without HTTP | API JSON over HTTP | WEB HTML over HTTP | CLI Artisan and seeders | DOC README checks | STATIC arch rules and source scans | BR browser (opt-in).
- **Tier:** Must (proves a brief feature or a visible constraint) | Should (builds reviewer trust) | Could (Stretch).
- **Milestone:** the milestone whose test list includes the test. "M5" on T-079 means the post-Must queue; "Stretch" means the opt-in browser suite.
- **Lifecycle rows:** [Lifecycle-Dependent Rows](#lifecycle-dependent-rows) lists the rows that read the fixture or name lifecycle states, rules or labels; review them whenever the lifecycle changes. A withdrawn row keeps its ID, says why, and is not counted.

### Totals and Coverage of the Brief

78 Must, 69 Should and 9 Could tests make up the default suite (156 IDs, about 300 cases once datasets expand), plus 5 opt-in browser tests; T-022 is withdrawn and not counted. The Must tier alone proves every brief feature. Every explicit (E) requirement has a Must test except the README prose items (RG.1, R10.1, R10.3 to R10.6), which are checked manually or by `readme-smoke`.

| Milestone | Must | Should | Could | Total |
|---|---|---|---|---|
| M0 | 3 | 2 | 0 | 5 |
| M1 | 5 | 14 | 2 | 21 |
| M2 | 8 | 7 | 0 | 15 |
| M3 | 46 | 31 | 3 | 80 |
| M4 | 16 | 13 | 3 | 32 |
| M5 (with the post-Must queue) | 0 | 2 | 1 | 3 |
| **Default suite** | **78** | **69** | **9** | **156** |
| Stretch (opt-in browser suite) | 0 | 0 | 5 | 5 |

### Brief Tests and Web Twins (T-001 to T-006)

Arrangements and assertions: [The Three Brief Tests](#the-three-brief-tests).

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-001 | API | `a valid transition succeeds` (see [The Three Brief Tests](#the-three-brief-tests)) | R9.1, R5.1, R4.5, R6.1, R6.2, R6.3, R6.8 | Must | M3 |
| T-002 | API | `an invalid transition is rejected` (see [The Three Brief Tests](#the-three-brief-tests)) | R9.2, R5.2, R5.3, RC.6 | Must | M3 |
| T-003 | API | `a requester cannot view another requester's request` (see [The Three Brief Tests](#the-three-brief-tests)) | R9.3, R3.1, R3.2, R7.3 | Must | M3 |
| T-004 | WEB | `a valid transition succeeds in the web UI` | R9.1, R4.5, R6.4, RG.4 | Must | M4 |
| T-005 | WEB | `an invalid transition is rejected in the web UI` | R9.2, R5.3 | Must | M4 |
| T-006 | WEB | `a requester cannot view another requester's request in the web UI` | R9.3, R3.2 | Must | M4 |

### Lifecycle Definition (T-010 to T-017)

Unit tests comparing `ServiceRequestState`, `TransitionRule` and `Lifecycle` with the fixture; T-010 and T-013 come first in M1.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-010 | U | state codes equal the fixture's states, in order | R5.5 | Must | M1 |
| T-011 | U | state labels are the exact Title Case copy | R3.5, RC.12 | Should | M1 |
| T-012 | U | final states equal the fixture's final states | R5.2, RG.7 | Should | M1 |
| T-013 | U | the rule table allows exactly the fixture's (from, to, actor) rows over every ordered pair and role (50 cases); each agent rule's `assignedAgentOnly` and `assignsIfUnassigned` match its actor (`assigned_agent`: true, false \| `assigned_agent_or_any_if_unassigned`: true, true \| `any_agent`: false, false) | R5.1, R5.2, R5.5 | Must | M1 |
| T-014 | U | `availableTo()` per state for owner, assigned agent, other agent and unassigned agent matches the fixture's actor column, Start Work for an agent on an unassigned New request included (see [Domain and Data Design](03-domain-and-data-design.md)) | R4.6, R5.5, R4.9 | Should | M1 |
| T-015 | U | the note requirement of each rule matches the fixture | R6.3 | Should | M1 |
| T-016 | U | definition integrity: known states, no self-loops, no duplicates, reachability, exits, agent-required entry rule, `assignsIfUnassigned` only on such a rule, note messages, Title Case labels, the six action keys | R5.5, RC.12 | Should | M1 |
| T-017 | U | `TransitionRule::permits()` for the owning requester, another requester, the assigned agent, another agent, an agent on an unassigned request (allowed by rule 1, refused by an assigned-agent rule without `assignsIfUnassigned`), and a synthetic any-agent rule, driven by the fixture's actor column | R4.7, R5.7 | Must | M1 |

### Transitions and Assignment (T-020 to T-047, T-195 to T-197)

`POST .../transitions` and `PUT .../assignee`, plus domain tests without HTTP (T-033 to T-036). T-021 and T-024 reuse T-020's matrix file and arrangement as extra datasets.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-020 | API | transition matrix over HTTP: every ordered pair as the assigned agent and every requester rule as the owner (27 cases); allowed → 200 and one `state_changed` entry; a pair whose rules belong only to the other role → 403 `forbidden` (Resolved to In Progress for the agent); same state and every other pair → 409 `invalid_transition`; rejections write nothing | R5.1, R5.2, R7.5 | Must | M3 |
| T-021 | API | another agent is refused on each agent rule of the fixture (`assigned_agent` and `assigned_agent_or_any_if_unassigned`) while the request is assigned to someone else (403 `not_assignee`, take-over message); the assigned agent then succeeds | R4.7, R5.7, RC.6 | Must | M3 |
| T-022 | API | **Withdrawn 2026-12-07** (with the official lifecycle no assigned-agent-only rule leaves a state that can be unassigned: Start Work, the only rule leaving New, accepts any agent while the request is unassigned, so "Assign SR-000N to yourself before changing its state." cannot occur; T-195 covers Start Work on an unassigned request) | R4.7 | n/a | n/a |
| T-023 | API | the owning requester is refused on agent-only pairs (403 `forbidden`: "Only the assigned agent can move SR-000N to In Progress." from On Hold, and "Only an agent can move SR-000N to In Progress." on an unassigned New request) and allowed on the requester rules | R1.5, R5.7 | Must | M3 |
| T-024 | API | another requester gets 404 for every transition and assignment call | R3.2 | Should | M3 |
| T-025 | API | note-required rules refuse a missing or whitespace-only note (422 on `note`, the rule's message, nothing written) for rules 2, 4 and 7 (Put on Hold, Resolve Request, Reopen Request) | R6.3, R5.1 | Must | M3 |
| T-026 | API | note-optional rules (1, 3, 5 and 6) succeed without a note; the entry's note is null | R6.3 | Should | M3 |
| T-027 | API | note length: 2,000 characters accepted, 2,001 refused | R6.3 | Should | M3 |
| T-028 | API | unknown or malformed `to_state` (`done`, `cancelled`, `IN_PROGRESS`, `In Progress`, `42`, an array) → 422 with "Choose a valid state: new \| in_progress \| on_hold \| resolved \| closed.", never 500; an empty `to_state` becomes null, so it gets the required message, "Choose the state to move this request to." ([Change State](04-api-design.md#change-state)) | R5.4 | Must | M3 |
| T-029 | API | same-state copy: "SR-000N is already In Progress." | R5.3 | Should | M3 |
| T-030 | API | combined errors follow the documented precedence, role before assignment included (another agent asking Resolved to In Progress gets 403 `forbidden`, not `not_assignee`) (see [API Design](04-api-design.md)). Under the official lifecycle the transition policy's 403 cannot be reached over HTTP (agents and the owning requester pass it, and another requester gets 404 first), so the policy-before-422 step is shown through `PUT .../assignee` | R5.3, R7.7 | Should | M3 |
| T-031 | API | `expected_state`: stale → 409 `stale_state` with `current_state`; matching → 200 | R5.6 | Should | M3 |
| T-032 | API | double submit: the second identical call → 409 and writes nothing (state, `updated_at` and history count unchanged from after the first call) | R5.6, R6.1 | Should | M3 |
| T-033 | INT | compare-and-swap: a one-shot `DB::beforeExecuting()` hook sets the row to On Hold just before the `UPDATE` of an In Progress to Resolved change sent without `expected_state` → `StaleStateException` naming On Hold (409 `stale_state`, `expected_state` `in_progress`, `current_state` `on_hold`); after the rollback, state, assigned agent, `updated_at` and history count equal the snapshot, and with no competing change the same command then succeeds. The same pattern covers: the hook giving the row to another agent, state unchanged, before that non-claim change (`StaleStateException` naming In Progress); an Assign to Me losing to another agent's Assign to Me (409 `already_assigned` naming that agent, with `assigned_agent`; row 8 of the assignment rules); a Take Over twin whose hook closes the request first (409 `request_in_final_state`: "SR-000N is Closed, a final state, so its assignment cannot change."); and two claim twins, a Start Work on an unassigned New request whose hook gives the row to another agent, once as that agent's Assign to Me (still New: naming New) and once as their Start Work (naming In Progress). Two reload cases arm the hook just before the action's reload, as if a change committed while the command waited for the row: a Take Over that waits while a Put on Hold is saved one second later, and a Confirm Resolution that waits while a Take Over is saved one second later; each succeeds with `updated_at` (and `closed_at`) and its new entries stamped at the later second, history in order, and the T-036 invariants holding (see [Concurrency Handling](03-domain-and-data-design.md#concurrency-handling)). On a database file, two connections show that a transaction takes the write lock when it begins: while the first is open, the second's begin waits `busy_timeout` and fails with "database is locked", leaving Laravel and PDO both outside a transaction, and once the first commits the second begins (PHP 8.3 through `App\Database\SQLiteConnection`, 8.4+ through IMMEDIATE) | R5.6 | Must | M1 |
| T-034 | INT | atomicity: a failing history insert rolls the state change back | R6.1, RC.5 | Should | M1 |
| T-035 | INT | timestamps: `resolved_at` set on Resolved and cleared on reopen; `closed_at` set on Closed only; `assigned_at` on assignment and on a Start Work that assigns | R3.6, R4.4, R4.9 | Should | M1 |
| T-036 | INT | the invariants in [Domain and Data Design](03-domain-and-data-design.md) hold after every rule and assignment command, a Start Work that assigns (two entries) included | R6.9, R5.1 | Should | M1 |
| T-037 | API | requester rules: Confirm Resolution and Reopen Request (note required) succeed for the owner; entries have `actor_role` `requester` | R5.1 | Should | M3 |
| T-040 | API | an agent assigns an unassigned request to themselves: 200; `assigned_agent` and `assigned_at` set; `assignee_changed` entry | R4.1, R7.9, R6.7 | Must | M3 |
| T-041 | API | assigning yourself again: 200, no change, no new entry | R4.1, R7.6 | Should | M3 |
| T-042 | API | Take Over with `take_over_from`: 200; the entry records previous and new agent and the note | R4.4, R6.7 | Must | M3 |
| T-043 | API | an `agent_id` field is ignored; the caller becomes the assigned agent | R4.3 | Should | M3 |
| T-044 | API | owning requester → 403 `forbidden`; another requester → 404 | R4.2, R3.2 | Must | M3 |
| T-045 | API | Closed requests cannot be assigned (409 `request_in_final_state`) | R4.8 | Must | M3 |
| T-046 | API | held by another agent without `take_over_from` → 409 `already_assigned`; a stale `take_over_from` → 409 with the stale take-over message | R4.4 | Should | M3 |
| T-047 | API | unauthenticated assignment → 401 | R1.9 | Must | M3 |
| T-195 | API | Start Work on an unassigned New request assigns it to the agent (rule 1): 200; `assigned_agent` is the caller and `assigned_at` equals `updated_at`; exactly two new entries, `assignee_changed` (none to the caller, note null) then `state_changed` (New to In Progress, with the submitted note), same `created_at`, ids in that order; when the caller already holds the request, one `state_changed` entry and `assigned_at` unchanged | R4.9, R5.1, R6.1, R6.7 | Must | M3 |
| T-196 | API | agents cannot reopen: the assigned agent's Resolved to In Progress → 403 `forbidden` "Only the requester can move SR-000N to In Progress."; nothing written; the owning requester then reopens with a note (200) | R5.7, R5.2 | Should | M3 |
| T-197 | API | requesters act only on Resolved: for the owner's request in New (assigned and unassigned), In Progress and On Hold, `actions.transitions` is empty, every pair in the lifecycle → 403 `forbidden` with the derived `:who`, every other pair → 409; nothing written; in Resolved the owner's two rules succeed | R1.5, R5.7 | Should | M3 |

### Submitting, Viewing and Listing Requests (T-050 to T-064, T-085 to T-096)

T-054 to T-060 extend T-053's validation dataset. T-095 was never assigned, so it has no row.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-050 | API | a requester creates a request: 201, `Location`, number, New, requester = self, unassigned, dates, one `created` entry | R2.1, R2.7, R2.8, R2.10, R7.4 | Must | M3 |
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
| T-062 | API | malformed JSON, a non-object body (a non-empty array, a string, a number, `true` or `null`) and a JSON-looking body sent without a JSON `Content-Type` → 400 `malformed_json` with the matching message, on all four body endpoints, writing nothing; an empty body or an empty `[]` counts as `{}` and reaches validation instead | R7.7, R7.11 | Must | M3 |
| T-063 | U | request numbers format as SR-0001 and SR-12345 | R3.5 | Should | M1 |
| T-064 | API | control characters in the title → "Remove unsupported characters from the title." | R2.5 | Should | M3 |
| T-085 | API | a requester's list holds only their own requests; totals count only theirs | R3.1, R7.2 | Must | M3 |
| T-086 | API | an agent's list holds every request | R3.3 | Must | M3 |
| T-087 | API | agents filter by each of the five states | R3.4 | Must | M3 |
| T-088 | API | an invalid state filter (`done`, `cancelled`, `NEW`, `In Progress`, `state[]=new`) → 400 `invalid_query_parameter` listing the five valid states, never 500 | R3.4, R7.7 | Must | M3 |
| T-089 | API | requesters cannot widen scope with `requester_id` or `assigned_agent_id` parameters; their state filter stays scoped | R3.1 | Must | M3 |
| T-090 | API | list items carry number, title, state, priority, requester, assigned agent and dates | R3.5 | Must | M3 |
| T-091 | API | pagination: `meta` and `links` keep filters, and the links carry only the applied filters and a valid `per_page`, in the order `state`, `assigned`, `per_page`, `page`, never an unknown parameter or empty value; `per_page` default 15, maximum 100 (101 → 400); a page past the end → empty `data`, including a page too large to address, which is read as the highest page ([Filters, Sorting and Pagination](04-api-design.md#filters-sorting-and-pagination)) | R3.7 | Should | M3 |
| T-092 | API | sorted by `updated_at` descending with `id` tie-break, stable when timestamps are equal | R3.7 | Should | M3 |
| T-093 | API | the query count does not grow with the number of rows | R3.7 | Could | M3 |
| T-094 | API | an empty list → 200 with `data: []` | R3.8 | Should | M3 |
| T-096 | API | `assigned=me` and `assigned=unassigned` filters | R3.10 | Should | M3 |

### Authentication, Tokens and Policy (T-070 to T-079)

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-070 | API | token issuance with demo credentials (factory accounts with the demo accounts' names, emails and published password, so the test needs no seeder): 201; `token`, `token_type` Bearer, `expires_at` about 8 hours ahead, user with role | R1.9, R7.12, RC.9 | Must | M3 |
| T-071 | API | wrong password and unknown email → identical 401 `invalid_credentials` bodies | R1.2 | Must | M3 |
| T-072 | API | token endpoint throttled: the sixth attempt in a minute → 429 `rate_limited` with `Retry-After` | R1.2 | Should | M3 |
| T-073 | API | every protected endpoint without a token → 401 `unauthenticated` with `WWW-Authenticate: Bearer`; a second case keeps the endpoint list equal to the API's routes (all but token issuance), so a new route such as `/meta` must join the list | R1.9, R7.7 | Must | M3 |
| T-074 | API | garbage, revoked and expired (`travel(481)->minutes()`) tokens → 401 | R1.9 | Must | M3 |
| T-075 | INT | tokens are stored as digests (the plaintext never appears in the database) | R7.12 | Could | M3 |
| T-076 | API | `GET /api/v1/me` returns id, name, email, role and role label | R7.13 | Should | M3 |
| T-077 | INT | policy matrix: `viewAny`, `view`, `create`, `assign`, `transition` for owner, other requester and agent | R1.5, R3.1 | Should | M1 |
| T-078 | API | `DELETE /api/v1/tokens/current` → 204; the token then gets 401 | R7.12, R7.6 | Must | M3 |
| T-079 | API | `GET /api/v1/meta` returns states, rules (`transitions`, equal to the fixture; `assigned_agent_only` and `assigns_if_unassigned` from its actor column), categories, priorities and roles, the same for a requester and an agent | R7.13 | Should | M5 |

### History (T-100 to T-107)

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-100 | API | creation is recorded: no previous state, then New, by the requester | R2.8, R6.7 | Must | M3 |
| T-101 | API | assignment and take-over entries record previous and new agent and the actor | R6.7 | Should | M3 |
| T-102 | API | entries run oldest first with `id` tie-break across a scripted lifecycle, the two same-second entries of a Start Work that assigns included | R6.4, R6.5 | Must | M3 |
| T-103 | API | each entry exposes actor, actor role, time, previous state, new state and note | R6.2, R6.3, R6.5, R6.8 | Must | M3 |
| T-104 | API | the owning requester reads the history, agent notes included; `GET .../history` equals the embedded list | R6.4, R6.5 | Must | M3 |
| T-105 | API | no route changes history: `PUT`, `PATCH`, `DELETE` → 405 (`POST` on `/history` is in T-112's 405 dataset) | R6.6 | Should | M3 |
| T-106 | INT | the history model is append-only: `update()` and `delete()` throw | R6.6 | Must | M1 |
| T-107 | INT | SQLite triggers refuse raw `UPDATE` and `DELETE` on `history_entries` | R6.6, R8.3 | Should | M1 |

### API Contract and Error Handling (T-110 to T-123)

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-110 | API | a client sending `Accept: */*` gets a JSON 401, not a redirect | R7.1, RG.3 | Must | M3 |
| T-111 | API | the same client gets a JSON 422 for validation, not a redirect | R7.1 | Must | M3 |
| T-112 | API | unknown API route → JSON 404 `not_found`; wrong method → JSON 405 with `Allow` (and the transitions hint for `PUT` and `PATCH` on a request), over every row of the [Method Not Allowed](04-api-design.md#method-not-allowed-405) table, `POST` on `/history` included; a plain `OPTIONS` → the same 405, while a CORS preflight still gets 204 | R7.6, R7.7 | Must | M3 |
| T-113 | API | non-numeric and out-of-range ids → 404, never 500: a non-numeric id (`abc`, `SR-0001`, `-1`, `1.5`) matches no route, so it gets `not_found`; zero and digits that name no request, even past the 64-bit range, reach the binding, so they get `request_not_found` | R7.3 | Should | M3 |
| T-114 | API | one envelope (`message`, `code`, `correlation_id`) for 400, 401, 403, 404, 405, 409, 413, 422, 429, 503 and any other 4xx (`http_error`). 413 `payload_too_large` for a `Content-Length` over `post_max_size` writes nothing, and the same body sent with its own length is created; 503 `service_unavailable` while `php artisan down` is on, with no `Retry-After` (no `--retry`), only `/up` excepted and still answering, and the same call succeeding once the tracker is back up; any other 4xx (a test-only 410 route) keeps its status with `http_error` | R7.11, R7.7 | Must | M3 |
| T-115 | API | every response carries `X-Correlation-ID`; error bodies repeat it as `correlation_id` | R7.11, RC.5 | Must | M3 |
| T-116 | API | inbound `X-Correlation-ID` and `X-Request-Id` headers are ignored and replaced | RC.5 | Should | M3 |
| T-117 | API | an unexpected exception → 500 with the generic message and correlation ID even with `APP_DEBUG=true`; no message, class, SQL, path or trace in the body; reported with the same ID; with T-034's failing history insert and the note `SENTINEL-NOTE-42`, the log record carries the correlation ID (in its `extra` member; see [PHPUnit Configuration](#phpunit-configuration)) but no request body, password, token, email or note. The sentinels are matched by their prefixes, `SENTINEL-NOTE` and `SENTINEL-PASSWORD`, because stack traces shorten string arguments to 15 characters and the 16-character note would be logged as `SENTINEL-NOTE-4...` | RC.5, R7.11 | Must | M3 |
| T-118 | API | 404, 409 and 422 bodies carry no debug keys with `APP_DEBUG=true` | RC.5 | Should | M3 |
| T-119 | API | resources never expose `password`, `remember_token` or hashes; `email` only for agent callers | R7.3 | Must | M3 |
| T-120 | API | timestamps are UTC ISO 8601 with `Z` | R7.3 | Should | M3 |
| T-121 | API | `Content-Type: application/json`, `nosniff`, and no CORS allow-origin for a foreign origin, on calls and on a CORS preflight (an empty 204); positive control: the same preflight and call get the allow-origin once that origin is allowed | R7.1, SD-19 | Could | M5 |
| T-122 | API | the general API limiter returns the 429 envelope with `Retry-After` | R7.11 | Could | M3 |
| T-123 | API | a signed-in web session (signed in through the `web` guard, as `POST /sign-in` does, and sent as its cookie) gets 401 `unauthenticated` from `GET /api/v1/requests` and `POST /api/v1/requests` (the API ignores session cookies, SD-18) | R1.9, R7.1 | Should | M3 |

### Web UI (T-130 to T-159, T-199)

Pages are queried with DomCrawler by label, heading and button name; screens are in the [Wireframes](../wireframes/README.md).

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-130 | WEB | Sign In page: H1 "Sign In", labelled Email Address and Password, "Sign In" button; no Register or Forgot Password | R1.1, R1.10, RC.9 | Must | M2 |
| T-131 | WEB | requesters land on My Requests, agents on Request Queue; the header shows the user's name and role | R1.1, R1.4 | Must | M2 |
| T-132 | WEB | failed sign-in: the same generic message for a wrong password and an unknown email, on Email Address; email kept, password cleared; an `email[]` array gives the field error, never a 500 | R1.2 | Must | M2 |
| T-133 | WEB | sign-in throttling: the sixth attempt in a minute is refused even with the right password, with the throttle message; afterwards no rate-limiter cache key contains the email, the IP or a 32-hex-character MD5 value | R1.2 | Should | M2 |
| T-134 | WEB | Sign Out (POST only) ends the session and regenerates the session id at sign-in; the session config is lifetime 60, encrypted, HttpOnly, SameSite Lax, secure outside `local` and `testing`, and the session cookie carries no `Expires` or `Max-Age`; no request deletes sessions (`lottery` `[0, 100]`) and `session:garbage-collect` is scheduled hourly | R1.3, SD-26 | Should | M2 |
| T-135 | WEB | guests are redirected to Sign In from every protected page, with "Sign in to continue.", and go back to the page they asked for after signing in; a form posted after the session ended gets the session-ended message, then goes back to its page | R1.3, RG.8 | Must | M2 |
| T-136 | WEB | My Requests lists only the requester's requests with Number, Title, State, Priority, Requester, Assigned Agent, Submitted, Last Updated, and ignores `?state` and `?assigned` in the address (S2 has no filter form), including in its pagination links, which carry only the page | R3.1, R3.5, RG.5 | Must | M4 |
| T-137 | WEB | My Requests empty state; a page number past the end says where the list ends and links to its last page, a link that carries only the page | R3.8 | Could | M4 |
| T-138 | WEB | New Request form: labelled fields; categories exactly Hardware, Software, Account & Access, Network, Other; priorities Low, Medium, High; none preselected; an agent's `GET /requests/new` gets the 403 page showing "Only requesters can submit requests." | R2.2, R2.3, R2.4, R2.9 | Must | M4 |
| T-139 | WEB | a valid submission redirects to the new request with the success message | R2.1, RG.4, RG.5 | Must | M4 |
| T-140 | WEB | an invalid submission shows each message beside its field (`aria-invalid`, `aria-describedby`), an error summary linking to the fields, keeps input and prefixes the title with "Error: "; a `title[]=x` post shows "Title must be text." in the error summary, never a 500 | R2.6, RC.11 | Must | M4 |
| T-141 | WEB | requesters see no agent controls on their request, and the Take Over confirm page gives them the 403 page showing "Only agents can assign requests." | R1.5, R4.2, R3.9 | Must | M4 |
| T-142 | WEB | Request Queue lists every request with the Requester column and "Unassigned" when no agent | R3.3, R3.5, RG.6 | Must | M4 |
| T-143 | WEB | the State filter offers All States plus each of the five states, and Assigned To offers Anyone, Me and Unassigned; the filters are applied and kept across pages, on a page past the end and in "Back to Request Queue"; an invalid value (including `state[]=new`) is ignored with a 200; Next, Previous and "Go to Page :last" carry only the applied filters, as the back link writes them (an invalid or empty value, `state[]=new`, `per_page` and unknown parameters are dropped) | R3.4 | Must | M4 |
| T-144 | WEB | the detail page renders exactly the allowed actions per state and viewer (fixture-driven; see [Domain and Data Design](03-domain-and-data-design.md)) | R4.6, R5.5 | Must | M4 |
| T-145 | WEB | another agent sees Take Over and no state buttons; a Closed request shows no Actions section for either role (DP-09), so an agent reads "No further changes can be made." once, in the status line, and the requester reads S4's Closed line | R4.7, R4.8 | Should | M4 |
| T-146 | WEB | Assign to Me through the form: success message, Assigned Agent updated, entry in History | R4.1, RG.6 | Must | M4 |
| T-147 | WEB | a note-required change without a note: message beside Note, nothing written, and only the form named by `form_id` refilled and showing the error; the same change with a note succeeds (refilling typed text is checked in T-155 and T-156) | R6.3 | Should | M4 |
| T-148 | WEB | the detail page shows number, title, description, category, state, priority, requester, assigned agent and dates; agents also see the requester email; requesters never see agent emails | R3.5, R3.6 | Must | M4 |
| T-149 | WEB | History shows entries oldest first with actor, role, Toronto time, the change sentence and the note | R6.2, R6.4 | Must | M4 |
| T-150 | WEB | user content is escaped in title, description and note (`<script>alert(1)</script>`, `<img src=x onerror=alert(1)>`) | RC.7 | Must | M4 |
| T-151 | WEB | page shell on each page: `lang="en-CA"`, the title pattern, one H1, the skip link (first in `<body>`, targeting `<main>`), labelled controls, named buttons, unique ids, `th scope`, the footer, and `<x-meta>` separators with the visually hidden comma; the header's role navigation, current item (`aria-current="page"`, or the bar alone on a page below it) and user block, and only the product name when signed out; on every page, the header names the expected viewer (":name \| :role", the role's nav items in order and one Sign Out form) or, for a guest, shows the product name alone; every POST form carries exactly one CSRF field equal to the session token, and GET and `method="dialog"` forms carry none; the environment banner shows first in the header only locally with demo features on; while an error summary shows, the "Error: " title prefix, summary links in field order, `aria-invalid` and `aria-describedby` on failing controls, and a radio group's error on its fieldset. It runs on the error pages, on test-only pages on both layouts, and on every screen, from each screen's own test file (groups `f1`, `f3` and `f10`, since F10 owns RG.10; Sam, 2026-12-08) | RC.11, RG.10, R1.4, R2.6 | Should | M4 |
| T-152 | WEB | 404 and 500 pages are generic; the 500 page shows the reference and never the exception message, whatever `APP_DEBUG` says; the 419 page renders (through `abort(419)`); the 403 page starts with the policy's message (the fallback reason when there is none or it is Laravel's default), the 429 page gives the `Retry-After` wait (pluralized; "Wait a minute" without it), 503 has no link, and every other 4xx, 401 and 402 included, gets the fallback; the 4xx pages link by viewer; a policy denial and a request the viewer cannot see keep the signed-in header; an unknown web URL (`fallback`) gets the same 404 page, signed-in header included, while a known URL by the wrong method keeps its 405 and `/api` URLs are left to the API; error pages mark no nav item. In maintenance mode (`php artisan down`) every web address (Sign In, a protected page, an unknown URL) gets the 503 page on the minimal layout, with the Reference equal to `X-Correlation-ID` and its time, no link, no user block or nav and no session cookie, while `/up` keeps answering, and once the tracker is back up the same addresses answer as usual; a form post over `post_max_size` gets the 4xx fallback with its 413 and none of the exception's text, starts no session and counts no sign-in attempt, while the same post within the limit gets Sign In's own answer; any other 5xx raised as an HTTP exception (502, 504) keeps its status and gets the generic 500 page on the minimal layout, with its own code in the eyebrow, the Reference and no inline style, whatever `APP_DEBUG` says, and is reported once at error level with the correlation ID in the record's `extra`, while the 404, 419, 413, 403, 429, 401, 402, 405 and 503 pages, maintenance included, report nothing; the 4xx and 5xx fallbacks name a passed `$statusCode`, else the exception's status code, else 400 or 500 | RC.5, R1.4, R1.5, RC.6, SD-20 | Should | M4 |
| T-153 | WEB | badges always carry text (state never conveyed by colour alone), a decorative icon and, outside tables, the hidden "State:" or "Priority:" prefix; `components.css` gives each badge the tone in [Badge Colours](../wireframes/README.md#badge-colours), badges that share a tone have distinct icons, and no icon is an upward chevron | RC.11 | Could | M4 |
| T-154 | INT | `PreventRequestForgery` is in the `web` middleware group (feature tests skip CSRF checks) | R1.3, SD-18 | Should | M2 |
| T-155 | WEB | confirm pages for Close Request, Confirm Resolution and Take Over render and post the right fields and `form_id`; non-final targets are 404; a note over 2,000 characters returns to the confirm page with "Note must be 2,000 characters or fewer." on its note field; a confirm page for a change no longer available, or a Take Over that no longer applies, redirects to the detail page with its information message. The dialogs (post-Must queue item 2): each trigger stays a GET form to its confirm page, described by its hint, and the detail page carries the step's dialog after `<main>`, in a `<template>`, with `confirm-dialog.js`: the confirm page's heading as an H2 that names the dialog and takes focus, its body, form, token, hidden fields and copy, an empty note and a `formmethod="dialog"` Go Back; placed in the page, the dialog's form posts as the page's does (a note over 2,000 characters returns to the confirm page, and a valid one makes the change); after a refused step the dialog shows the step as the request now stands (Take Over from the new holder, with an empty note and no error); a page without a confirm-step trigger has no dialog and no script. A tampered hidden field returns to its confirm step with its error linked to the note field; only a confirm step's own `form_id`, posted to its own endpoint, returns a rejected post to its confirm page; a rule with no copy of its own gets S7's fallback copy, with its form and ids from its target state and action key | R4.4, R5.1 | Should | M4 |
| T-156 | WEB | a stale `expected_state` shows the stale message in the error summary and keeps the typed note | R5.6 | Should | M4 |
| T-157 | WEB | Demo Accounts panel: hidden with the flag off; hidden outside `local` even with the flag on; visible locally with the flag; each button posts to `/sign-in` | R1.7 | Should | M2 |
| T-158 | WEB | Take Over through the confirm page reassigns the request with the success message | R4.4 | Should | M4 |
| T-159 | WEB | requester changes in the browser: Confirm Resolution (confirm step) and Reopen Request (note required) | R5.1 | Should | M4 |
| T-199 | WEB | Start Work on an unassigned request through the S6 form: the success message "SR-000N is now assigned to you and in progress.", Assigned Agent "Avery Agent (you)", and History listing "Assigned the request to themselves." then "Changed the state from New to In Progress." | R4.9, RG.6 | Should | M4 |

### Database, Seeders and README (T-160 to T-169)

DOC tests read README tables between HTML comment markers such as `<!-- demo-accounts:start -->` (T-165), `<!-- lifecycle-table:start -->` (T-166) and `<!-- api-endpoints:start -->` (T-167), each with its `:end` partner, through `tests/Support/ReadmeTable.php`, which normalizes `\r\n` to `\n` first.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-160 | CLI | demo seeding creates the four documented accounts with the right roles | R1.6, R8.4 | Must | M2 |
| T-161 | CLI | seeding twice (`$this->seed(DatabaseSeeder::class)` twice; never `migrate:fresh` inside a test) creates no duplicates and passwords still work | R8.5 | Should | M2 |
| T-162 | CLI | `DemoSeeder` refuses outside `local` and `testing`, even with `--force`; nothing written | R1.8, RC.4 | Must | M2 |
| T-163 | CLI | seeded and factory-made people use `example.com` only; no identifier-like values | RC.10 | Should | M2 |
| T-164 | CLI | every seeded history is a legal fixture path ending at the current state; seeds cover every state, category and priority (see [Domain and Data Design](03-domain-and-data-design.md)) | R6.9, R8.6, RG.12 | Should | M2 |
| T-165 | DOC | each README demo account signs in with its documented role | R1.7, R10.2 | Must | M2 |
| T-166 | DOC | the README lifecycle table equals the fixture's `allowed` rows, reading its Who and Note Rule cells through the phrases in [F10](../features/F10-readme.md#readme-headings-in-order) (an unknown phrase fails) | R5.8, R10.9 | Should | M1 |
| T-167 | DOC | the README endpoint table lists exactly the `api/*` routes | R7.8, R10.7 | Must | M3 |
| T-168 | CLI | migrations roll back and re-run cleanly (`migrate:rollback` then `migrate` inside the test; never `migrate:fresh`) | R8.3, R8.1, RG.2 | Must | M2 |
| T-169 | INT | foreign keys are enforced (a request with history cannot be deleted) | R8.3 | Could | M1 |

### Platform Security and Static Rules (T-170 to T-179, T-198)

Several mirror the [Guard Greps](#guard-greps).

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-170 | INT | the hash driver is `argon2id`; new hashes start with `$argon2id$` | RC.1, SD-01 | Must | M0 |
| T-171 | INT | the cipher is AES-256-GCM; an encrypted payload carries a GCM tag | RC.2, SD-02 | Must | M0 |
| T-172 | STATIC | Pest `arch()->preset()->security()` plus no `dd`, `dump`, `ray`, `var_dump` | RC.7, SD-16 | Must | M0 |
| T-173 | STATIC | custom arch and route audit: controllers do not use `DB` or call `ServiceRequest::find*()`; `App\Lifecycle` uses no HTTP or `DB`; actions are final and use no `Request` or `Auth`; no `env()` outside `config/`; every route except `home` (GET /, redirect only), `login`, `login.store`, the token-issuance route, `health` (/up) and `fallback` (any other web URL, so guests get the 404 page, not Sign In; M4) carries `auth` or `auth:sanctum`; no route name starts with `storage.` or `sanctum.`; every route whose URI contains `requests/{` names the parameter `serviceRequest`. Split over three files: the layer rules in `tests/Arch/ArchTest.php` (which also checks that actions have one public `handle()` and read no session), the request-lookup and `env()` scans in `tests/Arch/SourceScanTest.php`, and the route audit in `tests/Feature/Platform/RouteAuditTest.php` | R1.5, R5.5, R7.10, RG.8 | Should | M1 |
| T-174 | STATIC | weak-crypto scan: the case-insensitive patterns in `.github/guards/weak-crypto.txt` (MD5, SHA-1, DES, 3DES, RC4, ECB, AES-CBC) find nothing in project code | RC.1, RC.2, SD-29 | Should | M0 |
| T-175 | STATIC | Blade views contain no `{!! !!}`, inline `<script>` without `src`, event-handler attribute or `style` attribute (the CI view guards), and no `HtmlString` appears in `app` or `resources/views` | RC.7, SD-14 | Should | M4 |
| T-176 | STATIC | `public/js` and `resources` contain no `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval` or `new Function`, and every `<script>` in a view is an external module from `public/js` | RC.7, SD-16 | Should | M4 |
| T-177 | STATIC | `.env.example` has an empty `APP_KEY`, `APP_DEBUG=false` and no secret values; no tracked file contains an app key literal (`phpunit.xml`, `compose.yaml`, `Dockerfile`, `docker/entrypoint.sh`, `.github/` and tests included); `.dockerignore` carries every `.gitignore` pattern in Docker's syntax between its gitignore markers (the test rebuilds the block from the `.gitignore` files and compares), and read as Docker reads it, it leaves every `.env` file, database, `vendor/`, log and cache out of the image, plus `.git`, SQLite files anywhere and scratch folders, and keeps every committable file in (positive control) | RC.3, SD-22 | Should | M0 |
| T-178 | INT | strict models outside production (lazy loading and missing attributes throw), and the other SD-27 guards (the trusted-host cases run over HTTP, on the web and the API): in production `db:wipe` and the migrate commands that drop or roll back tables are refused (read from the switch `DB::prohibitDestructiveCommands()` sets, because no test may run them), and `now()` is immutable; outside `local` and `testing` (production, staging) only `APP_URL`'s host and its subdomains are answered, and any other `Host`, look-alike prefixes and suffixes included, gets 400: the 4xx fallback page on the web, `http_error` on the API and `/up`, with no `Location`, and the host never appears in the body; in `local` and `testing` any host is answered (positive control) | R2.7, SD-11, SD-27 | Could | M1 |
| T-179 | WEB | security headers on an HTML page, a JSON response, a 404 and the 500 page, with `Cache-Control: no-store, private` only when signed in; the CSP has no `unsafe-eval` or `unsafe-inline`; `/up` returns JSON with no third-party URLs; production adds HSTS over HTTPS only and `upgrade-insecure-requests` to the page policy; every page (each screen signed out and as each role, the error pages, the other 5xx included, and the local Demo Accounts panel) carries the page headers exactly, and neither the page, its attributes and inline CSS nor a stylesheet or script it loads refers to a `data:` URL, with a positive control for the scan | RC.7, SD-15 | Should | M5 |
| T-198 | STATIC | no cancellation anywhere: a case-insensitive scan of `app`, `lang`, `resources`, `routes`, `database/seeders` and `database/factories` finds no "cancel" (no Cancelled state, cancel action, button or message; dismiss controls say Go Back). The skeleton's `job_batches.cancelled_at` migration column is framework, so migrations are not scanned | R5.2, R5.5, A-24 | Should | M4 |

### Dates, Times and Session Time-Out (T-180 to T-183)

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-180 | U | the Toronto display format across the display-format fixtures in [Domain and Data Design](03-domain-and-data-design.md) | R3.5 | Should | M1 |
| T-181 | WEB | pages render Toronto time inside `<time datetime="...Z">` | R3.5, SD-20 | Should | M4 |
| T-182 | WEB | history order stays correct across the fall-back hour | R6.4 | Could | M4 |
| T-183 | WEB | session time-out warning: signed-in pages render `#session-timeout` with the configured lifetime and the CSRF meta tag, and guests get neither; `POST /session/keep-alive` returns 204 with `Cache-Control: no-store` when signed in and never 204 when signed out. It has two halves: the layout half (the dialog, its copy and Go Back, the lifetime, the CSRF meta tag and the script on signed-in pages only, and `data-keep-alive-url` once the route exists) came with the M4 foundation; the keep-alive half came with its route in the M4 screens, with a dataset of real signed-in screens for both roles, error pages included. The keep-alive response's `Cache-Control` arrives as `no-store, private`, and the test checks that `no-store` is among its directives | RC.11, D-32 | Must | M4 |

### Browser Suite, Opt-In (T-190 to T-194)

Stretch only, never part of `composer test`. Until it exists, the manual accessibility pass covers axe DevTools on every screen.

| ID | Layer | Intent | Requirement IDs | Tier | Milestone |
|---|---|---|---|---|---|
| T-190 | BR | smoke: every page loads with no JavaScript errors (opt-in suite) | RC.7 | Could | Stretch |
| T-191 | BR | axe: no violations on every page (`assertNoAccessibilityIssues`) | RC.11 | Could | Stretch |
| T-192 | BR | requester journey: sign in, submit, see it in My Requests | R2.1, R3.1 | Could | Stretch |
| T-193 | BR | agent journey: filter the queue, Assign to Me, Start Work, resolve with a note, History updated | R4.1, R4.5 | Could | Stretch |
| T-194 | BR | keyboard only: complete and submit New Request; focus lands on the error summary on failure | RC.11 | Could | Stretch |

### Lifecycle-Dependent Rows

The brief's lifecycle table arrived on 2026-12-07, before M1, so the suite is written against it from the start: the PROVISIONAL prefix that 42 rows carried is gone (T-022 was withdrawn; the other 41 are plain rows). These rows depend on the lifecycle and are the ones to review if it ever changes ([Changing the Lifecycle](03-domain-and-data-design.md#changing-the-lifecycle)):

1. **They read the fixture,** so they follow it once it is transcribed again: T-010, T-012, T-013, T-014, T-015, T-016, T-017, T-020, T-021, T-024, T-079, T-144, T-164 and T-166 (which compares the README Lifecycle table with the fixture).
2. **They name states, rules or labels** in their arrangement or expected copy, so they are edited by hand: T-001, T-002, T-004, T-005, T-011, T-023, T-025, T-026, T-028, T-029, T-030, T-033, T-035, T-036, T-037, T-045, T-050, T-087, T-088, T-100, T-102, T-143, T-145, T-147, T-153, T-155, T-159, T-193, T-195, T-196, T-197, T-198 and T-199. T-016's action-key list is also edited by hand.

### How the Decisions Affect the Tests

Sam confirmed every item below on 2026-12-06, and D-05 and D-07 again on 2026-12-07 with the official table. The table records what each one fixes in the suite, in case one is ever revisited.

| Item | What the Suite Follows | Tests That Depend on It | Notes |
|---|---|---|---|
| D-05, Q-01 | The brief's official lifecycle: five states, seven rules over six edges, supplied on 2026-12-07 | The rows in [Lifecycle-Dependent Rows](#lifecycle-dependent-rows) | If the lifecycle ever changes: transcribe it into the fixture, then review that list |
| D-07 (Q-05) | Only the assigned agent makes agent changes, plus rule 1: Start Work on an unassigned request assigns it to the agent | T-013, T-014, T-017, T-021, T-145, T-195, T-199 | The fixture's actor column says `assigned_agent_or_any_if_unassigned` for rule 1; T-017 also covers a synthetic any-agent rule |
| D-15 (Q-06) | 422 `validation_failed` for invalid fields; 400 for malformed JSON and query parameters | Field-validation rows such as T-025, T-028, T-053, T-055, T-056 and T-111 | One constant, `ApiErrorResponse::VALIDATION_STATUS = 422`, switches field validation to 400 |
| D-16 (Q-06) | 404, identical to a missing id, for another requester's request | T-003, T-006, T-024, T-044 | A one-line switch (Q-06); the brief test T-003 and its twin assert the chosen status |
| D-24 (Q-10) | A local-only Demo Accounts panel behind two guards | T-157 | Without the panel, T-157 goes and the README table (T-165) remains |
| D-01, D-02 (Q-03, Q-07) | Laravel 13 on PHP 8.3+; server-rendered Blade with no Node build | The tooling; every WEB row | Pest 4 follows from the PHP 8.3 floor; WEB rows read server-rendered HTML with DomCrawler, so one test style covers web and API |
| Q-02 | An AI-assisted build, fully disclosed; the brief tests hand-written by Sam; the fixture drafted by an isolated agent and reviewed line by line by Sam (Sam's choice, 2026-12-07) | `tests/Fixtures/lifecycle.php`, T-001 to T-003 | Section 5 cannot be obtained, so this default stands |
| Q-03 | About 30 hours or more of focused work, as Sam confirmed | Should and Could rows | The cut line (next section) still applies if M3 has not exited by hour 20 |

Q-06 puts the assertions affected by the two status-code switches at about 60.

### Tiers and the Cut Line

The cut line ([Milestones](07-milestones.md)) keeps the three brief tests with their web twins, the lifecycle matrix (T-013, T-020), the security configuration and the session time-out warning (T-183); Should-tier tests not yet written are dropped last, after the post-Must queue and the optional panels. Under 10 hours (reference only; see [Under 10 Hours](07-milestones.md#under-10-hours)), the official lifecycle stays and the kept tests are T-001 to T-006, T-013, T-020, T-050, T-053, T-061, T-073, T-085, T-087, T-088, T-160, T-162, T-170, T-171 and T-183, and T-003 skips its `/history` call.

## Coverage and CI Gates

### Gates

| Gate | Rule | In Force |
|---|---|---|
| Milestone exit | A green `composer ci` ends every milestone | From M0 |
| Required to merge | CI `quality` and `tests (8.3)`, the PHP 8.3 leg (see [Workflow and Jobs](#workflow-and-jobs)) | Intended from M0; not yet enforced (see below) |
| Required to merge, later | `tests (8.4)`, `tests (8.5)` and `readme-smoke`, which run from 2026-12-07, passed on GitHub at `c1cd6ec` and passed again at `b13de79` (run 48036380290). `docker-smoke` is not among them: it ran once, in that run, and passed, and Sam removed it the same day ([Workflow and Jobs](#workflow-and-jobs)) | Once Sam adds them to branch protection, a repository setting |
| Status codes | 200, 201, 400, 401, 403 and 404 each appear in a passing test | M3 exit |
| Coverage | `composer test:coverage -- --ci --parallel --log-junit=junit.xml` on PHP 8.3 with PCOV, lines on `app/`; the `--min=85` is written once, in `composer.json`'s `test:coverage` script; the aim for `app/Lifecycle` is 100% | Enforced from M5 (96.1% when M5 was built, and the gate passed in CI at `b13de79`); earlier runs reported coverage only |
| Mutation | `vendor/bin/pest --mutate --parallel --class=App\\Lifecycle --min=90`; the result goes into AI Usage as evidence that AI-assisted tests were checked | Stretch |
| Browser and axe | Opt-in `composer test:browser` (Playwright), never part of `composer test` | Stretch |

**Branch protection (checked 2026-12-08):** `main` has no branch protection or ruleset, so GitHub enforces none of the checks above. Until Sam adds them as required checks in the repository settings, they are kept by convention: every merge is green on GitHub before it lands, as every run since `ce56a6f` has been.

Larastan stays at level 8 because level 9 costs time on Eloquent `mixed` types; 85% coverage is meaningful without testing framework glue (D-26).

### Workflow and Jobs

`.github/workflows/ci.yml` runs on push to `main`, pull requests and manual dispatch, with `permissions: contents: read`, a concurrency group with cancel-in-progress, `ubuntu-24.04`, actions pinned to commit SHAs and `persist-credentials: false`.

| Job | PHP | Steps |
|---|---|---|
| `quality` | 8.3, from M0 | `composer validate --strict`; `composer install`; `composer audit`; `vendor/bin/pint --test`; `vendor/bin/phpstan analyse --no-progress --error-format=github`; the guard greps below; `test -z "$(git ls-files .env)"`; gitleaks (a pinned, checksum-verified release binary) scans the full history with `--redact`, and any finding fails the job |
| `tests` | 8.3 from M0; 8.4 and 8.5 from 2026-12-07 (post-Must queue) | A matrix over PHP versions with `fail-fast: false`: one entry (`8.3`) from M0, so the required check is named `tests (8.3)`, and `8.4` and `8.5` from 2026-12-07, as `tests (8.4)` and `tests (8.5)`. `composer install` only: no `.env` and no `key:generate`, so the job proves R9.5. On 8.3, `composer test:coverage -- --ci --parallel --log-junit=junit.xml` (PCOV; the JUnit report is uploaded). Composer appends these after the script's own `--coverage --min=85`, so `php artisan test` reads both before it reaches `--ci`, which it does not know: it stops reading its own options there and passes the rest to Pest (a `--coverage` or `--min` written after `--ci` would be dropped without a word). On 8.4 and 8.5, `vendor/bin/pest --ci --parallel --order-by=random` |
| `readme-smoke` | 8.3, from 2026-12-07 (post-Must queue) | `composer setup`; `php artisan migrate:fresh --seed` again (repeatability); `php artisan serve` in the background; wait for `/up` (`SMOKE_UP_SECONDS`, 30 attempts a second apart, each `curl --max-time 5`); read the first Requester row's name, email and password from the README Demo Accounts table (between the markers, by column name, not hard-coded in the workflow); `POST /api/v1/tokens` returns 201; `GET /api/v1/requests` with the token returns 200 and a non-empty `data`; `GET /sign-in` returns 200, and neither its headers nor a HEAD request's (`curl -I`) carry `X-Powered-By`; on failure, the job prints the `php artisan serve` output and the end of `storage/logs` |

**`docker-smoke` (removed 2026-12-08).** A fourth job ran once, on 2026-12-08 at `b13de79` (run 48036380290), and passed, never using the runner's PHP: it built the image and started it with `docker compose up --detach --build`, waited for `/up`, checked Sign In with no `X-Powered-By` on GET or HEAD, read `expose_php=Off` and `zend.exception_ignore_args=On` in the running container, checked that the port was published on 127.0.0.1 only and that every container process ran as uid 10001, checked that the app key was generated and never printed, signed in through Sign In as the first README requester, and ran the suite in the container. Sam then removed the job the same day ("no need to build Docker image"), so CI never builds an image; `readme-smoke` keeps the steps the two jobs shared. The Docker files are now checked only statically: T-177's `.dockerignore` check and the `quality` job's TLS-off guard over the `Dockerfile` and `compose.yaml` ([Guard Greps](#guard-greps)). A reviewer who changes them runs `docker compose up --build` by hand.

### Guard Greps

Any match fails the `quality` job, and so does a grep error. The guard step runs each grep through a small shell helper that skips listed paths that do not exist yet (for example, `resources/views` before M4) and treats every exit status other than 1 (no match) as a failure. A plain `! grep -r ... dir1 dir2` would not do: when one listed path does not exist yet, grep exits 2 even if it found a match in another path, and `!` turns that into a pass. The app key check runs `git grep` directly and fails the same way, on a match or an error.

| Fails On | Scope or Command |
|---|---|
| `{!!` | `resources/views` |
| `HtmlString` | `app` and `resources/views` |
| `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `new Function`, `eval(` | `public/js` and `resources` |
| Inline `<script>` without `src`, `on*=` attributes or `style=` | Views |
| Weak crypto | `grep -rniE -f .github/guards/weak-crypto.txt app bootstrap config database routes` |
| TLS verification turned off | `grep -rniE -f .github/guards/tls-off.txt app bootstrap config database routes docker Dockerfile compose.yaml .github/workflows composer.json` (the root `Dockerfile` and `compose.yaml` since 2026-12-08, because the image build downloads over the network) |
| A committed `->only(` | `grep -rnE -- '->only\(' tests/` |
| A committed app key | `git grep -nE 'base64:[A-Za-z0-9+/]{43}=' -- . ':!*.md'` |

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

**Proposed, for Sam to approve (not in the file yet):** four more lines, so that the Docker files' download tools are covered too: `--no-check-certificate` (wget), `secure-http['"]?\s+false` (Composer's command-line form, which the colon pattern misses), `Verify-Peer['"]?\s*=?\s*['"]?false` (apt) and `GIT_SSL_NO_VERIFY`. `COMPOSER_DISABLE_TLS` is left out (it could not be confirmed that Composer reads it), and so is curl's `-k` (too many false matches). If Sam approves them, this block and `.github/guards/tls-off.txt` change together, since this block quotes the file word for word.

### Repository Settings

- **Dependabot:** weekly, with minor and patch updates grouped. From M0 it covers Composer and GitHub Actions; the Docker entry joined with the Dockerfile on 2026-12-08, for the two base images' pinned digests, and ignores updates that would move PHP off 8.3 (major and minor) or Composer off 2 (major).
- **Secret scanning:** enable secret scanning and push protection if the plan offers them (verify at M0; private repositories on personal accounts usually cannot). The gitleaks step is the control that always runs.
- **Stretch jobs:** MySQL 8.4, PostgreSQL 17, browser and axe, mutation. The README carries a badge for the workflow.

## Gotchas

| Trap | How the Suite Handles It |
|---|---|
| `getJson()` sends `Accept: application/json` and hides the redirect-to-Sign-In bug | T-110 and T-111 send `Accept: */*` |
| `getJson()`, `putJson()` and `deleteJson()` without data send `[]` as the body (`json_encode([])`) | The API reads an empty `[]` as `{}` ([Conventions](04-api-design.md#conventions)); tests of a non-object body send a non-empty array, a string, a number or `null` (T-062) |
| After an API call, `auth:sanctum` has made `sanctum` the default guard for the rest of the test, so a bare `actingAs($user)` signs in to Sanctum, not to the session | A test that needs a web session signs in through the `web` guard (`actingAs($user, 'web')` or `Auth::guard('web')->login()`, as T-123 does) or with a real `POST /sign-in` |
| Laravel's `MessageLogged` event does not carry the `Context` data, so the correlation ID is not in its context | Log assertions read a Monolog `TestHandler` channel, where the ID is in each record's `extra` member (T-116, T-117; [PHPUnit Configuration](#phpunit-configuration)) |
| Feature tests skip CSRF checks | T-154 asserts that the middleware is registered, then runs it once with that skip switched off |
| `PreventRequestForgery` skips its check only while the environment is `testing`, so it runs in any test that switches the environment away | Such a test posts each form's own fields, `_token` included, as a browser would (T-157, which switches to `local`) |
| Outside `local` and `testing`, `trustHosts()` puts its host pattern into a static list on Symfony's `Request`, which `TrustHosts::flushState()` and the framework's clean-up between tests leave set, so a test that switches the environment away from `testing` and sends a request would pass that list to every later test | `Tests\TestCase::tearDown()` clears it with `Request::setTrustedHosts([])` as each test ends, failed or not, the one place it is cleared, so no test starts with a list another one set, the tests on Pest's own test case included (T-178's trusted-host tests check it is empty in `local` and `testing`) |
| `php artisan down` writes `storage/framework/down`, which every other test process, parallel workers included, would also see | Tests switch maintenance mode on in memory through `RequestGuards::downForMaintenance()` (T-114, T-152) |
| Sign In regenerates the session, which also issues a new CSRF token | A later post in the same test, such as Sign Out after Sign In, takes the token from the page it landed on |
| Sessions are stored as JSON, and a session assertion such as `assertSessionHasErrors()` between two requests turns the error bag back into an object in memory, so the next request in the same test loses it (a test-only effect) | A test asserts on the redirect or on the page that follows, never both: a test that renders the page after a failed post makes no session assertion before it, and reads the errors from the page |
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
| `composer test -- --group=f5` | The lifecycle tests | The first run after writing the fixture in M1; any group from `f1` to `f10` works the same way |
| `composer test -- --parallel` | The whole suite in parallel | About 3 seconds instead of about 6 to 10 |
| `composer test:coverage` | `config:clear`, `@putenv XDEBUG_MODE=coverage`, then `php artisan test --coverage --min=85` | Needs PCOV or Xdebug; the one place the coverage minimum is written, which CI runs too (with `-- --ci --parallel --log-junit=junit.xml`) |
| `composer lint` | `pint --test` | Style check only |
| `composer format` | `pint` | Rewrites files |
| `composer analyse` | `phpstan analyse --memory-limit=1G --no-progress` | Larastan level 8 |
| `composer ci` | `composer validate --strict`, `lint`, `analyse`, `test`, then `composer audit` | Ends every milestone |

**With Docker** (post-Must queue, since 2026-12-08): `docker compose run --rm app php artisan test`, by hand only, since CI no longer builds the image. Keep the variables that `phpunit.xml` sets out of the container environment, so tests still use in-memory SQLite: even `force="true"` cannot beat a container variable.

### Stretch Suites

Only after everything in scope is done: first the opt-in browser and axe suite (`pestphp/pest-plugin-browser`, run with `composer test:browser`), then mutation testing. Both commands are in [Gates](#gates).
