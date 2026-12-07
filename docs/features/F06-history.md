# F06 | History

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Milestones:** M1 to M4 | **Requirements:** R6.1 to R6.9

> **Settled 2026-12-06:** D-05 (provisional lifecycle) | D-15 (422 for invalid fields) | D-16 (404 for another requester's request) | Q-01 (official lifecycle table) | Q-03 (time box)

## In Short

- Every submission, assignment change and successful state change writes exactly one history entry in the same transaction; no-ops and rejected attempts write nothing (D-09).
- Each entry records the actor and their role at the time, the UTC server time, the previous and new state or agent, and any note.
- History is append-only: a model guard, SQLite triggers, `restrictOnDelete()` foreign keys and no route that changes it (405).
- Anyone who can view a request sees its whole history, oldest first, notes included, on the detail pages and in the API.
- The event types do not depend on the lifecycle; the states, required notes and seeded paths inside entries are provisional (D-05). Home: [History](../plans-and-milestones/03-domain-and-data-design.md#history).
- Brief test T-001 asserts the entry a valid transition writes; [F05](F05-lifecycle-rules.md#the-two-brief-tests) spells it out.

## The Brief Says

> | # | Feature | Expectations |
> |---|---|---|
> | 6 | History | Record every state change: who made it, when, the previous and new state, and any note. Show this history on the request. |

## What It Means

- **"Every state change":** every successful change from the web UI, the API or the seeder; rejected attempts are logged as `domain.rejected`, never written to History (A-10).
- **"Who made it, when, the previous and new state":** the acting user and a snapshot of their role, the application clock (never input, R6.8), and state codes shown with their labels.
- **"Any note":** free text on a state or assignment change, optional unless a provisional rule requires it (A-09), and always visible to the requester.
- **Beyond the wording:** submission and assignment changes share the timeline (R6.7, D-09), so the story is complete and replayable; scope lists this among the [Should extras](../plans-and-milestones/02-project-plan.md#in-should).
- **Not included:** editing or deleting entries (requests are cancelled, never deleted: A-05), internal notes, replies and comments (A-23), and hash-chained history.

## User Stories

- As a requester, I want to see who changed my request, when and why, so that I know where it stands without contacting IT.
- As an agent, I want the full path of a request, handoffs and notes included, so that I can pick up work another agent started.
- As an agent, I want a history nobody can edit or delete, so that the record can be trusted later.
- As an API client, I want the history in the request and on its own endpoint, with codes and labels, so that I can show the timeline without parsing sentences.

## Requirements and Acceptance Criteria

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Types: E explicit | I implicit | A assumption (in the README's Assumptions list as A-10).

| ID | Source (Verbatim) | Type | Acceptance Criterion | Tests |
|---|---|---|---|---|
| R6.1 | "Record every state change" | E | Every successful change (UI, API, seeder) writes exactly one history entry in the same transaction; if either write fails, neither is saved. | T-001, T-032, T-034 |
| R6.2 | "who made it, when, the previous and new state" | E | Entries store actor, actor role, UTC server time, previous and new state; the UI shows "Avery Agent \| Agent \| 6 Dec 2026, 2:30 p.m." and "Changed the state from In Progress to Resolved." | T-001, T-103, T-149 |
| R6.3 | "and any note" | E | A submitted note is stored and shown as typed (escaped, line breaks kept); notes the lifecycle requires are enforced on the server (422). | T-001, T-015, T-025, T-026, T-027, T-103, T-147 |
| R6.4 | "Show this history on the request" | E | The detail page's History section lists every entry, oldest first, for anyone allowed to view the request. | T-004, T-102, T-104, T-149, T-182 |
| R6.5 | (API parity) | I | `GET /api/v1/requests/{id}` embeds `history` with the same fields; `GET /api/v1/requests/{id}/history` returns it alone. | T-102, T-103, T-104 |
| R6.6 | (integrity) | I | History cannot be edited or deleted: no routes (405), a model guard, SQLite triggers. | T-105, T-106, T-107 |
| R6.7 | (what's included) | A | Creation and assignment changes appear in the same timeline as state changes, labelled by event. | T-040, T-042, T-100, T-101 |
| R6.8 | (integrity) | I | Actor and time come from the server (signed-in user, application clock), never from input. | T-001, T-103 |
| R6.9 | (seed data) | I | For every seeded request, the newest state-bearing entry's new state equals the current state, and timestamps are in order. | T-036, T-164 |

### Acceptance Scenarios

- **R6.3:** Given Riley Requester's Resolved request, when Riley reopens it with a whitespace-only note, then 422 on `note` ("Enter a note explaining what is still not working.") and nothing is written.
- **R6.4:** Given Avery Agent resolved Riley's request with a note, when Riley opens the detail page or `GET .../history`, then every entry appears oldest first, the note included, with Avery's name but never Avery's email (T-104, T-149).
- **R6.8:** Given the clock at `2026-12-01 14:05:00` UTC, when Avery's change succeeds, then the entry has actor Avery, `actor_role` `agent` and `created_at` `2026-12-01T14:05:00Z`, equal to the request's `updated_at` (T-001); a `created_at` sent in the body is ignored.

## Rules and Behaviour

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

### What Writes an Entry

Only the three actions write entries, inside the transaction of the change they record; columns not named stay null ([Event Types](../plans-and-milestones/03-domain-and-data-design.md#event-types)).

- `created` (`SubmitServiceRequest`): `to_state` `new` (the provisional `Lifecycle::initialState()`), actor the requester, no note.
- `assignee_changed` (`AssignServiceRequest`, Assign to Me or Take Over): `from_agent_id` the previous agent or null, `to_agent_id` the caller, optional note.
- `state_changed` (`TransitionServiceRequest`): `from_state`, `to_state`, the note as submitted, actor the requester or agent who acted.

`DemoSeeder` replays these actions path by path under `Date::setTestNow($at)`, so an illegal seeded path fails loudly (R6.9; [Sample Requests](../plans-and-milestones/03-domain-and-data-design.md#sample-requests)).

### One Transaction, One Clock

In `DB::transaction(..., attempts: 3)` each action writes the change (by compare-and-swap for assignments and transitions), then the entry; if either write fails, neither is saved. One `$now = now()` per command feeds the request's timestamps and the entry's `created_at`. Actors arrive as `User` and only documented fields are read, so no client sets the actor or the time. No-ops (assigning yourself again, T-041) and rejections (403, 409, 422) write nothing; a double submit leaves one entry (T-032).

### Append-Only in Layers (R6.6)

The query builder bypasses model guards, so the layers back each other up (D-09, SD-25):

| Layer | Mechanism | Test |
|---|---|---|
| Model | `HistoryEntry::booted()` listeners on `updating` and `deleting` throw `LogicException('History entries are append-only.')`; `const UPDATED_AT = null` | T-106 |
| Routes | No route updates or deletes history (405) | T-105 |
| Database | SQLite-only triggers `history_entries_block_update` and `history_entries_block_delete` | T-107 |
| Foreign keys | `restrictOnDelete()`: a request with history cannot be deleted | T-169 |

Tests use `RefreshDatabase`, never `DatabaseTruncation` (Laravel truncates SQLite with `DELETE FROM`, which the trigger blocks). The README's production note: on MySQL or PostgreSQL the application's database user gets only `SELECT` and `INSERT` on `history_entries` ([Immutability](../plans-and-milestones/03-domain-and-data-design.md#immutability)).

### Visibility and Ordering

Anyone who can view the request sees every entry and note (no internal notes; agent-facing note fields say the requester can see them), with agent names but never agent emails; another requester gets 404 (D-16). Order is `ORDER BY created_at, id` everywhere: oldest first, same-second entries in insertion order ([Visibility](../plans-and-milestones/03-domain-and-data-design.md#visibility)).

### Notes and Labels

Notes are plain text, trimmed but otherwise as typed, up to 2,000 characters, line breaks kept, escaped on output with `white-space: pre-wrap` (SD-14). `TransitionServiceRequest` enforces required notes (422 on `note`). Labels resolve through `ServiceRequestState::tryFrom($code)?->label() ?? $code`, so retired codes still render.

### If the Official Table Ever Turns Up

Event types, fields and guarantees stay; the recorded states, the `created` initial state, the note rules and the seeded paths follow the table. An official "Assigned" state would record Assign to Me as one `state_changed` entry with the agent columns filled ([open point](#open-questions-and-assumptions)).

## Screens and Copy

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

History closes both detail pages, [S4](../wireframes/S4-request-detail-requester.md) (its wireframe shows SR-0013) and [S6](../wireframes/S6-request-detail-agent.md). Copy home: [Display Copy (Web)](../plans-and-milestones/03-domain-and-data-design.md#display-copy-web).

| Element | Copy | Case |
|---|---|---|
| Section heading (H2) | History | Title Case |
| Count line | "1 entry, oldest first" or ":count entries, oldest first" | Sentence case |
| Meta line, per entry | ":name \| :role \| :time", for example "Avery Agent \| Agent \| 6 Dec 2026, 2:30 p.m." (`:role` is the snapshot `actor_role` label) | n/a |
| `created` | "Submitted the request in the :state state." ("Submitted the request in the New state.") | Sentence case |
| `state_changed` | "Changed the state from :from to :to." | Sentence case |
| `assignee_changed`, from none | "Assigned the request to themselves." | Sentence case |
| `assignee_changed`, from another agent | "Took over the request from :previous." | Sentence case |
| Note label | Note | Title Case |

- **Markup:** an `<ol>`; `<x-meta>` makes screen readers hear "Avery Agent, Agent, 6 Dec 2026, 2:30 p.m."; `<x-time>` renders Toronto time inside `<time datetime="...Z">` ([Display Format](../plans-and-milestones/03-domain-and-data-design.md#display-format)); sentences use words, never arrow glyphs.
- **Latest Note:** the status block repeats the note of the entry that set the current state, under "Latest Note" with the meta line ":name | :time".

## API

- **`GET /api/v1/requests/{id}/history`** (owner or agent): 200 with the entries alone in `{"data": ...}`, unpaginated, oldest first; 401; 404 `request_not_found`; 405 `method_not_allowed` with `Allow: GET, HEAD` for `POST`, `PUT`, `PATCH` and `DELETE`.
- **Embedded:** single-request responses (view, create, assign, transition) carry `history`, equal to the endpoint's list (T-104); list items omit it.
- **Entry fields:** `id`, `event`, `actor` (`{id, name, role}`), `actor_role`, `from_state`, `from_state_label`, `to_state`, `to_state_label`, `from_agent`, `to_agent` (each `{id, name, role}` or null), `note`, `created_at` (UTC with `Z`). `event` and `actor_role` are codes only; history users never carry `email`.

Example and contract: [Request Representation](../plans-and-milestones/04-api-design.md#request-representation) | [F07 REST API](F07-rest-api.md).

## Data

- **`history_entries`:** `id`, `service_request_id`, `event`, `actor_id`, `actor_role`, `from_state`, `to_state`, `from_agent_id`, `to_agent_id`, `note` and `created_at`, with no `updated_at`; the index `history_entries_service_request_id_created_at_id_index` serves the ordering. Types: [History Entries](../plans-and-milestones/03-domain-and-data-design.md#history-entries).
- **Migrations:** `*_create_history_entries_table.php`, then `*_add_history_entries_append_only_triggers.php` (SQLite only; `down()` drops the triggers); all migrations roll back cleanly (T-168).
- **Code:** `HistoryEntry`, `ServiceRequest::history()`, `HistoryEvent` and `HistoryEntryResource`. `HistoryEntryFactory` is for unit tests only; feature tests build history through the actions.

## Validation and Errors

Home: [Change State](../plans-and-milestones/04-api-design.md#change-state) and [Assignment](../plans-and-milestones/04-api-design.md#assignment).

| Field | Rules | Messages |
|---|---|---|
| `note` (`StoreTransitionRequest`, `UpdateAssigneeRequest`) | `nullable`, `string`, `max:2000`, `not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u` | "Note must be text." \| "Note must be 2,000 characters or fewer." \| "Remove unsupported characters from the note." |

Input is trimmed and empty strings become null; tabs and line breaks pass the character rule. Failures are 422 `validation_failed` (D-15), top-level message "1 field is invalid: :list." or ":count fields are invalid: :list."; on the web, the form named by `form_id` shows it ([Where Messages Appear](../plans-and-milestones/04-api-design.md#where-messages-appear)). Required-note messages (provisional): [F05 Validation and Errors](F05-lifecycle-rules.md#validation-and-errors).

| Code (Status) | Message on the History Endpoint |
|---|---|
| `request_not_found` (404) | "Request not found." (another requester's request gets the body of a missing id, apart from `correlation_id`) |
| `method_not_allowed` (405) | "The :method method is not allowed here. Allowed methods: :allowed.", for example "The DELETE method is not allowed here. Allowed methods: GET \| HEAD." |

A failing history insert rolls the change back and returns the generic 500 with a reference; the log carries the correlation ID, never the note (T-117, [Errors and Logging](../plans-and-milestones/05-security-and-privacy-design.md#errors-and-logging)).

## Edge Cases

- **Same-second entries:** `id` breaks the tie, so insertion order holds (T-102).
- **The repeated November hour:** two entries can both read "1 Nov 2026, 1:30 a.m." (EDT, then EST) and still list in true order, because sorting uses stored UTC values (T-182).
- **Lost race:** a compare-and-swap that matches no row rolls back and writes no entry (T-033).
- **Blank optional note:** empty or whitespace-only becomes null, so no Note paragraph shows.
- **Hostile text:** `<script>alert(1)</script>` in a note shows as text in History (T-150).
- **Deleting a request or a user:** refused by the foreign keys (T-169); requests are cancelled instead (A-05).

## Tests

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

`composer test -- --group=f6` runs this feature's tests. Catalogue: [06 Test Strategy](../plans-and-milestones/06-test-strategy.md#history-t-100-to-t-107).

### The Brief Test in This Feature

**T-001 `a valid transition succeeds`** (brief test; API; Must, M3; groups `brief`, `f4`, `f5`, `f6`, `f9`), spelled out in [F05](F05-lifecycle-rules.md#the-two-brief-tests), proves R6.1, R6.2, R6.3 and R6.8 through its history assertions: exactly one new entry, `event` `state_changed`, `from_state` `in_progress`, `to_state` `resolved`, actor Avery, `actor_role` `agent`, `note` "Replaced the network card." (trimmed), `created_at` `2026-12-01T14:05:00Z`, last in `data.history`; a fresh `GET` agrees.

The other brief tests check that History stays unchanged: T-002 after each rejection, and T-003 after Robin's attempts on Riley's request, which include `GET .../history` (404). Web twin T-004 shows the note in History.

### Other Tests

- **Must, M1:** T-106 model guard: `update()` and `delete()` throw.
- **Must, M3:** T-100 creation recorded (no previous state, then New, by the requester) | T-102 oldest first, `id` tie-break | T-103 every field exposed | T-104 the owner reads agent notes; `GET .../history` equals the embedded list | T-025 required notes, 422 | T-040 Assign to Me entry | T-042 Take Over entry.
- **Must, M4:** T-149 History on the page: oldest first, actor, role, Toronto time, sentence, note.
- **Should:** T-015 note rules match the fixture | T-034 atomicity | T-036 invariants | T-107 SQLite triggers (all M1) | T-164 seeded paths (M2) | T-026 optional notes stored as null | T-027 note length | T-032 double submit, one entry | T-101 assignment entries | T-105 `PUT`, `PATCH`, `DELETE` → 405 (all M3) | T-147 required note in the browser (M4).
- **Could:** T-182 order across the fall-back hour (M4).
- **PROVISIONAL:** T-015, T-025, T-026, T-036, T-100, T-102, T-147 and T-164, plus T-001 and T-004.
- **Owned elsewhere, asserting history:** T-033 and T-037 (F05) | T-041 and T-146 (F04) | T-051 and T-117 (F07) | T-150 (F03) | T-168 and T-169 (F08).

## Open Questions and Assumptions

- **Q-01** (answered 2026-12-06): the official table cannot be obtained, so the provisional lifecycle sets the states recorded in `state_changed` entries, the initial state in `created`, the required notes and the seeded paths.
- **Q-03** (answered 2026-12-06): Sam has about 30 hours or more, so `/history` stays; only under a 10-hour time box would it be dropped and T-003 skip its `/history` call ([Under 10 Hours](../plans-and-milestones/02-project-plan.md#under-10-hours)).
- **Q-06** (answered 2026-12-06): 422 for invalid notes (D-15) and 404 for another requester's history (D-16), each a one-line switch.
- **Assumptions:** A-05, A-09 (provisional), A-10 and A-23; related: A-13, A-14 and A-16. Wording: [01 Requirements Review](../plans-and-milestones/01-requirements-review.md#interpretations-and-assumptions).
- **Not yet settled (no ID), for Sam:**
  - **Line breaks in notes:** only the description normalizes CRLF to LF; browsers submit textarea line breaks as CRLF, so a web note counts each one twice against `max:2000` and differs from an API note.
  - **An official "Assigned" state:** its `state_changed` entry with agent columns breaks the T-036 invariant that replaying `assignee_changed` entries gives `assigned_agent_id`, and no History sentence covers it.
  - **T-105** lists `PUT`, `PATCH` and `DELETE`; `POST` on `/history` is also a documented 405, with no test.
  - **Tiering:** R6.7 is an assumption and the scope lists creation and assignment history among the Should extras, yet T-100, T-040 and T-042 are Must, and the T-036 invariants assume the `created` entry always exists.
  - **Wording:** R6.3 says notes are stored and shown "as typed", while the field rules and T-001 trim them. This spec follows the trimming.

## Definition of Done

- [ ] Migrations, the triggers and `HistoryEntry` (`UPDATED_AT = null`, append-only guard); T-106 and T-107 green (M1).
- [ ] The three actions write exactly one entry per successful command, in the change's transaction with one `$now`, and none for no-ops or rejections; T-034 and T-036 green (M1).
- [ ] `DemoSeeder` replays every path through the actions; T-164 green (M2).
- [ ] Embedded `history` and `GET .../history` (unpaginated, oldest first, 405 for other methods); T-001, T-040, T-042 and T-100 to T-105 green (M3).
- [ ] History section and Latest Note on S4 and S6; T-004 and T-149 green (M4).
- [ ] Copy matches [Screens and Copy](#screens-and-copy) word for word; notes escaped (T-150); no `email` on history users; no notes in logs.
- [ ] README production note on `SELECT` and `INSERT` grants for `history_entries`.
- [ ] If the official table ever turns up: provisional markers removed once it and the re-derived seeds are in.
