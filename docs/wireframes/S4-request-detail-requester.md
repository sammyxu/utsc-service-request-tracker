# S4 | Request Detail, Requester View

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Route:** /requests/{id} | **Seen By:** Requester

> **Settled 2026-12-06:** D-05 (provisional lifecycle) | Q-01 (official lifecycle table) | Q-04 (requester cancel, confirm and reopen) | D-16 (404 for another requester's request)

## In Short

- One of the requester's own requests: status block, Details, Description, Actions (only when a change is available) and History.
- A plain-language status line sits under the state badge; a Latest Note block repeats the note that set the current state.
- Cancel Request (New, In Progress, On Hold) and Confirm Resolution (Resolved) open a confirm step ([S7](S7-confirm-steps.md)); Reopen Request (Resolved) needs a note; final states offer nothing.
- A rejected change returns here with the error summary linked to the status block; a typed note is never lost.

## Purpose

Lets a requester follow their request, close the loop without comments (confirm the fix, reopen it with a note, or cancel it) and see its History (brief feature 6). The agent version is [S6](S6-request-detail-agent.md).

## Wireframe (Desktop)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Legend: `[ Button ]` | `{State badge}` | `_link_` | `[____]` field | `[1]` callout. Riley Requester on SR-0013 (Guided Tour step 1), seeded 6 Dec 2026. Max width 52rem.

```text
+----------------------------------------------------------------------------------+
| (shared header: Riley Requester | Requester; My Requests keeps its nav bar)  [1]
+==================================================================================+
| _Back to My Requests_
| SR-0013 | Other | Low Priority  [2]
| Question about recycling an old desktop computer  [3]
| {Resolved}  Alex Agent marked this request as resolved. Is the problem fixed?  [4]
| Latest Note  [5]
| Alex Agent | 5 Dec 2026, 10:45 a.m.
| Bring it to the IT service counter. We will erase the drive before it is recycled.
|
| Details  [6]
| Number       SR-0013                    State           Resolved
| Priority     Low                        Category        Other
| Requester    Riley Requester (you)      Assigned Agent  Alex Agent
| Submitted    29 Nov 2026, 11:20 a.m.    Last Updated    5 Dec 2026, 10:45 a.m.
| Assigned     29 Nov 2026, 1:00 p.m.     Resolved        5 Dec 2026, 10:45 a.m.
|
| Description
| I have an old desktop computer to recycle. What is the right way to do it?
|
| Actions  [7]
| [ Confirm Resolution ]  Choose this if the problem is fixed. It closes the request.
| What Is Still Not Working?  [8]
| Required to reopen. The agent can see this note. Up to 2,000 characters.
| [____________________________________________________________]
| [ Reopen Request ]
|
| History  [9]
| 4 entries, oldest first
| o  Riley Requester | Requester | 29 Nov 2026, 11:20 a.m.
| :  Submitted the request in the New state.
| o  Alex Agent | Agent | 29 Nov 2026, 1:00 p.m.
| :  Assigned the request to themselves.
| o  Alex Agent | Agent | 29 Nov 2026, 1:05 p.m.
| :  Changed the state from New to In Progress.
| o  Alex Agent | Agent | 5 Dec 2026, 10:45 a.m.
|    Changed the state from In Progress to Resolved.
|    Note
|    Bring it to the IT service counter. We will erase the drive before it is recycled.
+----------------------------------------------------------------------------------+
```

Rejected change: Alex Agent closed SR-0013 while Riley typed a reopen note (sample text).

```text
+----------------------------------------------------------------------------------+
| There Is a Problem  [10]
| _SR-0013 changed while you were viewing it, so your change was not made. It is
| now Closed. Check the latest details, then try again._
+----------------------------------------------------------------------------------+
| SR-0013 | Other | Low Priority
| Question about recycling an old desktop computer
| {Closed}  This request is closed. If you still need help, _submit a new request_.
| Your note was not saved. Copy it if you still need it:  [11]
| The service counter could not take it today. Where else can I drop it off?
| (Details, Description, History; no Actions section)
+----------------------------------------------------------------------------------+
```

## Annotations

1. Shared header ([wireframes README](README.md)); the parent's nav bar stays, without `aria-current`.
2. Eyebrow `<p>`, not a heading; separators via `<x-meta>`.
3. H1: the request title as typed, never re-cased.
4. `<div id="request-status" tabindex="-1">`: badge (text, decorative icon, hidden "State:" prefix) and status line.
5. Only when the history entry that set the current state has a note; escaped, `white-space: pre-wrap`.
6. `<dl>` in this order; Assigned, Resolved, Closed or Cancelled appear when set. One pair per row below 40rem (the only narrow-screen change). Agent names, never agent emails.
7. Only when a change is available; Confirm Resolution is primary. New, In Progress and On Hold show the cancel intro and a danger-style Cancel Request instead.
8. `form_id` `reopen`, field id `reopen-note`.
9. An `<ol>`, oldest first.
10. Error summary, focused on load; its link targets `#request-status`.
11. Shown when the note's form is not on the page: the request is now final (no Actions section), or the note came from a confirm step.

## Copy

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

| Element | Exact Copy | Case Rule |
|---|---|---|
| Page title | :number \| :title (title cut to 60 characters) | Title as typed |
| Back link | Back to My Requests | Title Case |
| Eyebrow | :number \| :category \| :priority Priority | Title Case |
| Section headings | Details \| Description \| Actions \| History | Title Case |
| Details labels | Number \| State \| Priority \| Category \| Requester \| Assigned Agent \| Submitted \| Last Updated \| Assigned \| Resolved \| Closed or Cancelled (by state) | Title Case |
| Latest Note | Label "Latest Note"; meta line ":name \| :time" | Title Case |
| Buttons | Cancel Request \| Confirm Resolution \| Reopen Request | Title Case |
| Reopen label | What Is Still Not Working? | Title Case |
| Cancel intro | No longer need help? You can cancel this request. | Sentence case |
| Confirm Resolution hint | Choose this if the problem is fixed. It closes the request. | Sentence case |
| Reopen hint | Required to reopen. The agent can see this note. Up to 2,000 characters. | Sentence case |
| Unsaved note | Your note was not saved. Copy it if you still need it: | Sentence case |
| Final-state link | submit a new request (inside the status line) | Sentence case |
| History count | 1 entry, oldest first; :count entries, oldest first | Sentence case |
| History meta | :name \| :role \| :time (`:role` is the snapshot `actor_role` label) | n/a |
| History sentences | `created`: Submitted the request in the :state state.; `state_changed`: Changed the state from :from to :to.; `assignee_changed`: Assigned the request to themselves. or Took over the request from :previous. | Sentence case |
| History note label | Note | Title Case |

Status lines, requester column (agent column in [S6](S6-request-detail-agent.md#copy)):

| State | Requester Sees |
|---|---|
| New, unassigned | An agent has not picked up this request yet. |
| New, assigned | :agent has picked up this request. |
| In Progress | :agent is working on this request. |
| On Hold | This request is on hold. The latest note below explains why. |
| Resolved | :agent marked this request as resolved. Is the problem fixed? |
| Closed | This request is closed. If you still need help, submit a new request. |
| Cancelled | This request was cancelled. If you still need help, submit a new request. |
| Any state without a line (fallback for official states) | This request is :state. |

## States

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **No Latest Note:** the entry that set the state has no note (SR-0004, SR-0007).
- **Validation error:** Reopen Request without a note shows "Enter a note explaining what is still not working." on the field, the error summary linking to `#reopen-note`, the text kept and "Error: " in the title (messages: [API Design](../plans-and-milestones/04-api-design.md)).
- **Server rejection** (409 or a domain 403): one message in the error summary, linked to `#request-status`; the page shows the current state; the note is refilled in its form or shown as text.
- **Not found:** a missing id and another requester's request show the same 404 page ([S8](S8-error-pages.md)).

## Behaviour and Interactions

- Cancel Request and Confirm Resolution are one-button GET forms (`data-confirm-dialog`) to `/requests/{id}/transitions/cancelled` and `/requests/{id}/transitions/closed` (`requests.transitions.confirm`), opening [S7](S7-confirm-steps.md).
- Reopen Request posts to `requests.transitions.store` with `@csrf`, `to_state` `in_progress`, hidden `expected_state` `resolved`, `form_id` `reopen` and `note`.
- Post/Redirect/Get back to `/requests/{id}`, focused on the success message ([S9](S9-messages-and-session-warning.md)) or the error summary.
- `old()` values and note errors fill only the form whose `form_id` equals `old('form_id')`. No JavaScript is needed; `submit-once.js` blocks a second submit.

## Accessibility Notes

- One H1, then H2s for Details, Description, Actions and History; `<x-meta>` separators read as pauses, not "vertical line".
- The reopen field has a visible label, a hint linked by `aria-describedby`, and `aria-invalid="true"` on error.
- History sentences use words, never arrow glyphs; times render in `<time datetime="...Z">`.

## Requirements and Tests

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **Requirements:** R3.2 | R3.5 | R3.6 | R4.6 | R5.1 | R5.3 | R5.6 | R6.2 | R6.3 | R6.4 | R6.7 | R9.3 | RC.7 | RC.11 | A-08 | A-16 | A-23
- **Tests:** T-006 | T-141 | T-144 | T-148 | T-149 | T-150 | T-151 | T-156 | T-159 | T-181 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
