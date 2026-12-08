# AI Usage Log

**Status:** Living Record | **Started:** 2026-12-06 | **Last Updated:** 2026-12-08 | **Related:** [Planning Documents](plans-and-milestones/README.md)

## In Short

- The log records where AI tools were used on the Campus IT Service Request Tracker, what they produced, and how the output was checked.
- It is a living record: Sam adds one entry per working session or significant task (see How to Add an Entry).
- The first entry covers the planning pass, the second the U of T design tokens and brand skill (Q-12), the third the walkthrough in which Sam settled the open decisions and brief questions, the fourth the update of the planning documents to the brief's official lifecycle table, the fifth M0 (the Laravel skeleton), the sixth the lifecycle test fixture, the seventh M1 (the domain core), the eighth M2 (sign-in, roles and demo data), the ninth the M4 UI foundation, the tenth M3 (the REST API), the eleventh the first M5 work (the security headers, the meta endpoint, the OpenAPI file and the extra CI jobs), the twelfth to the nineteenth the M4 screens (the skeleton, the lists, the detail pages, the shell, the Guided Tour, the integration, the review round and the merge into `build/v1`), the twentieth one source for the Form Request rules and the available actions, and the twenty-first the early probe run with the PHP 8.3 write-lock fix.
- The twenty-second to the twenty-sixth cover the rest of M5: two runs cut short by reboots, the third run that built it (trusted hosts and maintenance mode, the confirm dialogs, the Docker path, the coverage gate and the README), the merge into `build/v1` with its screenshots and CI, and Sam's decisions of 2026-12-08 with the documentation pass that recorded them; the twenty-seventh records the removal of the `docker-smoke` CI job.
- The README's AI Usage section is written from this log (M5). Section 5 of the brief cannot be obtained (Q-02), so the section follows the plan's default structure.
- The approach to AI usage is set out in [AI Usage Approach](plans-and-milestones/02-project-plan.md#ai-usage-approach).

## How to Add an Entry

Add one entry per working session or significant task: the date, the tool and model, what was asked, what was produced, what Sam changed or rejected, and how the result was verified. Commits that include AI-generated code also carry a `Co-Authored-By` trailer (D-33).

## Entries

### 2026-12-06 | Requirements Review and Planning

- **Tool:** Claude Code in VS Code, using multi-agent workflows: Claude Opus 5.5 for the analyses, design and writing; Claude Sonnet 5.5 for the document reviews and fixes.
- **Asked:** review the brief in full detail and draft a comprehensive plan; no code yet.
- **Process:**
  1. Seven independent specialist analyses of the brief: requirements, domain and lifecycle, REST API, security and privacy, testing, architecture and stack, and UX.
  2. Each analysis was condensed into a digest, and one architect agent reconciled the digests into a single design reference (the "design spine").
  3. Six independent critics reviewed the design: brief coverage, internal consistency, technical accuracy, constraints and conventions, a security red team, and reviewer and user experience. They raised 103 issues; the architect applied 70 fixes and recorded the 19 rejected or partly adopted issues with reasons.
  4. Writer agents turned the design into the documents in `docs/plans-and-milestones`, `docs/features` and `docs/wireframes`, and a separate reviewer-editor checked each document set against the design.
  5. A final cross-document check: a scripted audit of IDs, names, messages, links and conventions, plus a navigation review; its 25 issues were fixed.
  6. The main Claude session reviewed the key design sections and gathered the reviews' unresolved findings into DP-01 to DP-17 in the requirements review.
- **Produced:** 29 planning documents (8 plans, 11 feature files, 10 wireframe files). No application code was written.
- **Verified by:** the automated critics checked claims against the brief, the Laravel 13 documentation, and a scratch install of `laravel/framework` 13.45 and `laravel/sanctum` 4.5. **Sam's review of every document, and confirmation of the decisions flagged for confirmation, is pending.**
- **Known limits:** the pasted brief lacked the lifecycle transition table and section 5, so the lifecycle in these documents is provisional (D-05) and the AI Usage section of the README cannot be finalized yet.

### 2026-12-06 | U of T Design Tokens and Brand Skill (Q-12)

- **Tool:** Claude Code in VS Code, using Claude Opus 5.5 and two multi-agent workflows: eight agents for gathering, building and a first review, then two for a second review.
- **Asked:** bring the design skill and the U of T design tokens from the Call Stipends project into this project. The request answered Q-12 (D-34).
- **Process:**
  1. An inventory of the Call Stipends sources, read only: its brand skill and web styling guidelines, its resident tokens, admin theme, page-scoped token blocks and slide-deck tokens. Its Filament skill and its Faculty of Medicine logos were left out (D-02, A-21).
  2. A PHP contrast checker was written first and validated against ratios already documented in both projects: the plan's badge table and Call Stipends' hand-measured values.
  3. The tokens were consolidated into `public/css/tokens.css`, keeping the plan's role names, with every pairing the design relies on written as a machine-checked `@contrast` annotation.
  4. The workflow mined Call Stipends for lessons, located every planning passage the decision affected, wrote the skill, updated the documents and ran four adversarial reviews (tokens and contrast, brand fidelity, plan consistency, skill quality), which raised 47 findings.
  5. The main session checked each finding against the files and against Call Stipends, fixed the confirmed ones and left the decisions to Sam. Among the fixes: the checker skipped malformed annotations without failing; the header band had no hover or Sign Out states; derived shades carried the brand prefix; the skill was too long and restated its rules.
  6. A second review (skill and tokens | planning documents) of the rewritten work raised 19 findings, several confirmed in a headless browser, and the main session fixed the confirmed ones. Among them: the skip link left no room for its focus ring; a transparent-border current-item bar showed under every nav item in forced colours; annotations that began with a named colour or a capitalized keyword were still skipped.
- **Produced:** `public/css/tokens.css` (new); `.claude/skills/uoft-brand/SKILL.md` (adapted from the Call Stipends brand skill), `scripts/contrast.php` and its self-test `scripts/tests/annotations.css` (new), `reference/web-styling-guidelines.md` (copied unchanged) and `reference/lessons-from-call-stipends.md` (new); updates to 13 planning documents recording Q-12, D-34 and A-21.
- **Verified by:** the checker (`php .claude/skills/uoft-brand/scripts/contrast.php`), its self-test (`scripts/tests/annotations.css`, which must end "2 passed | 18 failed") and the two reviews. **Sam's review of the tokens, the skill and the document changes is pending.**
- **Known limits:** no logos until IITS approves them (A-21); Trade Gothic Next renders only where it is installed; no dark mode; the checker is a manual step until Sam decides whether CI runs it.

### 2026-12-06 | Decision Walkthrough

- **Tool:** Claude Code in VS Code, Claude Opus 5.5.
- **Asked:** guide Sam through the ten items waiting on Sam: D-01, D-02, D-05, D-07, D-15, D-16 and D-24, and Q-01 to Q-03.
- **Process:** Claude Code explained each item, recommended an option and set out the trade-offs, with previews of the affected screens and API responses, in two question dialogs. Sam answered each one.
- **Decided by Sam:** every recommended option. Sam also reported that the lifecycle table and sections 1, 3, 4 and 5 are missing from Sam's copy of the brief and cannot be obtained, because the brief's author cannot be contacted (Q-08), and confirmed about 30 hours or more of available time. Claude Code made no decision on Sam's behalf.
- **Produced:** the answers recorded across 28 planning documents: decision statuses, open questions, the M0 and M6 gates, the lifecycle callouts, the risks and the README plan for the genuine-gap case.
- **Verified by:** a scripted all-or-nothing edit in which every replacement had to match exactly once, a sweep for leftover "waiting" and "when the table arrives" wording, and the link and anchor checker.

### 2026-12-07 | Official Lifecycle Table Drop-In

- **Tool:** Claude Code in VS Code, Claude Opus 5.5, in a multi-agent workflow: one agent wrote a change specification from the table and Sam's decisions, reviewers challenged it and it was revised, writer agents applied it file by file, and reviewers checked the result.
- **Asked:** Sam supplied the brief's lifecycle table as a screenshot while M0 was being built, and asked for it to replace the provisional lifecycle in the planning documents before M1.
- **Process:**
  1. The table was transcribed verbatim into the requirements review, with Sam's decisions: "Agent" means the request's assigned agent (D-07), plus row 1, which assigns an unassigned request to the agent who starts work on it.
  2. A change specification derived the lifecycle (five states, seven rules over six edges), the 25-pair matrix, the history entries, the seeds, the API copy, the tests, the screens and the assumptions, and listed every passage to change. A PHP rule sketch checked the matrix and the actions per viewer, a replay checked all 20 seed paths, including the four re-derived ones (SR-0002, SR-0004, SR-0009 and SR-0011), and Mermaid 11.16 rendered the diagrams.
  3. Writer agents applied it file by file; the provisional callouts, the Cancelled state and the genuine-gap wording were removed.
- **Decided by Sam:** the table itself, the reading of "Agent" and row 1, and that the rest of the brief is still unavailable. The points the table leaves open are recorded as DP-18 and DP-19, on their proposed defaults.
- **Produced:** updates to the planning documents, feature specs and wireframes, and to the lifecycle passages of `AGENTS.md`, the `README.md` skeleton and the uoft-brand skill (`.claude/skills/uoft-brand/SKILL.md`), with no application code; and two comment edits in `public/css/tokens.css` (no token values).
- **Verified by:** a scripted sweep for leftover cancel and provisional wording (the grep in the specification's Final Check), the link and anchor checker over docs/, `php .claude/skills/uoft-brand/scripts/contrast.php` (exit 0), the rule sketch and seed replay from the specification, and five independent audits with an adversarial verifier each. **Sam's review of the changes is pending.**

### 2026-12-07 | M0 Bootstrap

- **Tool:** Claude Code in VS Code, Claude Opus 5.5, in a multi-agent workflow: one build agent; three reviewers (security configuration, tooling and install, README and conventions), each with an adversarial verifier; two fix rounds; and an exit-criteria checker.
- **Asked:** build M0 tasks 2 to 10 as the milestones document describes.
- **Produced:** the Laravel 13 skeleton (framework 13.45, Pest 4, Larastan 3, Sanctum 4.5); the security configuration (Argon2id, AES-256-GCM, encrypted 60-minute sessions, closed CORS, SQLite WAL, binding masking on every connection); `phpunit.xml`, `pint.json`, `phpstan.neon` and the Composer scripts; the CI workflow with guard greps and gitleaks, and Dependabot; `AGENTS.md`, `CLAUDE.md` and the README skeleton; tests T-170, T-171, T-172, T-174 and T-177.
- **Changed after review:** 10 of 13 findings were confirmed. Fixed: the test-database guard could be bypassed by a `DB_URL` or by "test" in a folder name (it now checks the effective database); CI dropped coverage because `php artisan test --ci` ignores the options after `--ci` (CI now calls Pest directly); the home route answered every method (now GET and HEAD only); the brief-test naming rule in `AGENTS.md`; README wording. The documentation corrections went into the drop-in pass.
- **Decided by Sam:** the permission settings stop AI tools from reading or writing `.env*` files, so the agents prepared `.env.example` and Sam copied it into place. Sam committed the work as `a34e7cd` ("MVP1").
- **Verified by:** `composer ci` green (validate, Pint, Larastan level 8 with 0 errors, 6 of 6 tests, `composer audit` with no advisories); a bare-clone simulation, in which `composer install` and every test except T-177 passed before the new `.env.example` was in place; `composer setup` in a fresh copy; the CI and Dependabot files parsed as YAML. Not yet run: gitleaks locally, and CI on GitHub (nothing is pushed).

### 2026-12-07 | Lifecycle Test Fixture

- **Tool:** Claude Code in VS Code, Claude Opus 5.5: one isolated agent.
- **Asked:** Sam asked for `tests/Fixtures/lifecycle.php` to be drafted for them, instead of writing it by hand as chosen earlier that day. The three brief tests stay hand-written.
- **Process:** the brief's table with Sam's decisions (01, The Brief) and the transcription rules (06, Test Oracle) were copied verbatim into one file. The agent read only that file, never 03, the change specification or any code. Pint added `declare(strict_types=1)`.
- **Produced:** the fixture: five states, initial `new`, final `closed`, seven allowed rows.
- **Verified by:** `php -l`, Pint, and a value-by-value comparison with the change specification's separate derivation, which the agent never saw: identical. **Sam's line-by-line review against The Brief is pending.**

### 2026-12-07 | M1 Domain Core

- **Tool:** Claude Code in VS Code, Claude Opus 5.5, in a multi-agent workflow: one build agent; four review lenses (domain fidelity, integrity and concurrency, tests, and architecture and README), each with an adversarial verifier; one fix round; and an exit-criteria checker.
- **Asked:** build M1 as the milestones document describes.
- **Process:** test-first: T-010 and T-013 ran red (51 of 51 cases failing) before the rule files existed, and green after. The rule files follow 03's Transition Rules, never the fixture.
- **Produced:** the lifecycle as typed code (`ServiceRequestState` with five states, `TransitionRule`, and `Lifecycle` with seven rules and its queries) and the enums `Role`, `Category`, `Priority`, `HistoryEvent` and `ErrorCode`; migrations for `service_requests`, `history_entries` and the SQLite append-only triggers, and `users.role`; the `ServiceRequest` model (`number`, `visibleTo`, relations, casts) and `HistoryEntry` (append-only guard); `ServiceRequestPolicy`; `SubmitServiceRequest`, `AssignServiceRequest` and `TransitionServiceRequest`, each a compare-and-swap inside a retried transaction, with history and after-commit log events (Start Work on an unassigned request writes `assignee_changed`, then `state_changed`); `DomainRuleException` and its seven subclasses, with 04's copy in `lang/en/errors.php`; `DisplayTime`; the factories; strict models; READ COMMITTED on the MySQL and MariaDB connections; Larastan's `parseModelCastsMethod`; the README Lifecycle section; and the M1 tests (T-010 to T-017, T-033 to T-036, T-063, T-077, T-106, T-107, T-166, T-169, T-173, T-178 and T-180) with the `caught()` helper and the `LifecycleFixture`, `Invariants` and `ReadmeTable` support classes.
- **Changed after review:** 14 findings, of which 11 were confirmed and fixed. Among them: the clock is read inside the transaction, after the reload, so a command that waited for the row is never stamped before a change saved ahead of it; READ COMMITTED on MySQL and MariaDB, so the reload after a lost compare-and-swap sees the current row; four new T-033 cases; corrections to the README Lifecycle section; and labels on `HistoryEvent` and `ErrorCode`.
- **Decided by Sam:** nothing new in M1. Sam committed the result as `c164708`.
- **Verified by:** `composer ci` green (173 tests and 1,064 assertions, Larastan level 8 with 0 errors, no `composer audit` advisories); three mutation spot checks, each caught by a named test; the fixture byte-identical to `112c662`. Not yet run: CI on GitHub (`build/v1` is not pushed). **Sam's line-by-line review of app/Lifecycle/Lifecycle.php, app/Lifecycle/TransitionRule.php, the three actions and the policy is pending.**

### 2026-12-07 | M2 Sign-In, Roles and Demo Data

- **Tool:** Claude Code in VS Code, Claude Opus 5.5, in a multi-agent workflow in its own git worktree: one build agent; three review lenses (sign-in security, seed data, and tests and the Sign In view), each with an adversarial verifier; one fix round; and an exit-criteria checker.
- **Asked:** build M2 as the milestones document describes.
- **Produced:** Sign In and Sign Out on Laravel's session guard (`SessionController` and `SignInRequest`, with `bail` on both fields and no Remember Me); the guest and user redirects and the session-ended message after a form post, in `bootstrap/app.php`; the `sign-in` limiter on HMAC-SHA-256 keys (`LimiterKey`, with Laravel's MD5 key hashing switched off); the sign-in copy in `lang/en/auth.php` (five keys); a self-contained Sign In view with the local-only Demo Accounts panel (`config/demo.php`); `DatabaseSeeder` and `DemoSeeder`, which replays all 20 story paths through the M1 actions (74 history entries), changes nothing when run twice and refuses every environment but `local` and `testing`; a placeholder `/requests` page; the README Demo Accounts table; the `html()` and `visibleText()` helpers; and the 15 M2 tests (T-130 to T-135, T-154, T-157, T-160 to T-165 and T-168). T-164's expected seed data was copied from 03's tables by a script that read 03's text, never the seeder. The build also fixed two earlier settings: `LOG_CHANNEL=null` in `phpunit.xml`, which `env()` read as PHP null, so log lines went to the emergency log (now `'null'`, quoted), and `UserFactory`, which now sets `remember_token` to null because Sign Out reads it under strict models.
- **Changed after review:** 8 findings, of which 5 were confirmed and fixed. Among them: T-134 now checks that Sign Out invalidates the session and that a posted remember field sets no remember cookie or token, and T-135's return-to-page test, which could not fail because it asked for the default page, now asks for another one.
- **Decided by Sam:** nothing new in M2. Sam approved committing each milestone on its own branch and pushing `build/v1`; M2 is `85d0cd3`, merged into `build/v1` as `e7ce34b`.
- **Verified by:** the exit-criteria checker; after the M2 and M4 foundation merges, `composer ci` green on `build/v1` (261 tests and 3,377 assertions), and both CI checks, `quality` and `tests (8.3)`, passed on GitHub at `9654ac2` (a manual run). **Sam's line-by-line review of `app/Http/Controllers/Auth/SessionController.php` is pending.**

### 2026-12-07 | M4 UI Foundation

- **Tool:** Claude Code in VS Code, Claude Opus 5.5, in a multi-agent workflow in its own git worktree: one build agent; three review lenses (brand and CSS, accessibility and HTML, and CSP, JavaScript and tests), each with an adversarial verifier; one fix round; and an exit-criteria checker.
- **Asked:** build the shared foundation of M4, the part the screens build on: the stylesheets, the layouts, the shared components, the error views and the two scripts.
- **Produced:** `base.css`, `layout.css` and `components.css` on the roles and tone pairs of `public/css/tokens.css`, which is unchanged; the app and minimal layouts with the skip link, header, navigation and footer; 32 anonymous Blade components, among them the badges, fields, error summary, messages, table, pagination, history, confirm step, session time-out dialog and `<x-csrf />` ([Views and Components](wireframes/README.md#views-and-components)); 11 Heroicons v2.2.0 icons (MIT, 20 solid), copied as inline SVG into anonymous components that name their source; the S8 error views, with 401 and 402 rendering the 4xx fallback; `submit-once.js` and `session-timeout.js` as ES modules; and the tests T-151, T-152, T-153, T-175, T-176, T-198 and T-183's layout half, with the `LayoutPages`, `Badges` and `FolderFiles` support classes.
- **Changed after review:** 16 findings, of which 15 were confirmed and fixed. Among them: radio sizing; skip-link and focus-ring issues; the time-out warning's Escape and failure paths (Esc now extends the session as Stay Signed In does, and a failed keep-alive offers Go Back); submit-once and the back-forward cache (a restored page gets its buttons back); and views for 401 and 402, which Laravel's own pages would otherwise have rendered.
- **Decided by Sam:** nothing new in the foundation. Sam approved committing each milestone on its own branch and pushing `build/v1`; the foundation is `c0d7135`, merged into `build/v1` as `9654ac2`.
- **Verified by:** the Nu HTML Checker and axe-core, clean on 13 rendered pages at 1280px and 320px; `php .claude/skills/uoft-brand/scripts/contrast.php` (exit 0); mutation spot checks during the build; after the merges, `composer ci` green on `build/v1` (261 tests and 3,377 assertions), and both CI checks passed on GitHub at `9654ac2` (a manual run). **Sam's confirmation of Go Back after a failed keep-alive ([S9](wireframes/S9-messages-and-session-warning.md)) and decisions on DP-10 (which layout Sign In uses) and on the page for 5xx codes other than 500 and 503 are pending.** Settled since: DP-10 on 2026-12-07, and Go Back and the 5xx page on 2026-12-08 ([Sam's Decisions of 2026-12-08](#2026-12-08--sams-decisions-and-the-m5-documentation-pass)).

### 2026-12-07 | M3 REST API

- **Tool:** Claude Code in VS Code, Claude Opus 5.5, in a multi-agent workflow in its own git worktree: a core builder; four test writers working in parallel on separate test folders; an integrator; four review lenses, each with an adversarial verifier; two fix rounds; and an exit-criteria checker.
- **Asked:** build M3 as the milestones document describes, leaving the three brief tests, T-001 to T-003, for Sam to write by hand.
- **Produced:** the `/api/v1` routes (`api.v1.*`), every request route bound through `visibleTo` and the GET request routes guarded by `can:` middleware; `TokenController`, `MeController`, `ServiceRequestController`, `HistoryController`, `AssigneeController` and `TransitionController`, all calling the M1 actions; the shared Form Requests (`StoreServiceRequestRequest`, `StoreTransitionRequest` and `UpdateAssigneeRequest`, with `bail` on the text fields and CRLF normalization through `NormalizesLineBreaks`) and `IssueTokenRequest`; `ServiceRequestResource` with `ServiceRequestCollection`, `HistoryEntryResource`, `UserSummaryResource`, `CurrentUserResource` and `TokenResource`; `ApiErrorResponse`, with the one-line D-15 switch, and the envelope's copy under `errors.api`; `AssignCorrelationId` (with `CorrelationId`), `ForceJsonResponse`, `RejectMalformedJson` and `RejectApiOptions`; `ServiceRequestFilters` with `AssignedFilter` and `EnumCodes`, and `ListServiceRequests`; `MalformedJsonException`, `InvalidQueryParameterException` and `InvalidCredentialsException`; the API's exception rendering in `bootstrap/app.php`, with the `domain.rejected`, `authz.denied` and `auth.throttled` log events; the `api` limiter and daily token pruning; the README API Reference (Authentication, Endpoints, Codes and Labels, Status Codes, Errors and the Curl Walkthrough); and 77 catalogue tests, in 30 files under `tests/Feature/Api` and T-167's README check, with the API helpers in `tests/Pest.php` and two folders of support classes. Afterwards, a documentation pass brought the planning documents in line with the build.
- **Changed after review:** 15 findings, all confirmed and fixed. Among them: a huge page number overflowed the offset and returned page 1's requests (it is now read as the highest page a list can address, past the end); `take_over_from: true` was read as user 1 (`numeric` now comes before `integer`, so it is refused with 422); a plain `OPTIONS` got Laravel's empty HTML 200 (now the JSON 405, through `RejectApiOptions`); two gaps in T-051; the clocks in the rejection tests' snapshot checks; and the README's description of the token format. The leniency that reads an empty JSON array, `[]`, as `{}` was kept and documented, because Laravel's test client sends `[]` on every call without data ([Conventions](plans-and-milestones/04-api-design.md#conventions)).
- **Decided by Sam:** nothing new in M3. Sam writes T-001 to T-003 by hand. M3 is `c0ff23b`, merged into `build/v1` as `b3b8b36`.
- **Verified by:** `composer ci` green on `build/v1` after the merge (703 tests and 13,257 assertions, Larastan level 8 with 0 errors); three mutation spot checks, each caught by the suite; the Curl Walkthrough, run over real HTTP; both CI checks, `quality` and `tests (8.3)`, passed on GitHub at `b3b8b36` (a manual run). **Sam's line-by-line review of `app/Http/Controllers/Api/V1/TokenController.php` is pending.**

### 2026-12-07 | M5 Security Headers, Meta Endpoint, OpenAPI and CI Jobs

- **Tool:** Claude Code in VS Code, Claude Opus 5.5, in a multi-agent workflow in its own git worktree: three builders working in parallel (the security headers and CORS check, the meta endpoint and OpenAPI file, and the CI jobs); three review lenses, each with an adversarial verifier; one fix round; and an exit-criteria checker.
- **Asked:** build two M5 tasks, `SecurityHeaders` and the CORS check, and post-Must queue items 1, 3 and 4: the `tests` legs on PHP 8.4 and 8.5 with `readme-smoke`, `GET /api/v1/meta` and `docs/api/openapi.yaml`.
- **Produced:** `SecurityHeaders`, registered straight after `AssignCorrelationId`, with the page and JSON policies, the page-only headers, HSTS in production over HTTPS only, `Cache-Control: no-store, private` on authenticated responses and `X-Powered-By` removed; T-179 (`SecurityHeadersTest`) and T-121 (`CorsTest`, with a positive control); `MetaController` and `MetaResource`, with T-079 (`MetaTest`), the route in T-073's list and the row in the README endpoint table; `docs/api/openapi.yaml`, OpenAPI 3.1 written by hand, with the README pointer and the Postman line; and the `tests (8.4)` and `tests (8.5)` legs, which run the suite in random order, and the `readme-smoke` job. Afterwards, a documentation pass brought the planning documents in line with the build.
- **Changed after review:** 5 findings, of which 3 were confirmed and fixed. Among them: a `headers_sent()` guard around `header_remove()`, so an oversized body keeps its 413 even after PHP has printed a startup warning, instead of turning into a logged `server_error`; and a note in the OpenAPI file that a CORS preflight gets an empty 204 with no `Access-Control-Allow-Origin`, outside the JSON-only contract.
- **Decided by Sam:** Sam asked for as many parallel agents as useful, so these queue items ran beside the Must work, ahead of the M4 and M5 Must exits. The work is `5281ea3`, merged into `build/v1` as `c1cd6ec`.
- **Verified by:** `composer ci` green on `build/v1` after the merge (725 tests and 13,480 assertions, Larastan level 8 with 0 errors); the Redocly lint clean of errors (its one warning, `no-server-example.com`, is expected, because the only server is localhost); no CSP violation on 26 page loads in Chrome; and all five GitHub jobs green on `c1cd6ec` (`quality`, `tests (8.3)`, `tests (8.4)`, `tests (8.5)` and `readme-smoke`, run 47876596057, a manual run). **Making `tests (8.4)`, `tests (8.5)` and `readme-smoke` required checks is a repository setting, pending with Sam.**

### 2026-12-07 | M4 Screens: Skeleton

- **Tool:** Claude Code, Claude Opus 5.5: one build agent in its own git worktree, the first step of the M4 screens workflow, on top of the M4 foundation.
- **Asked:** build the web side every M4 screen shares, while M3 was still being built in parallel: the web routes, thin controllers, the web Form Requests, the route binding and the success and information messages, so three screen builders could then work side by side.
- **Produced:** the web routes in `routes/web.php`; `Web\ServiceRequestController`, `Web\AssigneeController` and `Web\TransitionController` (with `Gate::authorize('transition')` on the confirm step, so it refuses the same callers as the post), `Auth\KeepAliveController` and the trait `Web\Concerns\ResolvesSignedInUser`; the web Form Requests in `App\Http\Requests\Web`, with 04's rules and messages and `getRedirectUrl()` routing by `form_id`, kept apart from M3's so the two branches would not collide; `App\Support\AvailableActions`, `App\Queries\ListHistoryEntries` and `App\Http\Responses\DomainRejectionRedirect`; the `{serviceRequest}` binding and the layouts' view composers; the success messages in `lang/en/transitions.php`, keyed by role, then action key, because Close Request and Confirm Resolution share the action key `close`; the flash key `information` app-wide; and T-183's keep-alive half. Comment-only section markers in `components.css` and the lang files let the three screen builders merge cleanly.
- **Decided by Sam:** nothing new.
- **Verified by:** every controller path exercised over HTTP through throwaway Pest smoke tests, removed from the repository afterwards. No browser check at this step.

### 2026-12-07 | M4 Screens: Lists and New Request (S2, S3, S5)

- **Tool:** Claude Code, Claude Opus 5.5: one of three screen builders working in parallel on the skeleton.
- **Asked:** build My Requests, the Request Queue with its filters and pagination, and New Request, with their tests.
- **Produced:** the S2, S3 and S5 views; `<x-request-table>` and `<x-queue-filters>`; the lists' copy in `lang/en/requests.php` and their CSS; the singular summary line ("Showing 1 to 1 of 1 request", DP-11); the page-past-the-end state ("No Requests on This Page", with a link to the last page that keeps the filters); Apply Filters as a secondary button and Clear Filters as a link; the GET filter form without a CSRF token, which would only leak into the URL; the tests T-136 to T-140, T-142, T-143 and T-151 for those screens; and the `Tests\Support\RequestLists` helper. Behaviour with no catalogue row of its own was tested under the nearest IDs (the page past the end under T-137 and T-143, Assigned To under T-143).
- **Decided by Sam:** nothing new. The new copy (the singular summary line and the page-past-the-end state) is recorded in S2 and S5 for Sam's review.
- **Verified by:** the suite (green but for T-198, which flagged a comment in another builder's block and was fixed before the merge), and the screens in headless Chrome at 1280px, 640px and 320px, with Playwright's forced-colours emulation. Not checked: VoiceOver with Safari, Safari's radio rendering, real browser zoom and real forced colours.

### 2026-12-07 | M4 Screens: Detail Pages and Confirm Steps (S4, S6, S7)

- **Tool:** Claude Code, Claude Opus 5.5: one of three screen builders working in parallel on the skeleton.
- **Asked:** build both detail pages with their actions, Latest Note and History, and the confirm steps, with their tests.
- **Produced:** the S4, S6 and S7 views and `<x-request-actions>`, whose buttons come from `AvailableActions` and never name a state pair; one form per requester change (`form_id` the action key, note field `:action-note`) and the agent's one shared form; generic fallback copy in `lang/en/transitions.php` for any lifecycle key without its own (now in the S4, S6 and S7 copy tables); the error summary's note link sent to `#request-status` whenever the note's form is not on the page; the detail copy moved into `lang/en/history.php` and `lang/en/requests.php`; the tests T-141, T-144 to T-150, T-155 to T-159, T-182, T-199 and T-151 for S4, S6 and S7; and the `Tests\Support\DetailPage` helper.
- **Decided by Sam:** nothing new. One question was raised: on a Closed request an agent reads "No further changes can be made." twice (DP-09).
- **Verified by:** `composer ci` (405 tests at that point); axe-core, the Nu HTML Checker, keyboard Tab order and focus rings, 320px reflow and forced-colours emulation, in headless Chrome. Not checked: VoiceOver with Safari, Safari's radio and textarea rendering, real Windows High Contrast and reduced motion.

### 2026-12-07 | M4 Screens: Shell (S1, S8, S9)

- **Tool:** Claude Code, Claude Opus 5.5: one of three screen builders working in parallel on the skeleton.
- **Asked:** move Sign In onto the shared layout and components, and finish the shell every page shares: the messages, the error pages and the session time-out warning.
- **Produced:** Sign In on `layouts/minimal` with `<x-messages>` (DP-10 stays open for Sam); the `demo-accounts` component; the shell copy moved out of the views into `lang/en/app.php`, and the Sign In and Demo Accounts copy into the `sign_in` and `demo_accounts` groups of `lang/en/auth.php`; `App\Http\Responses\ServerErrorPage`, so a browser gets the generic 500 page whatever `APP_DEBUG` says; `focus-on-load.js`, loaded on every page, because Chrome sometimes left focus on `<body>` after a redirect; T-181; and new T-151, T-152 and T-157 cases (the Sign In shell, the environment banner, the 500 page with `APP_DEBUG` on, and error pages on real routes keeping the signed-in header).
- **Decided by Sam:** nothing new. Raised for Sam: an unknown URL showed the signed-out header to a signed-in user (settled in the integration with a web fallback route).
- **Verified by:** the suite and the existing tests, which prove the moved copy renders the same; Chrome passes on each screen. Not checked: VoiceOver with Safari and a WebKit run (the cached Playwright WebKit build would not open a page); forced colours got only a glance in Chrome's emulation.

### 2026-12-07 | M4 Screens: Guided Tour and Web Twins

- **Tool:** Claude Code, Claude Opus 5.5: one agent, once the three screen builders had merged.
- **Asked:** write the web twins of the brief tests and the README Guided Tour, and walk the tour by keyboard.
- **Produced:** T-004 to T-006 in `tests/Feature/Brief/BriefMinimumTest.php`, below the place kept for Sam's hand-written T-001 to T-003, carrying `brief` and their feature groups, not `f9`; each adds a positive control, and T-006 checks that Robin's 404 page for Riley's request is the same as for a missing id, apart from its Reference line. The README Guided Tour, with F10's step text, the exact messages each step shows, and step 7's three curl commands copied from M3's Curl Walkthrough.
- **Decided by Sam:** nothing new. F10's opening line was kept word for word, Docker parenthetical included, although the Docker path has not shipped.
- **Verified by:** the whole tour walked by keyboard only in Chrome through Playwright (type-ahead set the two selects, and page navigation stood in for typing into the address bar), with no screen defect found on its path; step 7 run against the API on a scratch copy of `build/v1`, after replaying steps 1 to 6 through the API. The README says every browser step works with the keyboard alone as a fact the walk confirmed, not as something Sam did.

### 2026-12-07 | M4 Screens: Integration

- **Tool:** Claude Code, Claude Opus 5.5: one integrator agent on the merged screens.
- **Asked:** bring the screens together, run the accessibility and HTML checks on every screen, and fix what they found.
- **Produced:** a web catch-all route (`fallback`, `Web\FallbackController`, outside `/api`), so an unknown URL shows the S8 404 page with the signed-in header and the router's 405 answers stay; `fallback` in T-173's list of routes that work signed out; error pages marking no nav item; "Back to Request Queue" rebuilt from the filters the list applied, in the filter form's order; the Demo Accounts password kept on one line (`white-space: nowrap`); and feature groups brought into line with the feature specs' Tests tables.
- **Decided by Sam:** nothing new.
- **Verified by:** axe-core with 0 violations on 132 page states (every screen at 1280px and 320px, as a guest and as each role), the Nu HTML Checker, and keyboard-only runs of the Guided Tour; 428 tests green on `build/m4`. Not possible: a WebKit run (the cached Playwright WebKit build fails on its first page).

### 2026-12-07 | M4 Screens: Review Round

- **Tool:** Claude Code, Claude Opus 5.5: four review lenses (wireframe fidelity, accessibility, security, and tests), each with an adversarial verifier, then one fix round.
- **Asked:** review the integrated M4 screens before the merge.
- **Changed after review:** 11 findings were confirmed, one of them major, and every one was dealt with. Fixed in the code: `.button-group` is now a row that wraps at every width, and a new `.button-group--stack-narrow` stacks only the groups the wireframes stack below 40rem; the scroll margin for error-summary links grows below 40rem, capped by the viewport height; a new `table-scroll.js` keeps a focused Title link clear of the sticky Number column; the Assign to Me form now posts `form_id` `assign-to-me` (DP-08). Strengthened tests: T-183 now loads the real signed-in screens for both roles (the major finding), T-151's `PageShell` checks the header for the expected viewer and the CSRF field on every form (one on each POST form, none on GET or dialog forms), T-149 tells the snapshot `actor_role` from the actor's current role, and T-141 and T-138 assert the 403 message exactly; every T-151 test now carries `f1` and `f3`. One finding needed only a documentation change: the rule "every form carries `@csrf`" now reads "every POST form". One half-finding was raised as a question for Sam rather than changed: comment lines that name requirement IDs beyond their catalogue row, as several M1 and foundation tests also do.
- **Decided by Sam:** nothing yet; the comment-line question is with Sam. Settled since: on 2026-12-08 Sam chose to widen the catalogue rows to the IDs the comment lines carry.
- **Verified by:** the layout fixes in Chrome and Firefox at 360px and 1280px (the scroll margin also at 640 by 400 and 320 by 568, keyboard only); mutation spot checks on a scratch copy, each now caught by a named test (among them a time-out warning shown to agents only, a missing viewer on the detail page, a missing `<x-csrf />` and the History role read from the actor); and 428 tests green on `build/m4` after the fixes.

### 2026-12-07 | M4 Screens: Merge into `build/v1`

- **Tool:** Claude Code, Claude Opus 5.5, coordinating the workflow, with a documentation pass afterwards.
- **Asked:** merge M4 into `build/v1`, which already held M3, and bring the planning documents in line with M4 as built.
- **Process:** five files changed on both branches. The merge kept one `{serviceRequest}` binding (M3's, in `AppServiceProvider`) for the web and the API, with M4's view composers beside it; M3's `ServiceRequestFilters` and `ListServiceRequests`, with `isFiltered()` and `query()` added for the web, whose controller passes only `state`, `assigned` and `page` (requesters only `page`), so the web page size stays 15; one `domain.rejected` log line for the web and the API, written by the logging callback, with M4's web renderers registered before the API envelope and both asking `ApiErrorResponse::wanted()`; and both sets of Form Requests, the web ones in `App\Http\Requests\Web`, which share 04's messages (the two small rule differences are recorded in 04 for Sam).
- **Produced:** M4 as `6772121`, merged into `build/v1` as `9b39270`; then updates to the planning documents, feature specs and wireframes recording the build, and this log's M4 entries.
- **Decided by Sam:** nothing new; the merge choices above were the coordinating agent's, recorded here for Sam's review. Open for Sam: DP-09, DP-10, folding the two sets of Form Requests, and the comment-line question. Settled since: DP-10 and the Form Requests on 2026-12-07, and DP-09 and the comment lines on 2026-12-08.
- **Verified by:** `composer ci` green on `build/v1` after the merge (892 tests and 16,654 assertions, Larastan level 8 with 0 errors, no `composer audit` advisories); the README Curl Walkthrough run end to end on fresh seeds; all five GitHub jobs green on `9b39270` (`quality`, `tests (8.3)`, `tests (8.4)`, `tests (8.5)` and `readme-smoke`, run 47893646145, a manual run); and, for the documentation pass, the link and anchor checker over `docs/` and T-165 to T-167. **Still to do by hand:** VoiceOver with Safari, a WebKit run, real 200% and 400% browser zoom, real forced colours and reduced motion.

### 2026-12-07 | One Source for the Form Request Rules and the Available Actions

- **Tool:** Claude Code, Claude Opus 5.5.
- **Asked:** Sam answered two of the open questions: bring the web Form Request rules into line with the API's, with one source and unified logic; and keep Sign In on `layouts/minimal` (DP-10).
- **Process:** the three shared Form Requests in `App\Http\Requests` (no longer `final`) stay the one source of the rules, messages, `authorize()` and line-break handling; the three classes in `App\Http\Requests\Web` now extend them and keep only where a rejected form goes back to (`$redirectRoute`, or `getRedirectUrl()` by `form_id`), so the web gains `bail` on the text fields and `numeric` on `take_over_from`. `ServiceRequestResource` now takes its `actions` member from `App\Support\AvailableActions` instead of repeating the assignment rules, so one class answers what a viewer may do for the web and the API.
- **Produced:** the refactor of the six Form Requests, `ServiceRequestResource` and `AvailableActions`; DP-10 recorded as settled; the Form Request wording updated in 01, 02, 04, 07, the plans README, F02, F04, F07, S1 and S3.
- **Decided by Sam:** the web rules follow the API's from one source, with unified logic; Sign In stays on `layouts/minimal`.
- **Verified by:** `composer ci` green (892 tests); a throwaway check, not committed, that each web class's rules equal its parent's by value and its messages exactly, that a note sent as an array now gets only "Note must be text." on the web, and that a JSON `true` for `take_over_from` is refused; the link and anchor checker over `docs/`; T-165 to T-167.

### 2026-12-07 | M6 Probes Run Early, and the PHP 8.3 Write-Lock Fix

- **Tool:** Claude Code, Claude Opus 5.5, with a sub-agent for the probe harness.
- **Asked:** Sam asked for sub-agents to speed the work up; the coordinating agent had one script the 19 probes of 07's Probe List as a repeatable harness, run against `build/v1` at `b5d4dbc` while M5 was being built. Sam then chose to fix the defect it found on PHP 8.3, rather than require PHP 8.4 or only document it.
- **Process:** 18 of 19 probes passed. Probe 17 failed on wording, not code: SR-0019 and SR-0020 are seeded relative to now, so two seeding runs differ in those times, and a production `db:seed` writes nothing rather than refusing (only `--class=DemoSeeder` refuses). The harness also found that with several PHP workers on PHP 8.3, a lost race could return a 500 instead of a 409: Laravel applies `transaction_mode` IMMEDIATE only on PHP 8.4 or later, and a deferred transaction that has already read cannot wait for the write lock in WAL mode. Scratch tests showed the refused upgrade failing in 0 ms whatever `busy_timeout` said, and that a transaction whose first statement is a write that changes nothing takes the lock at once, makes a second writer wait, and lets it read the first writer's change and lose its compare-and-swap cleanly.
- **Produced:** `App\Database\SQLiteConnection`, registered in `AppServiceProvider::register()`, which on PHP 8.3, for a database file with `transaction_mode` IMMEDIATE, starts each transaction with that write through PDO directly (no query events, never logged), and rolls PDO back if the lock is not taken, so Laravel and PDO agree; a T-033 test with two connections to one database file; the comment in `config/database.php`; and corrections in 02, 03, 05, 06, 07 and F08, including probe 17's wording.
- **Decided by Sam:** fix it on PHP 8.3 (2026-12-07).
- **Verified by:** the new T-033 test, which fails when the connection class is switched off (restored byte for byte); an HTTP race of 8 parallel Start Work posts on SR-0019 over 5 rounds with four PHP workers (`--no-reload`, without which `php artisan serve` starts one worker), which gave two 500s and four "database is locked" log lines without the fix, and one 200 and seven 409s in every round, with no lock errors, with it; `composer ci` green (893 tests). The harness itself was lost when a reboot cleared the scratch folder, so M6 rebuilds it.

### 2026-12-07 | M5 First Run, Saved Before a Reboot

- **Tool:** Claude Code, Claude Opus 5.5, in a multi-agent workflow in its own git worktree (`build/m5`).
- **Asked:** build the rest of M5 (trusted hosts and maintenance mode, the README completion, AI Usage and the screenshots) and post-Must queue items 2 (`confirm-dialog.js`) and 5 (the Docker path), as the milestones document describes.
- **Produced:** unreviewed work in progress: `trustHosts()` and maintenance mode in `bootstrap/app.php`, a first `Dockerfile`, `compose.yaml`, `docker/entrypoint.sh` and `.dockerignore`, a `docker-smoke` job, a first `confirm-dialog.js` with a dialog component, the 413 and 503 cases for T-114 and T-152, and README sections. Before a reboot, the work was committed as it stood on `build/m5` as `2c85fab` ("WIP snapshot of M5 before a reboot (unreviewed, mid-build)"); `build/v1`, with the M4 documentation pass and the one-source rules, was then merged into `build/m5` (`449dd4e`).
- **Decided by Sam:** nothing new.
- **Verified by:** nothing at this point: the snapshot was unreviewed by design, and the third run reviewed everything it kept.

### 2026-12-07 | M5 Second Run, Lost to a Reboot

- **Tool:** Claude Code, Claude Opus 5.5, in a multi-agent workflow on `build/m5`.
- **Asked:** the same M5 work, from the snapshot.
- **Process:** a reboot wiped the run's uncommitted work in the worktree. Its builders' reports survived in the workflow journal and seeded the third run.
- **Changed after the wipe:** the coordinating agent added a checkpoint loop to the workflow, so that a later reboot would not cost a run its work again.
- **Produced:** nothing that reached the repository.
- **Decided by Sam:** nothing new.

### 2026-12-08 | M5 Hardening, Confirm Dialogs, Docker Path and README

- **Tool:** Claude Code, Claude Opus 5.5, in a multi-agent workflow on `build/m5`, seeded by the snapshot and the second run's reports: four builders working in parallel (platform guards, confirm dialogs, the Docker path, and the README); an integrator; five review lenses (among them security, Docker, accessibility and tests), each with an adversarial verifier; one fix round; and an exit-criteria checker.
- **Asked:** finish M5 and post-Must queue items 2 and 5, keeping to Sam's one-source rule.
- **Produced:**
  1. Platform: `trustHosts()` (outside `local` and `testing` only `APP_URL`'s host and its subdomains are answered; any other host gets 400) and maintenance mode with `/up` exempt, the health path written once in `bootstrap/app.php`; T-114's 413, 503 and "any other 4xx" cases, T-152's maintenance and 413 pages, and T-178's trusted-host tests in `tests/Feature/Platform/TrustedHostsTest.php`, with `Tests\Support\RequestGuards` (maintenance mode held in memory, so other test processes never see it).
  2. Confirm dialogs: `App\Support\ConfirmStep` as the one source of a confirm step's copy, form, fields, ids and routes; the one S7 view, `service-requests/confirm`, in place of two; the `confirm-trigger` and `confirm-dialog` components; `confirm-dialog.js` rebuilt from the snapshot (about 90 lines); T-155 extended with the dialog, tampered-field, `form_id`-routing and fallback-copy cases; `DetailPage::dialog()`.
  3. Docker path: the `Dockerfile` (base images pinned by digest, `php.ini-production`, uid 10001, the code read-only), `compose.yaml`, `docker/entrypoint.sh` (the key generated on the first start and never printed; migrate and seed on every start) and the `docker-smoke` job; `.dockerignore` carrying every `.gitignore` pattern, checked by T-177 through `Tests\Support\DockerIgnore`; the Docker entry in Dependabot; and the coverage minimum moved into one place, `composer.json`'s `test:coverage` script, which CI now runs.
  4. README: every remaining section completed, AI Usage written from this log (claiming nothing it does not record yet), and three screenshots taken on fresh demo data.
  5. Integration: `Tests\Support\RepositoryFiles` now reads every `.gitignore` as git does (through `Tests\Support\IgnorePatterns`) instead of hand-kept skip lists; T-178 covers all three SD-27 guards (trusted hosts, destructive commands, immutable dates); `Tests\TestCase::setUp()` clears Symfony's trusted hosts; `ConfirmStep::takeOverFor()` decides whether a Take Over step exists; the image declares `DATA_DIR` once.
- **Changed after review:** 14 findings, 4 confirmed. Three fixes: the TLS-off guard now also scans the `Dockerfile` and `compose.yaml` (which answered two findings); `docker-smoke` reads `expose_php` and `zend.exception_ignore_args` in the running container, because its Sign In check passes whatever the image sets; and the dialogs' scroll padding keeps a focused control's ring in view on short screens. One part was skipped with its reason: at 400% zoom Chrome centres the note's caret, so the note's ring ends 11px below the dialog's edge whatever the scroll margin says, and 400% lies beyond the 320 CSS px and 200% bar; S7 records it as a known limit. Four more TLS-off patterns were proposed to Sam in 06 rather than added, because 06 quotes the pattern file word for word.
- **Decided by Sam:** nothing new during the run; Sam's decisions of 2026-12-08 followed it.
- **Verified by:** `composer ci` green on `build/m5` (925 tests); coverage at 96.1% against the 85% gate; a test that the script's `--coverage` and `--min` still apply when CI appends `--ci`; the `.dockerignore` matcher compared with Docker's own Go matcher; a second seed leaving the database dump byte-identical; `docker-smoke`'s README reader, sign-in and Sign In steps run against a local server; 29 keyboard and axe checks of the three dialogs in Chrome through Playwright (both roles; 1280px, 320px and forced colours; JavaScript off), with no violation once each dialog had finished fading in, and the Nu HTML Checker; maintenance mode and the 413 checked with curl under `php artisan serve` (the maintenance flag kept in a scratch database, so no other builder's tests saw it); the Curl Walkthrough over real HTTP; and the exit check, all passed. The work is `400372a`. Not run: actionlint, shellcheck and hadolint (downloaded copies, not run in the session), and a local Docker build (no daemon), so `docker-smoke` on GitHub was the image's first real build. **Still to do by hand:** VoiceOver with Safari, a WebKit run, real 200% and 400% zoom, real forced colours and reduced motion for the dialogs.

### 2026-12-08 | M5 Merge into `build/v1`, Screenshots and CI

- **Tool:** Claude Code, Claude Opus 5.5, coordinating the workflow.
- **Asked:** merge M5 into `build/v1`, which by then held the PHP 8.3 write-lock fix, and add the screenshots the README links to.
- **Produced:** the merge, `b13de79`, with `docs/screenshots/` (My Requests, the Request Queue and a request's detail page, at 1280px on fresh demo data).
- **Decided by Sam:** nothing new.
- **Verified by:** 926 tests green on the merge (M5's 925 and `build/v1`'s write-lock test); all six GitHub jobs green at `b13de79` (`quality`, `tests (8.3)`, `tests (8.4)`, `tests (8.5)`, `readme-smoke` and `docker-smoke`, run 48036380290), `docker-smoke` passing on the image's first real build. **Making `tests (8.4)`, `tests (8.5)`, `readme-smoke` and `docker-smoke` required checks is a repository setting, pending with Sam.**

### 2026-12-08 | Sam's Decisions and the M5 Documentation Pass

- **Tool:** Claude Code, Claude Opus 5.5: one documentation agent in its own git worktree on `build/v1`.
- **Asked:** bring the planning documents in line with M5 as built and with Sam's decisions of the same day, and record the M5 work in this log.
- **Decided by Sam** (the code for 1 to 5 is built separately and follows the documents):
  1. DP-09: on a final (Closed) request neither role gets an Actions section; the status line alone carries "No further changes can be made."
  2. The page Content Security Policy drops `data:` from `img-src`, which reads `img-src 'self'`.
  3. Pagination links, web and API, are built from the applied filters, the same source as the web's back link, so a value the list ignored never reaches Next or Previous; the API's links keep every applied filter and `per_page`.
  4. Every web 5xx other than 500 and 503 gets a generic page: `errors/5xx` reuses the 500 view, with the Reference.
  5. T-151 also carries the `f10` group.
  6. Confirmed with no change: no second skip link on the Request Queue; Go Back after a failed keep-alive, as built; and DP-19, as built.
  7. The catalogue rows are widened to the extra requirement IDs on test comment lines, in one later pass.
- **Produced:** updates to 01 to 07, the planning README, the wireframes README, S2 and S4 to S9, F01, F03, F04 and F07 to F10, and these M5 entries.
- **Process:** each builder's documentation note was checked against the M5 diff before it went in; where a note and the code differed, the documents follow the code (for example, the trusted hosts are cleared in `Tests\TestCase::setUp()`, not in the test file, and T-105's row already named `POST` on the history URL).
- **Verified by:** the link and anchor checker over `docs/`, and T-165 to T-167.

### 2026-12-08 | `docker-smoke` Removed from CI

- **Tool:** Claude Code, Claude Opus 5.5: the coordinating agent for the workflow change, and one documentation agent for the documents.
- **Asked:** Sam decided there was "no need to build Docker image" in CI, so the `docker-smoke` job goes, and the Docker path itself (`Dockerfile`, `.dockerignore`, `docker/entrypoint.sh`, `compose.yaml` and the README's Quick Start (Docker)) stays. Sam also settled that the page for any other 5xx shows its real status code in the eyebrow ("Error 502"), with the rest of the 500 page's copy.
- **Produced:** `1baf2a5`, which removes the job from `.github/workflows/ci.yml` and turns the steps `readme-smoke` shared with it through YAML anchors back into plain steps; then updates to 01, 02, 05, 06, 07, the planning README, the wireframes README, S8, F08, F09 and F10, which now say that `docker-smoke` ran once, on 2026-12-08 at `b13de79` (run 48036380290), and passed, and that the Docker files are checked only statically (T-177 and the TLS-off guard), with `docker compose up --build` by hand after any change to them. The entries above keep the job as it was when they were written.
- **Decided by Sam:** both choices above (2026-12-08).
- **Verified by:** the link and anchor checker over `docs/`, and T-165 to T-167.
