# S9 | Messages and Session Warning

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Route:** Every page (messages); signed-in pages (session warning) | **Seen By:** Both

> **Settled 2026-12-06:** D-05 (provisional lifecycle, for the per-change messages) | Q-01 (official lifecycle table)

## In Short

- Success and information messages appear at the top of `<main>` after a redirect, take focus, and stay until the next page load.
- Validation errors and rejected changes use the error summary ("There Is a Problem") instead; a page never shows both.
- Signed-in pages warn five minutes before the 60-minute idle limit, and Stay Signed In extends the session any number of times (WCAG 2.2.1, D-32).
- The per-change success messages follow the provisional lifecycle; the sign-in, sign-out and session copy does not.

## Purpose

One predictable place and pattern for feedback, so every user, including screen-reader users, knows at once whether an action worked; and a way to stay signed in on shared campus computers without losing typed work.

## Wireframe (Desktop)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Legend as in [S4](S4-request-detail-requester.md#wireframe-desktop). Riley Requester has just confirmed the resolution of SR-0013 ([S7](S7-confirm-steps.md)).

```text
+----------------------------------------------------------------------------------+
| (shared header: Riley Requester | Requester)
+==================================================================================+
| +------------------------------------------------------------------------------+
| | (icon) Thanks for confirming. SR-0013 is now closed.  [1]
| +------------------------------------------------------------------------------+
| _Back to My Requests_
| SR-0013 | Other | Low Priority
| Question about recycling an old desktop computer  [2]
| (rest of S4)
+----------------------------------------------------------------------------------+
```

Information message on Sign In, and the error summary on New Request submitted empty:

```text
+----------------------------------------------------------------------------------+
| (icon) Sign in to continue.  [3]
| Sign In
+----------------------------------------------------------------------------------+
| There Is a Problem  [4]
| _Enter a title._
| _Enter a description._
| _Select a category._
| _Select a priority._
| New Request
+----------------------------------------------------------------------------------+
```

The session time-out warning, on any signed-in page:

```text
+----------------------------------------------------------------------------------+
| (page behind the dialog: inert and dimmed)
|     +----------------------------------------------------------------------+
|     | Your Session Is About to End  [5]                                    |
|     | For your security, you will be signed out in about 5 minutes because |
|     | there has been no activity. Anything you have typed but not          |
|     | submitted will be lost.                                              |
|     | [ Stay Signed In ]   [ Sign Out ]  [6]                               |
|     +----------------------------------------------------------------------+
|     | Your session has already ended. Copy anything you have typed, then   |
|     | sign in again.  [7]                                                  |
|     +----------------------------------------------------------------------+
+----------------------------------------------------------------------------------+
```

## Annotations

1. Success message: visually hidden "Success:" prefix, decorative icon, `tabindex="-1"` plus `autofocus`; no auto-dismiss and no close button.
2. The H1 follows the message block.
3. Information message: visually hidden "Information:" prefix; otherwise as [1].
4. Error summary: `role="alert"`, focused on load, one link per message in field order to the field id; radio groups link to their first option (`#category-hardware`, `#priority-low`).
5. `<dialog id="session-timeout" aria-labelledby="session-timeout-title" data-lifetime-minutes="{{ config('session.lifetime') }}">`, rendered by every signed-in layout and opened with `showModal()`, focus on its H2.
6. Stay Signed In (primary) posts to `POST /session/keep-alive` and restarts the timer; Sign Out submits the sign-out form.
7. Failure text, set with `textContent` after any response other than 204.

## Copy

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

| Element | Exact Copy | Case Rule |
|---|---|---|
| Hidden prefixes | Success: \| Information: | Sentence case |
| Error summary heading | There Is a Problem | Title Case |
| Dialog heading (H2) | Your Session Is About to End | Title Case |
| Dialog body | For your security, you will be signed out in about 5 minutes because there has been no activity. Anything you have typed but not submitted will be lost. | Sentence case |
| Dialog buttons | Stay Signed In \| Sign Out | Title Case |
| Dialog failure text | Your session has already ended. Copy anything you have typed, then sign in again. | Sentence case |

Success and information messages (sentence case; `:number` is "SR-0042"):

| Event | Message |
|---|---|
| Request submitted | Request :number has been submitted. You can follow its progress on this page. |
| Assign to Me | :number is now assigned to you. |
| Take Over | :number is now assigned to you instead of :agent. |
| Start Work, Resume Work | :number moved from :from to :to. |
| Put on Hold | :number is now on hold. |
| Resolve Request | :number is now resolved. The requester can confirm the fix or reopen it. |
| Close Request (agent) | :number is now closed. |
| Confirm Resolution (requester) | Thanks for confirming. :number is now closed. |
| Reopen Request | :number has been reopened and is back in progress. |
| Cancel Request | :number has been cancelled. |
| Any other change (fallback) | :number moved from :from to :to. |
| Signed out (information) | You have signed out. |
| Guest redirected (information) | Sign in to continue. |
| Guest redirected after posting (information) | Your session ended, so your last change was not saved. Sign in, then try again. |
| Confirm step no longer available (information) | :number is now :state, so that change is no longer available. |
| Take Over no longer applies (information) | :number is no longer assigned to another agent, so there is nothing to take over. |

## States

- **One message block per page:** `<main>` opens with the error summary or the message, never both, then the H1. Static notices on [S6](S6-request-detail-agent.md) are paragraphs in Actions, not messages.
- **Expired session:** a post sent after the session ended lands on Sign In with "Your session ended, so your last change was not saved. Sign in, then try again." and returns to its page after sign-in.
- **Keep-alive fails:** the session has already ended, or the response is anything but 204, so the dialog shows the failure text.
- **No JavaScript:** messages work unchanged; the session still ends at the idle limit, without a warning, and the README Accessibility section says so.

## Behaviour and Interactions

- Messages are flashed on the redirect (Post/Redirect/Get) and shown once. If `autofocus` proves unreliable, `focus-on-load.js` (5 lines) takes over.
- `session-timeout.js` (Must, M4) opens the dialog 5 minutes before `data-lifetime-minutes` elapses since page load, so 55 minutes after load with `SESSION_LIFETIME=60`.
- Stay Signed In sends the `X-CSRF-TOKEN` header from `<meta name="csrf-token">`; `session.keep-alive` returns 204 with `Cache-Control: no-store`, any authenticated request refreshes the session, and the timer restarts, any number of times. The script never pings unprompted.
- Sign Out is the normal `POST /sign-out` form, which redirects to Sign In with "You have signed out." Session settings: [Security and Privacy Design](../plans-and-milestones/05-security-and-privacy-design.md).

## Accessibility Notes

- Messages arrive with a page load and take focus; apart from the error summary's `role="alert"`, there are no live regions. Text works without the icon or colour.
- WCAG 2.2.1 (Level A): warned 5 minutes ahead and extendable with one button, any number of times; `session-timeout.js` is the one script conformance relies on.
- The dialog is modal and named by its H2; it fades in and rises into place only inside `prefers-reduced-motion: no-preference`.

## Requirements and Tests

- **Requirements:** R1.3 | R2.1 | R2.6 | R4.1 | R4.4 | RG.8 | RC.11
- **Tests:** T-134 | T-135 | T-139 | T-140 | T-146 | T-155 | T-158 | T-183 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
