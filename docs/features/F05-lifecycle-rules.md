# F05 | Lifecycle Rules

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Milestones:** M1, M3, M4 | **Requirements:** R5.1 to R5.8, RG.7, RC.6

> **Settled 2026-12-06:** D-05 (provisional lifecycle) | D-07 (assigned agent only) | D-15 (422 for invalid fields) | D-16 (404 for another requester's request) | Q-01 (official lifecycle table)

## In Short

- The server enforces the lifecycle for web and API alike: an allowed (from, to, role) rule succeeds with one history entry; anything else is rejected and nothing is written.
- The pasted brief lacked the lifecycle table, so this spec uses the provisional lifecycle (D-05): six states, nine allowed pairs, 14 rules, homed in [03 Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).
- Rejections are specific (409 `invalid_transition` or `stale_state`, 403 `forbidden` or `not_assignee`, 422 for a missing required note) and name the request and its current state.
- Rules are defined once (`ServiceRequestState` plus `Lifecycle`) and checked against a hand-written test fixture.
- Two of the brief's three mandatory tests live here: T-001 (a valid transition succeeds) and T-002 (an invalid transition is rejected).

## The Brief Says

> | # | Feature | Expectations |
> |---|---|---|
> | 5 | Lifecycle rules | Enforce the allowed state transitions in the table below on the server. Any other transition must be rejected with a clear error. |

"The table below" was not in the pasted brief (GAP-1).

## What It Means

- **Who may act is part of each rule:** one rule per (from, to, role). The assigned agent holds every pair (D-07, A-07); the owning requester can cancel, confirm a resolution and reopen (A-08).
- **The missing table:** Sam's copy of the brief lacks it, and it cannot be obtained (Q-01, answered 2026-12-06), so M1 builds the provisional lifecycle (D-05), which ships with assumption A-01 (the M6 gate's genuine-gap case).
- **Not included:** reopening a Closed request (A-11), comments (A-23), auto-close and a configurable workflow engine (both Out). A four-state minimal lifecycle applies only under a time box of less than 10 hours (03).

## User Stories

- As an agent, I want a disallowed change refused with the current state and the allowed next states, so that I can pick a valid one.
- As an agent on an out-of-date page, I want my change refused if the request changed meanwhile, so that I never overwrite a colleague's work.
- As a requester, I want to cancel my request, confirm a resolution or reopen it, so that I can close the loop myself (provisional, A-08).
- As an API client, I want rejections to carry `current_state`, `requested_state` and `allowed_next_states`, so that my client can recover without parsing messages.

## Requirements and Acceptance Criteria

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Types: E explicit | I implicit | Constraint (a project constraint, not required by the brief but binding on the design).

| ID | Source (Verbatim) | Type | Acceptance Criterion |
|---|---|---|---|
| R5.1 | "Enforce the allowed state transitions in the table below on the server" | E | Every allowed (from, to, role) rule succeeds through the UI and the API for a permitted actor: 200, state saved, one history entry. |
| R5.2 | "Any other transition must be rejected" | E | Every pair not in the table (same state, skipping ahead, unlisted backward moves, anything out of a final state) is rejected through the UI and the API; state unchanged; no history entry. |
| R5.3 | "with a clear error" | E | Rejections name the request and its current state; for a pair that is not allowed from a non-final state, the message also names the requested state and the allowed next states (exact copy in [Validation and Errors](#validation-and-errors)). API 409 `invalid_transition` bodies always carry `current_state`, `requested_state` and `allowed_next_states`; the UI shows the message in the error summary on the detail page. |
| R5.4 | (unknown states) | I | A `to_state` that is not a state code ("banana", "In Progress") returns 422 `validation_failed` listing the valid codes. |
| R5.5 | (single source) | I | Rules are defined once (`ServiceRequestState` plus `Lifecycle`); buttons, API `actions`, filter options and enforcement derive from them; no controller or view keeps a copy. |
| R5.6 | (out-of-date requests) | I | A change based on a stale state (`expected_state` mismatch or a lost compare-and-swap) returns 409 `stale_state`; no double change; no duplicate history. |
| R5.7 | (who may act) | I | An allowed pair attempted by the wrong actor returns 403 (`forbidden` or `not_assignee`), distinct from the 409 for a disallowed pair. |
| R5.8 | (documentation) | I | The README Lifecycle section shows a table (from, to, who, note rule) and a Mermaid diagram, marked provisional, with A-01 explaining that the brief's table was not in the copy received and How to Replace the Lifecycle explaining the swap. |
| RG.7 | "work those requests through to completion" | I | At least one final state (Closed) is reachable from New through allowed transitions. |
| RC.6 | "Expected, safe errors (validation, invalid transition, forbidden) must be clear and specific" | Constraint | Validation, lifecycle and authorization errors use the exact copy in the validation rules and messages ([04 API Design](../plans-and-milestones/04-api-design.md); this feature's subset is under [Validation and Errors](#validation-and-errors)). |

### Acceptance Scenarios

- **R5.6:** Given Avery Agent's page shows In Progress but the request is now On Hold, when Avery submits Resolve Request with `expected_state` `in_progress`, then 409 `stale_state` names On Hold, nothing is written and the form keeps the typed note.
- **R5.7:** Given a New request assigned to Avery, when Riley Requester (the owner) asks for In Progress, then 403 `forbidden`; when Alex Agent asks, then 403 `not_assignee`; Avery then succeeds.

## Rules and Behaviour

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

### States and Rules at a Glance

Six states (New, In Progress, On Hold, Resolved, Closed, Cancelled); Closed and Cancelled are final because no rule leaves them. Nine allowed pairs carry 14 rules; of the 36 ordered pairs, 6 are same-state and 21 others are rejected. Side effects, note rules, the rule table, the state-by-state matrix, actions by viewer and the diagram: [03 Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).

### Who May Act

`TransitionRule::permits()` decides per rule: the role must match, requester rules require owning the request, and agent rules (`assignedAgentOnly: true`, D-07) require being the assigned agent; another agent must Assign to Me or Take Over first ([F04 Work a Request](F04-work-a-request.md)). The policy's coarse `transition` ability (in `authorize()`) never decides per-transition rules.

### Order of Checks (First Failure Wins)

All endpoints: 400 `malformed_json` → 401 → 429 → 404 → 403 `forbidden` (policy) → 422 (Form Request) → domain checks. The domain checks in `TransitionServiceRequest`: 409 `stale_state` → 409 `invalid_transition` → 403 `forbidden` → 403 `not_assignee` → 422 on `note` → compare-and-swap (zero rows: 409 `stale_state`) → 200. Lifecycle comes before role, so a requester asking Closed to In Progress gets the 409 final-state message, not 403. Home: [04 API Design](../plans-and-milestones/04-api-design.md).

### Concurrency and Stale Pages

Each change runs in `DB::transaction(..., attempts: 3)`, reloading the row first. The web always sends `expected_state` (API clients may omit it), and the compare-and-swap `UPDATE` matches id, state and assigned agent, so a stale or tampered state changes no row and returns 409 `stale_state` (detail in 03).

### Single Source of Truth (R5.5)

Only `app/Enums/ServiceRequestState.php` and `app/Lifecycle/Lifecycle.php` name state pairs in production code. Enforcement, messages, buttons, note rules, API `actions.transitions`, `GET /api/v1/meta`, "Allowed next states", State filter options and badge text derive from them; the test oracle does not (D-06).

### The Independent Fixture (D-06)

`tests/Fixtures/lifecycle.php` is transcribed by hand, never generated from application code, so a wrong rule cannot pass its own test. Its `allowed` rows are `[from, to, actor, note_required]` with actor `requester`, `assigned_agent` or `any_agent`, so it can express an any-agent answer to Q-05. Listing and datasets: [06 Test Strategy](../plans-and-milestones/06-test-strategy.md).

### If the Official Table Ever Turns Up

No controller, policy, route, view logic or migration changes (about two hours). Steps, home: [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

1. Transcribe the table by hand into the fixture, citing the brief section in its header.
2. Run `composer test -- --group=f5` to list every difference.
3. Edit `ServiceRequestState` and `Lifecycle`.
4. Update the `DemoSeeder` story paths, then `composer demo:reset`.
5. Update the README table and diagram (T-166), the OpenAPI `State` schema, `lang/en/requests.php`, `lang/en/transitions.php` and the badge tone mapping and icons (a new state needs a mapping and an icon, not a new token).
6. Re-pick the example pairs and copy in T-001, T-002, T-023 and T-029.
7. Delete A-01 and every PROVISIONAL marker, these specs included.

An official "Assigned" state adds a six-line branch in `AssignServiceRequest`; it conflicts with the history rules, so see the open points in [F06 History](F06-history.md#open-questions-and-assumptions).

## Screens and Copy

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- [S4 Request Detail, Requester View](../wireframes/S4-request-detail-requester.md): Cancel Request in New, In Progress and On Hold; Confirm Resolution and the Reopen Request form ("What Is Still Not Working?") in Resolved.
- [S6 Request Detail, Agent View](../wireframes/S6-request-detail-agent.md): the assigned agent's non-final changes from `Lifecycle::availableTo()` share one form and Note field; Cancel Request and Close Request sit below a divider and open confirm steps; another agent sees "Only the assigned agent can change the state of this request." and Take Over.
- [S7 Confirm Steps](../wireframes/S7-confirm-steps.md): every change into a final state ("Cancel This Request?", "Close This Request?", "Confirm the Resolution?"), then "Go Back".
- Rejections redirect to the detail page with the error summary ("There Is a Problem", key `change`, linked to `#request-status`); a typed note is refilled, or shown under "Your note was not saved. Copy it if you still need it:" when its form is gone. A required-note error from a confirm step returns to that step ([S9 Messages and Session Warning](../wireframes/S9-messages-and-session-warning.md)).

## API

`POST /api/v1/requests/{id}/transitions` takes `to_state` (required), `note` (optional; `""` becomes null) and `expected_state` (optional), and returns 200 with the updated request, its `history` and fresh `actions`. Errors: 400, 401, 403 `forbidden` | `not_assignee`, 404, 409 `invalid_transition` | `stale_state`, 422. `stale_state` bodies add `expected_state` and `current_state`. `GET` on `/transitions` is 405. Contract: [04 API Design](../plans-and-milestones/04-api-design.md) | [F07 REST API](F07-rest-api.md).

## Data

`service_requests.state` is `string(32)` with no database default, `ENUM` or `CHECK`, so the official table needs no migration. A change updates `state`, `updated_at` and `resolved_at` or `closed_at`, keeps `assigned_agent_id` and inserts one `history_entries` row ([F06 History](F06-history.md)).

## Validation and Errors

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Home: [04 API Design](../plans-and-milestones/04-api-design.md). Message patterns would stay if the official table ever turned up; examples and the note list might change.

`to_state` (`required`, `Rule::enum(ServiceRequestState::class)`): "Choose the state to move this request to." when missing, otherwise "Choose a valid state: new | in_progress | on_hold | resolved | closed | cancelled." `expected_state` (`nullable`, same enum): "Choose a valid expected state: new | in_progress | on_hold | resolved | closed | cancelled." Note length and characters: [F06 History](F06-history.md#validation-and-errors).

| Rules | Where the Note Is Typed | Required-Note Error (422 on `note`) |
|---|---|---|
| 2 | S6 shared note | "Enter a note explaining why the request is on hold." |
| 4 | S6 shared note | "Enter a note explaining what was done to resolve the request." |
| 7 | S6 shared note | "Enter a note explaining why the request is being reopened." |
| 8 | S4 reopen form | "Enter a note explaining what is still not working." |
| 9 to 11 | S7 confirm step, assigned agent | "Enter a reason for cancelling the request." |

| Code (Status) | Situation | Message |
|---|---|---|
| `invalid_transition` (409) | Pair not in the lifecycle | ":number cannot move from :from to :to. Allowed next states: :allowed." |
| `invalid_transition` (409) | Target equals the current state | ":number is already :state." |
| `invalid_transition` (409) | Current state is final | ":number is :state, a final state, so its state cannot change." |
| `stale_state` (409) | `expected_state` differs, or the compare-and-swap matched no row | ":number changed while you were viewing it, so your change was not made. It is now :state. Check the latest details, then try again." |
| `forbidden` (403) | The pair exists, but not for the caller's role | "Only :who can move :number to :to." |
| `not_assignee` (403) | Agent rule; request unassigned | "Assign :number to yourself before changing its state." |
| `not_assignee` (403) | Agent rule; another agent holds it | "Only the assigned agent can change the state of :number. It is assigned to :agent. Take it over if you need to work on it." |
| `validation_failed` (422) | Required note missing | The rule's message (above) |

`:who` is "the assigned agent", "an agent" (an `any_agent` rule), "the requester" or "the requester or the assigned agent".

## Edge Cases

- **Several faults at once:** first failure wins, so an over-long note on a disallowed pair gets the 422 before the 409 (T-030).
- **Whitespace-only note** on a note-required rule counts as missing (T-025).
- **Double submit:** the second identical call gets 409 and exactly one entry exists (T-032).
- **Stale confirm page** (after Back or a reload): redirect to the detail page with ":number is now :state, so that change is no longer available."; a confirm URL for a non-final state is 404.
- **Another requester's request:** 404 for every transition call, never 403 (D-16, T-024).

## Tests

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

`composer test -- --group=f5` runs this feature's tests; the catalogue and test principles are in [06 Test Strategy](../plans-and-milestones/06-test-strategy.md).

### The Two Brief Tests

Both are in `tests/Feature/Brief/BriefMinimumTest.php` (groups `brief`, `f9` and their feature groups), named in the brief's words; the third, T-003, is in [F03 View Requests](F03-view-requests.md).

**T-001 `a valid transition succeeds`** (brief test; API; Must, M3; groups `brief`, `f4`, `f5`, `f6`, `f9`)

1. Arrange: `travelTo('2026-12-01 14:00:00')` (UTC); Riley Requester submits (`SubmitServiceRequest`); Avery Agent assigns it (`AssignServiceRequest`) and starts work (`TransitionServiceRequest` to `in_progress`); `travel(5)->minutes()`.
2. Act: as Avery (`apiAs`), `POST /api/v1/requests/{id}/transitions` with `{"to_state": "resolved", "note": "  Replaced the network card.  ", "expected_state": "in_progress"}`.
3. Assert: 200 JSON with `X-Correlation-ID`; `data.state` `resolved`, `data.state_label` `Resolved`, `data.updated_at` and `data.resolved_at` `2026-12-01T14:05:00Z`, `data.assigned_agent.id` Avery's id; the row is `resolved`; exactly one new entry (`state_changed`, `in_progress` to `resolved`, actor Avery, `actor_role` `agent`, `note` "Replaced the network card.", `created_at` `2026-12-01T14:05:00Z`), last in `data.history`; a fresh `GET` agrees.

**T-002 `an invalid transition is rejected`** (brief test; API; Must, M3; groups `brief`, `f5`, `f9`; runs with `APP_DEBUG=true`), the assigned agent sending a note:

- `from a final state`: a Closed request, `{"to_state": "in_progress", "note": "Trying again."}` → 409 `invalid_transition`, "SR-000N is Closed, a final state, so its state cannot change.", `current_state` `closed`, `requested_state` `in_progress`, `allowed_next_states` `[]`.
- `skipping a step`: a New request assigned to Avery, `{"to_state": "resolved", "note": "Done."}` → 409 `invalid_transition`, "SR-000N cannot move from New to Resolved. Allowed next states: In Progress | Cancelled.", `allowed_next_states` `["in_progress", "cancelled"]`.
- Both: state, assigned agent, `updated_at` and history count unchanged after `travel(5)->minutes()`; no `exception`, `file`, `line` or `trace` keys; `correlation_id` equals `X-Correlation-ID`.

**Web twins** (WEB; Must, M4): T-004 `a valid transition succeeds in the web UI` shows "SR-000N is now resolved. The requester can confirm the fix or reopen it.", the Resolved badge and the note in History; T-005 `an invalid transition is rejected in the web UI` forges `closed` on a New request assigned to Avery and shows the 409 message in the error summary, writing nothing.

### Other Tests

- **Must, M1:** T-010 state codes match the fixture | T-013 rules equal the fixture (72 cases) | T-017 `permits()` per actor | T-033 compare-and-swap hook.
- **Must, M3 and M4:** T-020 every ordered pair over HTTP | T-021 another agent, 403 `not_assignee` | T-023 owner on agent-only pairs, 403 `forbidden` | T-025 required notes, 422 | T-028 unknown `to_state`, 422 | T-144 (M4) exact actions per viewer.
- **Should:** T-012 final states | T-014 `availableTo()` | T-016 definition integrity | T-036 invariants | T-166 README table | T-173 arch audit (M1) | T-029 same-state copy | T-030 precedence | T-031 `expected_state` | T-032 double submit | T-037 requester rules (M3) | T-155 confirm pages | T-156 stale page | T-159 requester changes (M4).
- **Owned by F02:** T-053 (RC.6 copy for missing fields on create).

## Open Questions and Assumptions

- **Q-01** (answered 2026-12-06): the official lifecycle table cannot be obtained, so the provisional lifecycle (D-05) stands.
- **Q-04** (answered 2026-12-06): requesters may cancel, confirm and reopen (rules 6, 8 and 12 to 14).
- **Q-05** (answered 2026-12-06): only the assigned agent makes agent changes, with explicit Take Over (D-07).
- **Q-06** (answered 2026-12-06): 422 for invalid fields (D-15) and 404 for another requester's request (D-16), each a one-line switch.
- **Assumptions:** A-01 (ships, because the table cannot be obtained), A-07, A-08, A-09 and A-11 (provisional), A-23; README wording in [01 Requirements Review](../plans-and-milestones/01-requirements-review.md).

## Definition of Done

- [ ] Fixture transcribed by hand with its source in the header; T-010 and T-013 red before the rule files turn them green; T-016, T-017, T-033, T-036 and T-173 green (M1).
- [ ] T-001, T-002, T-020, T-021, T-023, T-025 and T-028 green; rejections write nothing (M3).
- [ ] T-004, T-005 and T-144 green; rejections reach the error summary with typed notes kept (M4).
- [ ] Messages match [Validation and Errors](#validation-and-errors) word for word; error bodies carry no debug keys.
- [ ] README Lifecycle section (state table, rule table between `<!-- lifecycle-table:start -->` and `<!-- lifecycle-table:end -->`, Mermaid diagram, How to Replace the Lifecycle) marked provisional (A-01); T-166 green.
- [ ] M6 gate: the genuine-gap case documented (A-01), since the official table cannot be obtained.
