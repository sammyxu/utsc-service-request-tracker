# Campus IT Service Request Tracker

[![CI](https://github.com/sammyxu/utsc-service-request-tracker/actions/workflows/ci.yml/badge.svg)](https://github.com/sammyxu/utsc-service-request-tracker/actions/workflows/ci.yml)

I built the Campus IT Service Request Tracker to a ten-feature brief from UTSC IITS: campus users submit IT service requests, and IT agents work them through to completion. It is one Laravel 13 application (PHP 8.3 or later, SQLite) with server-rendered pages for people and a versioned JSON API at `/api/v1` for other clients. Both share one domain core, so every rule is enforced in one place.

## Contents

- [Quick Start (Native PHP)](#quick-start-native-php)
- [Quick Start (Docker)](#quick-start-docker)
- [Demo Accounts](#demo-accounts)
- [Brief Coverage](#brief-coverage)
- [Guided Tour](#guided-tour)
- [Running the Tests](#running-the-tests)
- [API Reference](#api-reference)
- [Architecture Overview](#architecture-overview)
- [Lifecycle](#lifecycle)
- [Data Model](#data-model)
- [Security Notes](#security-notes)
- [Accessibility](#accessibility)
- [Assumptions](#assumptions)
- [AI Usage](#ai-usage)
- [What I Would Improve with More Time](#what-i-would-improve-with-more-time)

## Quick Start (Native PHP)

You need PHP 8.3 or later with Argon2 support, and Composer 2. Nothing else: no Node, no database server.

- **Argon2 check:** `php -r "echo defined('PASSWORD_ARGON2ID') ? 'ok' : 'missing';"` prints `ok` when your PHP has Argon2 (through libargon2 or the sodium extension). If it prints `missing`, use the Docker quick start.
- **Extensions:** `pdo_sqlite`, `mbstring`, `openssl`, `dom`, `xml`, `xmlwriter`, `ctype`, `fileinfo` and `tokenizer`. On Ubuntu: `sudo apt install php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml unzip`. After cloning, `composer check-platform-reqs --lock` lists anything missing.

```bash
git clone https://github.com/sammyxu/utsc-service-request-tracker.git && cd utsc-service-request-tracker
composer setup
composer dev
```

Then open `http://localhost:8000` and sign in with one of the [demo accounts](#demo-accounts). To start again from fresh demo data, run `composer demo:reset`.

- `composer setup` is a full reset: it rebuilds the database and generates a new key.
- Start the app with `composer dev` (it runs `php artisan serve`). Laravel 13's `php artisan dev` needs Node and is not used here.

## Quick Start (Docker)

_Planned for the post-Must queue: a Docker path for reviewers without PHP 8.3. If it does not ship, this section goes and the native quick start above is the only one._

## Demo Accounts

The demo seeder creates four fictional accounts, two per role: Riley Requester and Robin Requester are requesters, and Avery Agent and Alex Agent are agents. Two agents let you see assignment, Take Over and the rule that only a request's assigned agent makes agent changes (an agent who starts work on an unassigned request becomes its assigned agent). The table below matches the seeder exactly, and a test signs in with every row, so it cannot drift.

<!-- demo-accounts:start -->
| Name | Role | Email | Password |
|---|---|---|---|
| Riley Requester | Requester | riley.requester@example.com | demo-password |
| Robin Requester | Requester | robin.requester@example.com | demo-password |
| Avery Agent | Agent | avery.agent@example.com | demo-password |
| Alex Agent | Agent | alex.agent@example.com | demo-password |
<!-- demo-accounts:end -->

These accounts exist only for local review. The demo seeder runs only when `APP_ENV` is `local` or `testing`, and the Docker setup listens on 127.0.0.1 only, so these published passwords never reach a deployment that sets `APP_ENV=production`.

## Brief Coverage

_Written in M5: each brief feature, where to see it in the app, and the tests that prove it._

## Guided Tour

I built this tour on seeded requests whose numbers never change, so you can see the brief's features working in about ten minutes. Every step in the browser works with the keyboard alone: Tab, Shift+Tab, Enter and Space, plus typing into the fields.

Start from fresh demo data: `composer demo:reset` (Docker: `docker compose exec app php artisan migrate:fresh --seed`). These steps change seeded requests, so a second run gives different results.

Sign in with the Demo Accounts panel on the Sign In page (one button per account), or with an email and password from [Demo Accounts](#demo-accounts). Sign Out is in the header. A request's page uses its plain id, so SR-0015 is `http://localhost:8000/requests/15`.

1. **Sign in as Riley Requester.** My Requests lists Riley's 10 requests, newest activity first. Open **SR-0013** (Resolved): the status line asks whether the problem is fixed, with Alex Agent's resolution note below it. Choose Confirm Resolution: a confirm step asks "Confirm the Resolution?", and Yes, Confirm Resolution closes the request ("Thanks for confirming. SR-0013 is now closed."). Or, instead, type what is still not working and choose Reopen Request: SR-0013 goes back to In Progress. Either way, History gains Riley's entry, with any note you typed.
2. **Submit a request.** Choose New Request and submit the empty form: the page comes back from the server with an error summary at the top and a message beside each field ("Enter a title." | "Enter a description." | "Select a category." | "Select a priority."), and each summary link moves to its field. Fill in all four fields and submit again: the request becomes **SR-0021** in state New ("Request SR-0021 has been submitted. You can follow its progress on this page.").
3. **Try another requester's request.** Open **SR-0020** from My Requests and copy its address (`/requests/20`). Sign out, sign in as **Robin Requester** and open that address: Page Not Found (404), the same page as for a number that does not exist, with nothing from Riley's request on it.
4. **Sign in as Avery Agent.** The Request Queue shows 21 requests on two pages (the 20 seeded plus SR-0021 from step 2). Set State to New and Assigned To to Unassigned, then choose Apply Filters: SR-0021, SR-0020 and SR-0019. Open **SR-0019** and choose Assign to Me: it is yours and still New. Back to Request Queue keeps the filters. Open **SR-0020** and choose Start Work: it becomes yours and moves to In Progress in one step ("SR-0020 is now assigned to you and in progress."), and History records both, the assignment first. Then choose Resolve Request without a note: the server asks for one ("Enter a note explaining what was done to resolve the request."). Type a note and choose Resolve Request again: SR-0020 is Resolved, with the note in History.
5. **Take over another agent's request.** Back in the queue, choose Clear Filters and open **SR-0015** (In Progress, assigned to Alex Agent, on the first page): there are no state buttons, only Take Over, because only the assigned agent can change the state. Choose Take Over, add a note if you like, and choose Yes, Take Over: "SR-0015 is now assigned to you instead of Alex Agent.", and History records the handoff ("Took over the request from Alex Agent."). The state buttons now appear.
6. **Look at a finished request.** Open **SR-0001** (Closed, on the queue's second page): there are no actions, only "No further changes can be made." History shows the whole path, oldest first: Riley submits it, Alex assigns it and starts work, Alex resolves it with a note, and Riley confirms the resolution ("Works now, thank you.").
7. **Ask the API for a change the lifecycle refuses.** Get a token for avery.agent@example.com, list the New requests (SR-0017 is one of them, assigned to Avery Agent), then send `{"to_state": "closed"}` for **SR-0017**: 409 `invalid_transition` naming the only allowed next state, "In Progress". The [Curl Walkthrough](#curl-walkthrough) explains each command.

```bash
BASE=http://localhost:8000/api/v1
TOKEN=$(curl -s -X POST "$BASE/tokens" -H 'Content-Type: application/json' -d '{"email":"avery.agent@example.com","password":"demo-password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')
curl -s "$BASE/requests?state=new" -H "Authorization: Bearer $TOKEN"
curl -s -i -X POST "$BASE/requests/17/transitions" -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"to_state":"closed"}'
```

The last command answers `HTTP/1.1 409 Conflict` with the message "SR-0017 cannot move from New to Closed. Allowed next states: In Progress." Nothing changes: SR-0017 stays New.

## Running the Tests

`composer test` runs the whole suite. It works straight after `composer install`; no `.env` file is needed. The suite needs PHP 8.3 or later with `pdo_sqlite`, and no database server, Node or network access. `composer ci` adds the style check, static analysis and a dependency audit.

_Completed in M5: the three required tests by name, coverage, and what the suite verifies beyond behaviour._

## API Reference

_Written in M3._

### Authentication

### Endpoints

<!-- api-endpoints:start -->
<!-- api-endpoints:end -->

### Codes and Labels

### Status Codes

### Errors

### Curl Walkthrough

## Architecture Overview

The tracker is a single Laravel 13 application (PHP 8.3+) with two thin delivery layers over one domain core. Server-rendered Blade pages serve requesters and agents in the browser, and a versioned JSON API under `/api/v1` serves other clients through Sanctum bearer tokens. Both layers use the same Form Requests for validation, the same policy for authorization and the same three actions (`SubmitServiceRequest`, `AssignServiceRequest` and `TransitionServiceRequest`), so every rule is enforced once. The allowed state transitions live in one declarative table, `app/Lifecycle/Lifecycle.php`, which also drives the buttons, the API's `actions` and the error messages. Each change runs in a single database transaction: a compare-and-swap update rejects stale or concurrent changes, and an append-only history entry records who acted, when, the previous and new state, and any note. SQLite is the default database, and the schema avoids SQLite-only features, so MySQL or PostgreSQL need only configuration.

```mermaid
flowchart TB
    Browser["Browser: Blade pages, session cookie, CSRF token"] --> Web["Web controllers"]
    Client["API client: curl or Postman, bearer token"] --> Api["API v1 controllers"]
    Web --> Shared["Form Requests and ServiceRequestPolicy (shared)"]
    Api --> Shared
    Shared --> Actions["Actions: SubmitServiceRequest, AssignServiceRequest, TransitionServiceRequest"]
    Actions --> Lifecycle["Lifecycle and ServiceRequestState: the rules as data"]
    Actions --> Models["Models: User, ServiceRequest, HistoryEntry"]
    Models --> DB[("SQLite in WAL mode, append-only history triggers")]
```

### Where to Look First

_Completed as the code lands: the lifecycle table, the transition action, the routes, `bootstrap/app.php`, the brief tests and the lifecycle test fixture._

### Key Decisions

- A server-rendered UI that shares the domain with the API: no Node, and a strict Content Security Policy.
- The lifecycle as typed data, checked by tests against an independent fixture that is never generated from application code.
- Compare-and-swap updates instead of row locks.
- 404 for requests you cannot see.
- 409 for state conflicts.
- Argon2id password hashing and AES-256-GCM encryption from the first commit.

## Lifecycle

The lifecycle is the brief's table "Lifecycle: allowed state transitions", implemented as written: five states, and seven rules over six moves between them. Where the table says "Agent", I read it as the request's assigned agent, and an agent who starts work on an unassigned request becomes its assigned agent, as the table's first row says (see [Assumptions](#assumptions)). The states are in `app/Enums/ServiceRequestState.php` and the rules in `app/Lifecycle/Lifecycle.php`; no other production code names a pair of states, and the server enforces the rules for the web pages and the API alike.

### States

| State | Code | Assigned Agent | Meaning |
|---|---|---|---|
| New | `new` | Optional | Submitted and waiting for an agent. Every request starts here. |
| In Progress | `in_progress` | Required | An agent is working on it. |
| On Hold | `on_hold` | Required | Paused while the agent waits for something, such as a part, a vendor or an approval. The latest note explains why. |
| Resolved | `resolved` | Required | The agent believes it is fixed. The requester confirms the resolution or reopens the request. |
| Closed | `closed` | Required (kept) | Finished. No further changes can be made. Closed is the only final state. |

### Allowed State Changes

The brief's table as I implemented it, one row per rule. The Who and Note Rule cells use fixed phrases, because a test reads this table back and compares it with the lifecycle test fixture.

<!-- lifecycle-table:start -->
| From | To | Who | Note Rule |
|---|---|---|---|
| New | In Progress | Assigned agent, or any agent while unassigned, who becomes the assigned agent | Optional |
| In Progress | On Hold | Assigned agent | Required (hold reason) |
| On Hold | In Progress | Assigned agent | Optional |
| In Progress | Resolved | Assigned agent | Required (resolution notes) |
| Resolved | Closed | Requester (own request) | Optional |
| Resolved | Closed | Assigned agent | Optional |
| Resolved | In Progress | Requester (own request) | Required (reason) |
<!-- lifecycle-table:end -->

The brief's last row: "Closed is final. No further changes are allowed."

- **Names in the app,** in the table's order: Start Work | Put on Hold | Resume Work | Resolve Request | Confirm Resolution (the requester) | Close Request (the assigned agent) | Reopen Request.
- **Any other change is refused with 409, and nothing is written:** the same state, skipping a step (New to Resolved), going back (In Progress to New) and anything out of Closed. For a skipped or backward step the message names the request, its state and the allowed next states, for example "SR-0017 cannot move from New to Closed. Allowed next states: In Progress." The same state gets "SR-0017 is already New.", and a change out of Closed gets "SR-0001 is Closed, a final state, so its state cannot change."
- **An allowed change by the wrong person is refused with 403:** agents cannot reopen a request, a requester cannot make an agent's change (Start Work | Put on Hold | Resume Work | Resolve Request), and an agent who is not the assigned agent takes the request over first. Another requester's request is a 404, the same as one that does not exist. A missing required note is refused with 422.
- **Assignment is separate from the lifecycle:** Assign to Me and Take Over change the assigned agent, never the state. Start Work on an unassigned request does both in one step, and History records two entries: the assignment, then the state change.
- **Stale pages and races:** each change is checked against the request as it is when the change is saved, so a change based on an out-of-date page, or one that loses a race with another agent, is refused with 409 and writes nothing.

### Diagram

```mermaid
stateDiagram-v2
    direction LR
    state "In Progress" as InProgress
    state "On Hold" as OnHold

    [*] --> New : Requester submits
    New --> InProgress : Start Work (assigned agent, or any agent while unassigned, who becomes the assigned agent)
    InProgress --> OnHold : Put on Hold (assigned agent, hold reason required)
    OnHold --> InProgress : Resume Work (assigned agent)
    InProgress --> Resolved : Resolve Request (assigned agent, resolution notes required)
    Resolved --> Closed : Confirm Resolution (requester) or Close Request (assigned agent)
    Resolved --> InProgress : Reopen Request (requester, reason required)
    Closed --> [*]

    note right of Closed
        Closed is final.
        No further changes are allowed.
    end note
```

### Changing the Lifecycle

If the lifecycle changes, for example after a clarified brief or a reviewer's request, the change is two production files and one independently written test fixture, followed by the seeds, copy and documents. I expect it to take about two hours.

1. **Transcribe the new table into `tests/Fixtures/lifecycle.php`,** independently of the code: by hand, or by an AI agent that sees only the new table and the transcription rules, and then I review it line by line. The fixture's header names its source. Its shape and transcription rules are under Test Oracle in [`docs/plans-and-milestones/06-test-strategy.md`](docs/plans-and-milestones/06-test-strategy.md#test-oracle).
2. **Run `composer test -- --group=f5`.** Each failure is a place where the code still differs from the new table.
3. **Edit the two production files:** `app/Enums/ServiceRequestState.php` (cases, labels, `requiresAssignedAgent()` and `setsResolvedAt()`) and the rule list in `app/Lifecycle/Lifecycle.php`. "Assigned agent" is `assignedAgentOnly: true`, "any agent" is `assignedAgentOnly: false`, and "the assigned agent, or any agent while unassigned" adds `assignsIfUnassigned: true`.
4. **Update the demo seeder's story paths,** so every seeded path stays legal and every state stays covered, then run `composer demo:reset`.
5. **Update what describes the lifecycle:** this section (the test compares the table above with the fixture), the on-screen copy in `lang/en`, the state badges' colours and icons, T-016's list of action keys in `tests/Unit/Lifecycle/RuleTableTest.php` and the other hand-edited tests under Lifecycle-Dependent Rows in [`docs/plans-and-milestones/06-test-strategy.md`](docs/plans-and-milestones/06-test-strategy.md#lifecycle-dependent-rows), the assumptions, and the planning documents in `docs/`.
6. **Re-pick the example pairs and expected copy** in the brief tests, T-023 and T-029, and the examples in the Guided Tour and the Curl Walkthrough, if their states have gone.

No controller, policy, route, view logic or migration changes: `state` is a plain string column, and everything else asks the two files.

## Data Model

_Written in M5: the entity relationship diagram._

## Security Notes

_Written in M5._

## Accessibility

_Written in M5: the WCAG 2.1 AA target and what I tested._

## Assumptions

The brief leaves some points open, and parts of it were missing from my copy, so I made these assumptions.

| # | Assumption | Why |
|---|---|---|
| 1 | Each user has exactly one role, Requester or Agent. Staff, faculty and students are all Requesters. Roles come from seeding here and from SSO group membership in production. | The brief names two roles |
| 2 | Demo accounts are seeded. There is no registration, password reset or Remember Me. In production, sign-in would use UTORid (Shibboleth) or Microsoft Entra ID single sign-on. | "Seeded demo accounts"; internal tool |
| 3 | Only requesters submit requests. Agents get 403, and there is no submitting on someone's behalf. | "A requester creates a request" |
| 4 | Requests cannot be edited or deleted after submission, which keeps the history trustworthy. A request that is no longer needed is resolved with a note, then closed. | History integrity |
| 5 | Agents assign requests only to themselves. Taking over another agent's request is an explicit, recorded action. There is no unassign action in this version. | "assign a request to themselves" |
| 6 | Where the lifecycle table says "Agent", I read it as the request's assigned agent. An agent who starts work on an unassigned request becomes its assigned agent, as the table says; to work on a request assigned to someone else, an agent takes it over first, and History records the handover. | One accountable person per request; the table's row 1 assigns the agent who starts work (D-07, which I confirmed on 2026-12-07) |
| 7 | Requesters act only on their own resolved requests: Confirm Resolution closes the request, and Reopen Request, which needs a reason, sends it back to the same agent. The table describes the requester's close as confirming that the issue is fixed, so the button says Confirm Resolution. | The table's rows 5 and 6 |
| 8 | Notes are optional except a hold reason, resolution notes and a reason for reopening, which the table requires. Notes are at most 2,000 characters, and every note is visible to the requester. | The table names three required notes; the requester needs to know why |
| 9 | History records the submission, each assignment change and every state change, oldest first. Starting work on an unassigned request records two entries: the assignment, then the state change. Rejected attempts go to the application log, not to History. | "Record every state change" |
| 10 | Closed is final, as the table says: no state or assignment changes. A follow-up is a new request. | The table: "Closed is final. No further changes are allowed." |
| 11 | Request numbers are shown as SR-0042, derived from the database id (at least four digits). URLs use the plain id. | Race-free and readable |
| 12 | Lists show Submitted and Last Updated; the detail page adds Assigned, Resolved and Closed when they are set. Times are stored in UTC and shown in Toronto time. | "dates" is plural |
| 13 | Title 5 to 120 characters, description 10 to 5,000, note up to 2,000. Text is trimmed and stored as plain text. | Bounded, readable input |
| 14 | Status codes: 422 for invalid fields; 400 for malformed JSON or query parameters; 404 for a request you cannot see, including another requester's; 403 for a visible request your role or assignment does not allow; 409 for lifecycle, stale-page and assignment conflicts. | D-15, D-16, D-17 |
| 15 | Requesters see agents' names but not their email addresses. Agents see requesters' names and email addresses. | Data minimization |
| 16 | English only (Canadian English). | Scope |
| 17 | Reviewers run the app locally with fictional data. There is no hosted demo, and the repository holds no secrets. | Demo-only credentials |
| 18 | API clients are scripts and tools such as curl or Postman. No browser application on another origin calls the API, so CORS stays closed. | Bearer-token API |
| 19 | Sanctum stores a SHA-256 digest of each API token. It is a lookup digest of a long random token, not a password hash or encryption. Rate-limiter keys are HMAC-SHA-256 digests for the same reason, so the cache table holds neither MD5 values nor plain email or IP addresses. | Approved-crypto list names no lookup digest |
| 20 | The interface uses U of T colours and type, but no U of T or UTSC logos. Trade Gothic Next, the U of T typeface, appears only where it is installed; everywhere else the app uses Arial, the brand's web fallback, because it loads no web fonts. | U of T style chosen for this project (Q-12, D-34); logo use needs IITS approval |
| 21 | Notifications, comments, attachments, SLAs, admin screens and search are deliberately out of scope (see [What I Would Improve with More Time](#what-i-would-improve-with-more-time)). | "simple", "small" |
| 22 | Requesters cannot reply inside the tracker. An agent who needs information contacts the requester directly; comments are listed under What I Would Improve with More Time. | Comments are out of scope |
| 23 | There is no way to cancel a request, because the brief's lifecycle has no Cancelled state. If a request is no longer needed, the requester tells IT support outside the tracker, and the agent who holds it, or for an unassigned request the agent who starts work on it, takes it through In Progress to Resolved with a note saying so. The requester can then confirm the resolution, or the agent closes it. | The table has no Cancelled state, and every other transition must be rejected |
| 24 | Agents cannot reopen a resolved request; only its requester can, with a reason, as the table says. An agent who finds that more work is needed asks the requester to reopen it. | The table gives Reopen to the requester only |
| 25 | An agent can close a resolved request for the requester once the requester has confirmed the fix outside the tracker, for example by phone or email, and the closing note can say so. The tracker cannot check that confirmation, so it does not ask for one, and the note is optional. | The table lets the requester or an agent close a resolved request, with the rule "Requester confirms the issue is fixed", and sets no note rule for it (DP-19) |

## AI Usage

The copy of the brief I received did not include section 5, which this section answers, so it covers what such a section usually asks for: the tools, what they did, what I checked and what they saw.

_Draft: I complete this section in M5 from my log, [`docs/ai-usage-log.md`](docs/ai-usage-log.md)._

### Tools Used

Claude Code (Anthropic) with Claude Opus 5.5 and Claude Sonnet 5.5, in VS Code and in multi-agent workflows.

### What AI Helped With

- **Planning:** reviewing the brief and drafting the plans, feature specs and wireframes in `docs/`.
- **Visual style:** porting the U of T design tokens (`public/css/tokens.css`) and the uoft-brand skill (`.claude/skills/uoft-brand/`), with its contrast checker, from my Call Stipends project.
- **Building:** the Laravel skeleton and its security configuration, then each milestone's code and tests.
- **Assistant guidance:** `AGENTS.md`, which `CLAUDE.md` points to, records the conventions every AI tool follows here.

### What I Wrote or Reviewed by Hand

I write the three brief tests myself. The lifecycle test fixture (`tests/Fixtures/lifecycle.php`) was drafted by an agent that saw only the brief's table and the transcription rules, never the code, and I review it line by line against the brief. `app/Lifecycle/Lifecycle.php`, the actions, the policy, and the sign-in and token controllers also get a line-by-line review from me.

### How I Checked AI Output

The test suite and CI gates, Larastan at level 8, the Guided Tour and a list of hand-run probes, a Packagist check of every package an AI tool suggested, and no generated code merged unread.

### Data Shared with AI Tools

No secrets, real credentials or real personal data. The only credential AI tools see is the published demo password, and the `.env` file is never shared.

## What I Would Improve with More Time

_Completed in M5: a one-line reason for each item that does not have one yet._

In priority order:

1. **UTORid single sign-on (Shibboleth) or Microsoft Entra ID,** with roles from Grouper groups and a logged break-glass mode: it removes local passwords and is required for real use.
2. **Comments between requesters and agents, with agent-only internal notes:** transition notes are the only channel today, and every note is visible to the requester.
3. **Email notifications on state changes,** queued and sent after commit: requesters currently have to check the page.
4. **Response targets by priority (SLAs) that pause while On Hold,** with overdue flags in the queue.
5. **Auto-close resolved requests after a set number of days,** performed by a seeded system actor and recorded in History.
6. **Return to Queue, team queues and a dispatcher role** that can assign other agents.
7. **Attachments** with type and size limits, private storage and malware scanning.
8. **Search and Find by Number, more filters (category, priority, several states), sortable columns and saved views.**
9. **Triage edits to category and priority,** recorded in History.
10. **Reports:** volume, time to resolve, reopen rate.
11. **API maturity:** RFC 9457 problem details, `Idempotency-Key`, `ETag` with `If-Match`, and OpenAPI contract tests.
12. **Accessibility:** stacked cards on phones and automated axe checks in CI.
13. **Data protection:** an information risk assessment (uoft.me/Information-Risk-Assessment), a retention schedule, deactivating rather than deleting users, and tamper-evident history (entries signed with Ed25519).
14. **Production hardening:** managed PostgreSQL with least-privilege grants and history triggers, HTTPS with HSTS, a `__Host-` session cookie, PHP 8.4 or later, central logging with alerts, and CSP reporting.
15. **Wider CI:** MySQL and PostgreSQL jobs, a Docker job, browser and mutation testing, and an SBOM.
16. **A French interface.**
17. **U of T or UTSC logos and a self-hosted Trade Gothic Next,** once IITS approves logo use and a font licence allows self-hosting: the interface already uses the U of T colours, and the Content Security Policy allows fonts only from the app itself.
