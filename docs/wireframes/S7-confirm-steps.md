# S7 | Confirm Steps

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Route:** /requests/{id}/transitions/{state} and /requests/{id}/assignee/take-over | **Seen By:** Both

> **Settled 2026-12-06:** D-05 (provisional lifecycle) | D-07 (only the assigned agent makes agent changes) | Q-01 (official lifecycle table) | Q-04 (requester cancel and confirm)

## In Short

- A pause before every change into a final state (Cancel Request, Close Request, Confirm Resolution) and before Take Over (D-31).
- A plain GET page that works without JavaScript; `confirm-dialog.js` (post-Must queue) upgrades it to a native `<dialog>`.
- The danger confirmation comes first, then "Go Back", never "Cancel", which here means cancelling a request.
- Each step has its own note field; validation and required-note errors return to the same confirm page.

## Purpose

Irreversible changes and handovers get a deliberate second step with room for a reason, so a misclick never cancels or closes a request or takes it from a colleague. The triggers live on [S4](S4-request-detail-requester.md) and [S6](S6-request-detail-agent.md).

## Wireframe (Desktop)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Legend as in [S4](S4-request-detail-requester.md#wireframe-desktop). Page version: Riley Requester cancels SR-0005 (On Hold); page title "Cancel SR-0005? | Campus IT Service Request Tracker".

```text
+----------------------------------------------------------------------------------+
| (shared header: Riley Requester | Requester; My Requests keeps its nav bar)
+==================================================================================+
| _Back to SR-0005_  [1]
| SR-0005 | Wi-Fi keeps dropping in the library  [2]
| Cancel This Request?  [3]
| SR-0005 will be cancelled and no further work will be done. You cannot undo this.
|
| Reason for Cancelling (Optional)  [4]
| Let the agent know why you are cancelling. Up to 2,000 characters.
| [____________________________________________________________]
| [____________________________________________________________]
|
| [ Yes, Cancel Request ]   _Go Back_  [5]
+----------------------------------------------------------------------------------+
```

Dialog version: Avery Agent takes over SR-0015 from Alex Agent (Guided Tour step 5).

```text
+----------------------------------------------------------------------------------+
| (S6 for SR-0015 behind the dialog: inert and dimmed)
|     +----------------------------------------------------------------------+
|     | Take Over This Request?  [6]                                         |
|     | SR-0015 is assigned to Alex Agent. Taking over assigns it to you     |
|     | and is recorded in the history.                                      |
|     | Note (Optional)                                                      |
|     | The requester can see this note. Up to 2,000 characters.             |
|     | [______________________________________________________________]     |
|     | [ Yes, Take Over ]   [ Go Back ]  [7]                                |
|     +----------------------------------------------------------------------+
+----------------------------------------------------------------------------------+
```

## Annotations

1. "Back to :number" returns to the detail page.
2. Eyebrow `<p>` ":number | :title" names the request.
3. H1, the step's heading.
4. The first control. The page version does not autofocus, so the heading and body (including "You cannot undo this.") are read first.
5. The "Yes" button comes first, filled in the danger style (the one place a danger button is filled); "Go Back" is a link to the detail page.
6. Named by its heading, which takes initial focus (`tabindex="-1"` plus `autofocus`), never a field or the danger button.
7. "Go Back" is a `formmethod="dialog"` button; Esc does the same.

## Copy

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

| Element | Exact Copy | Case Rule |
|---|---|---|
| Back link | Back to :number | Title Case |
| Eyebrow | :number \| :title | Title as typed |
| Dismiss control | Go Back | Title Case |
| Per-step labels | Page Title, Heading, Field and Confirm Button columns below | Title Case |
| Per-step sentences | Body and Hint columns below | Sentence case |

| Confirm Step | Page Title | Heading | Body (Sentence Case) | Field | Hint (Sentence Case) | Confirm Button |
|---|---|---|---|---|---|---|
| Cancel, by the requester | Cancel :number? | Cancel This Request? | :number will be cancelled and no further work will be done. You cannot undo this. | Reason for Cancelling (Optional) | Let the agent know why you are cancelling. Up to 2,000 characters. | Yes, Cancel Request |
| Cancel, by the assigned agent | Cancel :number? | Cancel This Request? | :number will be cancelled and no further work will be done. The requester can see your reason. You cannot undo this. | Reason for Cancelling | Required. The requester can see this reason. Up to 2,000 characters. | Yes, Cancel Request |
| Close, by the assigned agent | Close :number? | Close This Request? | :number will be closed. Closed requests cannot be reopened. | Closing Note (Optional) | The requester can see this note. Up to 2,000 characters. | Yes, Close Request |
| Confirm Resolution, by the requester | Confirm Resolution of :number? | Confirm the Resolution? | Confirming the resolution closes :number. If the problem comes back, you will need to submit a new request. | Anything to Add? (Optional) | The agent can see this note. Up to 2,000 characters. | Yes, Confirm Resolution |
| Take Over, by an agent | Take Over :number? | Take Over This Request? | :number is assigned to :agent. Taking over assigns it to you and is recorded in the history. | Note (Optional) | The requester can see this note. Up to 2,000 characters. | Yes, Take Over |

## States

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **Validation or required-note error (422):** back to this page with the error summary linking to the note field, the message under the hint, `aria-invalid="true"`, the text kept and "Error: " in the title. An agent's cancel without a reason gets "Enter a reason for cancelling the request." on Reason for Cancelling (messages: [API Design](../plans-and-milestones/04-api-design.md)).
- **Domain rejection (409 or domain 403):** to the detail page, error summary linked to `#request-status`; the typed note appears below the status line, because its form is not on that page.
- **No longer available:** a final state the viewer cannot choose now (after Back or a reload), or a Take Over that no longer applies, redirects to the detail page with an information message ([S9](S9-messages-and-session-warning.md#copy)).
- **Refused:** an unknown or non-final `{state}` is a 404; a requester on the Take Over route gets the 403 page "Only agents can assign requests." ([S8](S8-error-pages.md)).

## Behaviour and Interactions

- Triggers are one-button GET forms with `data-confirm-dialog` on S4 and S6. `requests.transitions.confirm` renders only for a final state that `Lifecycle::availableTo()` offers the viewer now; `requests.assignee.confirm` has `can:assign`.
- The form posts to `requests.transitions.store` (Take Over: `requests.assignee.update` with `@method('PUT')`) with `@csrf`, hidden `to_state` and `expected_state` (Take Over: `take_over_from`), `form_id` `confirm-cancelled`, `confirm-closed` or `take-over`, and `note` with id `cancel-note`, `close-note` or `take-over-note`.
- Dialog enhancement: `confirm-dialog.js` intercepts the trigger and calls `showModal()` on the matching `<dialog>`, rendered from the same partial; it copies the S6 shared note into the dialog's empty note field and falls back to the page when `showModal` is missing.
- Success redirects to the detail page with a success message ([S9](S9-messages-and-session-warning.md)). The server enforces the rules with or without the step.

## Accessibility Notes

- The dialog is modal: the background is inert, and closing it returns focus to the trigger.
- Optional fields say "(Optional)"; the agent's cancel hint starts with "Required."
- The dialog fades in and rises into place only inside `prefers-reduced-motion: no-preference`.

## Requirements and Tests

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **Requirements:** R3.9 | R4.4 | R5.1 | R6.3 | A-06 | A-08 | A-09
- **Tests:** T-141 | T-155 | T-158 | T-159 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
