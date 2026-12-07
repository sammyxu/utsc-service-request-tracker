# Milestones

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Related:** [Planning Documents](README.md) | [Project Plan](02-project-plan.md) | [Domain and Data Design](03-domain-and-data-design.md) | [Test Strategy](06-test-strategy.md)

## In Short

- Seven milestones, M0 to M6, take about 31 hours of focused work on the Must path (range 27 to 37). A post-Must queue of about 4.5 hours follows M5's Must exit.
- Walking skeleton first: M0 builds a secure, tested skeleton, and M1 proves the domain with tests before the API (M3) and the web UI (M4) are built on it.
- The full brief (the lifecycle table and sections 1, 3, 4 and 5) was the M0 exit gate. On 2026-12-06 Sam confirmed those parts are missing from Sam's copy and cannot be obtained, so M1 builds the PROVISIONAL lifecycle (D-05), which Sam confirmed.
- Every milestone ends with a green `composer ci` and writes its own part of the README; M0 to M5 each close with a Conventional Commit, and M6 with the `v1.0.0` tag.
- If time runs short, the cut line drops the post-Must queue from its end, then the Demo Accounts panel and environment banner, then unwritten Should-tier tests. The ten features, the three brief tests with their web twins, the lifecycle matrix, the security configuration, the session time-out warning and the README are always kept.
- M6 is the submission gate. Its genuine-gap case applies: the submission ships on the PROVISIONAL lifecycle with assumption A-01 and the README callout. Then come the 19 probes, the final checks and the `v1.0.0` tag.

> **Settled 2026-12-06:** D-01 (Laravel 13 on PHP 8.3+) | D-02 (server-rendered Blade, no Node build) | D-05 (provisional lifecycle) | D-07 (only the assigned agent makes agent changes) | D-15 (422 for validation) | D-16 (404 for another requester's request) | D-24 (Demo Accounts panel) | Q-01 (official lifecycle table) | Q-02 (brief section 5) | Q-03 (brief sections 1, 3 and 4)

Sam settled all ten on 2026-12-06: the seven decisions as recommended, and Q-01 to Q-03 with the finding that the missing parts of the brief cannot be obtained, which meets the M0 brief gate. The decisions are argued in the [Decisions Register](02-project-plan.md#decisions-register) and the questions are set out in [Open Questions](01-requirements-review.md#open-questions).

## Timeline at a Glance

Hours are focused working time. "Ends at Hour" is the running total on the Must path; the cut line compares M3's actual exit with hour 20. Work runs M0 to M5, then the post-Must queue (cut from its end if time runs short), then M6.

| Milestone | Goal | Hours | Ends at Hour | Exit Criteria (Summary) |
|---|---|---|---|---|
| [M0 Clarify and Bootstrap](#m0-clarify-and-bootstrap-3-hours) | Brief gaps settled; secure skeleton; tooling and CI; README skeleton | 3 | 3 | Sam's go-ahead on the defaults for the parts of the brief missing from Sam's copy (recorded 2026-12-06); a bare clone passes `composer install` then `composer test` with no `.env`, and `composer setup` works; T-170, T-171, T-172, T-174 and T-177 green |
| [M1 Domain Core](#m1-domain-core-6-hours) | Enums, schema, models, the provisional lifecycle, actions, policy, history | 6 | 9 | Lifecycle matrix (T-013), integrity (T-016), compare-and-swap (T-033), append-only (T-106) and invariants (T-036) green; Larastan level 8 clean; README Lifecycle section drafted (T-166) |
| [M2 Sign-In, Roles and Demo Data](#m2-sign-in-roles-and-demo-data-25-hours) | Session sign-in, throttling, seeders | 2.5 | 11.5 | All four accounts sign in; the README Demo Accounts table passes T-165; seeding twice gives the same data; seeder refuses production (T-162); seeded paths legal (T-164) |
| [M3 REST API](#m3-rest-api-6-hours) | Tokens, the Must endpoints, envelope, correlation ID | 6 | 17.5 | T-001 to T-003 green; every Must endpoint and status in the [API Design](04-api-design.md) tested; 200, 201, 400, 401, 403 and 404 each appear in a passing test; README API Reference drafted (T-167) |
| [M4 Web UI](#m4-web-ui-95-hours) | All screens, actions, confirm steps, error pages, session time-out warning, accessibility | 9.5 | 27 | T-004 to T-006 and T-183 green; the Guided Tour works by keyboard and is written into the README; axe shows no serious or critical issues on every screen |
| [M5 Hardening and Docs](#m5-hardening-and-docs-2-hours-then-the-post-must-queue) | Headers, README completion, AI Usage; then the post-Must queue | 2 (then about 4.5 of queue) | 29 (33.5 with the queue) | All Must tests green; security configuration in place; README complete; the native quick start works exactly as written on a fresh clone; each queue item built passes its check |
| [M6 Submission Readiness](#m6-submission-readiness-2-hours) | Submission gate, probes, final checks | 2 | 31 (35.5 with the queue) | The documented genuine-gap case (A-01; AI Usage without section 5); pre-submission checklist complete; release tagged `v1.0.0` |

## Working Rules

- **Must Before Should.** Within each milestone, Must tasks and tests come first; Should items start only when that milestone's Must exit criteria are green. The larger Should deliverables wait in the [post-Must queue](#post-must-queue). The scope tiers are defined in the [Project Plan](02-project-plan.md).
- **Domain Before Delivery.** The domain is proven by tests before any UI: M1 builds the lifecycle and every write path without HTTP.
- **Specs Define Done.** Each feature spec's Definition of Done says when its feature is complete. Open the specs whose Milestones column in the [Feature Index](../features/README.md#feature-index) includes the current milestone, alongside the exit criteria below.
- **README per Milestone.** Each milestone writes its own README section, so the README never waits for the end (table below). The machine-checked tables sit between HTML comment markers that T-165 (Demo Accounts), T-166 (Lifecycle) and T-167 (API endpoints) parse.
- **Small Conventional Commits.** Use `chore:`, `feat:`, `test:` and `docs:`; M0 to M5 below each name a closing commit, and M6 ends with the `v1.0.0` tag. AI-assisted commits end with a `Co-Authored-By:` trailer naming the assistant, and each significant AI-assisted step is recorded in the [AI usage log](../ai-usage-log.md).
- **Green `composer ci` at Every Milestone.** `composer ci` chains `composer validate --strict`, `lint` (Pint), `analyse` (Larastan level 8), `test` and `composer audit`. In GitHub Actions, the `quality` job and the PHP 8.3 `tests` leg are required checks from M0; the CI gates live in the [Test Strategy](06-test-strategy.md).

### README Work by Milestone

The README's headings and content are planned in the [Project Plan](02-project-plan.md); this table only says when each part is written.

| Milestone | README Work |
|---|---|
| M0 | `README.md` created with every planned heading; Quick Start, Demo Accounts, Architecture Overview, Assumptions, AI Usage and What I Would Improve with More Time each get a draft paragraph |
| M1 | Lifecycle: state table, rule table between its markers, diagram, How to Replace the Lifecycle (PROVISIONAL) |
| M2 | Demo Accounts table between its markers |
| M3 | API Reference: Endpoints table between its markers, Codes and Labels, Status Codes, Errors and the Curl Walkthrough (the walkthrough is PROVISIONAL) |
| M4 | Guided Tour (PROVISIONAL) |
| M5 | Every remaining section completed; AI Usage written from the log; two or three screenshots |
| Post-Must queue | Quick Start (Docker) and the pointer to `docs/api/openapi.yaml`, if those items ship |
| M6 | Final read in Canadian English with Title Case headings and " \| " separators |

## M0 Clarify and Bootstrap (3 Hours)

**Goals:** obtain the full brief (Q-01 to Q-03) and settle Q-07 (is a Laravel 13 + Blade build without Filament, Livewire or Node acceptable? D-01, D-02); create a skeleton whose security configuration is right before the first key or seed; start the AI usage log and the README.

**Tasks**

1. [x] Obtain the full brief (lifecycle table, sections 1, 3, 4 and 5), the submission method and whether the brief's author can be contacted; send the drafted author note if allowed (Q-08). **Done 2026-12-06:** those parts are missing from Sam's copy, and the author cannot be contacted, so the note ([Requirements Review](01-requirements-review.md#clarifying-questions-for-the-briefs-author)) is not sent; the submission method is the default, a private GitHub repository shared with the reviewers.
2. [ ] Create `README.md` with the planned headings (README plan in the [Project Plan](02-project-plan.md)); Quick Start, Demo Accounts, Architecture Overview, Assumptions, AI Usage and What I Would Improve with More Time each get a draft paragraph. The [AI usage log](../ai-usage-log.md) already records the planning work; keep it current from here.
3. [ ] `composer create-project laravel/laravel:^13.11 /private/tmp/srt-skeleton`, then copy it into the repository (skip `.git`, `.env`, `vendor`, the SQLite file); keep the `docs/` folders, `.claude/skills/` and `public/css/tokens.css` (the skeleton must not overwrite them); replace the repository's `.gitattributes` (`* text=auto`) with the skeleton's (`* text=auto eol=lf` plus its diff and export-ignore lines), adding `*.sh text eol=lf` and `*.sqlite binary`.
4. [ ] `composer config platform.php 8.3.0`; raise `laravel/framework` to `^13.45`; move `laravel/tinker` to `require-dev`; delete the Node files (`package.json`, `vite.config.js`, `.npmrc`, `resources/css`, `resources/js`, `welcome.blade.php`); replace the `/` closure in `routes/web.php` with the `home` redirect; delete `tests/Feature/ExampleTest.php` and `tests/Unit/ExampleTest.php`.
5. [ ] `composer remove phpunit/phpunit --dev`; `composer require --dev pestphp/pest:^4.7 pestphp/pest-plugin-laravel:^4.1 larastan/larastan:^3.16 symfony/dom-crawler:^7.4 symfony/css-selector:^7.4 --with-all-dependencies`; `vendor/bin/pest --init`; write `Tests\TestCase::createApplication()` (ephemeral key, database guard) and `setUp()` (`Sleep::fake()`) as the tooling section of the [Test Strategy](06-test-strategy.md) describes.
6. [ ] `php artisan install:api` (Sanctum; it publishes `config/sanctum.php` and the token migration), then `composer require laravel/sanctum:^4.5` (the installer writes `^4.0`); add `HasApiTokens`; replace the `/user` route; set `sanctum.routes` to `false`.
7. [ ] `php artisan config:publish hashing` (literal `argon2id`), set the GCM cipher (`AES-256-GCM`), `php artisan config:publish cors`; session, auth timebox, filesystem `serve`, `mask_bindings_in_exception_messages` and SQLite settings (configuration changes in the [Security and Privacy Design](05-security-and-privacy-design.md)); load `routes/auth.php` through `withRouting(web: [...])`; `lang:publish` is optional (a two-key `lang/en/auth.php` merges with the framework's file).
8. [ ] Rewrite `.env.example`, `.gitignore`, `phpunit.xml`, `pint.json`, `phpstan.neon` and the Composer scripts; add `.github/guards/weak-crypto.txt` and `tls-off.txt`; replace the skeleton's `AGENTS.md` and `CLAUDE.md` with project conventions (`CLAUDE.md` points to `AGENTS.md`, and `AGENTS.md` sends styling work to the uoft-brand skill, `.claude/skills/uoft-brand/SKILL.md`, and its contrast checker).
9. [ ] CI `quality` job and the 8.3 `tests` leg; Dependabot; check whether the GitHub plan offers secret scanning and push protection (private repositories on personal accounts usually cannot; the gitleaks step in CI is the control that always runs).
10. [ ] Build on these framework behaviours. They were verified during the design review, so no spike is needed:
    - (a) `SQLiteConnection` runs `BEGIN {transaction_mode} TRANSACTION` only on PHP 8.4.0 or later, with the value interpolated unvalidated, so use `DEFERRED`, `IMMEDIATE` or `EXCLUSIVE`; PHP 8.3 uses `PDO::beginTransaction()` (deferred).
    - (b) PHPUnit applies `<env>` only when `getenv()` returns false, and Laravel's env repository reads `$_SERVER` before `$_ENV`, so even `force="true"` cannot beat a container variable; keep test variables out of the container environment.
    - (c) `beforeRefreshingDatabase()` exists, but `RefreshDatabase` declares it too and shadows a TestCase override, so the guard lives in `createApplication()`.
    - (d) `install:api` publishes both `sanctum-config` and `sanctum-migrations`.
    - (e) Laravel 13.45 has `ThrottleRequests::shouldHashKeys()`, `Builder::whereNullSafeEquals()`, the `sanctum.routes` switch and `mask_bindings_in_exception_messages`.

**Tests:** T-170 (Argon2id hash driver) | T-171 (AES-256-GCM cipher) | T-172 (security arch preset) | T-174 (weak-crypto scan) | T-177 (no secrets in `.env.example` or tracked files). The catalogue is in the [Test Strategy](06-test-strategy.md).

**Exit Criteria**

- [x] The full brief is pasted (lifecycle table and sections 1, 3, 4 and 5). If a part is genuinely missing from Sam's copy, Sam records a go-ahead on the default and, where Q-08 allows, the brief's author is asked. **Done 2026-12-06:** all four parts are missing, Q-08 rules out asking the author, and Sam chose the defaults.
- [x] Sam has confirmed or overridden D-01 and D-02. D-05, D-07, D-15, D-16 and D-24 each have a recorded answer, or an accepted default, before the milestone that needs them. **Done 2026-12-06:** Sam confirmed all seven (see [Decisions Sam Confirmed](README.md#decisions-sam-confirmed)).
- [ ] A bare clone runs `composer install` then `composer test` with no `.env`.
- [ ] `composer setup` works.
- [ ] T-170, T-171, T-172, T-174 and T-177 are green.
- [ ] `composer ci` and CI are green.

**Commit:** `chore: bootstrap Laravel 13 with security defaults`

## M1 Domain Core (6 Hours)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

**Goals:** the lifecycle and every write path exist and are proven without HTTP.

**Tasks**

- [ ] **Lifecycle Source (PROVISIONAL):** build the PROVISIONAL table (D-05), which Sam confirmed on 2026-12-06 because the official table cannot be obtained (Q-01). If the official table ever turns up, follow [Dropping In the Official Table](#dropping-in-the-official-table).
- [ ] Enums (see the [Domain and Data Design](03-domain-and-data-design.md)).
- [ ] Migrations for `service_requests`, `history_entries` and the SQLite triggers (explicit non-null timestamp columns); `users.role`.
- [ ] Models with casts, `number`, relations, `visibleTo` scope and the append-only guard.
- [ ] **Test-First Lifecycle (PROVISIONAL):** write `tests/Fixtures/lifecycle.php` by hand, and T-010 and T-013 (red); then `ServiceRequestState`, `TransitionRule` and `Lifecycle` (green).
- [ ] `ServiceRequestPolicy` (methods return `Response::allow()` or `Response::deny()`).
- [ ] `SubmitServiceRequest`, `AssignServiceRequest` and `TransitionServiceRequest`, with compare-and-swap and history.
- [ ] Domain exceptions and `ErrorCode`.
- [ ] Factories; `DisplayTime`.
- [ ] **README Lifecycle Section (PROVISIONAL):** state table, rule table between its markers, diagram, How to Replace the Lifecycle.

Agent rules follow D-07 (only the assigned agent makes agent changes), which Sam confirmed on 2026-12-06 through Q-05; switching to "any agent" would flip one flag per rule.

**Tests:** T-010 to T-017, T-033 to T-036, T-063, T-077, T-106, T-107, T-166, T-169, T-173, T-178, T-180. If the official table ever turns up, the fixture-driven tests (T-010, T-013, T-166) follow the fixture, and T-016's action-key list is edited by hand.

**Exit Criteria**

- [ ] All listed tests are green, including the lifecycle matrix (T-013), integrity (T-016), compare-and-swap (T-033), append-only (T-106) and invariants (T-036).
- [ ] Larastan level 8 is clean.
- [ ] The README Lifecycle section is drafted (T-166).
- [ ] `composer ci` and CI are green.

**Commit:** `feat: add lifecycle, actions and append-only history`

## M2 Sign-In, Roles and Demo Data (2.5 Hours)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

**Goals:** reviewers can sign in as each role; demo data shows every feature.

**Tasks**

- [ ] `routes/auth.php`, `SessionController` and `SignInRequest`.
- [ ] The `sign-in` rate limiter (`LimiterKey`; a non-string email counts as empty).
- [ ] `lang/en/auth.php` overrides; guest and user redirects.
- [ ] The Sign In view (minimal layout; see [S1 Sign In](../wireframes/S1-sign-in.md)).
- [ ] `DatabaseSeeder` and `DemoSeeder` (with `DemoSeeder::PASSWORD` and `DemoSeeder::ACCOUNTS`) with the environment guard; the seed data in the [Domain and Data Design](03-domain-and-data-design.md) lists the four accounts and the 20 sample requests. The sample requests' story paths follow the lifecycle (PROVISIONAL).
- [ ] The README Demo Accounts table between its markers (`<!-- demo-accounts:start -->` and `<!-- demo-accounts:end -->`).
- [ ] **Should:** the Demo Accounts panel and `config/demo.php` (D-24, pending Q-10).

**Tests:** T-130 to T-135, T-154, T-157, T-160 to T-165, T-168. T-164 checks that every seeded history is a legal path of the lifecycle fixture.

**Exit Criteria**

- [ ] All listed tests are green.
- [ ] All four demo accounts (Riley Requester, Robin Requester, Avery Agent and Alex Agent) sign in.
- [ ] The README Demo Accounts table passes T-165.
- [ ] Seeding twice gives the same data.
- [ ] The seeder refuses production (T-162).
- [ ] Seeded paths are legal (T-164).
- [ ] `composer ci` and CI are green.

**Commit:** `feat: add session sign-in and demo seeders`

## M3 REST API (6 Hours)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

**Goals:** the `/api/v1` contract in the [API Design](04-api-design.md); `/meta` waits in the post-Must queue.

**Tasks**

- [ ] The v1 route group (every request parameter named `{serviceRequest}`) and route binding (through `visibleTo`, so a request the caller cannot see is a 404).
- [ ] `TokenController`, `MeController`, `ServiceRequestController`, `HistoryController`, `AssigneeController`, `TransitionController`.
- [ ] Resources and `ServiceRequestCollection`; `ApiErrorResponse`.
- [ ] `AssignCorrelationId`, `ForceJsonResponse`, `RejectMalformedJson`.
- [ ] Exception rendering (error handling in the [Security and Privacy Design](05-security-and-privacy-design.md)).
- [ ] The `api` limiter; scheduled token pruning.
- [ ] README API Reference: Endpoints table between its markers, Codes and Labels, Status Codes, Errors and the Curl Walkthrough (PROVISIONAL: the walkthrough moves seeded requests through the lifecycle).

Status codes follow D-15 (422 for invalid fields) and D-16 (404 for another requester's request), both confirmed by Sam on 2026-12-06 through Q-06. Each is a one-line switch, but about 60 assertions and the README Status Codes follow the choice.

**Tests:** T-001 to T-003, T-020 to T-032, T-037, T-040 to T-062, T-064, T-070 to T-078 (except T-077), T-085 to T-105, T-110 to T-123 (except T-121), T-167. T-020 runs the full transition matrix over HTTP; if the official table drops their states, the example pairs and expected copy in T-001, T-002, T-023 and T-029 are re-picked.

**Exit Criteria**

- [ ] All listed tests are green, including the three brief tests T-001 to T-003.
- [ ] Every Must endpoint and status in the [API Design](04-api-design.md) is tested.
- [ ] 200, 201, 400, 401, 403 and 404 each appear in a passing test.
- [ ] The README API Reference is drafted (T-167).
- [ ] `composer ci` and CI are green.

**Commit:** `feat: add versioned JSON API`

## M4 Web UI (9.5 Hours)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

**Goals:** every screen in the [wireframes](../wireframes/README.md) works for both roles, accessibly, with no JavaScript required.

**Tasks**

- [ ] `base.css`, `layout.css` and `components.css` on `public/css/tokens.css`, which already exists (roles and tone pairs only, never a literal colour; badge and message tones as in [Badge Colours](../wireframes/README.md#badge-colours)); after any token change, re-run `php .claude/skills/uoft-brand/scripts/contrast.php` until it exits 0; layouts, header, nav and footer.
- [ ] Blade components (icons as anonymous components).
- [ ] My Requests ([S2](../wireframes/S2-my-requests.md)); Request Queue with filters ([S5](../wireframes/S5-request-queue.md)).
- [ ] New Request with the error summary ([S3](../wireframes/S3-new-request.md)).
- [ ] Detail pages with the status block, Latest Note and actions per viewer ([S4](../wireframes/S4-request-detail-requester.md), [S6](../wireframes/S6-request-detail-agent.md)); the actions come from the lifecycle rules (PROVISIONAL).
- [ ] Confirm pages with `form_id` routing of errors ([S7](../wireframes/S7-confirm-steps.md)); they cover changes into a final state and Take Over, so they follow the lifecycle (PROVISIONAL).
- [ ] History; messages ([S9](../wireframes/S9-messages-and-session-warning.md)).
- [ ] Error pages: 403 with the policy's message, 404, 419, 429, 500, 503 and 4xx ([S8](../wireframes/S8-error-pages.md)).
- [ ] The session time-out warning (`session-timeout.js`, `POST /session/keep-alive`).
- [ ] `submit-once.js`.
- [ ] README Guided Tour (PROVISIONAL: fixed seed numbers and lifecycle moves).
- [ ] Manual accessibility pass (about 45 minutes): keyboard-only journey, VoiceOver with Safari, 200% and 400% zoom, forced colours, reduced motion, axe DevTools on every screen, Nu HTML Checker (requirements in the [wireframes README](../wireframes/README.md)).
- [ ] **Should:** the environment banner.

**Tests:** T-004 to T-006, T-136 to T-159 (except T-154 and T-157), T-175, T-176, T-181, T-182, T-183. T-004 to T-006 are the web twins of the three brief tests; T-183 covers the session time-out warning.

**Exit Criteria**

- [ ] All listed tests are green, including T-004 to T-006 and T-183.
- [ ] The Guided Tour works end to end by keyboard and is written into the README.
- [ ] On every screen, axe shows no serious or critical issues.
- [ ] `composer ci` and CI are green.

**Commit:** `feat: add server-rendered UI`

## M5 Hardening and Docs (2 Hours, Then the Post-Must Queue)

**Goals:** a reviewer can install, run, read and verify everything from the README; then the queue adds the larger Should deliverables.

**Tasks**

- [ ] README completion: every planned section (README plan in the [Project Plan](02-project-plan.md)). Assumptions A-07 to A-13 follow the lifecycle (PROVISIONAL), and A-01 ships, because the genuine-gap case applies (Q-01).
- [ ] AI Usage, written from the [AI usage log](../ai-usage-log.md).
- [ ] `SecurityHeaders` (CSP, `X-Powered-By` removed).
- [ ] CORS check.
- [ ] Two or three screenshots.
- [ ] Then, once the Must exit criteria below are green, the [post-Must queue](#post-must-queue) in its order.

**Tests:** T-121, T-179; queue: T-079.

**Exit Criteria**

- [ ] All Must tests are green.
- [ ] The security configuration is in place.
- [ ] The README is complete.
- [ ] The native quick start works on a fresh clone exactly as written.
- [ ] `composer ci` and CI are green; from M5 the CI `tests` job enforces the 85% line-coverage minimum on `app/` (earlier runs only report coverage).
- [ ] Queue: each item built passes its check (see the [post-Must queue](#post-must-queue)).

**Commit:** `docs: complete README`

## M6 Submission Readiness (2 Hours)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

**Goals:** submit with confidence.

**Tasks**

- [ ] **Submission Gate:** the genuine-gap case applies (Q-01, Q-02 and Q-08, answered 2026-12-06): Sam's copy of the brief lacks the lifecycle table and section 5, and the brief's author cannot be asked. Submit on the PROVISIONAL lifecycle with A-01 and the README callout worded for that case, and an AI Usage section that says section 5 was not in the copy received.
- [ ] If the table arrived after M1, apply it first ([Dropping In the Official Table](#dropping-in-the-official-table)): about 2 hours, extending this milestone.
- [ ] Work through the [Pre-Submission Checklist](#pre-submission-checklist): the 19-item [Probe List](#probe-list), the Guided Tour and the Curl Walkthrough once on fresh seeds, then the `git log -p`, AI usage log and README checks.
- [ ] Tag `v1.0.0`.

**Tests:** no new test IDs. The full suite stays green; the probes, the Guided Tour and the Curl Walkthrough are run by hand.

**Exit Criteria**

- [ ] Every pre-submission item is ticked.
- [ ] The repository is shared as Sam decides (Q-09).

**Release:** M6 has no closing commit message of its own; it ends with the tag `v1.0.0`.

## Post-Must Queue

The queue starts after M5's Must exit and is worked in this order; it takes about 4.5 hours in total. Every item is a Should deliverable, and the [cut line](#cut-line) removes items from the end. Stretch items come only after everything in scope is done (scope in the [Project Plan](02-project-plan.md)).

| Order | Item | What It Adds | Check |
|---|---|---|---|
| 1 | CI `tests` legs on PHP 8.4 and 8.5, and `readme-smoke` | Two more `tests` legs (`php artisan test --ci --parallel --order-by=random`); `readme-smoke` runs `composer setup`, seeds again, serves the app, gets an API token with the first demo requester from the README table, and checks `/api/v1/requests`, `/sign-in` and the absent `X-Powered-By` header | The jobs pass and become required checks ([Test Strategy](06-test-strategy.md)) |
| 2 | `confirm-dialog.js` | Upgrades the confirm pages, which already work, to a native `<dialog>` | No test ID is assigned; the confirm pages keep working without it, and T-176 scans `public/js` |
| 3 | `GET /api/v1/meta` | `MetaController`: states, rules, categories, priorities and roles (PROVISIONAL: the rules come from the lifecycle) | T-079 |
| 4 | `docs/api/openapi.yaml` | OpenAPI 3.1, hand-written; the README endpoint table stays | `npx @redocly/cli lint docs/api/openapi.yaml` passes |
| 5 | Docker path | `Dockerfile`, `.dockerignore`, `docker/entrypoint.sh`, `compose.yaml` and the `docker-smoke` job | `docker compose up --build` on a machine without PHP reaches `/up` and signs in, running as uid 10001; `docker-smoke` passes |

## Cut Line and Short Time Boxes

### Cut Line

**Trigger:** M3 has not exited by hour 20 of focused work (planned: hour 17.5). Sections 3 and 4 of the brief cannot be obtained, and Sam has about 30 hours or more (Q-03), so no imposed time box triggers it.

**Always Kept:** all ten features | the three brief tests with their web twins (T-001 to T-006) | the lifecycle matrix (T-013, T-020) | the security configuration | the session time-out warning (never cut: WCAG 2.2.1 is Level A) | the README.

**Dropped, in This Order:**

1. The post-Must queue, from its end: Docker first, then OpenAPI, `/meta`, `confirm-dialog.js`, then the 8.4 and 8.5 legs with `readme-smoke`.
2. The Demo Accounts panel and the environment banner, if not yet built.
3. Should-tier tests not yet written.

### Under 10 Hours

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

Does not apply: Sam has about 30 hours or more (Q-03, answered 2026-12-06). Kept for reference. If the time box were under 10 hours:

- **Switch** to the minimal lifecycle: agents-only rules with D-07 flipped to any agent (one flag per rule, so there is no deadlock and no Take Over).
- **Drop** the Assigned To filter, `/me`, `/meta`, `/history` (T-003 then skips its `/history` call) and the confirm steps.
- **Keep** T-001 to T-006, T-013, T-020, T-050, T-053, T-061, T-073, T-085, T-087, T-088, T-160, T-162, T-170, T-171 and T-183.

The minimal lifecycle has the states `new`, `in_progress`, `resolved` (final) and `cancelled` (final), and three agent rules: Start Work, Resolve Request and Cancel Request, the last two with a required note. Its full definition is in the [Domain and Data Design](03-domain-and-data-design.md).

## Pre-Submission Checklist and Probe List

Both run in M6. The Guided Tour and the Curl Walkthrough change seeded requests, so each runs once, starting from fresh demo data (`composer demo:reset`).

### Pre-Submission Checklist

- [ ] The [M6 submission gate](#m6-submission-readiness-2-hours) is passed: the documented genuine-gap case applies (Q-01, Q-02 and Q-08, answered 2026-12-06).
- [ ] All 19 probes in the [Probe List](#probe-list) pass.
- [ ] The Guided Tour runs as written on fresh seeds.
- [ ] The Curl Walkthrough runs as written on fresh seeds.
- [ ] `git log -p` is checked for `.env`, database files, `vendor/` and secrets.
- [ ] `.claude/skills/` and the header comment of `public/css/tokens.css` are re-read as submitted content, since reviewers see them; the Call Stipends provenance stays, because AI Usage discloses it.
- [ ] `php .claude/skills/uoft-brand/scripts/contrast.php` exits 0.
- [ ] The [AI usage log](../ai-usage-log.md) is reconciled.
- [ ] Final README read: Canadian English, Title Case headings, " | " separators.
- [ ] `composer ci` and CI are green.
- [ ] The release is tagged `v1.0.0`.
- [ ] The repository is shared as Sam decides (Q-09; default: a private GitHub repository shared with the reviewers, which Sam confirmed on 2026-12-06, curated `docs/` included, no licence file).

### Probe List

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

Probes 6 and 8 depend on the lifecycle (probe 8 on D-07). The expected codes follow D-15 (422 in probe 7) and D-16 (404 in probe 4); Sam confirmed both on 2026-12-06; if either is ever switched, update the probe.

1. [ ] Remove `required` in devtools or POST with curl: missing, blank, too long and off-list values are rejected.
2. [ ] Change a category radio value to "Urgent": rejected.
3. [ ] A title of `<script>alert(1)</script>` shows as text everywhere, History included.
4. [ ] Robin opens Riley's request URL (web, API, history): 404.
5. [ ] A requester posts to the assignment endpoint: 403.
6. [ ] An agent posts an unlisted pair, a same-state change or a change out of a final state: 409, nothing written.
7. [ ] `to_state: "banana"`: 422 listing the valid codes.
8. [ ] A non-assigned agent posts a valid change: 403 with the take-over message.
9. [ ] A double-clicked button or two tabs: one success, one 409, one history entry.
10. [ ] An API call without a token and without `Accept`: JSON 401.
11. [ ] A malformed JSON body: 400.
12. [ ] `DELETE /api/v1/requests/1`: JSON 405.
13. [ ] A create that sends `state: "closed"`, another `requester_id` or an `assigned_agent_id`: ignored.
14. [ ] Six wrong passwords in a minute: throttled with the wait time.
15. [ ] A form submitted after the session expired: Sign In with "Your session ended, so your last change was not saved. Sign in, then try again.", nothing saved, and back to the page after signing in; a curl POST with a stale token and no `Sec-Fetch-Site` header gets the 419 page.
16. [ ] A forced server error in a test: generic message with a reference, no stack trace.
17. [ ] `php artisan migrate:fresh --seed` twice: same data; `APP_ENV=production php artisan db:seed --force`: refuses.
18. [ ] Keyboard only: every action reachable, focus visible, errors announced.
19. [ ] A JSON body sent without the `Content-Type` header: 400 naming the header.

## Dropping In the Official Table

The official table cannot be obtained (Q-01, answered 2026-12-06), so the last row applies; the other rows stay in case it turns up:

| When the Table Arrives | Where the Work Goes | Cost |
|---|---|---|
| Before M1 (the M0 exit gate) | M1 transcribes it into `tests/Fixtures/lifecycle.php` and implements it directly; the PROVISIONAL table is never built | Part of M1 |
| After M1 | M6 applies it before anything else | About 2 hours, extending M6 |
| Never, because Sam's copy of the brief genuinely lacks it (**applies**, 2026-12-06) | Submit on the PROVISIONAL lifecycle; Q-08 rules out asking the brief's author; keep A-01 and the README callout, worded for that case | n/a |

**The Procedure in Short:** transcribe the table by hand into the fixture, run `composer test -- --group=f5` to list every difference, then edit `app/Enums/ServiceRequestState.php` and the rule list in `app/Lifecycle/Lifecycle.php`. The seeds, README, OpenAPI file, copy, badge tone mapping and icons, A-07 to A-13, T-016, the example pairs in T-001, T-002, T-023 and T-029, the Guided Tour, the Curl Walkthrough and the planning documents follow, and A-01, the README callout and every PROVISIONAL marker (including those in this document) are deleted; no controller, policy, route, view logic or migration changes. Full steps and special cases: [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).
