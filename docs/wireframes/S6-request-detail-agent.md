# S6 | Request Detail, Agent View

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Route:** /requests/{id} | **Seen By:** Agent

> **Settled 2026-12-07:** Q-01 (the official lifecycle table) | D-05 (the official lifecycle) | D-07 (only the assigned agent makes agent changes, plus row 1; Q-05)

> **Settled 2026-12-08:** DP-09 (a Closed request has no Actions section; the status line alone carries "No further changes can be made.")

## In Short

- The [S4](S4-request-detail-requester.md) page with the agent's status lines, a Requester Email row and "Back to Request Queue", which returns to the filtered queue.
- Unassigned requests offer Start Work, which also assigns the request to you, and Assign to Me; another agent's request offers Take Over through a confirm step ([S7](S7-confirm-steps.md)).
- The assigned agent's non-final changes share one form and one note; in Resolved the only agent action is Close Request, which opens a confirm step (agents cannot reopen).
- Rejected changes and unsaved notes behave as in S4 (`#request-status`).

## Purpose

Everything an agent needs to work one request: take responsibility for it, move it through the lifecycle with a note the requester can read, or take it over explicitly (brief features 4 to 6).

## Wireframe (Desktop)

Legend as in [S4](S4-request-detail-requester.md#wireframe-desktop). Avery Agent on SR-0016 (In Progress, assigned to Avery), seeded 6 Dec 2026.

```text
+----------------------------------------------------------------------------------+
| (shared header: Avery Agent | Agent; Request Queue keeps its nav bar)
+==================================================================================+
| _Back to Request Queue_  [1]
| SR-0016 | Software | Medium Priority
| Need a licence for a data analysis tool
| {In Progress}  You are working on this request.  [2]
| Latest Note
| Avery Agent | 2 Dec 2026, 2:05 p.m.
| Checking which licences your department already has.
|
| Details
| Number           SR-0016                  State           In Progress
| Priority         Medium                   Category        Software
| Requester        Robin Requester          Assigned Agent  Avery Agent (you)
| Requester Email  robin.requester@example.com  [3]
| Submitted        2 Dec 2026, 1:15 p.m.    Last Updated    2 Dec 2026, 2:05 p.m.
| Assigned         2 Dec 2026, 2:00 p.m.
| (Description, as S4)
|
| Actions
| Note  [4]
| The requester can see this note. Required for: Put on Hold | Resolve Request.
| Up to 2,000 characters.
| [____________________________________________________________]
| [ Resolve Request ]  [ Put on Hold ]  [5]
| (History, as S4)
+----------------------------------------------------------------------------------+
```

Other situations, Actions section only:

```text
+----------------------------------------------------------------------------------+
| Unassigned: SR-0020
| {New}  This request is not assigned to anyone yet.
| Note
| The requester can see this note. Up to 2,000 characters.
| [____________________________________________________________]
| [ Start Work ]  [7]
| Starting work assigns this request to you.
| ------------------------------------------------------------  [6]
| [ Assign to Me ]  [10]
| Assigns this request to you without starting work.
+----------------------------------------------------------------------------------+
| Assigned to another agent: SR-0015, held by Alex Agent (Guided Tour step 5)
| {In Progress}  Assigned to Alex Agent.
| Only the assigned agent can change the state of this request.
| [ Take Over ]  [8]
+----------------------------------------------------------------------------------+
| Resolved, assigned to me: SR-0010
| {Resolved}  Resolved. Waiting for Robin Requester to confirm the fix.
| Close Request opens a confirm step with its own note field.
| [ Close Request ]  [9]
+----------------------------------------------------------------------------------+
```

## Wireframe (Narrow Screen)

Below 40rem the buttons go full width; everything else follows S4.

```text
+------------------------------------------+
| Note                                     |
| The requester can see this note.         |
| Required for: Put on Hold | Resolve      |
| Request. Up to 2,000 characters.         |
| [______________________________________] |
| [           Resolve Request            ] |
| [             Put on Hold              ] |
+------------------------------------------+
```

## Annotations

1. Returns to the filtered queue stored in the session.
2. Agent status line; agents who do not hold the request see the "Assigned to :agent." variants.
3. Agent view only (A-16).
4. Shared note, field id `note`; the "Required for" list is computed from the note-required changes on offer and omitted when empty.
5. One form (`form_id` `change`, hidden `expected_state`); each button is `<button name="to_state" value="resolved">Resolve Request</button>` and so on. Resolve Request is primary; screen order differs from rule order.
6. On an unassigned request a divider separates the two forms: the shared change form (Start Work) above, Assign to Me below.
7. Start Work is primary on an unassigned request: it assigns the request to you and moves it to In Progress in one step (the brief's row 1), as its hint says.
8. Primary; opens the Take Over confirm step.
9. No primary button: Close Request is final, so it is secondary and confirmed. Agents cannot reopen; only the requester can (A-25).
10. Secondary: assigns the request to you and leaves it New, for work you will start later. A separate `PUT` form to `requests.assignee.update` that posts only `form_id` `assign-to-me` (DP-08).

## Copy

Everything not listed here is as in [S4](S4-request-detail-requester.md#copy).

| Element | Exact Copy | Case Rule |
|---|---|---|
| Back link | Back to Request Queue | Title Case |
| Extra Details label | Requester Email | Title Case |
| Buttons | Assign to Me \| Take Over \| Start Work \| Resolve Request \| Put on Hold \| Resume Work \| Close Request | Title Case |
| Shared note label | Note | Title Case |
| Shared note hint | The requester can see this note. Required for: Put on Hold \| Resolve Request. Up to 2,000 characters. | Sentence case |
| Start Work hint (unassigned request) | Starting work assigns this request to you. | Sentence case |
| Hint under any other change that also assigns (fallback, for a lifecycle change) | :label also assigns this request to you. | Sentence case |
| Assign to Me hint (unassigned request) | Assigns this request to you without starting work. | Sentence case |
| Confirm-step hint | :label opens a confirm step with its own note field. (Also the fallback for any confirm trigger without its own hint.) | Sentence case |
| Other-agent notice | Only the assigned agent can change the state of this request. | Sentence case |

Status lines, agent column:

| State | Agent Sees |
|---|---|
| New, unassigned | This request is not assigned to anyone yet. |
| New, assigned | Assigned to you. Start work when you are ready. (Other agent: "Assigned to :agent.") |
| In Progress | You are working on this request. (Other agent: "Assigned to :agent.") |
| On Hold | This request is on hold. Resume work when you can continue. (Other agent: "On hold. Assigned to :agent.") |
| Resolved | Resolved. Waiting for :requester to confirm the fix. (Other agent: "Resolved. Assigned to :agent.") |
| Closed | This request is closed. No further changes can be made. |
| Any state without a line (fallback) | This request is :state. |

## States

- **Not drawn:** New, assigned to me: Note with Start Work (primary). On Hold, assigned to me: Note with Resume Work (primary). Neither hint has a "Required for" list. Closed: no Actions section at all; the status line, "This request is closed. No further changes can be made.", is the only notice (DP-09, settled 2026-12-08), as on S4.
- **Validation error:** a change that needs a note, sent without one, returns with the rule's message on `#note` (for example "Enter a note explaining why the request is on hold.") and the typed text kept (messages: [API Design](../plans-and-milestones/04-api-design.md)).
- **Server rejection:** as in S4. Typical cases: the request changed meanwhile (409 `stale_state`), another agent took it over (403 `not_assignee`; the shared form is gone, so the note is shown as text) or won an Assign to Me race (409 `already_assigned`). On an unassigned request another agent may act first: if they started work, Start Work gets 409 `stale_state` naming In Progress and Assign to Me gets 409 `already_assigned`; if they chose Assign to Me, Start Work gets 403 `not_assignee` and Assign to Me gets 409 `already_assigned`.
- **Not found:** agents see every request, so only a missing id gives the 404 page ([S8](S8-error-pages.md)).

## Behaviour and Interactions

- Assign to Me: a `PUT /requests/{id}/assignee` form (`requests.assignee.update`, `@method('PUT')`, `<x-csrf />`) that posts only `form_id` `assign-to-me` (DP-08): no note and no `take_over_from`.
- The shared form posts to `requests.transitions.store` with `<x-csrf />`, hidden `expected_state`, `form_id` `change`, `note` and the clicked button's `to_state`.
- Close Request and Take Over are one-button GET forms (`<x-confirm-trigger>`) to `/requests/{id}/transitions/closed` and `.../assignee/take-over`, opening [S7](S7-confirm-steps.md); each `data-confirm-dialog` holds the step's dialog id (`confirm-closed-dialog`, `take-over-dialog`), which `confirm-dialog.js` opens instead when it can.
- Post/Redirect/Get back here with a success message ([S9](S9-messages-and-session-warning.md)). The server re-checks every submission; hidden buttons are never the only guard.

## Accessibility Notes

- Accessible names start with the visible text, with context as trailing hidden text, for example "Assign to Me (SR-0020)".
- The note hint says the requester can see the note; on an unassigned request the divider keeps the Start Work form apart from the Assign to Me form.
- Field ids stay unique: `note` here, confirm-step fields their own. The form ids `change` and `assign-to-me`, the field id `note` and the hint ids (`start-hint`, `assign-to-me-hint`) come from `App\Support\ElementIds` ([Accessibility Requirements](README.md#accessibility-requirements), Forms).

## Requirements and Tests

- **Requirements:** R3.5 | R3.6 | R4.1 | R4.4 | R4.5 | R4.6 | R4.7 | R4.8 | R4.9 | R5.1 | R5.3 | R5.6 | R5.7 | R6.3 | RG.6 | A-07 | A-16 | A-25
- **Tests:** T-004 | T-005 | T-144 | T-145 | T-146 | T-147 | T-148 | T-156 | T-158 | T-199 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
