# Milestones

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Related:** [Planning Documents](README.md) | [Project Plan](02-project-plan.md) | [Domain and Data Design](03-domain-and-data-design.md) | [Test Strategy](06-test-strategy.md)

## In Short

- Seven milestones, M0 to M6, take about 31 hours of focused work on the Must path (range 27 to 37). A post-Must queue of about 4.5 hours follows M5's Must exit.
- Walking skeleton first: M0 builds a secure, tested skeleton, and M1 proves the domain with tests before the API (M3) and the web UI (M4) are built on it.
- The full brief was the M0 exit gate: on 2026-12-06 Sam chose the defaults for the missing sections 1, 3, 4 and 5, and on 2026-12-07 supplied the lifecycle table, so M1 builds the official lifecycle (D-05) and the provisional one is never built.
- Every milestone ends with a green `composer ci` and writes its own part of the README; M0 to M5 each close with a Conventional Commit, and M6 with the `v1.0.0` tag.
- If time runs short, the cut line drops the post-Must queue from its end, then the Demo Accounts panel and environment banner, then unwritten Should-tier tests. The ten features, the three brief tests with their web twins, the lifecycle matrix, the security configuration, the session time-out warning and the README are always kept.
- M6 is the submission gate: the official lifecycle implemented and documented, and AI Usage saying section 5 was not in the copy received. Then come the 19 probes, the final checks and the `v1.0.0` tag.

> **Settled 2026-12-06:** D-01 (Laravel 13 on PHP 8.3+) | D-02 (server-rendered Blade, no Node build) | D-15 (422 for validation) | D-16 (404 for another requester's request) | D-24 (Demo Accounts panel) | Q-02 (brief section 5) | Q-03 (brief sections 1, 3 and 4)

> **Settled 2026-12-07:** Q-01 (the official lifecycle table, supplied by Sam) | D-05 (the official lifecycle) | D-07 (only the assigned agent makes agent changes, plus row 1)

Sam settled all ten on 2026-12-06: the seven decisions as recommended, and Q-01 to Q-03 with the finding that the missing parts of the brief cannot be obtained, which met the M0 brief gate. On 2026-12-07 the lifecycle table turned up after all: Sam supplied it, so Q-01's answer is now the table and M1 builds it. The decisions are argued in the [Decisions Register](02-project-plan.md#decisions-register) and the questions are set out in [Open Questions](01-requirements-review.md#open-questions).

## Timeline at a Glance

Hours are focused working time. "Ends at Hour" is the running total on the Must path; the cut line compares M3's actual exit with hour 20. Work runs M0 to M5, then the post-Must queue (cut from its end if time runs short), then M6.

| Milestone | Goal | Hours | Ends at Hour | Exit Criteria (Summary) |
|---|---|---|---|---|
| [M0 Clarify and Bootstrap](#m0-clarify-and-bootstrap-3-hours) | Brief gaps settled; secure skeleton; tooling and CI; README skeleton | 3 | 3 | Sam's go-ahead on the defaults for the parts of the brief missing from Sam's copy (recorded 2026-12-06); a bare clone passes `composer install` then `composer test` with no `.env`, and `composer setup` works; T-170, T-171, T-172, T-174 and T-177 green |
| [M1 Domain Core](#m1-domain-core-6-hours) | Enums, schema, models, the official lifecycle, actions, policy, history | 6 | 9 | Lifecycle matrix (T-013), integrity (T-016), compare-and-swap (T-033), append-only (T-106) and invariants (T-036) green; Larastan level 8 clean; README Lifecycle section drafted (T-166) |
| [M2 Sign-In, Roles and Demo Data](#m2-sign-in-roles-and-demo-data-25-hours) | Session sign-in, throttling, seeders | 2.5 | 11.5 | All four accounts sign in; the README Demo Accounts table passes T-165; seeding twice gives the same data; seeder refuses production (T-162); seeded paths legal (T-164) |
| [M3 REST API](#m3-rest-api-6-hours) | Tokens, the Must endpoints, envelope, correlation ID | 6 | 17.5 | T-001 to T-003 green; every Must endpoint and status in the [API Design](04-api-design.md) tested; 200, 201, 400, 401, 403 and 404 each appear in a passing test; README API Reference drafted (T-167) |
| [M4 Web UI](#m4-web-ui-95-hours) | All screens, actions, confirm steps, error pages, session time-out warning, accessibility | 9.5 | 27 | T-004 to T-006 and T-183 green; the Guided Tour works by keyboard and is written into the README; axe shows no serious or critical issues on every screen |
| [M5 Hardening and Docs](#m5-hardening-and-docs-2-hours-then-the-post-must-queue) | Headers, README completion, AI Usage; then the post-Must queue | 2 (then about 4.5 of queue) | 29 (33.5 with the queue) | All Must tests green; security configuration in place; README complete; the native quick start works exactly as written on a fresh clone; each queue item built passes its check |
| [M6 Submission Readiness](#m6-submission-readiness-2-hours) | Submission gate, probes, final checks | 2 | 31 (35.5 with the queue) | The official lifecycle implemented and documented; AI Usage says section 5 was not in the copy received; pre-submission checklist complete; release tagged `v1.0.0` |

## Working Rules

- **Must Before Should.** Within each milestone, Must tasks and tests come first; Should items start only when that milestone's Must exit criteria are green. The larger Should deliverables wait in the [post-Must queue](#post-must-queue). The scope tiers are defined in the [Project Plan](02-project-plan.md).
- **Domain Before Delivery.** The domain is proven by tests before any UI: M1 builds the lifecycle and every write path without HTTP.
- **Specs Define Done.** Each feature spec's Definition of Done says when its feature is complete. Open the specs whose Milestones column in the [Feature Index](../features/README.md#feature-index) includes the current milestone, alongside the exit criteria below.
- **README per Milestone.** Each milestone writes its own README section, so the README never waits for the end (table below). The machine-checked tables sit between HTML comment markers that T-165 (Demo Accounts), T-166 (Lifecycle) and T-167 (API endpoints) parse.
- **Small Conventional Commits.** Use `chore:`, `feat:`, `test:` and `docs:`; M0 to M5 below each name a closing commit, and M6 ends with the `v1.0.0` tag. AI-assisted commits end with a `Co-Authored-By:` trailer naming the assistant, and each significant AI-assisted step is recorded in the [AI usage log](../ai-usage-log.md).
- **Green `composer ci` at Every Milestone.** `composer ci` chains `composer validate --strict`, `lint` (Pint), `analyse` (Larastan level 8), `test` and `composer audit`. In GitHub Actions, the `quality` job and the PHP 8.3 `tests` leg (the check named `tests (8.3)`, because the job is a one-entry matrix) are intended as required checks from M0 (not yet enforced, because `main` has no branch protection; until Sam adds it they are kept by convention); the CI gates live in the [Test Strategy](06-test-strategy.md#gates).

### README Work by Milestone

The README's headings and content are planned in the [Project Plan](02-project-plan.md); this table only says when each part is written.

| Milestone | README Work |
|---|---|
| M0 | `README.md` created with every planned heading; Quick Start, Demo Accounts, Architecture Overview, Assumptions, AI Usage and What I Would Improve with More Time each get a draft paragraph |
| M1 | Lifecycle: state table, rule table between its markers, diagram, Changing the Lifecycle |
| M2 | Demo Accounts table between its markers |
| M3 | API Reference: Endpoints table between its markers, Codes and Labels, Status Codes, Errors and the Curl Walkthrough |
| M4 | Guided Tour |
| M5 | Every remaining section completed; AI Usage written from the log; two or three screenshots |
| Post-Must queue | Quick Start (Docker), written with the Docker path on 2026-12-08; the pointer to `docs/api/openapi.yaml` came with the file on 2026-12-07 |
| M6 | Final read in Canadian English with Title Case headings and " \| " separators |

## M0 Clarify and Bootstrap (3 Hours)

**Goals:** obtain the full brief (Q-01 to Q-03) and settle Q-07 (is a Laravel 13 + Blade build without Filament, Livewire or Node acceptable? D-01, D-02); create a skeleton whose security configuration is right before the first key or seed; start the AI usage log and the README.

**Tasks**

1. [x] Obtain the full brief (lifecycle table, sections 1, 3, 4 and 5), the submission method and whether the brief's author can be contacted; send the drafted author note if allowed (Q-08). **Done 2026-12-06:** those parts are missing from Sam's copy, and the author cannot be contacted, so the note ([Requirements Review](01-requirements-review.md#clarifying-questions-for-the-briefs-author)) is not sent; the submission method is the default, a private GitHub repository shared with the reviewers. The lifecycle table arrived on 2026-12-07 (Q-01); sections 1, 3, 4 and 5 are still missing.
2. [x] Create `README.md` with the planned headings (README plan in the [Project Plan](02-project-plan.md)); Quick Start, Demo Accounts, Architecture Overview, Assumptions, AI Usage and What I Would Improve with More Time each get a draft paragraph. The [AI usage log](../ai-usage-log.md) already records the planning work; keep it current from here.
3. [x] `composer create-project laravel/laravel:^13.11 /private/tmp/srt-skeleton`, then copy it into the repository (skip `.git`, `.env`, `vendor`, the SQLite file); keep the `docs/` folders, `.claude/skills/` and `public/css/tokens.css` (the skeleton must not overwrite them); replace the repository's `.gitattributes` (`* text=auto`) with the skeleton's (`* text=auto eol=lf` plus its diff and export-ignore lines), adding `*.sh text eol=lf` and `*.sqlite binary`.
4. [x] `composer config platform.php 8.3.0`; raise `laravel/framework` to `^13.45`; move `laravel/tinker` to `require-dev`; delete the Node files (`package.json`, `vite.config.js`, `.npmrc`, `resources/css`, `resources/js`, `welcome.blade.php`); replace the `/` closure in `routes/web.php` with the `home` redirect; delete `tests/Feature/ExampleTest.php` and `tests/Unit/ExampleTest.php`.
5. [x] `composer remove phpunit/phpunit --dev`; `composer require --dev pestphp/pest:^4.7 pestphp/pest-plugin-laravel:^4.1 larastan/larastan:^3.16 symfony/dom-crawler:^7.4 symfony/css-selector:^7.4 --with-all-dependencies`; `vendor/bin/pest --init`; write `Tests\TestCase::createApplication()` (ephemeral key, database guard) and `setUp()` (`Sleep::fake()`) as the tooling section of the [Test Strategy](06-test-strategy.md) describes.
6. [x] `php artisan install:api` (Sanctum; it publishes `config/sanctum.php` and the token migration), then `composer require laravel/sanctum:^4.5` (the installer writes `^4.0`); add `HasApiTokens`; replace the `/user` route; set `sanctum.routes` to `false`.
7. [x] `php artisan config:publish hashing` (literal `argon2id`), set the GCM cipher (`AES-256-GCM`), `php artisan config:publish cors`; session, auth timebox, filesystem `serve`, `mask_bindings_in_exception_messages` and SQLite settings (configuration changes in the [Security and Privacy Design](05-security-and-privacy-design.md)); load `routes/auth.php` through `withRouting(web: [...])`; replace the framework's `/up` health page, which loads CDN assets, with a small JSON `HealthController` registered through `withRouting(then: ...)` (no `health:` argument); `lang:publish` is optional (a two-key `lang/en/auth.php` merges with the framework's file).
8. [x] Rewrite `.env.example`, `.gitignore`, `phpunit.xml`, `pint.json`, `phpstan.neon` and the Composer scripts; add `.github/guards/weak-crypto.txt` and `tls-off.txt`; replace the skeleton's `AGENTS.md` and `CLAUDE.md` with project conventions (`CLAUDE.md` points to `AGENTS.md`, and `AGENTS.md` sends styling work to the uoft-brand skill, `.claude/skills/uoft-brand/SKILL.md`, and its contrast checker).
9. [x] CI `quality` job and the 8.3 `tests` leg (`vendor/bin/pest --ci --parallel --coverage --log-junit=junit.xml`, called directly because `php artisan test --ci` silently drops the `--coverage` and `--min` options that follow `--ci`); Dependabot; check whether the GitHub plan offers secret scanning and push protection (private repositories on personal accounts usually cannot; the gitleaks step in CI is the control that always runs). **Done 2026-12-07**, except that the secret-scanning check is not recorded yet. **2026-12-08:** M5 moved the coverage step to `composer test:coverage -- --ci --parallel --log-junit=junit.xml`, whose script options come before `--ci`, so the minimum is written once, in `composer.json` ([Workflow and Jobs](06-test-strategy.md#workflow-and-jobs)).
10. [x] Build on these framework behaviours. They were verified during the design review, so no spike is needed:
    - (a) `SQLiteConnection` runs `BEGIN {transaction_mode} TRANSACTION` only on PHP 8.4.0 or later, with the value interpolated unvalidated, so use `DEFERRED`, `IMMEDIATE` or `EXCLUSIVE`; PHP 8.3 uses `PDO::beginTransaction()` (deferred). **Corrected 2026-12-07:** deferred is not harmless on 8.3 under real concurrency, so `App\Database\SQLiteConnection` now takes the write lock at begin on 8.3 too ([Concurrency Handling](03-domain-and-data-design.md#concurrency-handling)).
    - (b) PHPUnit applies `<env>` only when `getenv()` returns false, and Laravel's env repository reads `$_SERVER` before `$_ENV`, so even `force="true"` cannot beat a container variable; keep test variables out of the container environment.
    - (c) `beforeRefreshingDatabase()` exists, but `RefreshDatabase` declares it too and shadows a TestCase override, so the guard lives in `createApplication()`.
    - (d) `install:api` publishes both `sanctum-config` and `sanctum-migrations`.
    - (e) Laravel 13.45 has `ThrottleRequests::shouldHashKeys()`, `Builder::whereNullSafeEquals()`, the `sanctum.routes` switch and `mask_bindings_in_exception_messages`.

**Tests:** T-170 (Argon2id hash driver) | T-171 (AES-256-GCM cipher) | T-172 (security arch preset) | T-174 (weak-crypto scan) | T-177 (no secrets in `.env.example` or tracked files). The catalogue is in the [Test Strategy](06-test-strategy.md).

**Exit Criteria**

- [x] The full brief is pasted (lifecycle table and sections 1, 3, 4 and 5). If a part is genuinely missing from Sam's copy, Sam records a go-ahead on the default and, where Q-08 allows, the brief's author is asked. **Done 2026-12-06:** the four parts were missing, Q-08 rules out asking the author, and Sam chose the defaults. **2026-12-07:** Sam supplied the lifecycle table, so M1 builds it.
- [x] Sam has confirmed or overridden D-01 and D-02. D-05, D-07, D-15, D-16 and D-24 each have a recorded answer, or an accepted default, before the milestone that needs them. **Done 2026-12-06:** Sam confirmed all seven (see [Decisions Sam Confirmed](README.md#decisions-sam-confirmed)).
- [x] A bare clone runs `composer install` then `composer test` with no `.env`.
- [x] `composer setup` works.
- [x] T-170, T-171, T-172, T-174 and T-177 are green.
- [x] `composer ci` and CI are green. **2026-12-07:** `composer ci` green locally. CI has run once on GitHub, on `a34e7cd` pushed to `main`: `quality` passed, and `tests (8.3)` failed only T-177, because that commit still had the stock `.env.example` (replaced in `ce56a6f`). **Later on 2026-12-07:** both CI checks passed on `build/v1` at `9654ac2`, which includes M0 (a manual run).

**Commit:** `chore: bootstrap Laravel 13 with security defaults`

## M1 Domain Core (6 Hours)

**Goals:** the lifecycle and every write path exist and are proven without HTTP.

**Tasks**

- [x] **Lifecycle Source:** the brief's official table, which Sam supplied on 2026-12-07 (Q-01, D-05). The fixture is transcribed from the verbatim copy in [The Brief](01-requirements-review.md#lifecycle-table-supplied-2026-12-07); the rule files follow [03 Transition Rules](03-domain-and-data-design.md#transition-rules); the provisional table is never built ([The Official Table and Later Changes](#the-official-table-and-later-changes)).
- [x] Enums (see the [Domain and Data Design](03-domain-and-data-design.md)).
- [x] Migrations for `service_requests`, `history_entries` and the SQLite triggers (explicit non-null timestamp columns); `users.role`.
- [x] Models with casts, `number`, relations, `visibleTo` scope and the append-only guard.
- [x] **Test-First Lifecycle:** before any rule file exists, transcribe `tests/Fixtures/lifecycle.php` from the table in [The Brief](01-requirements-review.md#lifecycle-table-supplied-2026-12-07), read with Sam's decisions under it and the transcription rules in the [Test Oracle](06-test-strategy.md#test-oracle), and from nothing else (not 03's Transition Rules); then T-010 and T-013 (red); then `ServiceRequestState`, `TransitionRule` and `Lifecycle` from [03 Rules as Code](03-domain-and-data-design.md#rules-as-code) (green). If the fixture and 03 disagree, Sam decides against The Brief; neither side is edited to match the other. **Fixture done 2026-12-07:** drafted by an isolated agent and reviewed line by line by Sam (Sam's choice); M1 starts from T-010 and T-013. **Done 2026-12-07:** T-010 and T-013 ran red before the rule files existed and green after; the fixture is unchanged.
- [x] `ServiceRequestPolicy` (methods return `Response::allow()` or `Response::deny()`).
- [x] `SubmitServiceRequest`, `AssignServiceRequest` and `TransitionServiceRequest`, with compare-and-swap and history.
- [x] Domain exceptions and `ErrorCode`.
- [x] Factories; `DisplayTime`.
- [x] **README Lifecycle Section:** state table, rule table between its markers, diagram, Changing the Lifecycle.

Agent rules follow D-07 (only the assigned agent makes agent changes), which Sam confirmed on 2026-12-06 through Q-05, plus the table's row 1, which Sam confirmed on 2026-12-07: Start Work also assigns an unassigned request (`assignsIfUnassigned`).

**Tests:** T-010 to T-017, T-033 to T-036, T-063, T-077, T-106, T-107, T-166, T-169, T-173, T-178, T-180.

**Exit Criteria**

- [x] All listed tests are green, including the lifecycle matrix (T-013), integrity (T-016), compare-and-swap (T-033), append-only (T-106) and invariants (T-036).
- [x] Larastan level 8 is clean.
- [x] The README Lifecycle section is drafted (T-166).
- [x] `composer ci` and CI are green. **2026-12-07:** `composer ci` green locally (173 tests). After M2 and the M4 foundation were merged, both CI checks passed on GitHub for `build/v1` at `9654ac2` (a manual run).

**Commit:** `feat: add lifecycle, actions and append-only history`

## M2 Sign-In, Roles and Demo Data (2.5 Hours)

**Goals:** reviewers can sign in as each role; demo data shows every feature.

**Tasks**

- [x] `routes/auth.php`, `SessionController` and `SignInRequest`.
- [x] The `sign-in` rate limiter (`LimiterKey`; a non-string email counts as empty).
- [x] `lang/en/auth.php` overrides; guest and user redirects.
- [x] The Sign In view (minimal layout; see [S1 Sign In](../wireframes/S1-sign-in.md)). **Done 2026-12-07** as a self-contained view, with its own markup and on neither layout. M4 moved it onto `layouts/minimal` and the shared components, which Sam confirmed on 2026-12-07 (DP-10, [Design Points](01-requirements-review.md#design-points-to-settle-during-the-build)).
- [x] `DatabaseSeeder` and `DemoSeeder` (with `DemoSeeder::PASSWORD` and `DemoSeeder::ACCOUNTS`) with the environment guard; the seed data in the [Domain and Data Design](03-domain-and-data-design.md) lists the four accounts and the 20 sample requests. The sample requests' story paths follow the official lifecycle.
- [x] The README Demo Accounts table between its markers (`<!-- demo-accounts:start -->` and `<!-- demo-accounts:end -->`).
- [x] **Should:** the Demo Accounts panel and `config/demo.php` (D-24; Q-10, answered 2026-12-06).

**Tests:** T-130 to T-135, T-154, T-157, T-160 to T-165, T-168. T-164 checks that every seeded history is a legal path of the lifecycle fixture.

**Exit Criteria**

- [x] All listed tests are green.
- [x] All four demo accounts (Riley Requester, Robin Requester, Avery Agent and Alex Agent) sign in.
- [x] The README Demo Accounts table passes T-165.
- [x] Seeding twice gives the same data.
- [x] The seeder refuses production (T-162).
- [x] Seeded paths are legal (T-164).
- [x] `composer ci` and CI are green. **2026-12-07:** `composer ci` green on `build/v1` after the M2 and M4 foundation merges (261 tests), and both CI checks passed at `9654ac2` (a manual run).

**Commit:** `feat: add session sign-in and demo seeders`

## M3 REST API (6 Hours)

**Goals:** the `/api/v1` contract in the [API Design](04-api-design.md); `/meta` waits in the post-Must queue.

**Tasks**

- [x] The v1 route group (every request parameter named `{serviceRequest}`) and route binding (through `visibleTo`, so a request the caller cannot see is a 404).
- [x] `TokenController`, `MeController`, `ServiceRequestController`, `HistoryController`, `AssigneeController`, `TransitionController`.
- [x] Resources and `ServiceRequestCollection`; `ApiErrorResponse`.
- [x] `AssignCorrelationId`, `ForceJsonResponse`, `RejectMalformedJson`. **Done 2026-12-07**, with `RejectApiOptions`, which answers a plain `OPTIONS` on an API URL with the JSON 405 ([Conventions](04-api-design.md#conventions)).
- [x] Exception rendering (error handling in the [Security and Privacy Design](05-security-and-privacy-design.md)).
- [x] The `api` limiter; scheduled token pruning.
- [x] README API Reference: Endpoints table between its markers, Codes and Labels, Status Codes, Errors and the Curl Walkthrough. **Done 2026-12-07:** the Curl Walkthrough was run over real HTTP; the endpoint table left out `GET /api/v1/meta` until the route existed, and the row joined it with the route later that day (T-167).

Status codes follow D-15 (422 for invalid fields) and D-16 (404 for another requester's request), both confirmed by Sam on 2026-12-06 through Q-06. Each is a one-line switch, but about 60 assertions and the README Status Codes follow the choice.

**Tests:** T-001 to T-003, T-020 to T-032 (T-022 withdrawn), T-037, T-040 to T-062, T-064, T-070 to T-078 (except T-077), T-085 to T-105, T-110 to T-123 (except T-121), T-167, T-195 to T-197. T-020 runs the full transition matrix over HTTP.

**Exit Criteria**

- [ ] All listed tests are green, including the three brief tests T-001 to T-003. **2026-12-07:** every listed test except T-001 to T-003 is written and green; Sam writes the three brief tests by hand.
- [x] Every Must endpoint and status in the [API Design](04-api-design.md) is tested. **2026-12-07:** every endpoint in the [Endpoints](04-api-design.md#endpoints) table except `/meta` (post-Must queue), and every status and code the table gives them, has a passing test, and so do 405, 429 and 500. **2026-12-08:** the API's 413, 503 and `http_error` answers joined T-114 in M5, so they are tested too.
- [x] 200, 201, 400, 401, 403 and 404 each appear in a passing test.
- [x] The README API Reference is drafted (T-167).
- [x] `composer ci` and CI are green. **2026-12-07:** `composer ci` green on `build/v1` after the M3 merge (703 tests and 13,257 assertions), and both CI checks passed on GitHub at `b3b8b36` (a manual run).

**Commit:** `feat: add versioned JSON API`

## M4 Web UI (9.5 Hours)

**Goals:** every screen in the [wireframes](../wireframes/README.md) works for both roles, accessibly, with no JavaScript required.

**Tasks**

- [x] `base.css`, `layout.css` and `components.css` on `public/css/tokens.css`, which already exists (roles and tone pairs only, never a literal colour; badge and message tones as in [Badge Colours](../wireframes/README.md#badge-colours)); after any token change, re-run `php .claude/skills/uoft-brand/scripts/contrast.php` until it exits 0; layouts, header, nav and footer. **Done 2026-12-07** in the M4 foundation: `tokens.css` unchanged, and the checker exits 0.
- [x] Blade components (icons as anonymous components). **Foundation 2026-12-07:** the shared components and 11 Heroicons are built ([Views and Components](../wireframes/README.md#views-and-components)). **Done 2026-12-07:** the screens added `demo-accounts`, `queue-filters`, `request-actions`, `request-table` and `<x-time>`.
- [x] My Requests ([S2](../wireframes/S2-my-requests.md)); Request Queue with filters ([S5](../wireframes/S5-request-queue.md)). **Done 2026-12-07.**
- [x] New Request with the error summary ([S3](../wireframes/S3-new-request.md)). **Done 2026-12-07.**
- [x] Detail pages with the status block, Latest Note and actions per viewer ([S4](../wireframes/S4-request-detail-requester.md), [S6](../wireframes/S6-request-detail-agent.md)); the actions come from the lifecycle rules. **Done 2026-12-07**, through `App\Support\AvailableActions`, which asks `Lifecycle::availableTo()` and the policy.
- [x] Confirm pages with `form_id` routing of errors ([S7](../wireframes/S7-confirm-steps.md)); they cover Close Request, Confirm Resolution and Take Over. **Done 2026-12-07.**
- [x] History; messages ([S9](../wireframes/S9-messages-and-session-warning.md)). **Done 2026-12-07.**
- [x] Error pages: 403 with the policy's message, 404, 419, 429, 500, 503 and 4xx ([S8](../wireframes/S8-error-pages.md)). **Foundation 2026-12-07:** the views are built (with 401 and 402, which render the 4xx fallback) and render through Laravel's exception handler (T-152). **Done 2026-12-07:** `DomainRejectionRedirect` and `ServerErrorPage` in `bootstrap/app.php` ([Error Handling](05-security-and-privacy-design.md#error-handling-and-the-correlation-id)), and the web `fallback` route, so an unknown URL gets the same 404 page with the signed-in header.
- [x] The session time-out warning (`session-timeout.js`, `POST /session/keep-alive`). **Foundation 2026-12-07:** the script and the dialog are built (T-183's layout half). **Done 2026-12-07:** the keep-alive route and T-183's keep-alive half.
- [x] `submit-once.js`. **Done 2026-12-07** in the M4 foundation.
- [x] README Guided Tour (fixed seed numbers and lifecycle moves). **Done 2026-12-07:** written into the README and walked end to end by keyboard only in Chrome; M6 runs it once more on fresh seeds ([Pre-Submission Checklist](#pre-submission-checklist)).
- [ ] Manual accessibility pass (about 45 minutes): keyboard-only journey, VoiceOver with Safari, 200% and 400% zoom, forced colours, reduced motion, axe DevTools on every screen, Nu HTML Checker (requirements in the [wireframes README](../wireframes/README.md)). **Partly done 2026-12-07**, in headless Chrome and Firefox: axe-core with 0 violations on 132 page states, the Nu HTML Checker, keyboard-only runs (the Guided Tour, Tab order, focus rings, error-summary links), 320px and 640px viewports in place of 400% and 200% zoom, and Chrome's forced-colours emulation. **Still to do by hand:** VoiceOver with Safari, a WebKit run (the cached Playwright WebKit build would not open a page), real 200% and 400% browser zoom, real forced colours, and reduced motion. **2026-12-08:** the M5 confirm dialogs join this pass; and in real Windows forced colours, check the header's role text (`.site-header__role`), which axe-core flags as a serious contrast failure under Chrome's forced-colours emulation on every signed-in page, although its computed colour there is black on white (21:1): axe reads the unforced colour.
- [x] **Should:** the environment banner. **Done 2026-12-07:** on both layouts, Sign In included, only locally with demo features on (T-151).

**Tests:** T-004 to T-006, T-136 to T-159 (except T-154 and T-157), T-175, T-176, T-181, T-182, T-183, T-198, T-199. T-004 to T-006 are the web twins of the three brief tests; T-183 covers the session time-out warning. **Foundation 2026-12-07:** T-151, T-152, T-153, T-175, T-176, T-198 and T-183's layout half are written and green; each screen adds its page to T-151's dataset. **Done 2026-12-07:** every listed test is written and green.

**Exit Criteria**

- [x] All listed tests are green, including T-004 to T-006 and T-183. **2026-12-07:** 428 tests green on `build/m4`, and 892 (16,654 assertions) on `build/v1` after the merge.
- [x] The Guided Tour works end to end by keyboard and is written into the README. **2026-12-07:** walked by keyboard only in Chrome; the Curl Walkthrough it ends with was run end to end on `build/v1` after the merge.
- [x] On every screen, axe shows no serious or critical issues. **2026-12-07:** axe-core found 0 violations on 132 page states: every screen at 1280px and 320px, as a guest and signed in as each role. The rest of the manual pass is the task above, still open.
- [x] `composer ci` and CI are green. **2026-12-07:** `composer ci` green on `build/v1` after the merge, and all five CI jobs (`quality`, `tests (8.3)`, `tests (8.4)`, `tests (8.5)` and `readme-smoke`) passed on GitHub at `9b39270` (run 47893646145, a manual run).

**Commit:** `feat: add server-rendered UI`

## M5 Hardening and Docs (2 Hours, Then the Post-Must Queue)

**Goals:** a reviewer can install, run, read and verify everything from the README; then the queue adds the larger Should deliverables.

**Tasks**

- [x] README completion: every planned section (README plan in the [Project Plan](02-project-plan.md)). The Assumptions list holds the 25 active assumptions (A-02 to A-26, numbered 1 to 25; A-01 was withdrawn on 2026-12-07). **Done 2026-12-08:** all 17 headings are written, Quick Start (Docker) included, and merged into `build/v1` at `b13de79`.
- [x] AI Usage, written from the [AI usage log](../ai-usage-log.md). **Done 2026-12-08**, from the log as it stood before M5, so it claims nothing the log does not record; now that the log has its M5 entries, the README's What AI Helped With gains the rest of M5 (trusted hosts and maintenance mode, the confirm dialogs, the Docker path) and the screenshots, a README edit outside the documentation pass.
- [x] `SecurityHeaders` (CSP, `X-Powered-By` removed). **Done 2026-12-07**, built in parallel with the Must work at Sam's request for speed: the headers in [Headers and CSP](05-security-and-privacy-design.md#headers-and-csp), sent by the global middleware that runs straight after `AssignCorrelationId`; T-179 is green.
- [x] CORS check. **Done 2026-12-07**, built in parallel with the Must work at Sam's request for speed: T-121 is green for calls and preflights alike, with a positive control.
- [x] Two or three screenshots. **Done 2026-12-08:** three at 1280px on fresh demo data, in `docs/screenshots/` (My Requests, the Request Queue and a request's detail page), shown under the README's Guided Tour; they came into `build/v1` with the merge, `b13de79`.
- [x] Then, once the Must exit criteria below are green, the [post-Must queue](#post-must-queue) in its order. **2026-12-07:** items 1, 3 and 4 were built early, beside the Must work, at Sam's request; items 2 and 5 kept their place in the order. **2026-12-08:** items 2 and 5 were built with the rest of M5, so the whole queue is built.

**Tests:** T-121, T-179; queue: T-079. M5 also extended T-114 and T-152 (maintenance mode and the 413), T-178 (the other SD-27 guards), T-155 (the confirm dialogs) and T-177 (`.dockerignore`).

**Exit Criteria**

- [ ] All Must tests are green. **2026-12-08:** every written test is green (925 on `build/m5`, and 926 on `build/v1` after the merge, with build/v1's PHP 8.3 write-lock test); the Must tests still to come are the three brief tests, T-001 to T-003, which Sam writes by hand (as in the [M3 exit](#m3-rest-api-6-hours)).
- [x] The security configuration is in place. **2026-12-08:** `trustHosts()` and maintenance mode are wired and tested (T-178, T-114, T-152), beside the security headers and the CORS check of 2026-12-07 (T-179, T-121).
- [x] The README is complete. **2026-12-08:** every planned section, with three screenshots in `docs/screenshots/`; AI Usage gains its M5 lines from the log (see the AI Usage task above).
- [ ] The native quick start works on a fresh clone exactly as written. **Not yet:** `readme-smoke` (run 48036380290 at `b13de79`) runs `composer setup` on a fresh checkout, serves the app with `php artisan serve` (what `composer dev` runs) and checks the API and Sign In with the README's first demo requester, but it does not run `git clone` or `composer dev` themselves, or sign in through the page, so it is not the run this row asks for: that is a fresh clone set up by hand exactly as the README says.
- [x] `composer ci` and CI are green; from M5 the CI `tests (8.3)` check enforces the 85% line-coverage minimum on `app/`: CI runs `composer test:coverage`, whose `--min=85` is the one place the minimum is written (earlier runs only reported coverage). **2026-12-08:** 926 tests green on `build/v1` after the merge, coverage 96.1% against the 85% gate, and all six CI jobs (`quality`, `tests (8.3)`, `tests (8.4)`, `tests (8.5)`, `readme-smoke` and `docker-smoke`) passed on GitHub at `b13de79` (run 48036380290), `docker-smoke` on the image's first real build. Sam removed `docker-smoke` the same day, so CI never builds the image; making the other three newer jobs (`tests (8.4)`, `tests (8.5)` and `readme-smoke`) required checks is a branch-protection setting, Sam's to add.
- [x] Queue: each item built passes its check (see the [post-Must queue](#post-must-queue)). **2026-12-08:** all five items, with their checks recorded under Progress.

**Commit:** `docs: complete README`

## M6 Submission Readiness (2 Hours)

**Goals:** submit with confidence.

**Tasks**

- [ ] **Submission Gate:** the official lifecycle is implemented and documented (Q-01, answered 2026-12-07). Section 5 is still missing (Q-02, Q-08), so AI Usage says it was not in the copy received.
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
| 1 | CI `tests` legs on PHP 8.4 and 8.5, and `readme-smoke` | Two more `tests` legs (`vendor/bin/pest --ci --parallel --order-by=random`); `readme-smoke` runs `composer setup`, seeds again, serves the app, gets an API token with the first demo requester from the README table, and checks `/api/v1/requests`, `/sign-in` and the absent `X-Powered-By` header | The jobs pass and become required checks ([Test Strategy](06-test-strategy.md)) |
| 2 | `confirm-dialog.js` | Upgrades the confirm pages, which already work, to a native `<dialog>` | T-155's dialog cases (each step's dialog carries its confirm page's form; the dialogs and the script come only with a trigger; after a refused step the dialog shows the step as it now stands); the confirm pages keep working without it; T-176 scans `public/js`; a Playwright keyboard and axe check in Chrome (both roles; 1280px, 320px and forced colours; JavaScript off) |
| 3 | `GET /api/v1/meta` | `MetaController`: states, rules (`transitions`), categories, priorities and roles (the rules come from the lifecycle) | T-079; the route also joins T-073's protected-endpoint list and the README endpoint table, which T-073 and T-167 keep equal to the routes |
| 4 | `docs/api/openapi.yaml` | OpenAPI 3.1, hand-written; the README endpoint table stays | `npx @redocly/cli lint docs/api/openapi.yaml` passes |
| 5 | Docker path | `Dockerfile`, `.dockerignore`, `docker/entrypoint.sh` and `compose.yaml`; a `docker-smoke` job, which ran once and was removed on 2026-12-08, so CI never builds the image | `docker-smoke`'s one run (2026-12-08, run 48036380290 at `b13de79`): the image built, reached `/up`, signed in through Sign In and ran as uid 10001. Since then the Docker files are checked only statically (T-177's `.dockerignore` check and the TLS-off guard over the `Dockerfile` and `compose.yaml`), and `docker compose up --build` by hand after any change to them |

**Progress**

- [x] 1 CI legs and `readme-smoke`: **done 2026-12-07**, built in parallel with the Must work at Sam's request for speed; `tests (8.4)`, `tests (8.5)` and `readme-smoke` passed on GitHub (run 47876596057 at `c1cd6ec`), and they become required checks once Sam adds them to branch protection ([Gates](06-test-strategy.md#gates)).
- [x] 2 `confirm-dialog.js`: **done 2026-12-08**, with `App\Support\ConfirmStep` as the one source of each step for its confirm page, its dialog and its trigger; T-155's dialog cases are green, T-176 passes, and 29 keyboard and axe checks of the three dialogs passed in Chrome through Playwright, with no axe violation once each dialog has finished fading in. The hand checks (VoiceOver with Safari, WebKit, real zoom, real forced colours and reduced motion) join the manual accessibility pass ([M4](#m4-web-ui-95-hours)).
- [x] 3 `GET /api/v1/meta`: **done 2026-12-07**, built in parallel with the Must work at Sam's request for speed; T-079 is green, and the route is in T-073's list and the README endpoint table (T-167).
- [x] 4 `docs/api/openapi.yaml`: **done 2026-12-07**, built in parallel with the Must work at Sam's request for speed; the Redocly lint passes with no errors and one expected warning, `no-server-example.com`, because the only server is localhost.
- [x] 5 Docker path: **done 2026-12-08**: `Dockerfile`, `.dockerignore`, `docker/entrypoint.sh` and `compose.yaml`. The `docker-smoke` job ran once, on 2026-12-08 at `b13de79` (run 48036380290), and passed on the image's first real build, never using the runner's own PHP: it checked `/up`, Sign In, uid 10001 for every process, the 127.0.0.1 binding, `expose_php` and `zend.exception_ignore_args`, and signed in as a demo requester. That run is this item's evidence. Sam then removed the job the same day ("no need to build Docker image"), so CI never builds an image; the Docker files are now checked only statically (T-177 and the TLS-off guard), and a reviewer who changes them runs `docker compose up --build` by hand ([Workflow and Jobs](06-test-strategy.md#workflow-and-jobs)).

## Cut Line and Short Time Boxes

### Cut Line

**Trigger:** M3 has not exited by hour 20 of focused work (planned: hour 17.5). Sections 3 and 4 of the brief cannot be obtained, and Sam has about 30 hours or more (Q-03), so no imposed time box triggers it.

**Always Kept:** all ten features | the three brief tests with their web twins (T-001 to T-006) | the lifecycle matrix (T-013, T-020) | the security configuration | the session time-out warning (never cut: WCAG 2.2.1 is Level A) | the README.

**Dropped, in This Order:**

1. The post-Must queue, from its end: Docker first, then OpenAPI, `/meta`, `confirm-dialog.js`, then the 8.4 and 8.5 legs with `readme-smoke`.
2. The Demo Accounts panel and the environment banner, if not yet built.
3. Should-tier tests not yet written.

### Under 10 Hours

Does not apply: Sam has about 30 hours or more (Q-03, answered 2026-12-06). Kept for reference. If the time box were under 10 hours:

- **Keep the official lifecycle:** the Minimal Fallback was withdrawn on 2026-12-07, because a reduced lifecycle would break brief feature 5.
- **Drop** the Assigned To filter, `/me`, `/meta`, `/history` (T-003 then skips its `/history` call) and the confirm steps for Close Request and Confirm Resolution, which then post directly; Take Over keeps its confirm step, because D-07 still needs it (R4.4).
- **Keep** T-001 to T-006, T-013, T-020, T-050, T-053, T-061, T-073, T-085, T-087, T-088, T-160, T-162, T-170, T-171 and T-183.

## Pre-Submission Checklist and Probe List

Both run in M6. The Guided Tour and the Curl Walkthrough change seeded requests, so each runs once, starting from fresh demo data (`composer demo:reset`).

### Pre-Submission Checklist

- [ ] The [M6 submission gate](#m6-submission-readiness-2-hours) is passed: the official lifecycle is implemented and documented, and AI Usage says section 5 was not in the copy received (Q-02, Q-08).
- [x] All 19 probes in the [Probe List](#probe-list) pass. **2026-12-08:** a scripted harness ran all 19 against the final code and every one passed (probe 9 with five rounds of eight parallel Start Work posts on four PHP workers: one 200 and seven 409s each round, no 500). Its first full run passed 17: probe 15 lost the session-ended message on about 2% of expired-session posts (fixed by turning off the session lottery and scheduling `session:garbage-collect`), and probe 17's wording missed the accounts' own times and password salts (reworded).
- [x] The Guided Tour runs as written on fresh seeds. **2026-12-08:** every step passed at `836a539`, keyboard only in Chrome, on its own fresh seed for each branch (Confirm Resolution and Reopen Request, the Take Over note given and left empty), with the confirm steps as dialogs and, with JavaScript off, as pages; `03d60b7` then named the arrow keys for radio options.
- [x] The Curl Walkthrough runs as written on fresh seeds. **2026-12-08:** all 13 steps passed at `836a539`, run as printed with only the address changed, and a second run without reseeding behaved as the README says; `03d60b7` added that the walkthrough creates SR-0021.
- [x] `git log -p` is checked for `.env`, database files, `vendor/` and secrets. **2026-12-08:** across every branch, the only such path ever added is `.env.example`, and no patch adds an app key literal, a private key or a token; gitleaks also scans the full history on every CI run.
- [x] `.claude/skills/` and the header comment of `public/css/tokens.css` are re-read as submitted content, since reviewers see them; the Call Stipends provenance stays, because AI Usage discloses it. **2026-12-08:** re-read; both link only to the public U of T brand guide, hold no personal data, and the Call Stipends provenance stays.
- [x] `php .claude/skills/uoft-brand/scripts/contrast.php` exits 0. **2026-12-08:** 63 passed, 0 failed, with `tokens.css` unchanged.
- [x] The [AI usage log](../ai-usage-log.md) is reconciled. **2026-12-08:** every entry's commits, dates, test counts and CI runs checked against the history (test counts re-run at each commit), missing commits and runs added, one correction made, and Sam's pending items listed in its In Short.
- [x] Final README read: Canadian English, Title Case headings, " | " separators. **2026-12-08:** read whole; no middle dots or US spellings, every heading and table header in Title Case, every Contents link resolving, and every command, route, message and number checked against the code; AI Usage brought up to date from the log.
- [ ] `composer ci` and CI are green.
- [ ] The release is tagged `v1.0.0`.
- [ ] The repository is shared as Sam decides (Q-09; default: a private GitHub repository shared with the reviewers, which Sam confirmed on 2026-12-06, curated `docs/` included, no licence file).

### Probe List

Probes 6 and 8 depend on the lifecycle (probe 8 on D-07). The expected codes follow D-15 (422 in probe 7) and D-16 (404 in probe 4); Sam confirmed both on 2026-12-06; if either is ever switched, update the probe.

1. [x] Remove `required` in devtools or POST with curl: missing, blank, too long and off-list values are rejected.
2. [x] Change a category radio value to "Urgent": rejected.
3. [x] A title of `<script>alert(1)</script>` shows as text everywhere, History included.
4. [x] Robin opens Riley's request URL (web, API, history): 404.
5. [x] A requester posts to the assignment endpoint: 403.
6. [x] An agent posts an unlisted pair, a same-state change or a change out of a final state: 409, nothing written.
7. [x] `to_state: "banana"`: 422 listing the valid codes.
8. [x] A non-assigned agent posts a valid change: 403 with the take-over message.
9. [x] A double-clicked button or two tabs: one success, one 409, and nothing written by the second.
10. [x] An API call without a token and without `Accept`: JSON 401.
11. [x] A malformed JSON body: 400.
12. [x] `DELETE /api/v1/requests/1`: JSON 405.
13. [x] A create that sends `state: "closed"`, another `requester_id` or an `assigned_agent_id`: ignored.
14. [x] Six wrong passwords in a minute: throttled with the wait time.
15. [x] A form submitted after the session expired: Sign In with "Your session ended, so your last change was not saved. Sign in, then try again.", nothing saved, and back to the page after signing in; a curl POST with a stale token and no `Sec-Fetch-Site` header gets the 419 page.
16. [x] A forced server error in a test: generic message with a reference, no stack trace.
17. [x] `php artisan migrate:fresh --seed` twice: same data, apart from the times of SR-0019 and SR-0020 and their entries, which the [Seed Data](03-domain-and-data-design.md#seed-data) sets relative to now, the demo accounts' own created and updated times (the time of seeding), and each password hash's salt (every hash is Argon2id and verifies the demo password); `APP_ENV=production php artisan db:seed --force` writes nothing (the demo seeder is skipped outside `local` and `testing`, SD-24), and `--class=DemoSeeder` refuses with SD-24's message.
18. [x] Keyboard only: every action reachable, focus visible, errors announced.
19. [x] A JSON body sent without the `Content-Type` header: 400 naming the header.

## The Official Table and Later Changes

The brief's lifecycle table arrived on 2026-12-07, while M0 was in progress and before M1 started, so the plan's "Before M1" case applied: M1 transcribes it into `tests/Fixtures/lifecycle.php` and implements it directly, and the provisional table is never built. The planning documents were updated the same day ([Official Table Applied Before M1](03-domain-and-data-design.md#official-table-applied-before-m1)).

If the lifecycle ever changes after M1 (a clarified brief or a reviewer's request), the change takes about two hours and goes into the milestone in progress, or into M6 if it comes after M5. **The Procedure in Short:** transcribe the change independently into the fixture (by hand, or by an isolated agent, then reviewed line by line by Sam), run `composer test -- --group=f5` to list every difference, then edit `app/Enums/ServiceRequestState.php` and the rule list in `app/Lifecycle/Lifecycle.php`. The seeds, README, OpenAPI file, copy, badge tone mapping and icons, A-07 to A-13 and A-24 to A-26, T-016, the example pairs in T-001, T-002, T-023 and T-029, the Guided Tour, the Curl Walkthrough and the planning documents follow; no controller, policy, route, view logic or migration changes. Full steps: [Changing the Lifecycle](03-domain-and-data-design.md#changing-the-lifecycle).
