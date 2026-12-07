# AI Usage Log

**Status:** Living Record | **Started:** 2026-12-06 | **Last Updated:** 2026-12-07 | **Related:** [Planning Documents](plans-and-milestones/README.md)

## In Short

- The log records where AI tools were used on the Campus IT Service Request Tracker, what they produced, and how the output was checked.
- It is a living record: Sam adds one entry per working session or significant task (see How to Add an Entry).
- The first entry covers the planning pass, the second the U of T design tokens and brand skill (Q-12), the third the walkthrough in which Sam settled the open decisions and brief questions, the fourth the update of the planning documents to the brief's official lifecycle table, the fifth M0 (the Laravel skeleton), the sixth the lifecycle test fixture, the seventh M1 (the domain core), the eighth M2 (sign-in, roles and demo data), the ninth the M4 UI foundation and the tenth M3 (the REST API).
- The README's AI Usage section will be written from this log. Section 5 of the brief cannot be obtained (Q-02), so the section follows the plan's default structure.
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
- **Verified by:** the Nu HTML Checker and axe-core, clean on 13 rendered pages at 1280px and 320px; `php .claude/skills/uoft-brand/scripts/contrast.php` (exit 0); mutation spot checks during the build; after the merges, `composer ci` green on `build/v1` (261 tests and 3,377 assertions), and both CI checks passed on GitHub at `9654ac2` (a manual run). **Sam's confirmation of Go Back after a failed keep-alive ([S9](wireframes/S9-messages-and-session-warning.md)) and decisions on DP-10 (which layout Sign In uses) and on the page for 5xx codes other than 500 and 503 are pending.**

### 2026-12-07 | M3 REST API

- **Tool:** Claude Code in VS Code, Claude Opus 5.5, in a multi-agent workflow in its own git worktree: a core builder; four test writers working in parallel on separate test folders; an integrator; four review lenses, each with an adversarial verifier; two fix rounds; and an exit-criteria checker.
- **Asked:** build M3 as the milestones document describes, leaving the three brief tests, T-001 to T-003, for Sam to write by hand.
- **Produced:** the `/api/v1` routes (`api.v1.*`), every request route bound through `visibleTo` and the GET request routes guarded by `can:` middleware; `TokenController`, `MeController`, `ServiceRequestController`, `HistoryController`, `AssigneeController` and `TransitionController`, all calling the M1 actions; the shared Form Requests (`StoreServiceRequestRequest`, `StoreTransitionRequest` and `UpdateAssigneeRequest`, with `bail` on the text fields and CRLF normalization through `NormalizesLineBreaks`) and `IssueTokenRequest`; `ServiceRequestResource` with `ServiceRequestCollection`, `HistoryEntryResource`, `UserSummaryResource`, `CurrentUserResource` and `TokenResource`; `ApiErrorResponse`, with the one-line D-15 switch, and the envelope's copy under `errors.api`; `AssignCorrelationId` (with `CorrelationId`), `ForceJsonResponse`, `RejectMalformedJson` and `RejectApiOptions`; `ServiceRequestFilters` with `AssignedFilter` and `EnumCodes`, and `ListServiceRequests`; `MalformedJsonException`, `InvalidQueryParameterException` and `InvalidCredentialsException`; the API's exception rendering in `bootstrap/app.php`, with the `domain.rejected`, `authz.denied` and `auth.throttled` log events; the `api` limiter and daily token pruning; the README API Reference (Authentication, Endpoints, Codes and Labels, Status Codes, Errors and the Curl Walkthrough); and 77 catalogue tests, in 30 files under `tests/Feature/Api` and T-167's README check, with the API helpers in `tests/Pest.php` and two folders of support classes. Afterwards, a documentation pass brought the planning documents in line with the build.
- **Changed after review:** 15 findings, all confirmed and fixed. Among them: a huge page number overflowed the offset and returned page 1's requests (it is now read as the highest page a list can address, past the end); `take_over_from: true` was read as user 1 (`numeric` now comes before `integer`, so it is refused with 422); a plain `OPTIONS` got Laravel's empty HTML 200 (now the JSON 405, through `RejectApiOptions`); two gaps in T-051; the clocks in the rejection tests' snapshot checks; and the README's description of the token format. The leniency that reads an empty JSON array, `[]`, as `{}` was kept and documented, because Laravel's test client sends `[]` on every call without data ([Conventions](plans-and-milestones/04-api-design.md#conventions)).
- **Decided by Sam:** nothing new in M3. Sam writes T-001 to T-003 by hand. M3 is `c0ff23b`, merged into `build/v1` as `b3b8b36`.
- **Verified by:** `composer ci` green on `build/v1` after the merge (703 tests and 13,257 assertions, Larastan level 8 with 0 errors); three mutation spot checks, each caught by the suite; the Curl Walkthrough, run over real HTTP; both CI checks, `quality` and `tests (8.3)`, passed on GitHub at `b3b8b36` (a manual run). **Sam's line-by-line review of `app/Http/Controllers/Api/V1/TokenController.php` is pending.**
