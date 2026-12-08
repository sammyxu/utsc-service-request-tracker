# Requirements Review

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Related:** [Planning Documents](README.md) | [Project Plan](02-project-plan.md) | [Feature Specs](../features/README.md)

## In Short

- The pasted brief defines ten required features. Its lifecycle table was missing (GAP-1) until Sam supplied it on 2026-12-07; it is now quoted under The Brief. Section 5 (AI Usage) and sections 1, 3 and 4 are still missing (GAP-2, GAP-3) and cannot be obtained, so the plan proceeds on the recommended defaults there. This review never invents the missing text.
- The catalogue has 119 requirements: 12 general (RG), 95 across the ten features and 12 project constraints (RC). Each feature spec holds its rows in detail.
- In the close reading, "at least" and "at minimum" set floors, the "for example" lists are illustrations, and "only", "every" and "any other" are strict.
- 25 active assumptions (A-02 to A-26) go into the README as written; A-01 was withdrawn on 2026-12-07, when the lifecycle table arrived, and A-24 to A-26 were added for it. Sam answered 10 of the 12 questions on 2026-12-06 (Q-01 to Q-08, Q-10 and Q-12). On 2026-12-07 the table answered Q-01 and Q-04 again, and Sam confirmed Q-05 by reading its "Agent" as the assigned agent (D-07, plus row 1). Q-09 and Q-11 keep their recommended defaults, and no question blocks a milestone.
- The brief's author cannot be contacted (Q-08), so the drafted note to the author is not sent; it stays at the end for reference.
- 19 smaller design points (DP-01 to DP-17 from the document reviews, DP-18 and DP-19 from applying the official table) each carry a proposed resolution and the milestone to settle them by; the official table settled DP-01 and DP-14, DP-17 was withdrawn with the Minimal Fallback, and M1 built DP-02, DP-04, DP-05 and DP-06 as proposed and DP-19's proposed default, which Sam confirmed on 2026-12-08. M3 built DP-03 and DP-07 as proposed and finished DP-02 (line breaks in notes); M4 built DP-08, DP-11, DP-12, DP-13 and DP-18; Sam settled DP-10 on 2026-12-07 and DP-09 on 2026-12-08, and M5 settled DP-15 and DP-16. None is still open.

> **Settled 2026-12-06:** Q-02 (section 5, AI Usage) | Q-03 (sections 1, 3 and 4) | D-01 and D-02 (stack and front end; Q-07) | D-15 and D-16 (status codes; Q-06) | D-24 (Demo Accounts panel; Q-10)

> **Settled 2026-12-07:** Q-01 (Sam supplied the official lifecycle table) | D-05 (the official lifecycle; Q-04) | D-07 (assigned agent only, plus row 1; Q-05)

> **Settled 2026-12-08:** DP-09 (no Actions section on a final request) | DP-19 (confirmed as built)

## The Brief

The brief comes from UTSC IITS (Information & Instructional Technology Services); below is the text exactly as Sam pasted it, followed by the lifecycle table Sam supplied on 2026-12-07. This review adds the Requirement IDs column. The introduction and roles map to RG.1 to RG.12.

> IITS supports staff, faculty and students across the UTSC campus. Imagine a simple internal tool where campus users submit IT service requests (for example, "My laptop will not connect to the Wi-Fi" or "I need access to a shared drive"), and IT agents work those requests through to completion.
>
> Your task is to build the Campus IT Service Request Tracker: a small web application with a database, a REST API and a user interface.
>
> Users and roles
>
> - Requester: any campus user who submits requests and follows their progress.
> - Agent: an IT staff member who works on requests.
>
> **2. Required Features**

| # | Feature | Expectations | Requirement IDs |
|---|---|---|---|
| 1 | Sign-in and roles | At least two roles (Requester, Agent). Provide seeded demo accounts: at least two requesters and one agent. Document the credentials in your README (demo accounts only). | R1.1 to R1.10 |
| 2 | Submit a request | A requester creates a request with: title, description, category (Hardware, Software, Account & Access, Network, Other) and priority (Low, Medium, High). Validate input on the server, not only in the browser, and show clear error messages. | R2.1 to R2.11 |
| 3 | View requests | Requesters see only their own requests. Agents see all requests and can filter by state. Each request shows its number, title, state, priority, requester, assigned agent and dates. | R3.1 to R3.10 |
| 4 | Work a request | An agent can assign a request to themselves and move it through the lifecycle below. | R4.1 to R4.9 |
| 5 | Lifecycle rules | Enforce the allowed state transitions in the table below on the server. Any other transition must be rejected with a clear error. | R5.1 to R5.8 |
| 6 | History | Record every state change: who made it, when, the previous and new state, and any note. Show this history on the request. | R6.1 to R6.9 |
| 7 | REST API | JSON endpoints that let a client at least list, view, create and change the state of requests, with appropriate HTTP methods and status codes (for example 200, 201, 400, 401, 403, 404). Document the endpoints in your README (or include an OpenAPI file or Postman collection). | R7.1 to R7.13 |
| 8 | Database | Persist data in a relational database (for example SQLite, MySQL or PostgreSQL). Include the schema or migrations, and seed data, in your repository. | R8.1 to R8.7 |
| 9 | Automated tests | At minimum, test: a valid transition succeeds; an invalid transition is rejected; a requester cannot view another requester's request. | R9.1 to R9.7 |
| 10 | README | How to install and run it, demo accounts, a short architecture overview, assumptions you made, an AI Usage section (see section 5), and what you would improve with more time. | R10.1 to R10.11 |

### Lifecycle Table (Supplied 2026-12-07)

Sam supplied the brief's table "Lifecycle: allowed state transitions" (the "table below" that features 4 and 5 refer to) as a screenshot on 2026-12-07. It is transcribed verbatim; "—" marks an empty cell, as in the original. This review adds the Requirement IDs column.

| From | To | Who | Rule | Requirement IDs |
|---|---|---|---|---|
| New | In Progress | Agent | Request becomes assigned to that agent if unassigned. | R5.1, R4.5, R4.9 |
| In Progress | On Hold | Agent | A hold reason is required. | R5.1, R4.5, R6.3 |
| On Hold | In Progress | Agent | — | R5.1, R4.5 |
| In Progress | Resolved | Agent | Resolution notes are required. | R5.1, R4.5, R6.3 |
| Resolved | Closed | Requester (own request) or Agent | Requester confirms the issue is fixed. | R5.1, R5.7, RG.7 |
| Resolved | In Progress | Requester (own request) | Reopen; a reason is required. | R5.1, R5.7, R6.3 |
| Closed | — | — | Closed is final. No further changes are allowed. | R5.2, R4.8 |

Sam's decisions on 2026-12-07: "Agent" means the request's assigned agent (D-07), and an agent who starts work on an unassigned New request becomes its assigned agent (row 1); the rest of the brief is still unavailable. The lifecycle built on the table is in [03 Domain and Data Design](03-domain-and-data-design.md#lifecycle).

## What Is Missing from the Pasted Brief

The paste was incomplete in three places, each with a recommended default that the plan proceeded on. The full brief was an M0 exit gate: Sam pastes the lifecycle table and sections 1, 3, 4 and 5 before M1, or records a go-ahead on the defaults for any part that is genuinely missing. **Answered 2026-12-06:** Sam's copy lacks those parts and the brief's author cannot be asked, so Sam chose the defaults. **2026-12-07:** Sam supplied the lifecycle table, which resolves GAP-1; GAP-2 and GAP-3 remain.

| ID | Missing Text | Recommended Default | Affects | Resolution Path |
|---|---|---|---|---|
| GAP-1 | The lifecycle table ("the lifecycle below", "the table below" in features 4 and 5): states, allowed transitions, who may perform each, note rules | A provisional lifecycle (D-05 as first confirmed); never built, because the table arrived before M1 | F04, F05, F06 (history content), F08 (seeds), F09 (fixture, matrix), F10 (Lifecycle section), UI buttons, API `actions` and `/meta`, wireframes | Resolved 2026-12-07: Sam supplied the table ([Lifecycle Table](#lifecycle-table-supplied-2026-12-07)), and M1 implements it directly ([Official Table Applied Before M1](03-domain-and-data-design.md#official-table-applied-before-m1)) |
| GAP-2 | Section 5 (referenced by feature 10's "AI Usage section (see section 5)") | Disclose tools, uses, verification, hand-written parts and data shared; keep the [AI usage log](../ai-usage-log.md) from M0; hand-write the three brief tests, and have the lifecycle fixture transcribed independently and reviewed line by line by Sam (adjusted 2026-12-07) | README AI Usage; possibly how AI may be used during the build itself | Answered 2026-12-06: cannot be obtained, so the default stands, and the README AI Usage section says section 5 was not in the copy received |
| GAP-3 | Sections 1, 3 and 4 (the paste jumps from the intro to "2. Required Features"); possibly more | No stack mandate; about 30 to 36 hours over four or five focused days (the Must path is about 31 hours; the post-Must queue adds about 4.5); private GitHub repository shared with reviewers; review criteria of correctness, code quality, tests and documentation; local review only, no hosted demo | D-01 stack, scope tiers and cut line, Docker and CI scope, submission materials, Demo Accounts panel risk | Answered 2026-12-06: cannot be obtained; Sam confirmed the defaults, with about 30 hours or more available |

What each gap affects:

- **GAP-1 was the largest.** Buttons, API `actions`, seeds, the transition matrix and the README Lifecycle section all derive from the lifecycle. Sam supplied the table on 2026-12-07, before M1, so M1 builds it directly and the provisional lifecycle is never built.
- **GAP-2** would have decided what the README AI Usage section must contain, and possibly how AI may be used while building. Without it, the section follows the plan's AI usage default and says that section 5 was not in the copy received; it never carries a placeholder.
- **GAP-3** would have decided whether the stack, hours, scope tiers and submission materials stand. Sam confirmed the defaults: about 30 hours or more, a private GitHub repository shared with the reviewers, and local review. The cut line in [07 Milestones](07-milestones.md) still applies if the build runs late.

## Close Reading

Where a phrase sets a floor, the plan goes beyond it only when the extra makes a required feature easier to verify; anything else goes to the README's What I Would Improve with More Time.

### Quantifiers and Restrictors

| Phrase | Where | What It Commits the Project To | How the Plan Responds |
|---|---|---|---|
| "at least two roles (Requester, Agent)" | Feature 1 | Two roles are enough, and their names are given | Exactly two: every user holds one role, `requester` or `agent` (R1.4); staff, faculty and students are all Requesters (A-02) |
| "at least two requesters and one agent" | Feature 1 | At least three seeded accounts | Four: Riley Requester, Robin Requester, Avery Agent and Alex Agent (D-23); the second agent makes assignment, Take Over and the assigned-agent rule visible |
| "at least list, view, create and change the state" | Feature 7 | Four API operations are the floor | Adds assignment (`PUT .../assignee`), history (`GET .../history`) and token issue and revoke; no update or delete, and unsupported methods return 405 (R7.6) |
| "At minimum, test:" | Feature 9 | The three named tests are the floor, and reviewers will expect more | The three tests, named exactly as in the brief, each with a web twin (T-001 to T-006), in a catalogue of 156 default-suite tests (78 Must), including the full transition matrix against an independently transcribed fixture (R9.4) |
| "for example" (the two sample requests) | Introduction | Illustrations only | Seeded word for word as SR-0020 and SR-0019 (RG.12) |
| "for example SQLite, MySQL or PostgreSQL" | Feature 8 | Any relational database; SQLite is explicitly fine | SQLite by default, with a portable schema so MySQL or PostgreSQL need only configuration changes (D-04, R8.2) |
| "for example 200, 201, 400, 401, 403, 404" | Feature 7 | Illustrative, not a closed set, though reviewers will look for each | Each of the six appears in at least one documented, tested case; 204, 405, 409, 413, 422, 429, 500 and 503 are documented where used (R7.7) |
| "only" ("Requesters see only their own requests") | Feature 3 | A restriction wherever request data appears: lists, totals, detail pages, history, actions and the API | Another requester's request returns 404, identical to a missing id and carrying no request data (R3.2, D-16) |
| "not only in the browser" | Feature 2 | Server validation is required; browser validation is optional | Forms use `novalidate`, so every message comes from the server (D-30) |
| "every" ("Record every state change") | Feature 6 | No path may change state without a history entry: UI, API or seeder | Exactly one entry per change, in the same transaction; creation and assignment changes join the same timeline (R6.1, R6.7) |
| "any note" | Feature 6 | Store a note whenever one is given | Notes are optional except where the lifecycle requires one, and the server enforces that (R6.3, A-09) |
| "Any other transition" | Feature 5 | Reject everything outside the table: same-state moves, skipping ahead, unlisted backward moves, anything out of a final state | 409 `invalid_transition`, state unchanged, no history entry (R5.2); a `to_state` that is not a state code returns 422 `validation_failed` (R5.4); no transitions beyond the table |

**Lists joined by "and" require every item:** a database, a REST API and a user interface (RG.2 to RG.4); all four inputs (R2.2); every display item, wherever a request appears (R3.5); all five facts per history entry (R6.2, R6.3); all four API operations (R7.2 to R7.5); and the six named README sections (R10.1 to R10.6). "Assign a request to themselves and move it through the lifecycle" names two separate abilities, so assignment is a field rather than a state (D-08); the lifecycle table's row 1 links them once, because starting work on an unassigned request also assigns it (R4.9).

### Deliverables That Are Alternatives

| Brief Wording | Requirement | Plan |
|---|---|---|
| "Document the endpoints in your README (or include an OpenAPI file or Postman collection)" | Any one of the three | README API Reference (Must); `docs/api/openapi.yaml` (OpenAPI 3.1) as a Should in the post-Must queue; no Postman collection, because Postman and Insomnia import the OpenAPI file (D-27) |
| "Include the schema or migrations" | Either | Committed migrations (R8.3), plus the Mermaid ERD in the README (R8.7) |
| "a relational database (for example SQLite, MySQL or PostgreSQL)" | Any relational database | SQLite by default, portable to the other two (D-04) |

## Requirement Catalogue Summary

Each of the 119 requirements maps to a feature spec and at least one test or a named manual or CI check. The feature specs hold the per-feature rows (R1.1 to R10.11) with their acceptance criteria, and each spec's status line gives its milestones; F06 to F10 also list each row's tests or checks, and the [Test Catalogue](06-test-strategy.md#test-catalogue) gives the requirement IDs of every test. This section summarizes them and lists RG and RC in full.

**Types:** E explicit (the brief says it) | I implicit (a reviewer will expect it) | A assumption (documented in the README) | S suggested (cheap, makes a feature easier to verify). E and I are Must; A must be documented; S is in scope unless marked Stretch. Across RG and the features: 52 E, 39 I, 9 A and 7 S.

### Requirements by Feature

| Feature | R-IDs | Count | Key Acceptance Points | Spec |
|---|---|---|---|---|
| 1 Sign-In and Roles | R1.1 to R1.10 | 10 (5 E, 4 I, 1 A) | Email and password sign-in lands on `/requests`; wrong credentials show "Your email address or password is incorrect." and the sixth attempt in a minute is throttled; one role per user, enforced on the server; four seeded accounts in the README Demo Accounts table; `POST /api/v1/tokens` issues bearer tokens, and protected endpoints return 401 without one; no registration | [F01](../features/F01-sign-in-and-roles.md) |
| 2 Submit a Request | R2.1 to R2.11 | 11 (6 E, 2 I, 3 A) | Four labelled, required inputs; exactly the brief's five categories and three priorities, none preselected; submissions that bypass the browser are rejected and nothing is saved (API 422 `validation_failed`); errors inline and in a focused summary headed "There Is a Problem"; the server sets state, requester, number and timestamps; title 5 to 120 characters, description 10 to 5,000; agents get 403; API create returns 201 with `Location` | [F02](../features/F02-submit-a-request.md) |
| 3 View Requests | R3.1 to R3.10 | 10 (5 E, 4 I, 1 S) | Requesters see only their own requests, and another requester's request is a 404 identical to a missing id; agents see every request and filter by State (unknown API values return 400 `invalid_query_parameter`); Number, Title, State, Priority, Requester, Assigned Agent ("Unassigned" when empty), Submitted and Last Updated in lists, detail pages and the API; 15 per page, newest activity first; Assigned To filter (S) | [F03](../features/F03-view-requests.md) |
| 4 Work a Request | R4.1 to R4.9 | 9 (3 E, 3 I, 3 A) | Assign to Me on an unassigned, non-final request; Start Work on an unassigned request also assigns it (the table's row 1); no agent picker; Take Over with a confirm step, recorded in History; otherwise only the assigned agent makes agent changes (403 `not_assignee`); the UI offers only the changes allowed now, and the server re-checks; no assignment on Closed requests (409 `request_in_final_state`) | [F04](../features/F04-work-a-request.md) |
| 5 Lifecycle Rules | R5.1 to R5.8 | 8 (3 E, 5 I) | The brief's table: every allowed (from, to, role) rule succeeds through UI and API; every other pair is rejected with nothing written (409 `invalid_transition` carrying `current_state`, `requested_state` and `allowed_next_states`); an unknown `to_state` is 422; a wrong actor is 403 (requesters act only on their own resolved requests, and agents never reopen); a stale state is 409 `stale_state`; rules defined once (`ServiceRequestState` plus `Lifecycle`); README table and Mermaid diagram | [F05](../features/F05-lifecycle-rules.md) |
| 6 History | R6.1 to R6.9 | 9 (4 E, 4 I, 1 A) | Exactly one entry per change, in the same transaction; actor, actor role, UTC server time, previous and new state, note; shown oldest first on the detail page and in the API; append-only (no routes, a model guard, SQLite triggers); creation and assignment in the same timeline; actor and time never come from input | [F06](../features/F06-history.md) |
| 7 REST API | R7.1 to R7.13 | 13 (8 E, 4 I, 1 S) | JSON for every `/api/*` response; list, view, create (201 with `Location`), change state (`POST /api/v1/requests/{id}/transitions`) and assign (`PUT .../assignee`, idempotent); 405 with `Allow`; each of the six example codes in a documented, tested case; one error envelope (`message`, `code`, `correlation_id`); 8-hour tokens; README API Reference | [F07](../features/F07-rest-api.md) |
| 8 Database | R8.1 to R8.7 | 7 (3 E, 3 I, 1 S) | SQLite file `database/database.sqlite`, in-memory SQLite for tests; portable SQL except the driver-guarded history triggers; migrations for `users`, `service_requests` and `history_entries`; one command seeds the demo accounts and 20 sample requests, repeatably, covering every state, category and priority; Mermaid ERD (S) | [F08](../features/F08-database.md) |
| 9 Automated Tests | R9.1 to R9.7 | 7 (3 E, 3 I, 1 S) | The three brief tests by name; further tests for 401, role 403s, validation, filters, assignment, the full transition matrix, history and the seeder; `composer test` offline with no `.env`; README Running the Tests; GitHub Actions on PHP 8.3, 8.4 and 8.5 (S) | [F09](../features/F09-automated-tests.md) |
| 10 README | R10.1 to R10.11 | 11 (6 E, 3 I, 2 S) | Quick start of at most three commands; Demo Accounts matching the seeder exactly; one-screen architecture overview; numbered assumptions; a section titled exactly "AI Usage" that meets section 5; prioritized improvements; API, test, lifecycle and status-code documentation; Brief Coverage table and Guided Tour (S) | [F10](../features/F10-readme.md) |

### General Requirements (RG.1 to RG.12)

| ID | Source (Verbatim) | Type | Acceptance Criterion | Spec |
|---|---|---|---|---|
| RG.1 | "a small web application" | E | A fresh clone set up per the README serves Sign In at `http://localhost:8000`; after sign-in the role's home page loads. | F10 |
| RG.2 | "with a database" | E | Data survives an application restart (SQLite file); detail in R8. | F08 |
| RG.3 | "a REST API" | E | With a valid token, the documented `/api/v1` endpoints return JSON resources with REST semantics; detail in R7. | F07 |
| RG.4 | "and a user interface" | E | Features 2 to 6 work end to end in the browser for both roles, with no API client or database tool. | F02 |
| RG.5 | "Requester: any campus user who submits requests and follows their progress" | E | A requester can submit requests and, for each own request, see the state, assigned agent and history. | F01 |
| RG.6 | "Agent: an IT staff member who works on requests" | E | An agent can open the Request Queue, assign a request to themselves, change its state and add notes. | F01 |
| RG.7 | "work those requests through to completion" | I | At least one final state (Closed) is reachable from New through allowed transitions. | F05 |
| RG.8 | "a simple internal tool" | I | Guests are redirected to Sign In from every page except Sign In, `/up` and static files; every API endpoint except `POST /api/v1/tokens` returns 401 without a token; there is no registration. | F01 |
| RG.9 | "staff, faculty and students" | A | All campus users are Requesters; no affiliation sub-roles (A-02). | F01 |
| RG.10 | "the Campus IT Service Request Tracker" | I | The exact product name appears in every page title, the page header and the README title. | F10 |
| RG.11 | "simple" and "small" | I | Features 1 to 10 are complete before any Stretch item; the README lists extras and omissions. | F10 |
| RG.12 | "My laptop will not connect to the Wi-Fi" or "I need access to a shared drive" | S | Seed data includes both examples word for word (SR-0020 and SR-0019). | F08 |

### Project Constraints (Not Required by the Brief, Binding on the Design)

These come from the project's own constraints, not the brief; the brief does not require them, but the design treats them as binding.

| ID | Source (Verbatim, from the Project Constraints) | Acceptance Criterion | Spec |
|---|---|---|---|
| RC.1 | "hash passwords with Argon2id (the default is bcrypt)" | Published `config/hashing.php` has `'driver' => 'argon2id'`; seeded hashes start with `$argon2id$`. | F01 |
| RC.2 | "set the encrypter cipher to AES-256-GCM (the default is AES-256-CBC)" | `config/app.php` `'cipher' => 'AES-256-GCM'`; `APP_KEY` generated at install, after the cipher change. | F01 |
| RC.3 | ".env is never committed; .env.example holds no secrets; APP_KEY is generated at install" | `.gitignore` covers `.env*` except `.env.example`; `.env.example` has an empty `APP_KEY` and no secret values; CI fails if `.env` is tracked. | F08 |
| RC.4 | "the demo seeder must refuse to run in production" | `DemoSeeder` throws outside `local` and `testing`, even with `--force`. | F08 |
| RC.5 | "unexpected failures show a generic message plus a correlation ID; details go only to server logs" | Web 500 page and API 500 JSON are generic and carry the correlation ID, whatever `APP_DEBUG` says; the log line carries the same ID and the stack trace. | F07 |
| RC.6 | "Expected, safe errors (validation, invalid transition, forbidden) must be clear and specific" | Validation, lifecycle and authorization errors use the exact copy in [04 API Design](04-api-design.md). | F05 |
| RC.7 | "No eval, exec or innerHTML without sanitization" | No Alpine, Livewire or Filament; no `eval`, `exec`, `new Function`, `innerHTML` or `{!! !!}`; Pest arch preset and CI greps enforce it. | F03 |
| RC.8 | "keep TLS verification on" | The app makes no outbound HTTP calls; no code disables certificate verification (a CI guard greps for TLS-disabling options); tests call `Http::preventStrayRequests()`. | F09 |
| RC.9 | "Use the framework's built-in, vetted mechanisms for the demo accounts" | Laravel session guard (`Auth::attempt`) for the web and Sanctum tokens for the API; no custom authentication or session code. | F01 |
| RC.10 | "obviously fictional people and reserved domains (example.com or .test)" | Seeds and factories use fictional names at `example.com`; no Canadian identifiers of any kind. | F08 |
| RC.11 | "target WCAG 2.1 AA" | Labelled fields, error summary, keyboard operation, visible focus, contrast at least 4.5:1 for text, 3:1 for input borders, focus indicators and the current-item bar, and 6:1 for state and priority badges (`contrast.php` checks every `@contrast` pairing in `public/css/tokens.css`), state never shown by colour alone, and a session time-out warning that lets the user stay signed in (WCAG 2.2.1, Level A; see [Wireframes](../wireframes/README.md)). | F03 |
| RC.12 | "Canadian English" | All copy follows the project's writing conventions (see [Wireframes](../wireframes/README.md)). | F10 |

## Interpretations and Assumptions

This is the README's Assumptions list, worded as it will appear there (in Sam's voice), with reasons; the README numbers the active items 1 to 25 in this order and does not print the IDs. A-01 was withdrawn on 2026-12-07, when Sam supplied the lifecycle table; A-05 and A-07 to A-13 were re-derived from the table, and A-24 to A-26 were added.

| ID | Assumption (README Wording) | Reason | Affects |
|---|---|---|---|
| A-01 | Withdrawn 2026-12-07 (Sam supplied the brief's lifecycle table, and the app implements it, so there is no provisional lifecycle to explain) | GAP-1 (resolved 2026-12-07) | F04, F05 |
| A-02 | Each user has exactly one role, Requester or Agent. Staff, faculty and students are all Requesters. Roles come from seeding here and from SSO group membership in production. | The brief names two roles | F01 |
| A-03 | Demo accounts are seeded. There is no registration, password reset or Remember Me. In production, sign-in would use UTORid (Shibboleth) or Microsoft Entra ID single sign-on. | "Seeded demo accounts"; internal tool | F01 |
| A-04 | Only requesters submit requests. Agents get 403, and there is no submitting on someone's behalf. | "A requester creates a request" | F02 |
| A-05 | Requests cannot be edited or deleted after submission, which keeps the history trustworthy. A request that is no longer needed is resolved with a note, then closed. | History integrity | F02, F06 |
| A-06 | Agents assign requests only to themselves. Taking over another agent's request is an explicit, recorded action. There is no unassign action in this version. | "assign a request to themselves" | F04 |
| A-07 | Where the lifecycle table says "Agent", I read it as the request's assigned agent. An agent who starts work on an unassigned request becomes its assigned agent, as the table says; to work on a request assigned to someone else, an agent takes it over first, and History records the handover. | One accountable person per request; the table's row 1 assigns the agent who starts work (D-07, which I confirmed on 2026-12-07) | F04, F05 |
| A-08 | Requesters act only on their own resolved requests: Confirm Resolution closes the request, and Reopen Request, which needs a reason, sends it back to the same agent. The table describes the requester's close as confirming that the issue is fixed, so the button says Confirm Resolution. | The table's rows 5 and 6 | F05 |
| A-09 | Notes are optional except a hold reason, resolution notes and a reason for reopening, which the table requires. Notes are at most 2,000 characters, and every note is visible to the requester. | The table names three required notes; the requester needs to know why | F05, F06 |
| A-10 | History records the submission, each assignment change and every state change, oldest first. Starting work on an unassigned request records two entries: the assignment, then the state change. Rejected attempts go to the application log, not to History. | "Record every state change" | F06 |
| A-11 | Closed is final, as the table says: no state or assignment changes. A follow-up is a new request. | The table: "Closed is final. No further changes are allowed." | F04, F05 |
| A-12 | Request numbers are shown as SR-0042, derived from the database id (at least four digits). URLs use the plain id. | Race-free and readable | F03 |
| A-13 | Lists show Submitted and Last Updated; the detail page adds Assigned, Resolved and Closed when they are set. Times are stored in UTC and shown in Toronto time. | "dates" is plural | F03 |
| A-14 | Title 5 to 120 characters, description 10 to 5,000, note up to 2,000. Text is trimmed and stored as plain text. | Bounded, readable input | F02 |
| A-15 | Status codes: 422 for invalid fields; 400 for malformed JSON or query parameters; 404 for a request you cannot see, including another requester's; 403 for a visible request your role or assignment does not allow; 409 for lifecycle, stale-page and assignment conflicts. | D-15, D-16, D-17 | F07 |
| A-16 | Requesters see agents' names but not their email addresses. Agents see requesters' names and email addresses. | Data minimization | F03 |
| A-17 | English only (Canadian English). | Scope | F10 |
| A-18 | Reviewers run the app locally with fictional data. There is no hosted demo, and the repository holds no secrets. | Demo-only credentials | F01, F08 |
| A-19 | API clients are scripts and tools such as curl or Postman. No browser application on another origin calls the API, so CORS stays closed. | Bearer-token API | F07 |
| A-20 | Sanctum stores a SHA-256 digest of each API token. It is a lookup digest of a long random token, not a password hash or encryption. Rate-limiter keys are HMAC-SHA-256 digests for the same reason, so the cache table holds neither MD5 values nor plain email or IP addresses. | Approved-crypto list names no lookup digest | F07 |
| A-21 | The interface uses U of T colours and type, but no U of T or UTSC logos. Trade Gothic Next, the U of T typeface, appears only where it is installed; everywhere else the app uses Arial, the brand's web fallback, because it loads no web fonts. | U of T style chosen for this project (Q-12, D-34); logo use needs IITS approval | F03 |
| A-22 | Notifications, comments, attachments, SLAs, admin screens and search are deliberately out of scope (see What I Would Improve with More Time). | "simple", "small" | F10 |
| A-23 | Requesters cannot reply inside the tracker. An agent who needs information contacts the requester directly; comments are listed under What I Would Improve with More Time. | Comments are out of scope | F05, F06 |
| A-24 | There is no way to cancel a request, because the brief's lifecycle has no Cancelled state. If a request is no longer needed, the requester tells IT support outside the tracker, and the agent who holds it, or for an unassigned request the agent who starts work on it, takes it through In Progress to Resolved with a note saying so. The requester can then confirm the resolution, or the agent closes it. | The table has no Cancelled state, and every other transition must be rejected | F04, F05 |
| A-25 | Agents cannot reopen a resolved request; only its requester can, with a reason, as the table says. An agent who finds that more work is needed asks the requester to reopen it. | The table gives Reopen to the requester only | F04, F05 |
| A-26 | An agent can close a resolved request for the requester once the requester has confirmed the fix outside the tracker, for example by phone or email, and the closing note can say so. The tracker cannot check that confirmation, so it does not ask for one, and the note is optional. | The table lets the requester or an agent close a resolved request, with the rule "Requester confirms the issue is fixed", and sets no note rule for it (DP-19) | F04, F05 |

## Open Questions

Sam answered Q-01 to Q-08, Q-10 and Q-12 on 2026-12-06; Q-09 and Q-11 keep their recommended defaults. Q-01 to Q-03 blocked milestone exits until then; none blocks now. On 2026-12-07 Sam supplied the lifecycle table, which answers Q-01 and Q-04; Sam's decisions of the same day settle Q-05 (the table's "Agent" is the assigned agent, D-07, plus row 1).

| ID | Question | Recommended Default | Affects | Blocking | Who Answers |
|---|---|---|---|---|---|
| Q-01 | What is the official lifecycle table: states, allowed transitions, who may perform each (requester, any agent, assigned agent) and which need a note? | Answered 2026-12-07: Sam supplied the table as a screenshot; it is transcribed under [The Brief](#lifecycle-table-supplied-2026-12-07), and M1 implements it directly (D-05), so the provisional lifecycle is never built | GAP-1 list | No | Sam or the brief's author |
| Q-02 | What does section 5 require or restrict about AI use during the build and its disclosure? | Answered 2026-12-06: section 5 cannot be obtained, so the default stands: an AI-assisted build, fully disclosed via the [AI usage log](../ai-usage-log.md); brief tests hand-written; the fixture drafted by an isolated agent and reviewed line by line by Sam (Sam's choice, 2026-12-07) | README AI Usage; the way M1 to M5 are carried out | No longer | Sam (paste section 5) |
| Q-03 | Do sections 1, 3 and 4 set a time box, a stack, a submission format, evaluation criteria or hosting? | Answered 2026-12-06: the sections cannot be obtained; Sam confirmed the GAP-3 defaults, with about 30 hours or more available | D-01, D-02, D-28, scope tiers, cut line, milestone hours | No longer | Sam (paste the sections) |
| Q-04 | If the official table is silent on actors, may requesters cancel, confirm a resolution and reopen their own requests? | Answered 2026-12-07 by the table: requesters confirm and reopen their own resolved requests only; there is no cancellation (A-24) | Requester detail actions, two lifecycle rules, seeds, tests | No | Sam or the brief's author |
| Q-05 | May any agent change a request's state, or only the assigned agent? | Answered 2026-12-06: only the assigned agent, with explicit Take Over (D-07). Confirmed by Sam on 2026-12-07, reading the table's "Agent" as the assigned agent, plus its row 1: an agent who starts work on an unassigned New request becomes its assigned agent; Take Over stays for a request assigned to someone else | `not_assignee` rule, agent actions, tests | No | Sam or the brief's author |
| Q-06 | Status-code style: 422 or 400 for invalid fields; 404 or 403 for another requester's request? | Answered 2026-12-06: 422 and 404 (D-15, D-16), each a one-line switch | API error contract, about 60 assertions, README Status Codes | No | Sam |
| Q-07 | Is a Laravel 13 + Blade build without Filament, Livewire or Node acceptable for this submission? | Answered 2026-12-06: yes (D-01, D-02) | Whole front end and test style | No | Sam |
| Q-08 | May Sam contact the brief's author with questions? | Answered 2026-12-06: no, so the note "Campus IT Service Request Tracker \| A Few Clarifying Questions" ([below](#clarifying-questions-for-the-briefs-author)) is not sent | Speed of resolving Q-01 to Q-05 | No | Sam |
| Q-09 | How is the work submitted: repository visibility, reviewer access, deadline, whether to include the `docs/` planning folder? | Private GitHub repository shared with the reviewers (Sam confirmed this part on 2026-12-06, with Q-03); curated `docs/` included; no licence file; two or three README screenshots | M6 checklist, README links | No | Sam |
| Q-10 | Is the local-only Demo Accounts panel acceptable, given it puts the demo passwords in the Sign In page HTML? | Answered 2026-12-06: yes, behind two guards (D-24) | Sign In screen, two tests | No | Sam |
| Q-11 | How should error pages name IITS support? | "IT support" (generic; no invented phone numbers or email addresses) | Error page copy, 500 messages | No | Sam (IITS naming) |
| Q-12 | Neutral or U of T-inspired visual style, and are there approved IITS brand assets? | Answered 2026-12-06: the U of T design tokens and uoft-brand skill from the Call Stipends project (`public/css/tokens.css`, D-34). There are still no approved IITS brand assets, so there are no logos (A-21) | CSS tokens, mockups | No | Sam |

## Design Points to Settle During the Build

The independent document reviews found these smaller gaps and contradictions inside the design itself. None blocks M0, and none needs the brief's author. Each has a proposed resolution that the build follows unless Sam decides otherwise, settled by the milestone shown. The DP IDs are new in this review; they do not appear elsewhere in the design. DP-18 and DP-19 come from applying the official table on 2026-12-07.

| ID | Design Point | Where It Arises | Proposed Resolution | Settle By |
|---|---|---|---|---|
| DP-01 | If the official table has an "Assigned" state, recording Assign to Me as one `state_changed` entry with the agent columns filled would break the event-type rules, the T-036 replay invariant and the history sentences | [03](03-domain-and-data-design.md#start-work-and-assignment-rule-1), [F05](../features/F05-lifecycle-rules.md#open-questions-and-assumptions), [F06](../features/F06-history.md#open-questions-and-assumptions) | Write two entries in the same transaction: `assignee_changed`, then `state_changed` (New to Assigned). The event rules and the invariant stay as they are | Settled 2026-12-07: the official table has no Assigned state, but rule 1's assignment uses this pattern (two entries, `assignee_changed` then `state_changed` New to In Progress); the event rules and the T-036 invariant stay as they are |
| DP-02 | Descriptions have CRLF normalized to LF but notes do not, so web notes count line breaks twice against `max:2000`; R6.3 says notes are kept "as typed" while notes are trimmed | [F06](../features/F06-history.md#open-questions-and-assumptions), [04](04-api-design.md) | Trim notes and normalize CRLF to LF before validation, exactly as for descriptions; read R6.3's "as typed" as "as typed, after trimming" | Built as proposed. M1: `AssignServiceRequest` and `TransitionServiceRequest` trim notes and treat a blank note as missing (stored as null, so a required note is refused). M3: the Form Requests normalize CRLF to LF in notes before validation, as in descriptions (the `NormalizesLineBreaks` trait), so a web note counts each line break once; M4's web Form Requests do the same in their own `prepareForValidation()` |
| DP-03 | The title rules have no `bail`, so a non-string title can show three messages at once | [F02](../features/F02-submit-a-request.md#open-questions-and-assumptions), [04](04-api-design.md) | Add `bail` to the title and description rules so only the first failure is reported | Built in M3 as proposed (the Form Requests arrived with M3): `bail` leads the title and description rules, and both note rules, so a title sent as an array, a number or a boolean gets only "Title must be text." ([Submit a Request](04-api-design.md#submit-a-request)). Since 2026-12-07 the web Form Requests inherit these rules, so both channels bail |
| DP-04 | History of creation and assignment is a Should extra in the scope, but T-040, T-042 and T-100 test it at Must tier, and the T-036 invariants assume the `created` entry exists | [02](02-project-plan.md), [F06](../features/F06-history.md#open-questions-and-assumptions) | Promote both entry types to Must; they cost little and the invariants depend on them | Built in M1 as proposed: `SubmitServiceRequest` writes the `created` entry and every assignment writes an `assignee_changed` entry, each in the change's transaction |
| DP-05 | The design does not say where the `service_request.submitted` log event (SD-21) is written | [F02](../features/F02-submit-a-request.md#open-questions-and-assumptions), [05](05-security-and-privacy-design.md) | Log it in `SubmitServiceRequest` after the transaction commits, the same way transitions are logged | Built in M1 as proposed: `SubmitServiceRequest` logs `service_request.submitted` (ids only) through `DB::afterCommit()` |
| DP-06 | The `not_assignee` error example carries `assigned_agent`, but D-17 lists that extension only for `already_assigned` | [04](04-api-design.md#error-envelope), [F04](../features/F04-work-a-request.md#open-questions-and-assumptions) | Include `assigned_agent` (name only; `null` when unassigned) on `not_assignee` as well, and add it to D-17's list | Built in M1 as proposed: `NotAssignedAgentException` carries `assigned_agent` (`{id, name, role}` without `email`, as in the [Error Envelope](04-api-design.md#error-envelope); null when unassigned), rendered by the M3 error envelope |
| DP-07 | The assignment outcomes in 03 omit the 422 step that the precedence chain in 04 includes | [03](03-domain-and-data-design.md#assignment-rules), [04](04-api-design.md#precedence-first-failure-wins) | Treat the precedence chain in 04 as authoritative and align 03 | Settled in M3 as proposed: 03's [Assignment Rules](03-domain-and-data-design.md#assignment-rules) place the 422 between rows 1 and 2, and the build follows 04's chain (403, then 422, then the final state, the no-op and `already_assigned`), which T-030 checks |
| DP-08 | Every assignment form posts a hidden `form_id`, yet Assign to Me "posts nothing else" and no id is named for it | [F04](../features/F04-work-a-request.md#open-questions-and-assumptions), [S6](../wireframes/S6-request-detail-agent.md) | Assign to Me posts only `form_id`, with the value `assign-to-me`; "nothing else" means no note and no `take_over_from` | Settled in M4 as proposed: the Assign to Me form posts only `form_id` `assign-to-me` (with `_method` and the CSRF token), which T-146 checks |
| DP-09 | On Closed requests, it is unclear whether "No further changes can be made." sits under an Actions heading | [S4](../wireframes/S4-request-detail-requester.md), [S6](../wireframes/S6-request-detail-agent.md) | No Actions heading on final requests; the notice sits in the status block | Settled 2026-12-08: Sam chose the proposal. On a final (Closed) request neither role gets an Actions section, and the status line alone carries the notice: the agent's reads "This request is closed. No further changes can be made.", and the requester's keeps its own line. M4 had given agents an Actions section holding only the final-state notice, so they read the sentence twice; the code follows the [S6](../wireframes/S6-request-detail-agent.md#states) wireframe as now written |
| DP-10 | M2 says the Sign In view uses the "minimal layout", which is reserved for the 500 and 503 pages because it makes no session calls | [S1](../wireframes/S1-sign-in.md), [07](07-milestones.md) | Sign In uses the main layout without navigation; `layouts/minimal` stays reserved for 500 and 503 | Settled 2026-12-07: Sam chose `layouts/minimal` for Sign In, as built ("Minimal layout is perfect for now"), instead of the proposal. M2 shipped a self-contained Sign In view on neither layout; the M4 foundation's layouts follow M2's task: `layouts/minimal` names Sign In, 500 and 503, and makes no session calls itself (a page that shows messages, such as Sign In, supplies its own message block). M4 moved the Sign In view onto it |
| DP-11 | The list summary line has no singular form, so one result reads "1 requests" | [S2](../wireframes/S2-my-requests.md), [S5](../wireframes/S5-request-queue.md) | Pluralize the summary line ("1 request", "15 requests") | Built in M4 as proposed: "Showing 1 to 1 of 1 request" for a list of one |
| DP-12 | S2 details the design leaves open: maximum width, a page number past the end, pagination with a single page, and whether requesters get any filters | [S2](../wireframes/S2-my-requests.md) | 72rem, as on S5; past the end shows the empty state with a link to page 1; hide pagination when there is only one page; no filters on S2 in this version (the API's `state` filter still works for requesters) | Built in M4 as proposed, except that past the end links to the list's last page, not page 1, with the heading "No Requests on This Page" ([S2](../wireframes/S2-my-requests.md#states)); the web ignores a requester's `?state` and `?assigned` |
| DP-13 | Double-submit protection on New Request (`submit-once.js`) is a Should with no milestone task or test | [F02](../features/F02-submit-a-request.md#open-questions-and-assumptions), [07](07-milestones.md) | Add it to M4 as a Should task and to the probe list as a manual check; the server-side `Idempotency-Key` stays Stretch | Built in the M4 foundation as proposed: `submit-once.js` guards every POST form (an M4 task), and probe 9 covers a double-clicked button |
| DP-14 | D-05's rationale says removing requester rights deletes the six requester seed stories, while the drop-in procedure updates them | [02](02-project-plan.md), [03](03-domain-and-data-design.md#sample-requests), [F08](../features/F08-database.md#open-questions-and-assumptions) | Follow the drop-in procedure: update the six seed paths so the 20 seeded requests still cover every state | Settled 2026-12-07: the drop-in was applied before M1; the seed paths were re-derived, and the 20 requests still cover every state ([Sample Requests](03-domain-and-data-design.md#sample-requests)) |
| DP-15 | The README notice that Docker listens on 127.0.0.1 has no variant for when Docker does not ship, and Docker is the first item the cut line drops | [F08](../features/F08-database.md#open-questions-and-assumptions), [F10](../features/F10-readme.md) | Show that sentence only if the Docker path ships | Settled in M5 (2026-12-08): the Docker path shipped, and on its one run `docker-smoke` checked that the image publishes the port on 127.0.0.1 only (Sam removed the job the same day; `compose.yaml` still publishes `127.0.0.1:8000:8000`), so the README notice keeps its Docker clause |
| DP-16 | `prohibitDestructiveCommands` (refusing commands such as `migrate:fresh` in production) has no test, and T-105 does not cover `POST` on the history URL | [F08](../features/F08-database.md#open-questions-and-assumptions), [F06](../features/F06-history.md#open-questions-and-assumptions) | Add one small test for each, or record them as configuration-only checks in 06 | Settled in M5 (2026-12-08): T-112's 405 dataset includes `POST` on the history URL (since M3), and T-105's row names it; T-178 now checks that in production `prohibitDestructiveCommands` refuses `db:wipe` and the migrate commands that drop or roll back tables, reading the switch rather than running them |
| DP-17 | Under the minimal fallback (a time box under 10 hours): how an In Progress request keeps an assigned agent once any agent may act, and how the seeds are re-derived | 03 (Minimal Fallback, withdrawn), [F08](../features/F08-database.md#open-questions-and-assumptions) | Only if that tier is used: Start Work assigns the acting agent when the request is unassigned, and the seeds are rebuilt for the minimal lifecycle | Withdrawn 2026-12-07 (the Minimal Fallback was withdrawn: a reduced lifecycle would break brief feature 5; its proposed resolution, Start Work assigning the acting agent, is now the table's row 1) |
| DP-18 | Requesters now have no action in New, In Progress or On Hold, and the design does not say whether S4 should tell them how to withdraw a request they no longer need | [S4](../wireframes/S4-request-detail-requester.md), A-24 | No hint and no Actions section in those states; the README assumption explains that IT resolves such a request with a note | Built in M4 as proposed: S4 shows Actions only when the requester has an action; the README assumption came with M5's Assumptions list (2026-12-08) |
| DP-19 | The table's row 5 lets the requester or an agent close a resolved request, with the rule "Requester confirms the issue is fixed". The design must say whether that rule also limits an agent's Close Request (close only once the requester has confirmed, in or outside the tracker) or whether an agent may close without it, for example a duplicate or a requester who never replies, and whether the agent's close needs a required note | [03](03-domain-and-data-design.md#transition-rules), A-26 | The rule limits it: the agent closes once the requester has confirmed outside the tracker (A-26). The tracker cannot check the confirmation, so it does not try, and the closing note stays optional because row 5 sets no note rule. The seeded agent closes (SR-0003, SR-0011) record a confirmation, so they fit either reading | M1 built the proposed default (no confirmation check; closing note optional), and Sam confirmed it as built on 2026-12-08 |

## Brief Coverage at a Glance

Where each feature is designed and built, and its key tests; the README's Brief Coverage table (R10.10) grows from this one. Every E requirement has a Must test except the README prose items (RG.1, R10.1, R10.3 to R10.6), which are manual or `readme-smoke` checks.

| Brief Feature | Design Home | Milestone | Key Tests |
|---|---|---|---|
| 1 Sign-In and Roles | [03](03-domain-and-data-design.md) roles \| [05](05-security-and-privacy-design.md) sign-in security \| [S1](../wireframes/S1-sign-in.md) | M2 (tokens M3, UI M4) | T-130, T-131, T-070, T-073, T-160 |
| 2 Submit a Request | [04](04-api-design.md) validation \| [S3](../wireframes/S3-new-request.md) | M1, M3, M4 | T-050, T-053, T-056, T-138, T-140 |
| 3 View Requests | [03](03-domain-and-data-design.md) visibility \| [04](04-api-design.md) filters \| [S2](../wireframes/S2-my-requests.md) \| [S5](../wireframes/S5-request-queue.md) | M1, M3, M4 | T-003, T-085, T-087, T-136, T-142 |
| 4 Work a Request | [03](03-domain-and-data-design.md) assignment \| [S6](../wireframes/S6-request-detail-agent.md) \| [S7](../wireframes/S7-confirm-steps.md) | M1, M3, M4 | T-040, T-042, T-021, T-146, T-195 |
| 5 Lifecycle Rules | [03](03-domain-and-data-design.md) lifecycle \| [04](04-api-design.md) rejection messages | M1, M3, M4 | T-001, T-002, T-013, T-020, T-025 |
| 6 History | [03](03-domain-and-data-design.md) history | M1, M2, M3, M4 | T-100, T-102, T-103, T-106, T-149 |
| 7 REST API | [04](04-api-design.md) | M3 (`/meta` and OpenAPI in the post-Must queue) | T-110, T-114, T-115, T-117, T-062 |
| 8 Database | [03](03-domain-and-data-design.md) data model and seeds | M0, M1, M2 (ERD in M5) | T-107, T-160, T-162, T-164, T-168 |
| 9 Automated Tests | [06](06-test-strategy.md) | M0 (`composer test`, CI); brief tests M3 and M4 | T-001 to T-006 |
| 10 README | [02](02-project-plan.md) README plan | Skeleton in M0, a section per milestone, complete in M5 | T-165, T-166, T-167 |

## Clarifying Questions for the Brief's Author

**Not sent.** Sam cannot contact the brief's author (Q-08, answered 2026-12-06), so this note stays here for reference only. It covers Q-01, Q-04, Q-05, Q-02, Q-03 and Q-09, in that order. The lifecycle table, supplied on 2026-12-07, answers questions 1 and 2; Sam's decisions of that day answer question 3 and question 1's choice between any agent and the assigned agent.

> **Subject:** Campus IT Service Request Tracker | A Few Clarifying Questions
>
> Hello,
>
> Thank you for sending the brief. Before I start building, I would like to confirm a few points so the work matches what you expect.
>
> 1. **Lifecycle table.** Features 4 and 5 refer to a table of allowed state transitions, but it did not come through in my copy. Could you share it, including who may perform each transition (the requester, any agent or the assigned agent) and which transitions need a note?
> 2. **Requester actions.** If the table does not say who performs a transition, may requesters cancel their own request, confirm a resolution or reopen a resolved request?
> 3. **Assignment.** May any agent change a request's state, or only the agent it is assigned to? May an agent take over a request that is already assigned to someone else?
> 4. **AI usage.** Feature 10 refers to section 5 for the AI Usage section. Could you share it, along with any guidance on how AI tools may be used during the build?
> 5. **Other sections.** My copy moves from the introduction straight to section 2. Do sections 1, 3 and 4 set a time expectation, a required stack, a submission format, evaluation criteria or hosting? I am planning PHP 8.3 with Laravel 13 and SQLite, run locally.
> 6. **Submission.** How and by when should I share the work, and with whom? I plan a private GitHub repository. Would you like the planning documents in `docs/` included?
>
> If any of these are deliberately left open, I am happy to make reasonable assumptions and document them in the README.
>
> Thank you,
>
> Sam
