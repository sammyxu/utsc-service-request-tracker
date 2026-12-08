# S7 | Confirm Steps

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Route:** /requests/{id}/transitions/{state} and /requests/{id}/assignee/take-over | **Seen By:** Both

> **Settled 2026-12-07:** Q-01 (the official lifecycle table) | D-05 (the official lifecycle) | D-07 (only the assigned agent makes agent changes, plus row 1) | Q-04 (requesters confirm and reopen; no cancellation)

## In Short

- A pause before every change into a final state (Close Request, Confirm Resolution) and before Take Over (D-31).
- A plain GET page that works without JavaScript; `confirm-dialog.js` (post-Must queue item 2, built 2026-12-08) upgrades it to a native `<dialog>` on the detail page, from the same `App\Support\ConfirmStep`.
- The danger confirmation comes first, then "Go Back", never "Cancel".
- Each step has its own optional note field; validation errors return to the same confirm page.

## Purpose

Irreversible changes and handovers get a deliberate second step with room for a reason, so a misclick never closes a request or takes it from a colleague. The triggers live on [S4](S4-request-detail-requester.md) and [S6](S6-request-detail-agent.md).

## Wireframe (Desktop)

Legend as in [S4](S4-request-detail-requester.md#wireframe-desktop). Page version: Riley Requester confirms the resolution of SR-0013 (Guided Tour step 1); page title "Confirm Resolution of SR-0013? | Campus IT Service Request Tracker".

```text
+----------------------------------------------------------------------------------+
| (shared header: Riley Requester | Requester; My Requests keeps its nav bar)
+==================================================================================+
| _Back to SR-0013_  [1]
| SR-0013 | Question about recycling an old desktop computer  [2]
| Confirm the Resolution?  [3]
| Confirming the resolution closes SR-0013. If the problem comes back, you will need
| to submit a new request.
|
| Anything to Add? (Optional)  [4]
| The agent can see this note. Up to 2,000 characters.
| [____________________________________________________________]
| [____________________________________________________________]
|
| [ Yes, Confirm Resolution ]   _Go Back_  [5]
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
4. The first control. The page version does not autofocus, so the heading and the body, which says what the change does, are read first.
5. The "Yes" button comes first, filled in the danger style (the only danger button in the app); "Go Back" is a link to the detail page.
6. Named by its heading, which takes initial focus (`tabindex="-1"` plus `autofocus`), never a field or the danger button.
7. "Go Back" is a `formmethod="dialog"` button; Esc does the same.

## Copy

| Element | Exact Copy | Case Rule |
|---|---|---|
| Back link | Back to :number | Title Case |
| Eyebrow | :number \| :title | Title as typed |
| Dismiss control | Go Back | Title Case |
| Per-step labels | Page Title, Heading, Field and Confirm Button columns below | Title Case |
| Per-step sentences | Body and Hint columns below | Sentence case |

| Confirm Step | Page Title | Heading | Body (Sentence Case) | Field | Hint (Sentence Case) | Confirm Button |
|---|---|---|---|---|---|---|
| Close, by the assigned agent | Close :number? | Close This Request? | :number will be closed. Closed requests cannot be reopened. | Closing Note (Optional) | The requester can see this note. Up to 2,000 characters. | Yes, Close Request |
| Confirm Resolution, by the requester | Confirm Resolution of :number? | Confirm the Resolution? | Confirming the resolution closes :number. If the problem comes back, you will need to submit a new request. | Anything to Add? (Optional) | The agent can see this note. Up to 2,000 characters. | Yes, Confirm Resolution |
| Take Over, by an agent | Take Over :number? | Take Over This Request? | :number is assigned to :agent. Taking over assigns it to you and is recorded in the history. | Note (Optional) | The requester can see this note. Up to 2,000 characters. | Yes, Take Over |
| Any other change into a final state (fallback, for a lifecycle change) | :label :number? | :label? | :number will move to :state. No further changes can be made after that. | Note (Optional) | By role: the agent's hint "The requester can see this note. Up to 2,000 characters.", the requester's "The agent can see this note. Up to 2,000 characters." | Yes, :label |

`:label` is the rule's button label and `:state` the label of the state it moves to. Each element falls back on its own, so a new rule can borrow the title and keep its own button, for example ([Changing the Lifecycle](../plans-and-milestones/03-domain-and-data-design.md#changing-the-lifecycle)).

## States

- **Validation error (422):** back to this page with the error summary linking to the note field, the message under the hint (for example "Note must be 2,000 characters or fewer."), `aria-invalid="true"`, the text kept and "Error: " in the title. No confirm step has a required note (messages: [API Design](../plans-and-milestones/04-api-design.md)).
- **Domain rejection (409 or domain 403):** to the detail page, error summary linked to `#request-status`; the typed note appears below the status line, because its form is not on that page.
- **The dialog's note:** each detail page renders it empty and without an error, as the confirm page is when first opened, so a refused change's note shows only below the status line, never refilled in the dialog. After a refused change the detail page's dialog offers the step for the request as it now stands, for example Take Over from the agent who holds it now.
- **No longer available:** a final state the viewer cannot choose now (after Back or a reload), or a Take Over that no longer applies, redirects to the detail page with an information message ([S9](S9-messages-and-session-warning.md#copy)).
- **Refused:** an unknown or non-final `{state}` is a 404; a requester on the Take Over route gets the 403 page "Only agents can assign requests." ([S8](S8-error-pages.md)); a caller the policy's `transition` ability refuses gets the 403 page on a state's confirm step, as on `POST .../transitions`.

## Behaviour and Interactions

- Each step is an `App\Support\ConfirmStep`, from `transition()` for a change into a final state or `takeOverFor()` while Take Over applies: the one source of its copy, form, hidden fields, ids and routes. Its page (`service-requests/confirm`, the one S7 view, for both confirm routes), its dialog, its trigger and the web Form Requests' redirects all read it.
- Triggers are one-button GET forms (`<x-confirm-trigger>`) on S4 and S6, whose `data-confirm-dialog` holds the step's dialog id (`confirm-closed-dialog`, `take-over-dialog`). `requests.transitions.confirm` renders only for a final state that `Lifecycle::availableTo()` offers the viewer now, after a 404 for a non-final state and a check of the policy's `transition` ability; `requests.assignee.confirm` has `can:assign`.
- The form posts to `requests.transitions.store` (Take Over: `requests.assignee.update` with `@method('PUT')`) with `<x-csrf />`, hidden `to_state` and `expected_state` (Take Over: `take_over_from`), `form_id` `confirm-closed` or `take-over`, and `note` with id `close-note` or `take-over-note`. The step names its own form ids; its note id and its trigger's hint id (`confirm-closed-hint`) follow `App\Support\ElementIds` (`note()`, `hint()`).
- Dialog enhancement: the detail page carries each step's `<dialog>` (`<x-confirm-dialog>`), rendered from the same `ConfirmStep` through `<x-confirm-step>`, inside a `<template>` on the layout's "dialogs" stack after the footer, outside `<main>`, with `confirm-dialog.js`; both come only with a trigger. The script intercepts the trigger, places the dialog in the page and calls `showModal()`; its form is the confirm page's form, so it posts the same fields, and success and validation errors come back exactly as they do from the page. It falls back to the page when `showModal` or the dialog is missing ([JavaScript Inventory](README.md#javascript-inventory)).
- Success redirects to the detail page with a success message ([S9](S9-messages-and-session-warning.md)). The server enforces the rules with or without the step.

## Accessibility Notes

- The dialog is modal: the background is inert, and closing it (Go Back or Esc) returns focus to the trigger and keeps any note typed so far for the next time it opens.
- Every note field here is optional, and its label says "(Optional)".
- The dialog fades in and rises into place only inside `prefers-reduced-motion: no-preference`.
- On short screens the dialog scrolls, and its scroll padding keeps each control's focus ring in view as Tab reaches it (checked at 320 by 568 and 320 by 480).
- A known limit at 400% zoom (320 by 256 CSS px): when the note gets focus, Chrome centres its caret in the dialog's visible area, so the bottom of the textarea and its focus ring end 11px below the dialog's edge. Neither `scroll-margin` nor `scroll-padding` changes this, and it lies beyond the 320 CSS px and 200% zoom bar; [S3](S3-new-request.md) records a similar 400% limit.

## Requirements and Tests

- **Requirements:** R3.9 | R4.4 | R5.1 | R6.3 | A-06 | A-08 | A-09 | A-26
- **Tests:** T-141 | T-155 | T-158 | T-159 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
