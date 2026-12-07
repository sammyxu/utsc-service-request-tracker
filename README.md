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
<!-- demo-accounts:end -->

## Brief Coverage

_Written in M5: each brief feature, where to see it in the app, and the tests that prove it._

## Guided Tour

_Written in M4: a short walk through every feature on fixed seeded requests._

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

_Written in M1: the state table, the rule table, a diagram and the steps below._

<!-- lifecycle-table:start -->
<!-- lifecycle-table:end -->

### Changing the Lifecycle

_Written in M1._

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
