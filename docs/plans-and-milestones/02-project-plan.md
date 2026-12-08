# Project Plan

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Related:** [Plans and Milestones Overview](README.md) | [Requirements Review](01-requirements-review.md) | [Domain and Data Design](03-domain-and-data-design.md) | [Milestones](07-milestones.md)

> **Settled 2026-12-06:** D-01 (Laravel 13 on PHP 8.3+) | D-02 (Blade, no Node build) | D-15 (422 for validation) | D-16 (404 for another requester's request) | D-24 (Demo Accounts panel) | Q-02 (section 5, AI use) | Q-03 (sections 1, 3 and 4)

> **Settled 2026-12-07:** Q-01 (the official lifecycle table, supplied by Sam) | D-05 (the official lifecycle) | D-07 (assigned agent only, plus row 1)

> **Settled 2026-12-08:** no CI job builds the Docker image (`docker-smoke` removed after one passing run; [Docker Path](#docker-path))

## In Short

- One Laravel 13 application (PHP 8.3+, SQLite) serves server-rendered Blade pages to requesters and agents and a versioned JSON API at `/api/v1`. Both share one domain core: three actions, one policy and one declarative lifecycle.
- Each state change is one transaction: a compare-and-swap update, then an append-only history entry (after an assignment entry when Start Work also assigns the request).
- The pasted brief lacked its lifecycle table; Sam supplied it on 2026-12-07, before M1, so the app implements the brief's five-state lifecycle directly (D-05) and the provisional lifecycle is never built.
- Seven milestones: about 31 hours for the Must path, plus a post-Must queue of about 4.5 hours, cut from the end if time runs short.
- 34 decisions; the seven that needed Sam's confirmation were confirmed on 2026-12-06, and D-05 and D-07 again on 2026-12-07 with the official table.
- Security and accessibility from the first commit: Argon2id, AES-256-GCM, strict CSP, no Alpine, WCAG 2.1 AA with a session time-out warning.

## Goals and Non-Goals

### Goals

- Deliver all ten features of the brief, with every rule enforced on the server and the three required tests named in the brief's words.
- Enforce each rule once: web and API share the same validation rules and messages, policy and actions (D-03).
- Let reviewers install, run and verify everything from the README with PHP and Composer alone (or Docker). `composer test` works straight after `composer install` on a bare clone, with no Node, database server or network access.
- Meet the project constraints, not required by the brief but binding on the design (RC.1 to RC.12 in the [Requirements Review](01-requirements-review.md)), from Argon2id and AES-256-GCM to WCAG 2.1 AA and Canadian English.
- Keep the lifecycle cheap to change: two rule files and one independently transcribed fixture, then the seeds, copy and docs.
- Disclose AI use honestly and specifically, from a log kept from day one (D-33).

### Non-Goals

- Everything on the [Out](#out-named-in-the-readme-not-built) list: named in the README, not built.
- Production deployment or a hosted demo: reviewers run the app locally with fictional data (A-18).
- Custom authentication: Laravel's session guard and Sanctum tokens only; UTORid via Shibboleth (SAML) or Microsoft Entra ID (OIDC) is named for production, not built (D-20).
- A configurable workflow engine: the lifecycle is typed code (D-06).
- Inventing the brief's missing text: each gap has a default and an open question instead.

## Approach

The design came from seven specialist analyses (requirements, domain, REST API, security, testing, architecture and UX), condensed and reconciled into one design reference (the design spine, a working file that is not part of this repository; these documents now carry its content). Six independent critics (coverage, consistency, technical, compliance, red team and experience) then challenged it: 70 fixes were applied and 19 issues were rejected or partly adopted, each with its reason. The framework facts behind the fixes were re-checked against laravel/framework 13.45.0, laravel/sanctum 4.5.0 and pestphp/pest 4.7.8 in a scratch install.

What the review changed most:

- **The full brief became a gate:** an M0 exit criterion, met on 2026-12-06 with Sam's go-ahead on the defaults for the missing parts; the lifecycle table then arrived on 2026-12-07, before M1, so M1 builds the official lifecycle.
- **Must first, then a queue cut from the end:** about 31 Must hours, a 4.5-hour post-Must queue, a cut-line trigger at hour 20 and an under-10-hours tier.
- **The session time-out warning became Must:** WCAG 2.2.1 is Level A, inside AODA's WCAG 2.0 AA floor.
- **Scope moved into Must:** `GET .../history`, `DELETE /api/v1/tokens/current`, Take Over, the requester rules (the official table's Confirm Resolution and Reopen Request) and six tests.
- **Fixes checked against the framework:** `composer test` passes on a bare clone; the compare-and-swap uses `whereNullSafeEquals()`; the 419 design follows Laravel 13's `Sec-Fetch-Site` check; limiter keys are HMAC-SHA-256 digests; the weak-crypto guard catches `'AES-256-CBC'`.

## Scope

**Rule of thumb:** anything outside features 1 to 10 that does not make one of them easier to verify goes to What I Would Improve with More Time, with a one-line approach.

### In (Must)

Required by the brief; acceptance criteria are in the [feature specs](../features/README.md).

| Feature | Must Scope |
|---|---|
| F1 Sign-In and Roles | Sign In and Sign Out (session guard); two roles; four seeded demo accounts documented in the README; API tokens with revocation; role enforcement on every route |
| F2 Submit a Request | New Request form (title, description, category, priority) with server validation, error summary and inline errors; API create |
| F3 View Requests | My Requests (own only), Request Queue (all, filter by state), detail page with all seven display items; API list and view |
| F4 Work a Request | Assign to Me; Start Work that also assigns an unassigned request (the brief's row 1); Take Over with a confirm step (required while D-07 stands, because there is no unassign); state changes by the assigned agent through buttons derived from the lifecycle |
| F5 Lifecycle Rules | Server-enforced lifecycle: the brief's official table (D-05), seven rules over six edges; every other transition rejected with a clear message; README table and diagram |
| F6 History | Append-only history of every state change with who, when, previous and new state, note; shown on the request and in the API |
| F7 REST API | JSON API under `/api/v1` with list, view, create, assign, change-state and history endpoints and token revocation; documented status codes; README endpoint table, codes and labels, and curl walkthrough |
| F8 Database | SQLite with committed migrations and seeders; 20 demo requests covering every state |
| F9 Automated Tests | The three required tests plus the catalogue's Must tests; `composer test` |
| F10 README | README with every required section (see [README Plan](#readme-plan)) |
| Project constraints | Argon2id and AES-256-GCM; strict CSP; generic errors with a reference; demo-seeder guard; WCAG 2.1 AA, including the session time-out warning (D-32) |

### In (Should)

Extras that make required features easier to verify:

- Assigned To filter (Anyone | Me | Unassigned) beside the State filter (F3).
- History of creation and assignment in the same timeline (F6).
- Confirm pages for changes into a final state (kept unless the time box is under 10 hours; Take Over's confirm step is Must scope under F4 and always stays); `submit-once.js`; the `confirm-dialog.js` enhancement (post-Must queue).
- `GET /api/v1/me`; `GET /api/v1/meta` (post-Must queue); per-request `actions` hints (F7).
- `docs/api/openapi.yaml` (OpenAPI 3.1) (F7; post-Must queue).
- Branded error pages (403, 404, 419, 429, 500, 503, plus a 4xx fallback) with the Reference.
- Demo Accounts panel on Sign In (local only; D-24) and the environment banner.
- Docker path (`compose.yaml`), the GitHub Actions `tests` legs on 8.4 and 8.5, and `readme-smoke` (post-Must queue; `quality` and the 8.3 leg run from M0, the 8.4 and 8.5 legs and `readme-smoke` from 2026-12-07, and the Docker path from 2026-12-08, whose `docker-smoke` job ran once and was then removed, so CI never builds the image).
- README Guided Tour, Brief Coverage table, Security Notes and Accessibility sections.
- README-consistency test for the lifecycle table (T-166); the demo-accounts and endpoint-table checks (T-165, T-167) are Must.
- [`docs/ai-usage-log.md`](../ai-usage-log.md).

### Out (Named in the README, Not Built)

Email or Teams notifications | comments or conversation threads | agent-only internal notes | attachments | SLAs, due dates, escalation | admin UI for users, roles or categories | SSO implementation (named only) | registration, password reset, 2FA, Remember Me | assigning to another agent, team queues, routing by category | editing or deleting requests | cancelling or withdrawing a request (A-24) | triage edits to category or priority | dashboards and reports | full-text search | real-time updates | auto-close after N days | satisfaction surveys | merging or linking requests | asset inventory links | French interface | multi-role accounts | submitting on someone's behalf | public deployment | configurable workflow engine | webhooks.

### Stretch

Only after everything in scope is done, in this order:

1. Return to Queue (assigned agent releases a New request; `assignee_changed` to nobody).
2. Find by Number box in the queue (accepts "SR-0042" or "42").
3. Client-chosen sort (`sort` parameter and sortable columns).
4. Category, priority and multi-state filters.
5. MySQL 8.4 and PostgreSQL 17 CI jobs, with their history triggers.
6. (Moved: the Docker smoke job shipped with the Docker path in the post-Must queue on 2026-12-08, ran once and passed, and was removed the same day at Sam's decision, so CI never builds the image.)
7. Opt-in browser and axe suite (`pestphp/pest-plugin-browser`), then mutation testing (`pest --mutate`).
8. `php artisan lifecycle:table` printing the README table and Mermaid diagram from `Lifecycle::rules()`.
9. Three short ADRs in `docs/adr/` (server-rendered UI, lifecycle as data, compare-and-swap).
10. Stacked-card list layout below 40rem; relative times; copy-reference button; print stylesheet.
11. RFC 9457 problem details; 415 for non-JSON bodies; `Idempotency-Key` (request fingerprints as SHA-256 lookup digests, as in A-20); `ETag` with `If-Match` (a weak validator from the id and `updated_at`, for example `W/"12-1764963000"`; never an MD5 or SHA-1 hash of the body).

### Post-Must Queue and Cut Line

- **Order of work:** within each milestone, Must tasks and tests come first; Should items start only when that milestone's Must exit criteria are green.
- **Post-Must queue and cut line:** about 4.5 hours of Should deliverables follow M5's Must exit in a fixed order and are cut from the end if time runs short; the order, trigger, kept items and drop order are in [Post-Must Queue](07-milestones.md#post-must-queue) and [Cut Line](07-milestones.md#cut-line-and-short-time-boxes).

### Under 10 Hours

Below a 10-hour time box the plan drops further scope but keeps the official lifecycle (the Minimal Fallback was withdrawn on 2026-12-07, because a reduced lifecycle would break brief feature 5); the full list and the tests kept are in [Under 10 Hours](07-milestones.md#under-10-hours).

## Decisions Register

**Decided** is final for the plan. **Confirmed by Sam** marks the seven decisions that needed Sam's confirmation; Sam confirmed each recommendation on 2026-12-06. D-05 and D-07 were confirmed again on 2026-12-07, when Sam supplied the lifecycle table. Details live in the [domain](03-domain-and-data-design.md), [API](04-api-design.md), [security](05-security-and-privacy-design.md) and [test](06-test-strategy.md) documents.

| ID | Title | Decision | Status |
|---|---|---|---|
| D-01 | Framework and Language: Laravel 13 on PHP 8.3+ | `laravel/framework` ^13.45 on PHP ^8.3; platform pinned to `8.3.0` | Confirmed by Sam (2026-12-06) |
| D-02 | Front End: Server-Rendered Blade, Hand-Written CSS, No Node Build | Blade with Post/Redirect/Get; no Vite, Tailwind, Alpine, Livewire, Filament or Inertia | Confirmed by Sam (2026-12-06) |
| D-03 | One Domain Core Shared by Web and API | Shared Form Request rules and messages, policy, list query and actions; the UI never calls the API. As built, each Form Request is the shared class, which the API uses, and a web class in `App\Http\Requests\Web` that extends it and adds only the redirect ([Validation Rules and Messages](04-api-design.md#validation-rules-and-messages)); `App\Support\AvailableActions` is the one source of the actions a viewer may take, for the web pages and the API's `actions` member alike, and `App\Support\ConfirmStep` the one source of a confirm step (its copy, form, fields, ids and routes) for its page, its dialog, its trigger and the web Form Requests' redirects | Decided |
| D-04 | Database: SQLite by Default, Portable Schema | WAL, `busy_timeout` 5000, foreign keys on; in-memory for tests; no raw SQL except the history triggers | Decided |
| D-05 | Official Lifecycle: Five States, Six Edges, Seven Rules | The brief's table, transcribed independently: assigned-agent rules on every agent edge, Start Work also assigning an unassigned request (row 1), and requester Confirm Resolution and Reopen Request on their own resolved requests; `closed` is the only final state; no cancellation | Confirmed by Sam (2026-12-07, when Sam supplied the table; the provisional lifecycle Sam confirmed on 2026-12-06 is never built) |
| D-06 | Lifecycle as Typed Code with an Independent Test Fixture | Only `ServiceRequestState` and `Lifecycle` name state pairs; tests compare against the independently transcribed `tests/Fixtures/lifecycle.php` | Decided |
| D-07 | Only the Assigned Agent Makes Agent Changes, and Start Work Assigns an Unassigned Request | Other agents get 403 `not_assignee` and must Take Over first; Start Work on an unassigned New request assigns it to the agent who starts it (the brief's row 1); Assign to Me stays for assigning without starting | Confirmed by Sam (2026-12-06; row 1 confirmed 2026-12-07) |
| D-08 | Assignment Is a Field: Assign to Me and Explicit Take Over | `assigned_agent_id`; both through `PUT .../assignee`; Take Over has a confirm step; no unassign in v1 | Decided |
| D-09 | Append-Only History Written in the Same Transaction | `created`, `assignee_changed`, `state_changed`; model guard, no routes, SQLite triggers | Decided |
| D-10 | Concurrency: Compare-and-Swap with an Optional Expected State | `expected_state` check, then a `whereNullSafeEquals()` update; zero rows is 409 `stale_state` | Decided |
| D-11 | Naming: `ServiceRequest` in Code, "Request" in the UI and API Paths | `/requests`, `/api/v1/requests`; "state", never "status" | Decided |
| D-12 | Request Number SR-0042 Derived from the ID | `sprintf('SR-%04d', $id)`, never stored; URLs use the integer id | Decided |
| D-13 | Time: Store UTC, Display Toronto Time | `app.display_timezone` defaults to `America/Toronto`; "6 Dec 2026, 2:30 p.m." without ICU | Decided |
| D-14 | API Shape: `/api/v1`, JSON Only, Sanctum Bearer Tokens | `{"data": ...}` envelopes; `POST /api/v1/tokens` (201, 8-hour expiry) | Decided |
| D-15 | Validation Status 422; 400 for Malformed JSON and Query Parameters | `ApiErrorResponse::VALIDATION_STATUS = 422` switches field validation to 400 | Confirmed by Sam (2026-12-06) |
| D-16 | 404, Not 403, for Another Requester's Request | Identical to a missing id except `correlation_id`; 403 only for visible requests | Confirmed by Sam (2026-12-06) |
| D-17 | 409 for Lifecycle, Concurrency and Assignment Conflicts | `invalid_transition`, `stale_state`, `already_assigned`, `request_in_final_state` | Decided |
| D-18 | One JSON Error Envelope and an Always-Generic 500 | `message`, `code`, `correlation_id`, `errors`; `.env.example` ships `APP_DEBUG=false` | Decided |
| D-19 | Correlation ID: One ULID per Request, Shown as "Reference" | `AssignCorrelationId` runs first; `X-Correlation-ID` on every response; inbound values ignored | Decided |
| D-20 | Web Sign-In with Laravel's Session Guard; SSO Named for Production | `Auth::attempt($credentials, false)`; no starter kit, Fortify or Remember Me | Decided |
| D-21 | Approved Cryptography from the First Commit: Argon2id and AES-256-GCM | Literal `'driver' => 'argon2id'` and `'cipher' => 'AES-256-GCM'` before the first key | Decided |
| D-22 | Strict Content Security Policy and Security Headers | `SecurityHeaders` middleware; no inline scripts, styles or event handlers | Decided |
| D-23 | Demo Data: Four Fictional Accounts and Twenty Replayed Requests | Replayed through the actions; `DemoSeeder` runs only in `local` and `testing` | Decided |
| D-24 | Demo Accounts Panel on Sign In (Local Only) | Posts to `POST /sign-in`; needs `demo.show_accounts` and the `local` environment | Confirmed by Sam (2026-12-06) |
| D-25 | Testing: Pest 4, In-Memory SQLite, Brief Tests in the Brief's Words | `tests/Feature/Brief/BriefMinimumTest.php`; groups `brief` and `f1` to `f10` | Decided |
| D-26 | Quality Gates: Larastan Level 8, Pint, 85% Coverage | No baseline; coverage on `app/`, enforced from M5 | Decided |
| D-27 | Documentation: README First, OpenAPI 3.1 File, No Postman Collection | `docs/api/openapi.yaml`, a post-Must queue item, built 2026-12-07 | Decided |
| D-28 | Delivery: Composer Scripts, Docker Alternative, GitHub Actions | See [Developer Experience](#developer-experience) | Decided |
| D-29 | Lists: One Role-Scoped Page, 15 per Page, Newest Activity First | `GET /requests` is My Requests or Request Queue; the API returns 400 for invalid filters | Decided |
| D-30 | Server-Side Validation UX with an Error Summary | `novalidate` forms; server messages only; error summary focused on load | Decided |
| D-31 | Confirm Step for Final Changes and Take Over | GET confirm page, upgraded to `<dialog>`; the dismiss button says "Go Back" | Decided |
| D-32 | Session Lifetime 60 Minutes, Encrypted Sessions | Time-out warning with Stay Signed In five minutes before the idle limit | Decided |
| D-33 | AI Usage Log from Day One | `docs/ai-usage-log.md` from M0; `Co-Authored-By:` trailers | Decided |
| D-34 | U of T Visual Style from Ported Design Tokens | `public/css/tokens.css` and the uoft-brand skill (`.claude/skills/uoft-brand/`), ported from the Call Stipends project: U of T Blue (`#1E3765`) for the header, headings and primary buttons; deep-teal underlined links; U of T Magenta (`#AB1368`) for danger; Arial wherever Trade Gothic Next is not installed, with no web font loaded; every `@contrast` pairing checked by `contrast.php`; no logos (A-21) | Decided (Q-12 answered 2026-12-06) |

### Decisions Sam Confirmed

Sam confirmed all seven on 2026-12-06, choosing the recommended option each time. The reasons stay here for the README and the ADRs.

**D-01 (Q-03, Q-07).** Sam's daily stack; Laravel 13 supports PHP 8.3 to 8.5, and reviewers need only PHP and Composer (or Docker). It rated 96/100 in the architecture stack evaluation, ahead of Laravel + Livewire 4 (77), Laravel + Filament 5 (66), Inertia (63), Django + DRF (62), Node/TypeScript (60), ASP.NET Core (55) and Laravel API + separate SPA (52).

**D-02 (Q-07).** No reviewer build step, and the strict CSP (D-22) needs no `'unsafe-eval'`, because Alpine's standard build uses the Function constructor and Livewire and Filament bundle it. One test style covers web and API, and every page works without JavaScript. If Tailwind is wanted, the fallback is Vite + Tailwind 4, with Node as a prerequisite.

**D-05 (Q-01, Q-04).** The brief's lifecycle table was missing from the pasted copy, so on 2026-12-06 Sam confirmed a provisional six-state lifecycle modelled on ServiceNow incidents. On 2026-12-07, before M1, Sam supplied the table, and the lifecycle is now that table, read with Sam's decisions of the same day: "Agent" means the request's assigned agent (D-07), and row 1 makes an agent who starts work on an unassigned request its assigned agent. The provisional lifecycle is never built. The rules still vary by role, so the requester rows (Confirm Resolution and Reopen Request) need no special code, and only two production files name state pairs.

**D-07 (Q-05).** One accountable person per request, recorded handoffs, and a match for the brief's separation of "assign" and "move". The official table's row 1 adds the one exception, which Sam confirmed on 2026-12-07: an agent who starts work on an unassigned New request becomes its assigned agent. A request assigned to someone else still needs Take Over first. Letting any agent act would be one flag per rule.

**D-15 and D-16 (Q-06).** 422 is Laravel's default and RFC 9110's meaning (well-formed content, invalid values); 400 still appears in documented, tested cases (R7.7). A 404 never confirms that someone else's request exists (OWASP API1:2023), with one enforcement point: route binding through `visibleTo`. Five of the seven analyses chose each; the alternatives (400 for all invalid input, 403) follow the brief's example list. Each is a one-line switch; together they affect about 60 assertions and the README Status Codes.

**D-24 (Q-10).** Reviewers switch roles constantly; the panel uses the same route, validation, throttling and session regeneration as typing, so there is no second authentication path. The cost is the demo password in the Sign In page HTML, behind two guards, which Sam accepted on 2026-12-06; without the panel, the README table would remain. A password-skipping "sign in as" route was rejected outright as custom authentication.

### Consequential Trade-Offs

- **D-03:** every rule is enforced once and channel parity is structural (R7.10); a UI consuming the API would add the SPA cookie dance, `innerHTML` risk and more code.
- **D-06:** Larastan catches typos in typed references, and a wrong rule cannot pass its own test because the fixture is transcribed independently from the brief's verbatim table in the [Requirements Review](01-requirements-review.md#lifecycle-table-supplied-2026-12-07), never from 03's rule table or the code, so a misreading of the brief in 03 fails as well. Database tables, an untyped `config/lifecycle.php` and symfony/workflow or spatie/laravel-model-states (a dependency for seven rules) were rejected.
- **D-08 and D-10:** a field keeps assigning separate from moving, and Take Over prevents deadlock when the assigned agent is away. Compare-and-swap is portable, whereas `lockForUpdate()` is a no-op on SQLite.
- **D-09:** the query builder bypasses model guards, so SQLite triggers back them up; hash-chained or WORM history was judged disproportionate.
- **D-21:** changing the hash driver after users exist breaks sign-in under `HASH_VERIFY`, so the literal `'argon2id'` lands before the first seed.
- **D-32:** shared lab and library computers justify 60 minutes rather than Laravel's 120; WCAG 2.2.1 is Level A, so the warning is Must.

## Notable Conflicts Resolved

The analyses disagreed on 57 points, each settled by majority, topic ownership or a binding constraint. The most consequential:

| Topic | Choice | Reason |
|---|---|---|
| Requester transitions | Confirm and reopen only, as the brief's table says (D-05) | The official table settled it on 2026-12-07, replacing the domain analysis's cancel, confirm and reopen set |
| Edge set | The brief's six edges | The official table, 2026-12-07; it replaced the analyses' nine-edge and seven-edge proposals |
| Who may change state | Assigned agent only, plus the agent who starts work on an unassigned request (D-07, the table's row 1) | Majority; accountability; Sam's reading of the table's "Agent" (2026-12-07) |
| Take Over | Explicit Take Over with confirm and `take_over_from` | Prevents deadlock; recorded handoff |
| Field validation status | 422, with 400 for malformed JSON and queries (D-15) | Majority, Laravel and RFC 9110; Sam confirmed |
| Another requester's request | 404 identical to missing (D-16) | Majority; no existence leak; Sam confirmed |
| Assignment endpoint | `PUT /api/v1/requests/{id}/assignee`, no `agent_id` | Idempotent; always the caller |
| Transition payload | `{to_state, note, expected_state}` | Pairs with history `from_state`/`to_state`; the guard's purpose is explicit |
| `APP_DEBUG` in `.env.example` | `false`, and the 500 is generic regardless | The constraint wins |

## Stack and Versions

Versions were resolved on Packagist and in a scratch install on 2026-12-06. Constraints go into `composer.json`; the lockfile is committed.

| Package | Constraint | Resolved Today | Purpose |
|---|---|---|---|
| `php` | `^8.3` | 8.3.30 locally; CI 8.3, 8.4, 8.5 | Runtime |
| `laravel/laravel` (create-project source) | `^13.11` | v13.11.0 | Skeleton |
| `laravel/framework` | `^13.45` (raised from the skeleton's `^13.17`) | v13.45.0 | Framework; floor matches the version verified |
| `laravel/sanctum` | `^4.5` | v4.5.0 | API tokens (via `php artisan install:api`) |
| `laravel/tinker` (dev) | `^3.0` | skeleton (moved to `require-dev`) | Local REPL only; PsySH evaluates input by design, so it never ships in a `--no-dev` install |
| `pestphp/pest` (dev) | `^4.7` | v4.7.8 (needs `phpunit/phpunit` ^12.5.33) | Tests; Pest 5 needs PHP ^8.4 |
| `pestphp/pest-plugin-laravel` (dev) | `^4.1` | v4.1.0 | Laravel helpers for Pest |
| `larastan/larastan` (dev) | `^3.16` | v3.16.0 (`phpstan/phpstan` ^2.4) | Static analysis, level 8 |
| `symfony/dom-crawler`, `symfony/css-selector` (dev) | `^7.4` | 7.4.x (8.x needs PHP 8.4.1) | Query labels, headings and buttons in web tests |
| `laravel/pint` (dev) | `^1.27` | skeleton | Code style |
| `laravel/pail` (dev) | `^1.2.5` | skeleton | Log tailing (`php artisan pail`) |
| `laravel/pao` (dev) | `^1.0.6` | skeleton | Compact test output under AI agents |
| `nunomaduro/collision`, `mockery/mockery`, `fakerphp/faker` (dev) | skeleton constraints | skeleton | Test support |
| `phpunit/phpunit` | removed from `require-dev` | pulled in by Pest | Avoids a conflicting direct constraint |

- **Platform pin:** `"config": {"platform": {"php": "8.3.0"}}`, so the lockfile resolves for the PHP 8.3 floor even on newer local PHP.
- **Extensions:** `ext-pdo_sqlite`, `ext-mbstring` and `ext-openssl` in `require`; the dev dependencies add `dom`, `xml` and `xmlwriter` (PHPUnit requires them, so Composer names any that are missing). Argon2id support cannot be declared to Composer, so `composer setup` checks it first and the README lists it.
- **Node:** not required to install, run or test; optional developer-only use for `npx @redocly/cli lint docs/api/openapi.yaml`.
- **Not used:** Pest 5 | Vite | Tailwind | Alpine | Livewire | Filament | Inertia | Fortify | Breeze | Sail | Scramble | Telescope | Debugbar | Adobe Fonts (Typekit) or any other web font service.

## Architecture

### Layers

```mermaid
flowchart TB
    Browser["Browser: Blade pages, session cookie, CSRF token"] --> Web["Web controllers"]
    Client["API client: curl or Postman, bearer token"] --> Api["API v1 controllers"]
    Web --> Shared["Form Requests (one set of rules and messages) and ServiceRequestPolicy (shared)"]
    Api --> Shared
    Shared --> Actions["Actions: SubmitServiceRequest, AssignServiceRequest, TransitionServiceRequest"]
    Actions --> Lifecycle["Lifecycle and ServiceRequestState: the rules as data"]
    Actions --> Models["Models: User, ServiceRequest, HistoryEntry"]
    Models --> DB[("SQLite in WAL mode, append-only history triggers")]
```

**Must-nots** (several are arch tests, T-173): routes hold no logic | controllers never query or write the database (no `DB` facade) or decide rules | Form Requests write nothing; `authorize()` delegates to the policy | the policy never decides per-transition rules | actions are `final`, have one public `handle()`, and never read `Request`, the session or `auth()` (actors arrive as `User`; seeders, tests and Artisan reuse them) | `App\Lifecycle` never touches the database or HTTP | models hold no workflow rules | views and resources ask `Lifecycle::availableTo()` and the policy instead of computing permissions | no `env()` outside `config/`.

### Request Flow for a Transition

```mermaid
sequenceDiagram
    autonumber
    actor Agent as Assigned agent
    participant MW as Middleware
    participant C as TransitionController
    participant FR as StoreTransitionRequest
    participant A as TransitionServiceRequest
    participant L as Lifecycle
    participant DB as Database
    Agent->>MW: POST to_state, note, expected_state
    MW->>MW: Correlation ID, auth (401), bind serviceRequest via visibleTo (404)
    MW->>C: Request and ServiceRequest
    C->>FR: authorize() via policy (403), rules() (422)
    C->>A: handle(serviceRequest, actor, to, note, expectedState)
    A->>DB: BEGIN, reload the row
    A->>A: expected_state differs? (409 stale_state)
    A->>L: rulesBetween(from, to) empty? (409 invalid_transition)
    A->>L: ruleFor(from, to, role) and permits(), which also accepts any agent for Start Work on an unassigned request (403 forbidden or not_assignee)
    A->>A: note required and missing? (422 validation_failed)
    A->>DB: UPDATE where id, state and assigned agent match, setting the agent when Start Work assigns (0 rows: 409 stale_state)
    A->>DB: INSERT history entries (assignee_changed first when Start Work assigns, then state_changed)
    A->>DB: COMMIT
    A-->>C: Updated ServiceRequest
    C-->>Agent: Web 302 to the detail page with a flash, or API 200 with the request
```

Middleware order: `AssignCorrelationId`, `SecurityHeaders`, the `web` or `api` group, `auth` or `auth:sanctum`, `throttle:api` (429), then route binding. Inside the transaction (`attempts: 3`), each failed domain check throws a `DomainRuleException` subclass and nothing is written; after commit the action logs `service_request.transitioned` with ids and codes only, preceded by `service_request.assigned` when Start Work assigned the request.

### Directory Tree

```text
utsc-service-request-tracker/
├── .claude/           skills/uoft-brand: SKILL.md and reference/ (brand rules) | scripts/contrast.php (contrast checker)
├── .github/           dependabot.yml (Composer, GitHub Actions and Docker) | guards/{weak-crypto, tls-off}.txt | workflows/ci.yml
├── app/
│   ├── Actions/       SubmitServiceRequest (creates the request in the initial state plus the `created` entry)
│   │                  | AssignServiceRequest (Assign to Me and Take Over; compare-and-swap; `assignee_changed` entry)
│   │                  | TransitionServiceRequest (the only writer of `state`; compare-and-swap; `state_changed` entry, after an `assignee_changed` entry when Start Work assigns)
│   ├── Database/      SQLiteConnection (takes the write lock when a transaction begins on PHP 8.3, as IMMEDIATE does on 8.4+)
│   ├── Enums/         AssignedFilter (the list's Assigned To filter) | Category | ErrorCode | HistoryEvent | Priority | Role
│   │                  | ServiceRequestState (the five states)
│   ├── Exceptions/    DomainRuleException (abstract) and seven subclasses, one per broken rule (403, 409 or 422)
│   │                  | MalformedJsonException, InvalidQueryParameterException (400) | InvalidCredentialsException (401)
│   ├── Http/          Controllers: HealthController | Auth/{Session, KeepAlive} | Web/{ServiceRequest, Assignee, Transition}
│   │                  | Web/Fallback (any other web URL: the 404 page, or the router's 405) | Web/Concerns/ResolvesSignedInUser
│   │                  | Api/V1/{Token, Me, Meta, ServiceRequest, History, Assignee, Transition}
│   │                  Middleware: AssignCorrelationId | SecurityHeaders | ForceJsonResponse | RejectMalformedJson
│   │                  | RejectApiOptions (a plain OPTIONS on an API URL is the JSON 405)
│   │                  Requests: StoreServiceRequestRequest | StoreTransitionRequest | UpdateAssigneeRequest (the API's)
│   │                  | Web/ the same three for the web (each extends the shared one and adds only its redirect)
│   │                  | Auth/SignInRequest | Api/IssueTokenRequest | Concerns/NormalizesLineBreaks (CRLF to LF before validation)
│   │                  Resources: ServiceRequest (and ServiceRequestCollection) | HistoryEntry | UserSummary | CurrentUser | Token | Meta
│   │                  Responses: ApiErrorResponse (the error envelope; VALIDATION_STATUS = 422)
│   │                  | DomainRejectionRedirect (a web domain rejection back to the detail page) | ServerErrorPage (the web 500)
│   ├── Lifecycle/     Lifecycle (the official rule table and queries) | TransitionRule (rule value object; permits())
│   ├── Models/        User | ServiceRequest (number accessor, visibleTo scope) | HistoryEntry (append-only guard)
│   ├── Policies/      ServiceRequestPolicy (viewAny | view | create | assign | transition)
│   ├── Providers/     AppServiceProvider (strict models, CarbonImmutable, destructive-command guard, rate limiters, route binding,
│   │                  view composers for the layouts' viewer and environment banner)
│   ├── Queries/       ListServiceRequests (scoped, filtered, sorted, paginated) | ServiceRequestFilters (query(): the list
│   │                  as read, the one source of the pagination links and the web's back link)
│   │                  | ListHistoryEntries (a request's History with the people it names loaded)
│   ├── Support/       AvailableActions (what a viewer may do now, from Lifecycle::availableTo() and the policy; web and API)
│   │                  | ConfirmStep (one confirm step's copy, form, fields, ids and routes, for its S7 page, its dialog,
│   │                  its trigger and the web Form Requests' redirects)
│   │                  | CorrelationId (the ULID in Context, X-Correlation-ID) | DisplayTime (Toronto display format without ICU)
│   │                  | ElementIds (the one source of the hint, error, radio and note id schemes and of the detail page's
│   │                  two fixed form ids, change and assign-to-me) | EnumCodes (an enum's codes, listed for messages)
│   │                  | ErrorStatus (an error page's status code, and which statuses are server failures: any 5xx but 503)
│   │                  | LimiterKey (HMAC-SHA-256 limiter keys)
│   └── View/          Components/Time.php (<x-time :at="$date" />)
├── bootstrap/app.php  routing (the health path written once, $healthCheck = '/up'), middleware (trusted hosts, maintenance
│                      mode with the health path exempt), exceptions (log events, reporting of server failures, web
│                      renderers, envelope, generic 500, correlation header)
├── config/            app | auth | hashing (published) | sanctum | cors (published) | session | database | demo (new)
├── database/          factories | migrations: users (edited), cache, jobs, personal_access_tokens, service_requests,
│                      history_entries, history triggers | seeders: DatabaseSeeder, DemoSeeder
├── docker/            entrypoint.sh (the container's start: the .env and key on the app-data volume, migrate, seed, serve)
├── docs/              ai-usage-log.md | api/openapi.yaml | features | mockups | plans-and-milestones | wireframes
├── lang/en/           actions | app | auth | errors (domain rejections, :who phrases, policy denials, and the API envelope's copy under `api`)
│                      | history | requests | transitions
├── public/            css/{tokens, base, layout, components}.css
│                      | js/{session-timeout, confirm-dialog, submit-once, focus-on-load, table-scroll}.js
├── resources/views/   layouts | auth | service-requests (index, create, show, and confirm: the one S7 view) | errors
│                      | components (confirm-step, confirm-trigger and confirm-dialog among them)
├── routes/            web | auth | api | console
├── tests/             Pest.php | TestCase.php | Fixtures/lifecycle.php (TEST ORACLE) | Arch | Unit | Feature
│                      | Support (shared helpers, among them DetailPage, RequestGuards, IgnorePatterns and DockerIgnore)
└── (root)             .dockerignore, .env.example | AGENTS.md, CLAUDE.md | compose.yaml, Dockerfile | composer.json, composer.lock
                       | phpstan.neon, phpunit.xml, pint.json | README.md
```

The test layout is in [Test Strategy](06-test-strategy.md); views and components are in the [Wireframes](../wireframes/README.md).

### Key Classes and Responsibilities

| Rule (Feature) | Defined Once In | Enforced At | Drives |
|---|---|---|---|
| Fields (F2) | `StoreServiceRequestRequest` (the rules and messages in [04](04-api-design.md#submit-a-request)) | The shared Form Request, and the `Web\` class that extends it | Error summary, field errors, API `errors` |
| Own vs all (F3) | `ServiceRequest::scopeVisibleTo()` | Route binding and `ListServiceRequests` | 404 for invisible requests; scoped lists |
| Filter by state (F3) | `ServiceRequestFilters` | List query | Filter options from `ServiceRequestState::cases()` |
| Who may act at all (F1) | `ServiceRequestPolicy` | Form Request `authorize()`, `can:` middleware | 403 pages and `forbidden` |
| Assignment (F4) | `AssignServiceRequest` | The action, compare-and-swap | Assign to Me and Take Over buttons, `actions` |
| Transitions (F5) | `Lifecycle::rules()` | `TransitionServiceRequest` | Buttons, `actions.transitions`, `/meta`, messages |
| History (F6) | The three actions, in the change's transaction | Database transaction | History timeline, API `history` |
| Codes and messages (F7) | `DomainRuleException` subclasses, `ErrorCode`, `ApiErrorResponse` | `bootstrap/app.php` `withExceptions` | JSON envelope, web error summary |

```php
final class SubmitServiceRequest
{
    public function handle(User $requester, #[\SensitiveParameter] string $title, #[\SensitiveParameter] string $description, Category $category, Priority $priority): ServiceRequest;
}

final class AssignServiceRequest
{
    public function handle(ServiceRequest $serviceRequest, User $agent, ?int $takeOverFrom = null, #[\SensitiveParameter] ?string $note = null): ServiceRequest;
}

final class TransitionServiceRequest
{
    public function handle(ServiceRequest $serviceRequest, User $actor, ServiceRequestState $to, #[\SensitiveParameter] ?string $note = null, ?ServiceRequestState $expectedState = null): ServiceRequest;
}
```

### Naming Conventions

- The code noun is always `ServiceRequest` (`service_requests`, `{serviceRequest}`, `$serviceRequest`); `$request` always means `Illuminate\Http\Request`. Copy and API paths say "request".
- "State", never "status"; "assigned agent" (`assigned_agent_id`, `assignedAgent()`, API `assigned_agent`, label "Assigned Agent"); history uses `from_agent_id` and `to_agent_id`.
- Form Requests are `{Verb}{Noun}Request`; actions are verb plus noun with one public `handle()`; controllers use resource methods plus `confirm`, with the same short names in `Web\` and `Api\V1\`; exceptions are named for the broken rule.
- Enums are string-backed with snake_case values and a Title Case `label()` (`ServiceRequestState::InProgress` → `in_progress` → "In Progress"); codes are frozen once released, labels may change.
- Route names `requests.*`, `api.v1.*`, `login`, `login.store`, `logout`, `home`; error codes in snake_case (`invalid_transition`); log events dot-separated (`service_request.transitioned`).
- "Correlation ID", never "request ID": header `X-Correlation-ID`, key `correlation_id`, UI label "Reference".
- Pest descriptions in sentence case, with the three brief tests in the brief's exact words; no Laravel event class is named after history (future domain events are past tense, such as `ServiceRequestTransitioned`).

## Developer Experience

### Composer Scripts

```json
"scripts": {
    "setup": [
        "Composer\\Config::disableProcessTimeout",
        "@php -r \"if (! defined('PASSWORD_ARGON2ID')) { fwrite(STDERR, 'This PHP build cannot hash passwords with Argon2id. Use a PHP build with Argon2 or sodium support, or the Docker quick start.'.PHP_EOL); exit(1); }\"",
        "composer install --no-interaction --prefer-dist",
        "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
        "@php artisan key:generate --ansi --no-interaction",
        "@php -r \"file_exists('database/database.sqlite') || touch('database/database.sqlite');\"",
        "@php artisan migrate:fresh --seed --ansi"
    ],
    "dev": ["Composer\\Config::disableProcessTimeout", "@php artisan serve --ansi"],
    "test": ["@php artisan config:clear --ansi @no_additional_args", "@php artisan test"],
    "test:coverage": ["@php artisan config:clear --ansi @no_additional_args", "@putenv XDEBUG_MODE=coverage", "@php artisan test --coverage --min=85"],
    "lint": "pint --test",
    "format": "pint",
    "analyse": "phpstan analyse --memory-limit=1G --no-progress",
    "ci": ["@composer validate --strict", "@lint", "@analyse", "@test", "@composer audit"],
    "demo:reset": "@php artisan migrate:fresh --seed --ansi"
}
```

`setup` is deliberately a full reset (new key, rebuilt database), and the README says so. It disables Composer's 300-second process timeout, stops with exit code 1 on a PHP build without Argon2id, and creates the SQLite file because `post-create-project-cmd` never runs after `git clone`. `migrate:fresh` has no `--force`: in production Laravel prompts, `prohibitDestructiveCommands` refuses and `DemoSeeder` refuses.

### Docker Path

For reviewers without PHP 8.3. It is not a production image. As post-Must queue item 5 it was the first thing the cut line would drop; it shipped on 2026-12-08. Its `docker-smoke` job ran once, on 2026-12-08 at `b13de79` (run 48036380290), and passed: it built the image and checked `/up`, Sign In, uid 10001, the 127.0.0.1 binding, `expose_php` and `zend.exception_ignore_args`. Sam then removed the job the same day ("no need to build Docker image"), so CI never builds an image. The Docker files are now checked only statically, by T-177's `.dockerignore` check and the `quality` job's TLS-off guard over the `Dockerfile` and `compose.yaml`; a reviewer who changes them runs `docker compose up --build` by hand.

- `Dockerfile` from `php:8.3-cli-bookworm` with `composer:2`, both base images pinned by digest on their own `FROM` lines (Dependabot moves the digests and keeps PHP on 8.3 and Composer on 2). It starts from PHP's `php.ini-production` and adds `expose_php = Off` and `zend.exception_ignore_args = On` ([Configuration Changes](05-security-and-privacy-design.md#configuration-changes-from-laravel-defaults)). The app runs as the user `app`, uid 10001 from one `ARG APP_UID`; the code belongs to root and is read-only to it, and it writes only to `storage`, `bootstrap/cache`, the test tools' `.temp` folders in `vendor` and `DATA_DIR` (`ENV DATA_DIR=/data`, where `compose.yaml` mounts the `app-data` volume).
- `.dockerignore` carries every `.gitignore` pattern in Docker's syntax between its gitignore markers, so `.gitignore` stays the one source of what is left out (T-177 rebuilds the block and fails when the two differ), plus `.git`, SQLite files anywhere and scratch folders: no `.env` file, database, `vendor`, log or cache reaches the image, and everything a clone holds, tests included, does.
- `docker/entrypoint.sh` keeps the `.env` (and so the key) on the `app-data` volume, beside the SQLite database; on the first start it makes the `.env` from `.env.example` and generates the key without printing it. On every start it migrates and seeds (DemoSeeder writes nothing once its data is in place, so a database rebuilt without `--seed` gets its data back), then serves. `compose.yaml` publishes `"127.0.0.1:8000:8000"` only and adds `init: true` (so Ctrl+C and `docker compose down` reach `php artisan serve`, which as process 1 would ignore them), `cap_drop: [ALL]` and `no-new-privileges:true`; it has no `environment` section, because a container variable would beat the ones `phpunit.xml` sets for the tests.
- Reviewer commands: `docker compose up --build`, then open `http://localhost:8000` | `docker compose run --rm app php artisan test` | reset with `docker compose down -v`, then `docker compose up` (a new key too), or `docker compose exec app php artisan migrate:fresh --seed` while it runs (the key kept).

### Continuous Integration

`.github/workflows/ci.yml` runs on pushes to `main`, pull requests and manual dispatch, with read-only permissions and actions pinned to commit SHAs. Gates and guard patterns are in [Test Strategy](06-test-strategy.md).

| Job | PHP | Does |
|---|---|---|
| `quality` | 8.3 | Composer validate and audit, Pint, Larastan, guard greps, a tracked-`.env` check, gitleaks over the full history |
| `tests` | 8.3 from M0; 8.4 and 8.5 from 2026-12-07 (post-Must queue) | The suite with no `.env`; on 8.3, `composer test:coverage`, so the 85% coverage minimum (from M5) is written once, in `composer.json`; random order on 8.4 and 8.5 |
| `readme-smoke` | 8.3, from 2026-12-07 (post-Must queue) | `composer setup`, then API and Sign In checks with the README's own demo credentials |
A fourth job, `docker-smoke`, ran once, on 2026-12-08 at `b13de79` (run 48036380290), and passed: it built the image and checked `/up`, Sign In, uid 10001, the 127.0.0.1 binding, `expose_php` and `zend.exception_ignore_args`, signed in through Sign In and ran the suite in the container. Sam removed it the same day, so CI never builds an image ([Docker Path](#docker-path)).

Intended required checks: `quality` and the 8.3 `tests` leg from M0; `tests (8.4)`, `tests (8.5)` and `readme-smoke`, which run from 2026-12-07. None is enforced yet, because `main` has no branch protection; until Sam adds it, they are kept by convention ([Gates](06-test-strategy.md#gates)). Dependabot runs weekly.

## Risks and Mitigations

Likelihood and impact are planning estimates, before mitigation.

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| The lifecycle is transcribed wrongly from the brief's table | Low | High | The table is quoted verbatim in 01; the fixture is transcribed independently (an isolated agent, then Sam's line-by-line review), apart from the rule files (D-06); T-013 compares the rules with the fixture and T-166 the README table |
| The lifecycle changes after M1 (a clarified brief or a reviewer's request) | Low | Medium | Changing the Lifecycle (03): two rule files and the fixture, then seeds, copy and docs; no controller, policy, route, view logic or migration changes |
| The build takes longer than the time available (GAP-3, Q-03; Sam has about 30 hours or more) | Medium | High | Must first in every milestone; the post-Must queue cut from the end; the cut line at hour 20 |
| Reviewers expect AI disclosure that section 5 would have specified (GAP-2, Q-02; section 5 cannot be obtained) | Medium | Medium | Full disclosure: log and trailers from M0 (D-33); fixture and brief tests hand-written; the README AI Usage section says section 5 was not in the copy received |
| Scope creep | High | Medium | The scope rule of thumb; the Out list in the README; Stretch only after everything in scope |
| Laravel 13 behaviour changes in a minor release | Low | Medium | Verified on 13.45.0; `^13.45` floor and committed lockfile; Dependabot updates pass CI; T-033, T-133, T-173 and T-179 pin the behaviour relied on |
| Reviewers lack PHP 8.3 with Argon2 support | Medium | High | Docker path (shipped 2026-12-08; its image built and passed `docker-smoke` once, and CI no longer builds it, so a change to the Docker files is checked by hand); README prerequisites; `composer setup` fails fast without Argon2id. Docker was the first thing the cut line would drop, so M5 also proves the native quick start on a fresh clone |
| Reviewers expect 400 or 403 where the build uses 422 or 404 (Q-06; Sam confirmed 422 and 404) | Low | Low | The README Status Codes explain each choice; both are one-line switches |
| The stack is not accepted (Q-07) | Low | High | Sam confirmed the stack on 2026-12-06 (D-01, D-02); fallback Vite + Tailwind 4 with Node |
| The demo password appears in the Sign In page HTML (Q-10) | Low | Low | Fictional accounts; two guards (D-24), which Sam accepted on 2026-12-06 |

## README Plan

Each milestone writes its own README section, starting from a skeleton at M0; acceptance criteria are in [F10 README](../features/F10-readme.md). Headings, in order:

Per-heading content, the Brief Coverage skeleton and the Guided Tour are in [F10 README](../features/F10-readme.md#readme-headings-in-order).

1. **Campus IT Service Request Tracker** (H1): summary and CI badge
2. **Contents**
3. **Quick Start (Native PHP)**
4. **Quick Start (Docker)**, written with the Docker path (shipped 2026-12-08)
5. **Demo Accounts**
6. **Brief Coverage**
7. **Guided Tour**
8. **Running the Tests**
9. **API Reference:** Authentication | Endpoints | Codes and Labels | Status Codes | Errors | Curl Walkthrough
10. **Architecture Overview:** the paragraph below, the layer diagram, Where to Look First, Key Decisions
11. **Lifecycle:** state and rule tables (the brief's table as implemented), diagram, Changing the Lifecycle
12. **Data Model**
13. **Security Notes**
14. **Accessibility**
15. **Assumptions:** the 25 active assumptions (A-02 to A-26), numbered 1 to 25 without their IDs; A-01 was withdrawn on 2026-12-07
16. **AI Usage** (exact title)
17. **What I Would Improve with More Time**

The demo accounts, lifecycle and endpoint tables sit between HTML comment markers so that T-165, T-166 and T-167 can check them.

**Draft Architecture Overview Paragraph:**

> The tracker is a single Laravel 13 application (PHP 8.3+) with two thin delivery layers over one domain core. Server-rendered Blade pages serve requesters and agents in the browser, and a versioned JSON API under `/api/v1` serves other clients through Sanctum bearer tokens. Both layers use the same validation rules and messages, the same policy for authorization and the same three actions (`SubmitServiceRequest`, `AssignServiceRequest` and `TransitionServiceRequest`), so every rule is enforced once. The allowed state transitions live in one declarative table, `app/Lifecycle/Lifecycle.php`, which also drives the buttons, the API's `actions` and the error messages. Each change runs in a single database transaction: a compare-and-swap update rejects stale or concurrent changes, and an append-only history entry records who acted, when, the previous and new state, and any note. SQLite is the default database, and the schema avoids SQLite-only features, so MySQL or PostgreSQL need only configuration.

## AI Usage Approach

The aim is an honest, specific README AI Usage section that is quick to write. Section 5 cannot be obtained (Q-02, answered 2026-12-06), so the section discloses what such a section usually asks for and says that section 5 was not in the copy received.

1. **Log from day one** in [`docs/ai-usage-log.md`](../ai-usage-log.md): one row per significant AI-assisted step (Date | Tool and Model | Task | AI Output Used For | Decision | How Verified | Commit). Decision is Accepted, Changed or Rejected; How Verified names the evidence, such as a test ID or a Packagist lookup.
2. **Commit trailers:** AI-assisted commits end with a `Co-Authored-By:` trailer naming the assistant; fully hand-written commits carry none.
3. **By hand or reviewed line by line:** the three brief tests, written by hand by Sam; `tests/Fixtures/lifecycle.php`, drafted by an isolated agent and reviewed line by line by Sam (Sam's choice on 2026-12-07); and `app/Lifecycle/Lifecycle.php`, the actions, the policy and the sign-in and token controllers. Each is marked "Hand-written" or "Reviewed line by line" in the log.
4. **Checks:** the suite and CI gates, Larastan level 8, the Guided Tour and probe list, a Packagist check of every AI-suggested package, and no generated code merged unread.
5. **Data shared:** no secrets, real credentials or real personal data; the only credential AI tools see is the published demo password, and the `.env` file is never shared.
6. **README structure** (H3 headings): Tools Used | What AI Helped With | What I Wrote or Reviewed by Hand | How I Checked AI Output | Data Shared with AI Tools. A one-sentence introduction says the copy of the brief received did not include section 5; there is no placeholder.
7. **Without section 5:** the plan keeps its own safeguards: the parts in item 3, full disclosure, and no code that Sam could not explain line by line to reviewers.
8. **Assistant guidance:** `AGENTS.md` (with `CLAUDE.md` pointing to it) records the conventions AI tools must follow and sends styling work to the uoft-brand skill (`.claude/skills/uoft-brand/`, ported from the Call Stipends project with its contrast checker); AI Usage discloses both.

## Future Improvements

The seed list for What I Would Improve with More Time, in priority order; the README keeps the order, one line of reasoning each.

1. **UTORid single sign-on (Shibboleth) or Microsoft Entra ID,** with roles from Grouper groups and a logged break-glass mode: removes local passwords; required for real use.
2. **Comments between requesters and agents, with agent-only internal notes:** transition notes are the only channel today, and every note is visible to the requester.
3. **Email notifications on state changes,** queued and sent after commit (a `ServiceRequestTransitioned` event): requesters currently have to check the page.
4. **Response targets by priority (SLAs) that pause while On Hold,** with overdue flags in the queue.
5. **Auto-close resolved requests after a set number of days,** performed by a seeded system actor and recorded in History.
6. **Return to Queue, team queues and a dispatcher role** that can assign other agents.
7. **Attachments** with type and size limits, private storage and malware scanning.
8. **Search and Find by Number, more filters (category, priority, several states), sortable columns and saved views.**
9. **Triage edits to category and priority,** recorded in History as `field_changed` entries.
10. **Reports:** volume, time to resolve, reopen rate.
11. **API maturity:** RFC 9457 problem details, `Idempotency-Key`, `ETag` with `If-Match` (crypto choices as in [Stretch](#stretch) item 11), OpenAPI contract tests.
12. **Accessibility:** stacked cards on phones, a second skip link past the Request Queue filters (Sam, 2026-12-08: not now) and automated axe checks in CI.
13. **Data protection:** an information risk assessment (uoft.me/Information-Risk-Assessment), a retention schedule, deactivating rather than deleting users, tamper-evident history (entries signed with Ed25519).
14. **Production hardening:** managed PostgreSQL with least-privilege grants and history triggers, HTTPS with HSTS, a `__Host-` session cookie, PHP 8.4 or later, central logging with alerts, CSP reporting.
15. **Wider CI:** MySQL and PostgreSQL jobs, browser and mutation testing, an SBOM.
16. **A French interface.**
17. **U of T or UTSC logos and a self-hosted Trade Gothic Next,** once IITS approves logo use and a font licence allows self-hosting: the interface already uses the U of T colours (D-34), and the CSP allows fonts only from the app itself.
