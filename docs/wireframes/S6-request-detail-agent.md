# S6 | Request Detail, Agent View

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Route:** /requests/{id} | **Seen By:** Agent

> **Settled 2026-12-06:** D-05 (provisional lifecycle) | D-07 (only the assigned agent makes agent changes) | Q-01 (official lifecycle table) | Q-05 (any agent or only the assigned agent)

## In Short

- The [S4](S4-request-detail-requester.md) page with the agent's status lines, a Requester Email row and "Back to Request Queue", which returns to the filtered queue.
- Unassigned requests offer Assign to Me; another agent's request offers Take Over through a confirm step ([S7](S7-confirm-steps.md)).
- The assigned agent's non-final changes share one form and one note; Cancel Request and Close Request sit below a divider and open a confirm step.
- Rejected changes and unsaved notes behave as in S4 (`#request-status`).

## Purpose

Everything an agent needs to work one request: take responsibility for it, move it through the lifecycle with a note the requester can read, or take it over explicitly (brief features 4 to 6).

## Wireframe (Desktop)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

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
| ------------------------------------------------------------  [6]
| Cancel Request opens a confirm step with its own note field.
| [ Cancel Request ]
| (History, as S4)
+----------------------------------------------------------------------------------+
```

Other situations, Actions section only:

```text
+----------------------------------------------------------------------------------+
| Unassigned: SR-0020
| {New}  This request is not assigned to anyone yet.
| [ Assign to Me ]  [7]
+----------------------------------------------------------------------------------+
| Assigned to another agent: SR-0015, held by Alex Agent (Guided Tour step 5)
| {In Progress}  Assigned to Alex Agent.
| Only the assigned agent can change the state of this request.
| [ Take Over ]  [8]
+----------------------------------------------------------------------------------+
| Resolved, assigned to me: SR-0010
| {Resolved}  Resolved. Waiting for Robin Requester to confirm the fix.
| Note (hint: The requester can see this note. Required for: Reopen Request. ...)
| [ Reopen Request ]
| ------------------------------------------------------------
| Close Request opens a confirm step with its own note field.
| [ Close Request ]  [9]
+----------------------------------------------------------------------------------+
```

## Wireframe (Narrow Screen)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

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
| ---------------------------------------- |
| Cancel Request opens a confirm step with |
| its own note field.                      |
| [            Cancel Request            ] |
+------------------------------------------+
```

## Annotations

1. Returns to the filtered queue stored in the session.
2. Agent status line; agents who do not hold the request see the "Assigned to :agent." variants.
3. Agent view only (A-16).
4. Shared note, field id `note`; the "Required for" list is computed from the note-required changes on offer and omitted when empty.
5. One form (`form_id` `change`, hidden `expected_state`); each button is `<button name="to_state" value="resolved">Resolve Request</button>` and so on. Resolve Request is primary; screen order differs from rule order.
6. Changes below the divider open a confirm step with their own note field; Cancel Request is danger style.
7. Primary; the only action while nobody holds the request.
8. Primary; opens the Take Over confirm step.
9. No primary button: Close Request is final, so it is secondary and confirmed.

## Copy

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Everything not listed here is as in [S4](S4-request-detail-requester.md#copy).

| Element | Exact Copy | Case Rule |
|---|---|---|
| Back link | Back to Request Queue | Title Case |
| Extra Details label | Requester Email | Title Case |
| Buttons | Assign to Me \| Take Over \| Start Work \| Resolve Request \| Put on Hold \| Resume Work \| Reopen Request \| Cancel Request \| Close Request | Title Case |
| Shared note label | Note | Title Case |
| Shared note hint | The requester can see this note. Required for: Put on Hold \| Resolve Request. Up to 2,000 characters. | Sentence case |
| Divider hint | :label opens a confirm step with its own note field. | Sentence case |
| Other-agent notice | Only the assigned agent can change the state of this request. | Sentence case |
| Final-state notice | No further changes can be made. | Sentence case |

Status lines, agent column:

| State | Agent Sees |
|---|---|
| New, unassigned | This request is not assigned to anyone yet. |
| New, assigned | Assigned to you. Start work when you are ready. (Other agent: "Assigned to :agent.") |
| In Progress | You are working on this request. (Other agent: "Assigned to :agent.") |
| On Hold | This request is on hold. Resume work when you can continue. (Other agent: "On hold. Assigned to :agent.") |
| Resolved | Resolved. Waiting for :requester to confirm the fix. (Other agent: "Resolved. Assigned to :agent.") |
| Closed | This request is closed. No further changes can be made. |
| Cancelled | This request was cancelled. No further changes can be made. |
| Any state without a line (fallback for official states) | This request is :state. |

## States

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **Not drawn:** New, assigned to me: Note with Start Work (primary), then Cancel Request below the divider. On Hold, assigned to me: Note with Resume Work (primary), then Cancel Request. Neither hint has a "Required for" list. Closed or Cancelled: the notice "No further changes can be made." and no buttons.
- **Validation error:** a change that needs a note, sent without one, returns with the rule's message on `#note` (for example "Enter a note explaining why the request is on hold.") and the typed text kept (messages: [API Design](../plans-and-milestones/04-api-design.md)).
- **Server rejection:** as in S4. Typical cases: the request changed meanwhile (409 `stale_state`), another agent took it over (403 `not_assignee`; the shared form is gone, so the note is shown as text) or won an Assign to Me race (409 `already_assigned`).
- **Not found:** agents see every request, so only a missing id gives the 404 page ([S8](S8-error-pages.md)).

## Behaviour and Interactions

- Assign to Me: a `PUT /requests/{id}/assignee` form (`requests.assignee.update`, `@method('PUT')`, `@csrf`) that posts nothing else.
- The shared form posts to `requests.transitions.store` with `@csrf`, hidden `expected_state`, `form_id` `change`, `note` and the clicked button's `to_state`.
- Cancel Request, Close Request and Take Over are one-button GET forms (`data-confirm-dialog`) to `/requests/{id}/transitions/cancelled`, `.../transitions/closed` and `.../assignee/take-over`, opening [S7](S7-confirm-steps.md); `confirm-dialog.js` copies the shared note into the dialog's empty note field.
- Post/Redirect/Get back here with a success message ([S9](S9-messages-and-session-warning.md)). The server re-checks every submission; hidden buttons are never the only guard.

## Accessibility Notes

- Accessible names start with the visible text, with context as trailing hidden text, for example "Assign to Me (SR-0020)".
- The note hint says the requester can see the note; the divider keeps the shared note apart from confirm-step notes.
- Field ids stay unique: `note` here, confirm-step fields their own.

## Requirements and Tests

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **Requirements:** R3.5 | R3.6 | R4.1 | R4.4 | R4.5 | R4.6 | R4.7 | R4.8 | R5.1 | R5.3 | R5.6 | R5.7 | R6.3 | RG.6 | A-07 | A-16
- **Tests:** T-004 | T-005 | T-144 | T-145 | T-146 | T-147 | T-148 | T-156 | T-158 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
