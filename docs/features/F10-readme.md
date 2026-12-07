# F10 | README

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Milestones:** M0 to M6 | **Requirements:** R10.1 to R10.11, RG.1, RG.10, RG.11, RC.12

> **Settled 2026-12-06:** D-01 (stack) | D-02 (no Node build) | D-05 (provisional lifecycle) | D-07 (assigned agent only) | D-15 and D-16 (status codes) | Q-01 (official lifecycle table) | Q-02 (section 5, AI Usage) | Q-03 (time box)

## In Short

- The root `README.md` is the reviewers' front door: 17 headings in a fixed order, in Sam's first person.
- Six sections are required (Quick Start, Demo Accounts, Architecture Overview, Assumptions, AI Usage, What I Would Improve with More Time); the rest make each feature quick to verify.
- Three tables sit between HTML comment markers and are tested: Demo Accounts (T-165), Lifecycle (T-166), API endpoints (T-167).
- The README grows with the code: a skeleton at M0, a section per milestone, complete at M5, a final read at M6.
- AI Usage depends on the brief's unpasted section 5 (Q-02); no placeholder for it ever ships.

## The Brief Says

> | # | Feature | Expectations |
> |---|---|---|
> | 10 | README | How to install and run it, demo accounts, a short architecture overview, assumptions you made, an AI Usage section (see section 5), and what you would improve with more time. |

Features 1 and 7 add README content: "Document the credentials in your README (demo accounts only)." and "Document the endpoints in your README (or include an OpenAPI file or Postman collection)."

## What It Means

- **Required:** R10.1 to R10.6, one section each; features 5, 7 and 9 add the lifecycle and status-code tables, API documentation and test commands (R10.7 to R10.9).
- **Reviewer Aids** (S): Brief Coverage (R10.10), Guided Tour (R10.11), Security Notes and Accessibility.
- **Product Checks:** the quick start serves Sign In (RG.1); the title is the exact product name (RG.10); extras and omissions are listed (RG.11); Canadian English throughout (RC.12).
- **Not Included:** a Postman collection (D-27), a hosted demo (A-18), a licence file (Q-09 default), French (A-17).
- **Assumptions:** A-01, A-17 and A-22 affect Feature 10; the README lists A-01 to A-23 from [Requirements Review](../plans-and-milestones/01-requirements-review.md).

## User Stories

- As a **reviewer**, I want a three-command quick start, a Brief Coverage table and a Guided Tour, so that I can verify each feature in minutes.
- As a **requester** or **agent** trying the demo, I want the accounts listed with roles, so that I can sign in as either role.
- As an **API client**, I want endpoints, status codes and a curl walkthrough, so that I can call the API without reading code.
- As **Sam**, I want the README's tables tested, so that they never drift from the seeder, the lifecycle or the routes.

## Requirements and Acceptance Criteria

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Types: E explicit | I implicit | S suggested | Constraint (binding, but Not Required by the Brief).

| ID | Source (Verbatim) | Type | Acceptance Criterion | Verified By |
|---|---|---|---|---|
| R10.1 | "How to install and run it" | E | Prerequisites with versions; a quick start of at most three commands; the URL; the reset command. (Docker alternative: S, in the post-Must queue.) | `readme-smoke`; fresh-clone quick start by hand (M5) |
| R10.2 | "demo accounts" | E | The Demo Accounts table matches the seeder exactly. | T-165 (M2) |
| R10.3 | "a short architecture overview" | E | One screen: stack, layer diagram, where the rules live, data model pointer, key decisions (draft below). | README review (M5) |
| R10.4 | "assumptions you made" | E | A numbered list (A-01 to A-23; A-01 ships, because the official table cannot be obtained) with a one-line reason each; provisional items flagged. | README review (M5) |
| R10.5 | "an AI Usage section (see section 5)" | E | A section titled exactly "AI Usage" covering tools, uses, verification, hand-written parts and data shared. Section 5 of the brief cannot be obtained (Q-02, answered 2026-12-06), so the section says it was not in the copy received; the shipped README never contains a section 5 placeholder. | Log reconciliation (M6) |
| R10.6 | "what you would improve with more time" | E | A prioritized list with one line of reasoning each (seed list in the [Project Plan](../plans-and-milestones/02-project-plan.md)). | README review (M5) |
| R10.7 | from feature 7 | I | API documentation in the README, pointing to `docs/api/openapi.yaml`. | T-167 (M3) |
| R10.8 | from feature 9 | I | How to run the tests. | README review (M5) |
| R10.9 | from features 5 and 7 | I | The lifecycle table and the status-code table. | T-166 (M1, M3) |
| R10.10 | (reviewer aid) | S | A Brief Coverage table: feature, where to see it, test names. | README review (M5) |
| R10.11 | (reviewer aid) | S | A Guided Tour built on fixed seeded numbers (SR-0013, SR-0020, SR-0015, SR-0001, SR-0017). | Guided Tour run (M6) |
| RG.1 | "a small web application" | E | A fresh clone set up per the README serves Sign In at `http://localhost:8000`; after sign-in the role's home page loads. | `readme-smoke`; fresh-clone quick start by hand (M5) |
| RG.10 | "the Campus IT Service Request Tracker" | I | The exact product name appears in every page title, the page header and the README title. | T-151 (M4) |
| RG.11 | "simple" and "small" | I | Features 1 to 10 are complete before any Stretch item; the README lists extras and omissions. | README scope review (M6) |
| RC.12 | "Canadian English" | Constraint | All copy follows the project's writing conventions (Canadian English, Title Case labels, sentence-case messages, " \| " separators). | T-011; copy review (M6) |

**R10.5:** **Given** section 5 has been pasted and the AI usage log kept since M0, **when** Sam writes AI Usage at M5, **then** it covers tools, uses, verification, hand-written parts and data shared, says how each section 5 requirement is met, and holds no placeholder.

## Rules and Behaviour

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

The Lifecycle section (heading 11), the Guided Tour and the heading 1 callout depend on the lifecycle; the other headings do not.

### README Headings (in Order)

1. **Campus IT Service Request Tracker** (H1): one-paragraph summary; CI badge. Because the official table cannot be obtained (the M6 submission gate's genuine-gap case), a callout: "The copy of the brief I received did not include the lifecycle table, and I could not obtain it, so the app uses the provisional lifecycle described under Lifecycle; How to Replace the Lifecycle explains the swap." (Q-08 ruled out asking IITS, so there is no "I asked" line.)
2. **Contents**
3. **Quick Start (Native PHP):** prerequisites: PHP 8.3 or later with Argon2 support (libargon2 or the sodium extension; `php -r "echo defined('PASSWORD_ARGON2ID') ? 'ok' : 'missing';"` prints ok, otherwise use the Docker quick start) and the `pdo_sqlite`, `mbstring`, `openssl`, `dom`, `xml`, `xmlwriter`, `ctype`, `fileinfo` and `tokenizer` extensions (Ubuntu: `sudo apt install php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml unzip`); Composer 2; after cloning, `composer check-platform-reqs --lock` lists anything missing. Then `git clone ...`, `composer setup`, `composer dev`; open `http://localhost:8000`; reset with `composer demo:reset`. Notes: "`composer setup` is a full reset: it rebuilds the database and generates a new key." and "Start the app with `composer dev` (it runs `php artisan serve`). Laravel 13's `php artisan dev` needs Node and is not used here."
4. **Quick Start (Docker)** (if the Docker path ships): `docker compose up --build`, then open `http://localhost:8000` (the log prints 0.0.0.0, which some browsers will not open); "The container is published on 127.0.0.1 only, so other computers on your network cannot reach the demo."; tests with `docker compose run --rm app php artisan test`; reset with `docker compose down -v`, then `docker compose up`.
5. **Demo Accounts:** the table from the seed data in [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md) and its notice.
6. **Brief Coverage:** feature, where to see it, key tests ([skeleton below](#brief-coverage-table-skeleton)).
7. **Guided Tour** ([below](#guided-tour-fixed-seed-numbers)).
8. **Running the Tests:** `composer test` ("Works straight after `composer install`; no `.env` file is needed."); `composer test -- --group=brief` (names the three required tests); `composer test:coverage` ("Needs PCOV or Xdebug; the script sets `XDEBUG_MODE=coverage`."); `composer ci`; "PHP 8.3+ with `pdo_sqlite`. No database server, Node or network access is needed for the test suite."; what is verified beyond behaviour (README tables, Argon2id, AES-256-GCM, no weak crypto, no `eval` or unescaped output).
9. **API Reference:** Authentication | Endpoints (no Tier column; "URLs use the numeric id, not the number: SR-0019 is /api/v1/requests/19.") | Codes and Labels | Status Codes (with "Why 404 and Not 403 for Another Requester's Request?", "Why 409 for a Disallowed Transition?", "Why 422 for Validation, and When Is It 400?" and "Why POST to /transitions and PUT for the Assignee?") | Errors | Curl Walkthrough ([API Design](../plans-and-milestones/04-api-design.md)); pointer to `docs/api/openapi.yaml` if it ships.
10. **Architecture Overview:** the paragraph [below](#architecture-overview-draft), the layer diagram ([Project Plan](../plans-and-milestones/02-project-plan.md)), Where to Look First, Key Decisions.
11. **Lifecycle:** state table, rule table, Mermaid diagram, "How to Replace the Lifecycle" ([Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table)).
12. **Data Model:** the Mermaid ERD ([Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md)).
13. **Security Notes:** Argon2id, AES-256-GCM, CSRF, escaping, CSP, parameterized queries, throttling (rate-limiter keys are HMAC-SHA-256 digests), generic errors with a reference, no committed secrets (gitleaks in CI), demo seeder guard, SHA-256 token digests (A-20), the framework's own SHA-1 use (SD-29), production SSO path ([Security and Privacy Design](../plans-and-milestones/05-security-and-privacy-design.md)).
14. **Accessibility:** WCAG 2.1 AA target (AODA requires 2.0 AA); what was tested (keyboard, VoiceOver, zoom, axe, and the colour pairings in `public/css/tokens.css` with `contrast.php`); the session time-out warning; known gap: "Without JavaScript, the 60-minute session still ends without a warning."
15. **Assumptions:** A-01 to A-23 (A-01 ships: the genuine-gap case applies), numbered, each with its reason.
16. **AI Usage** (exact title; [see below](#ai-usage-and-improvements)).
17. **What I Would Improve with More Time** ([seed list](../plans-and-milestones/02-project-plan.md)).

Machine-checked tables sit between HTML comment markers so the docs tests can parse them: `<!-- demo-accounts:start -->` and `<!-- demo-accounts:end -->` (T-165), `<!-- lifecycle-table:start -->` and `<!-- lifecycle-table:end -->` (T-166), `<!-- api-endpoints:start -->` and `<!-- api-endpoints:end -->` (T-167); `tests/Support/ReadmeTable.php` reads them, normalizing `\r\n` to `\n` first.

### Architecture Overview (Draft)

The draft paragraph is in the [README Plan](../plans-and-milestones/02-project-plan.md#readme-plan).

**Where to Look First:** `app/Lifecycle/Lifecycle.php` | `app/Actions/TransitionServiceRequest.php` | `routes/web.php` and `routes/api.php` | `bootstrap/app.php` | `tests/Feature/Brief/BriefMinimumTest.php` | `tests/Fixtures/lifecycle.php`.

**Key Decisions** (one line each): server-rendered UI that shares the domain with the API (no Node, strict CSP) | lifecycle as typed data with an independent test oracle | compare-and-swap instead of row locks | 404 for requests you cannot see | 409 for state conflicts | Argon2id and AES-256-GCM from the first commit.

Layer diagram and rule locations: [Project Plan](../plans-and-milestones/02-project-plan.md).

### Brief Coverage and Guided Tour

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

#### Brief Coverage Table (Skeleton)

| Brief Feature | Where to See It | Key Tests |
|---|---|---|
| 1 Sign-In and Roles | Sign In page and Demo Accounts; the header ("Riley Requester \| Requester"); Avery opening New Request gets a 403 page with the reason; API tokens | T-130, T-131, T-070, T-073, T-160 |
| 2 Submit a Request | New Request as Riley (submit it empty to see the server's messages); `POST /api/v1/requests` | T-050, T-053, T-056, T-138, T-140 |
| 3 View Requests | My Requests as Riley; Request Queue as Avery with the State filter; SR-0020 as Robin (404) | T-003, T-085, T-087, T-136, T-142 |
| 4 Work a Request | SR-0020 as Avery (Assign to Me, Start Work); SR-0015 (Take Over); `PUT .../assignee` | T-040, T-042, T-021, T-146 |
| 5 Lifecycle Rules | Actions on SR-0020 and SR-0013; SR-0017 through the API (409); README Lifecycle | T-001, T-002, T-013, T-020, T-025 |
| 6 History | History on SR-0001 (the whole path) and SR-0012 (a takeover); API `history` | T-100, T-102, T-103, T-106, T-149 |
| 7 REST API | README API Reference and Curl Walkthrough; `docs/api/openapi.yaml` if it ships | T-110, T-114, T-115, T-117, T-062 |
| 8 Database | Migrations; seeders; ERD | T-107, T-160, T-162, T-164, T-168 |
| 9 Automated Tests | `composer test`; `composer test -- --group=brief`; CI | T-001 to T-006 |
| 10 README | This file | T-165, T-166, T-167 |

#### Guided Tour (Fixed Seed Numbers)

Opening line: "Start from fresh demo data: `composer demo:reset` (Docker: `docker compose exec app php artisan migrate:fresh --seed`). These steps change seeded requests, so a second run gives different results."

1. Sign in as **Riley Requester**: My Requests lists 10 requests. Open **SR-0013** (Resolved) and choose Confirm Resolution (confirm step), or Reopen Request with a note.
2. Choose New Request and submit the empty form: the error summary and inline messages come from the server. Submit a valid request: it becomes **SR-0021** in state New.
3. Copy the address of **SR-0020**, sign out, sign in as **Robin Requester** and open it: Page Not Found (404), the same as a number that does not exist.
4. Sign in as **Avery Agent**: the Request Queue shows 21 requests on two pages (the 20 seeded plus SR-0021 from step 2). Filter State: New and Assigned To: Unassigned. Open **SR-0020**, choose Assign to Me, then Start Work, then Resolve Request without a note (the server asks for one) and again with a note.
5. Open **SR-0015** (In Progress, assigned to Alex Agent): no state buttons, only Take Over. Take it over (confirm step); History records the handoff.
6. Open **SR-0001** (Closed): no actions; History shows the whole path, including Riley's confirmation.
7. API: get a token for avery.agent@example.com, list New requests, then send `{"to_state": "closed"}` for **SR-0017** (New, assigned to Avery Agent): 409 `invalid_transition` naming the allowed next states, "In Progress | Cancelled".

### AI Usage and Improvements

- **AI Usage** is written at M5 from the [AI Usage Log](../ai-usage-log.md), with H3 headings Tools Used | What AI Helped With | What I Wrote or Reviewed by Hand | How I Checked AI Output | Data Shared with AI Tools, after a one-sentence introduction saying section 5 was not in the copy of the brief received; it also discloses `AGENTS.md` and the uoft-brand skill (`.claude/skills/uoft-brand/`, ported from the Call Stipends project). It states that the only credential AI tools see is the published demo password, and names the hand-written parts (the lifecycle fixture, the three brief tests, `Lifecycle.php`, the actions, the policy and the sign-in and token controllers). Approach: [Project Plan](../plans-and-milestones/02-project-plan.md).
- **What I Would Improve with More Time** keeps the order of the 17-item seed list in the [Project Plan](../plans-and-milestones/02-project-plan.md), one line of reasoning each.

### How the README Grows

Each milestone writes its own section on the schedule in [README Work by Milestone](../plans-and-milestones/07-milestones.md#readme-work-by-milestone). The checks: T-166 (M1), T-165 (M2), T-167 (M3), a keyboard run of the Guided Tour (M4), the fresh-clone quick start (M5) and the pre-submission checklist (M6).

## Screens and Copy

The Guided Tour walks S1 to S8 (screen inventory in [Wireframes](../wireframes/README.md)). Page titles follow "{Page} | Campus IT Service Request Tracker" (RG.10), and README labels match the wireframes.

## API

The API Reference (heading 9) follows [API Design](../plans-and-milestones/04-api-design.md), which also specifies the Curl Walkthrough. Its endpoint table must list exactly the `api/*` routes (T-167).

## Data

The Demo Accounts table equals `DemoSeeder::ACCOUNTS`, and the Data Model section shows the ERD; both come from [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).

## Validation and Errors

T-165, T-166 and T-167 fail when a marked table drifts from the seeder, the fixture or the routes. Status codes and messages are copied verbatim from [API Design](../plans-and-milestones/04-api-design.md).

## Edge Cases

- Sam's copy of the brief genuinely lacks the table (M6 gate; **this case applies**, confirmed 2026-12-06): A-01 and the heading 1 callout ship.
- Table after M1: apply the drop-in, update Lifecycle and A-07 to A-13, re-pick the tour and walkthrough if their states disappear, then delete A-01 and the PROVISIONAL markers.
- Queue cut: the cut line drops Docker first, then OpenAPI (see [Milestones](../plans-and-milestones/07-milestones.md)); without them, drop heading 4 and the OpenAPI pointer and check the quick start by hand.
- Windows checkouts: `ReadmeTable` normalizes `\r\n`.

## Tests

T-165 (Must, M2), T-166 (Should, M1) and T-167 (Must, M3) check the marked tables; T-151 checks the title pattern (RG.10) and T-011 the Title Case labels (RC.12); `readme-smoke` (post-Must queue) runs the quick start with credentials read from the Demo Accounts table. The prose items (RG.1, R10.1, R10.3 to R10.6) have no Must test and are checked manually or by `readme-smoke` ([Test Strategy](../plans-and-milestones/06-test-strategy.md)).

## Open Questions and Assumptions

- **Q-01 (answered 2026-12-06: the table cannot be obtained):** the Lifecycle, Guided Tour, Curl Walkthrough and A-07 to A-13 follow the provisional lifecycle, and A-01 ships. **Q-02 (section 5 cannot be obtained):** AI Usage follows the default. **Q-03 (defaults confirmed, about 30 hours or more):** Docker, OpenAPI and `readme-smoke` ship if the post-Must queue reaches them.
- **Q-06 (answered 2026-12-06: 422 and 404):** the Status Codes section. **Q-08 (answered: no contact):** no "I asked IITS" line. **Q-09 (default; private repository confirmed):** screenshots, curated `docs/`, no licence file.
- **A-01, A-17, A-22:** see What It Means.

## Definition of Done

- [ ] All 17 headings in order and Title Case; the H1 is exactly "Campus IT Service Request Tracker".
- [ ] The quick start works as written on a fresh clone (M5).
- [ ] T-165, T-166 and T-167 are green.
- [ ] AI Usage meets section 5 and matches the log, with no placeholder.
- [ ] The Guided Tour and Curl Walkthrough run once on fresh seeds (M6).
- [ ] Final read: Canadian English, " | " separators, no middle dots.
