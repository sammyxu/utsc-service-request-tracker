# F04 | Work a Request

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Milestones:** M1, M3, M4 | **Requirements:** R4.1 to R4.9

> **Settled 2026-12-06:** D-15 and D-16 (422 for invalid fields; 404 for another requester's request; Q-06)

> **Settled 2026-12-07:** Q-01 (the official lifecycle table) | D-05 (the official lifecycle) | D-07 (only the assigned agent makes agent changes, plus row 1; Q-05)

## In Short

- Agents assign requests to themselves with Assign to Me (unassigned, not final) or Take Over (held by another agent; in the UI, after a confirm step that posts `take_over_from`). Both use `PUT .../assignee`, always assign the caller and never change the state (D-08).
- Start Work on an unassigned New request also assigns it to the agent who starts it, in one transaction (the brief's row 1, R4.9).
- Otherwise only the assigned agent makes agent changes (D-07, confirmed by Sam on 2026-12-06, and with row 1 on 2026-12-07); an agent acting on someone else's request gets 403 `not_assignee`.
- The detail page offers only the changes this viewer can make now, from `Lifecycle::availableTo()`; the server re-checks every submission.
- Non-final changes share one form and one note; Close Request and Take Over open a confirm step (D-31).
- Closed requests offer no Assign to Me or Take Over; the API returns 409 `request_in_final_state`.
- The lifecycle rules and their rejections belong to [F05](F05-lifecycle-rules.md), and history entries to [F06](F06-history.md).

## The Brief Says

> 4 | Work a request | An agent can assign a request to themselves and move it through the lifecycle below.

The table behind "the lifecycle below" was missing from the pasted brief (GAP-1); Sam supplied it on 2026-12-07 ([The Brief](../plans-and-milestones/01-requirements-review.md#the-brief)). Its row 1 adds: "Request becomes assigned to that agent if unassigned."

## What It Means

- **"An agent":** only agents assign; requesters see no assignment controls (R4.2).
- **"to themselves":** no agent picker. The caller is always the assigned agent, and an `agent_id` field is ignored (R4.3, A-06). Assignment is a field (`assigned_agent_id`, `assigned_at`), not a state (D-08).
- **Take Over** exists because v1 has no unassign and only the assigned agent may act: it keeps a request moving while its agent is away, as an explicit, recorded handoff (R4.4).
- **"move it through the lifecycle below":** the assigned agent picks an allowed next state, adding a note where the rule requires one (R4.5). Buttons come from the lifecycle, never from view logic (R4.6).
- **Who may act (D-07):** one accountable person per request. The table's row 1 adds one exception: an agent who starts work on an unassigned request becomes its assigned agent (R4.9). A request assigned to someone else still needs Take Over, and Assign to Me stays for holding a request before starting it.
- **Not included:** Return to Queue (Stretch), assigning another agent, team queues and routing by category (out of scope), triage edits to category or priority, internal notes and comments (A-23).

## User Stories

- As an agent, I want to assign an unassigned request to myself in one step, so that everyone can see who is responsible.
- As an agent, I want to take over a colleague's request after confirming, so that work continues while they are away and the handoff is recorded.
- As an agent, I want to see only the changes I can make now, with the usual next step as the primary button, so that I do not try changes the server will refuse.
- As an agent, I want to add a note to a change and be told when one is required, so that the requester knows what was done and why.
- As an API client acting as an agent, I want the assignee and transitions endpoints to enforce the UI's rules, so that scripts cannot bypass them.

## Requirements and Acceptance Criteria

Types: E explicit | I implicit | A assumption (documented in the README).

| ID | Source (Verbatim) | Type | Acceptance Criterion |
|---|---|---|---|
| R4.1 | "An agent can assign a request to themselves" | E | Assign to Me on an unassigned, non-final request makes the agent the Assigned Agent, shown immediately and recorded in History. |
| R4.2 | "An agent" | I | Requesters have no assignment action; `PUT /api/v1/requests/{id}/assignee` returns 403 `forbidden`. |
| R4.3 | "themselves" | I | There is no agent picker; the API always assigns the caller, and an `agent_id` field is ignored. |
| R4.4 | "themselves" | A | Take Over (with a confirm step) reassigns a request held by another agent to the caller; History records the previous and new agent. |
| R4.5 | "and move it through the lifecycle below" | E | The assigned agent can choose an allowed next state (adding a note where required); the state changes and History records it. |
| R4.6 | (what the UI offers) | I | The UI renders only the changes allowed now for this viewer (from `Lifecycle::availableTo()`); the server re-checks every submission. |
| R4.7 | (who may act) | A | Only the assigned agent makes agent changes, except that any agent may start work on an unassigned New request (R4.9); an agent acting on another agent's request gets 403 `not_assignee` with the take-over message. |
| R4.8 | (final states) | A | Closed requests offer no Assign to Me or Take Over; the API returns 409 `request_in_final_state`. |
| R4.9 | "Request becomes assigned to that agent if unassigned." (lifecycle table, row 1) | E | Start Work on an unassigned New request makes the acting agent the Assigned Agent in the same transaction, recorded in History as an assignment and then a state change; a request assigned to another agent needs Take Over first (403 `not_assignee`). |

**Scenarios** (seed data before any Guided Tour changes)

- **R4.1:** **Given** SR-0020 is New and unassigned, **when** Avery Agent chooses Assign to Me, **then** the page shows "SR-0020 is now assigned to you.", the Assigned Agent is Avery Agent, the state stays New and History adds "Assigned the request to themselves." Sending `PUT .../assignee` again returns 200 with no change and no new entry.
- **R4.9:** **Given** SR-0019 is New and unassigned, **when** Avery Agent chooses Start Work, **then** the page shows "SR-0019 is now assigned to you and in progress.", the Assigned Agent is Avery Agent, the state is In Progress, and History adds "Assigned the request to themselves." and then "Changed the state from New to In Progress.", with the same time.
- **R4.2:** **Given** Riley owns SR-0020, **when** Riley sends `PUT /api/v1/requests/20/assignee`, **then** the response is 403 `forbidden` "Only agents can assign requests."; Robin gets 404.
- **R4.4:** **Given** SR-0015 is In Progress and assigned to Alex Agent, **when** Avery opens it, **then** there are no state buttons, only the notice and Take Over. **When** Avery confirms Take Over ("Yes, Take Over"), **then** the page shows "SR-0015 is now assigned to you instead of Alex Agent." and History adds "Took over the request from Alex Agent." Without `take_over_from`, the API returns 409 `already_assigned`.
- **R4.5:** **Given** SR-0020 is assigned to Avery, **when** Avery chooses Start Work, then Resolve Request without a note, **then** the second change is refused with "Enter a note explaining what was done to resolve the request." and nothing is written. With a note, the page shows "SR-0020 is now resolved. The requester can confirm the fix or reopen it."
- **R4.7:** **When** Avery sends `POST .../transitions` with `to_state` `resolved` for SR-0015, **then** the response is 403 `not_assignee` "Only the assigned agent can change the state of SR-0015. It is assigned to Alex Agent. Take it over if you need to work on it." For SR-0017, New and assigned to Avery, Alex Agent's Start Work gets 403 `not_assignee` "Only the assigned agent can change the state of SR-0017. It is assigned to Avery Agent. Take it over if you need to work on it."
- **R4.8:** **Given** SR-0004 is Closed, **when** an agent opens it, **then** there is no Actions section and the status line alone says "This request is closed. No further changes can be made." (DP-09, settled 2026-12-08), and `PUT .../assignee` returns 409 `request_in_final_state` "SR-0004 is Closed, a final state, so its assignment cannot change."

## Rules and Behaviour

Home: [03 Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md#assignment-rules).

- **Assignment is a field (D-08):** no assignment state, no unassign and no assigning another agent; transitions keep the assigned agent (reopen included), except Start Work on an unassigned request, which assigns the agent who starts it (rule 1).
- **Who may act (D-07):** agent rules carry `assignedAgentOnly: true`, so `TransitionRule::permits()` passes an agent only when `assigned_agent_id` is theirs; rule 1 also carries `assignsIfUnassigned: true`, so it passes any agent while the request is unassigned and assigns them.
- **Derived, then re-checked:** buttons, the "Required for" hint and API `actions` come from `Lifecycle::availableTo()` plus the assignment rules, never from view logic; `AssignServiceRequest` and `TransitionServiceRequest` re-run every check, so hidden buttons are never the only guard.

**Assignment outcomes, in order:** requester, 403 `forbidden` | invalid `take_over_from` or `note`, 422 | final request, 409 `request_in_final_state` | already the caller's, 200 with no change | unassigned, assigned to the caller (with or without `take_over_from`) | held by another agent, 409 `already_assigned` unless `take_over_from` names that agent, which reassigns it to the caller | concurrent change, 409 `already_assigned` (or `request_in_final_state` if the reload shows a final state). Only the two real changes write an `assignee_changed` entry. The `take_over_from` guard stops a takeover confirmed on a stale page from taking the request from someone new.

### Available Actions by State and Viewer

R4.6's acceptance table (T-014, T-144). Home: [03](../plans-and-milestones/03-domain-and-data-design.md#available-actions-by-state-and-viewer); screen order and primary buttons: [S6](../wireframes/S6-request-detail-agent.md).

| State | Owning Requester | Assigned Agent | Other Agent (Assigned Elsewhere) | Agent, Request Unassigned |
|---|---|---|---|---|
| New | None | Start Work | Take Over | Start Work, Assign to Me |
| In Progress | None | Put on Hold, Resolve Request | Take Over | n/a |
| On Hold | None | Resume Work | Take Over | n/a |
| Resolved | Confirm Resolution, Reopen Request | Close Request | Take Over | n/a |
| Closed | None (follow-up hint) | None | None | n/a |

Every rule 1 case (unassigned, already yours, someone else's, two agents at once, Closed): [Start Work and Assignment (Rule 1)](../plans-and-milestones/03-domain-and-data-design.md#start-work-and-assignment-rule-1).

## Screens and Copy

Full copy: [S6](../wireframes/S6-request-detail-agent.md), [S7](../wireframes/S7-confirm-steps.md) and [S9](../wireframes/S9-messages-and-session-warning.md).

- **[S6 Request Detail, Agent View](../wireframes/S6-request-detail-agent.md)**, actions by situation:
  - Unassigned (always New): the shared form with the Note field and Start Work (primary, hint "Starting work assigns this request to you."), then, below a divider, Assign to Me (secondary, hint "Assigns this request to you without starting work."), a `PUT` form to `requests.assignee.update` that posts only `form_id` `assign-to-me` (DP-08).
  - Assigned to me: one form (`form_id` `change`, hidden `expected_state`) with the Note field and a button per non-final change, such as `<button name="to_state" value="resolved">Resolve Request</button>`; the primary is Start Work, Resolve Request or Resume Work. In Resolved there is no shared form: Close Request (secondary) opens a confirm step, and agents have no Reopen Request.
  - Note hint: "The requester can see this note. Required for: Put on Hold | Resolve Request. Up to 2,000 characters." The list is computed and omitted when empty.
  - Another agent's request: "Only the assigned agent can change the state of this request." and Take Over (primary). Closed: no Actions section; the status line says "This request is closed. No further changes can be made."
- **[S7](../wireframes/S7-confirm-steps.md) Take Over step:** heading "Take Over This Request?"; body ":number is assigned to :agent. Taking over assigns it to you and is recorded in the history."; field "Note (Optional)"; "Yes, Take Over", then "Go Back". It posts hidden `take_over_from` and `form_id` `take-over` to `requests.assignee.update`. The agent's Close step: [F05](F05-lifecycle-rules.md#screens-and-copy).
- **Messages ([S9](../wireframes/S9-messages-and-session-warning.md)):** ":number is now assigned to you." | ":number is now assigned to you instead of :agent." | ":number is now assigned to you and in progress." | ":number moved from :from to :to." | ":number is now on hold." | ":number is now resolved. The requester can confirm the fix or reopen it." | ":number has been reopened and is back in progress." | ":number is now closed."

## API

Contract: [04 API Design](../plans-and-milestones/04-api-design.md#endpoints) and [F07](F07-rest-api.md); both endpoints are Must.

| Method | Path | Purpose | Who | Success | Error Codes (Besides 429, 500, 503) |
|---|---|---|---|---|---|
| PUT | `/api/v1/requests/{id}/assignee` | Assign to Me, or Take Over with `take_over_from` | Agent | 200 | 400, 401, 403 `forbidden`, 404, 409 `already_assigned` \| `request_in_final_state`, 422 |
| POST | `/api/v1/requests/{id}/transitions` | Move the request to another state | Per the Lifecycle | 200 | 400, 401, 403 `forbidden` \| `not_assignee`, 404, 409 `invalid_transition` \| `stale_state`, 422 |

- **Bodies:** `PUT .../assignee` takes an optional `take_over_from` (the id of the agent you are taking over from) and `note` (up to 2,000 characters); `agent_id` is ignored. Transitions take `to_state`, `note` and `expected_state` ([F05](F05-lifecycle-rules.md#api)).
- **Responses:** 200 with the updated request, its `history` and the caller's `actions` (`assign_to_me`, `take_over`, `transitions`). Errors use the [envelope](../plans-and-milestones/04-api-design.md#error-envelope), with `assigned_agent` (no `email`) on `already_assigned` and `not_assignee` (DP-06).

## Data

Writes go only through `AssignServiceRequest` and `TransitionServiceRequest` ([03](../plans-and-milestones/03-domain-and-data-design.md#data-model)).

- **`service_requests`:** assignment sets `assigned_agent_id`, `assigned_at` (never cleared in v1) and `updated_at`; transitions keep `assigned_agent_id`, except Start Work on an unassigned request, which sets it and `assigned_at`.
- **`history_entries`:** one `assignee_changed` row (`from_agent_id`, `to_agent_id`, optional `note`) or `state_changed` row per change, and both, in that order, for Start Work on an unassigned request; none for a no-op or a rejection ([F06](F06-history.md)).

## Validation and Errors

Home: [04 Validation Rules and Messages](../plans-and-milestones/04-api-design.md#validation-rules-and-messages); transition fields and required notes: [F05](F05-lifecycle-rules.md#validation-and-errors). `UpdateAssigneeRequest` is the shared class the API uses, and the one in `App\Http\Requests\Web` extends it, inheriting its rules, messages and `authorize()` and adding only its redirect (see [Validation Rules and Messages](../plans-and-milestones/04-api-design.md#validation-rules-and-messages)); its `authorize()` denial carries "Only agents can assign requests."

| Field | Rules | Messages |
|---|---|---|
| `take_over_from` | `bail`, `nullable`, `numeric`, `integer` (a JSON `true` is refused, never read as 1) | "Enter the ID of the agent you are taking over from." (`numeric` and `integer`) |
| `note` | `bail`, `nullable`, `string`, `max:2000`, control-character rule (CRLF normalized to LF) | "Note must be text." \| "Note must be 2,000 characters or fewer." \| "Remove unsupported characters from the note." |

| Code (Status) | Situation | Message |
|---|---|---|
| `request_in_final_state` (409) | Request is Closed | ":number is :state, a final state, so its assignment cannot change." |
| `already_assigned` (409) | Another agent holds it and no `take_over_from` was sent (or a race) | ":number is already assigned to :agent. Take it over if you need to work on it." |
| `already_assigned` (409) | `take_over_from` no longer matches the holder | ":number is now assigned to :agent, so it was not taken over. Check the latest details, then try again." |
| `not_assignee` (403) | Agent rule; request unassigned | "Assign :number to yourself before changing its state." (not reachable with the official lifecycle; see [04](../plans-and-milestones/04-api-design.md#lifecycle-rejections)) |
| `not_assignee` (403) | Agent rule; another agent holds it | "Only the assigned agent can change the state of :number. It is assigned to :agent. Take it over if you need to work on it." |

On the web, a domain rejection reaches the detail page's error summary (typed note kept), a Take Over validation error returns to its step, and a policy denial is the 403 page.

## Edge Cases

- **Double submit or retry:** Assign to Me again is a 200 no-op with no new entry (T-041).
- **Two agents at once:** the compare-and-swap `UPDATE` lets one win; the other gets 409 `already_assigned` naming the winner (T-033, [Concurrency Handling](../plans-and-milestones/03-domain-and-data-design.md#concurrency-handling)).
- **Two agents start work at once** on an unassigned request: the compare-and-swap lets one win and become the assigned agent; the other gets 409 (`stale_state`, or ":number is already In Progress.") and nothing is written for it (T-033's claim twins).
- **Stale Take Over:** 409 with the "now assigned to" message (T-046); opening a Take Over step that no longer applies redirects with ":number is no longer assigned to another agent, so there is nothing to take over." (or, once final, the "no longer available" message; T-155).
- **Taken over mid-edit:** the old agent's change is 403 `not_assignee`; the note is shown as text because the form is gone.
- **Another requester** gets 404 from both endpoints (T-024, T-044); a guest gets 401 (T-047).

## Tests

Run `composer test -- --group=f4`; catalogue: [06](../plans-and-milestones/06-test-strategy.md#transitions-and-assignment-t-020-to-t-047-t-195-to-t-197).

**Brief test T-001 `a valid transition succeeds`** (API | Must | M3; groups `brief`, `f4`, `f5`, `f6`, `f9`) proves R4.5: once Avery Agent has assigned Riley's request and started work (through the actions), Avery's `POST .../transitions` to `resolved` with a note and `expected_state` `in_progress` returns 200 with Avery still assigned and exactly one new `state_changed` entry ([steps](../plans-and-milestones/06-test-strategy.md#t-001-a-valid-transition-succeeds)). Web twin T-004 (WEB | Must | M4) shows "SR-000N is now resolved. The requester can confirm the fix or reopen it."

| ID | Layer | Milestone | Must Test (Intent) |
|---|---|---|---|
| T-017 | U | M1 | `TransitionRule::permits()` per actor |
| T-021 | API | M3 | another agent → 403 `not_assignee` on each agent rule (`assigned_agent` and `assigned_agent_or_any_if_unassigned`), the request assigned elsewhere |
| T-195 | API | M3 | Start Work on an unassigned request assigns it; two entries |
| T-040 | API | M3 | Assign to Me: 200, `assigned_at` set, `assignee_changed` entry |
| T-042 | API | M3 | Take Over records the previous and new agent and the note |
| T-044 | API | M3 | owner → 403 `forbidden`; another requester → 404 (shared with F03) |
| T-045 | API | M3 | final requests → 409 `request_in_final_state` |
| T-141 | WEB | M4 | no agent controls for requesters; the Take Over step → 403 |
| T-144 | WEB | M4 | exactly the allowed actions per state and viewer |
| T-146 | WEB | M4 | Assign to Me through the form |

**Should:** T-014 (U, `availableTo()`) | T-041 (API, no-op) | T-043 (API, `agent_id` ignored) | T-046 (API, `already_assigned`) | T-145 (WEB, other agent and final views) | T-155 (WEB, confirm steps, as pages and as dialogs) | T-158 (WEB, Take Over) | T-199 (WEB, Start Work through the form). **Could:** T-193 (BR, Stretch). **Related:** T-033 (INT, Must, assignment race) | T-047 (API, Must, 401).

## Open Questions and Assumptions

Registers: [01](../plans-and-milestones/01-requirements-review.md#open-questions); decisions: [02](../plans-and-milestones/02-project-plan.md#decisions-register).

- **Q-01** (answered 2026-12-07): Sam supplied the official table; the lifecycle is that table (D-05), and its row 1 is R4.9.
- **Q-05** (answered 2026-12-06; confirmed by Sam on 2026-12-07, reading the table's "Agent" as the assigned agent): only the assigned agent makes agent changes, with explicit Take Over (D-07), plus row 1: starting work on an unassigned request assigns it.
- **Q-06** (answered 2026-12-06): 422 for invalid fields (D-15) and 404 for another requester's request (D-16), each a one-line switch.
- **Assumptions:** A-06 | A-07 | A-09 | A-11 | A-23 | A-24 | A-25 | A-26.

## Definition of Done

- [ ] `AssignServiceRequest` applies the outcomes in order, with compare-and-swap guards, and writes history only on a real change (M1).
- [ ] Start Work on an unassigned request assigns it and writes two entries (T-195, T-199).
- [ ] Both endpoints return the documented statuses, codes and messages; `agent_id` is ignored (M3).
- [ ] S6 shows exactly the actions above for each viewer; the Take Over step works without JavaScript (M4).
- [ ] T-001, T-004 and every Must test pass; Should and Could tests are written unless the [cut line](../plans-and-milestones/07-milestones.md#cut-line) applies.
- [ ] The actions follow the official lifecycle (D-05); Sam confirmed D-07 on 2026-12-06 and row 1 on 2026-12-07.
