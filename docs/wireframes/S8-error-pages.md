# S8 | Error Pages

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Route:** Any URL (rendered on error) | **Seen By:** Both

> **Settled 2026-12-06:** D-16 (404, not 403, for another requester's request). **Still open, on its default:** Q-11 (how error pages name IITS support; default "IT support")

> **Settled 2026-12-08:** every web 5xx other than 500 and 503 gets the generic 500 page with the Reference (`errors/5xx` reuses the 500 view), its eyebrow showing the real status code

## In Short

- One template for 403, 404, 419, 429, 500 and 503, plus a fallback for any other 4xx, 401 and 402 included, and the 500 page for any other 5xx; guests can see them too.
- Every page shows a code eyebrow, a Title Case heading, a sentence-case body, the Reference with its time, and a link that suits the viewer.
- 500, 503 and any other 5xx use a minimal layout that makes no database, session or authentication calls, and never show exception details, whatever `APP_DEBUG` says.
- Another requester's request gets the same 404 as a request that does not exist.

## Purpose

Failures stay calm and generic but traceable: the Reference ties the page to the server's log line, so IT support can find what happened while the page itself reveals nothing.

## Wireframe (Desktop)

Legend as in [S4](S4-request-detail-requester.md#wireframe-desktop). Avery Agent opens New Request (`GET /requests/new`), which only requesters may use.

```text
+----------------------------------------------------------------------------------+
| (shared header: Avery Agent | Agent)
+==================================================================================+
| Error 403  [1]
| You Do Not Have Access to This Page  [2]
| Only requesters can submit requests. If you think this is a mistake, contact IT
| support and quote the reference below.  [3]
| Reference: 01KC2Z8Q4N6V3J5T7W9X1Y2Z3A | 6 Dec 2026, 2:30 p.m.  [4]
| _Go to Request Queue_  [5]
+----------------------------------------------------------------------------------+
```

The 500 page, minimal layout:

```text
+----------------------------------------------------------------------------------+
| Campus IT Service Request Tracker  [6]
+==================================================================================+
| Error 500
| Something Went Wrong
| An unexpected problem stopped this page from loading. It has been logged. Try
| again in a few minutes. If it keeps happening, contact IT support and quote the
| reference below.
| Reference: 01KC2Z8Q4N6V3J5T7W9X1Y2Z3A | 6 Dec 2026, 2:30 p.m.
| _Go to the Home Page_  [7]
+----------------------------------------------------------------------------------+
```

## Annotations

1. Code eyebrow, useful when someone reads the page out to IT support.
2. A full-sentence heading, still Title Case.
3. On a 403, the body starts with the policy's denial message (`:reason`).
4. "Reference: :reference | :time" in selectable `<code>`: the correlation ID of the failed HTTP request (a ULID, also sent as `X-Correlation-ID` and carried by every log line) and the time in the one display format. Generation and logging: [Security and Privacy Design](../plans-and-milestones/05-security-and-privacy-design.md).
5. Role-aware: "Go to My Requests" for requesters, "Go to Request Queue" for agents, "Go to Sign In" for guests.
6. Minimal layout for 500, 503 and any other 5xx: the product name, no user block, no nav.
7. 429 and 500 (and so any other 5xx) link to `/`, which sends guests to Sign In and signed-in users to `/requests`; 503 has no link.

## Copy

| Element | Exact Copy | Case Rule |
|---|---|---|
| Eyebrow | Error :code | Title Case |
| Reference line | Reference: :reference \| :time | Title Case label |
| Role-aware links | Go to My Requests \| Go to Request Queue \| Go to Sign In | Title Case |
| Home link | Go to the Home Page | Title Case |
| 403 fallback reason | Your account does not have permission to do this. | Sentence case |

| Code | Page Title | Eyebrow | Heading | Body (Sentence Case) | Link |
|---|---|---|---|---|---|
| 403 | Access Denied | Error 403 | You Do Not Have Access to This Page | :reason If you think this is a mistake, contact IT support and quote the reference below. (`:reason` is the policy's denial message, such as "Only requesters can submit requests.", "Only agents can assign requests." or "Only agents can change the state of a request."; when the exception carries no message or Laravel's default "This action is unauthorized.", it is "Your account does not have permission to do this.") | By role |
| 404 | Page Not Found | Error 404 | Page Not Found | We could not find that page. Check the address, or use the link below to continue. | By role |
| 419 | Page Expired | Error 419 | This Page Has Expired | Your last action was not saved because this page was out of date, for example after a long time without activity or after signing in or out in another tab. Go back, reload the page and try again. | By role |
| 429 | Too Many Attempts | Error 429 | Too Many Attempts | You have tried this too many times in a short period. Wait :seconds seconds, then try again. (Pluralized with `trans_choice`: "Wait 1 second, then try again."; without `Retry-After`: "Wait a minute, then try again.") | Go to the Home Page |
| 500 | Something Went Wrong | Error 500 | Something Went Wrong | An unexpected problem stopped this page from loading. It has been logged. Try again in a few minutes. If it keeps happening, contact IT support and quote the reference below. | Go to the Home Page |
| 503 | Temporarily Unavailable | Error 503 | The Tracker Is Temporarily Unavailable | It is being updated. Try again in a few minutes. | None |
| Other 4xx | Request Not Completed | Error :code | We Could Not Complete That Action | Go back and try again. If it keeps happening, contact IT support and quote the reference below. | By role |
| Other 5xx | Something Went Wrong | Error :code (the real status, such as "Error 502" or "Error 504", as the 4xx fallback shows "Error 400") | Something Went Wrong | An unexpected problem stopped this page from loading. It has been logged. Try again in a few minutes. If it keeps happening, contact IT support and quote the reference below. | Go to the Home Page |

The `<title>` follows the shared pattern, for example "Access Denied | Campus IT Service Request Tracker".

## States

- **403:** a policy denial on a page or form, such as an agent on New Request or a requester on the Take Over confirm step. Role rejections of a state change do not use this page; they return to the detail page with the message in the error summary ([S4](S4-request-detail-requester.md), [S6](S6-request-detail-agent.md)).
- **404:** a missing id, a non-numeric id such as `/requests/SR-0042`, an unknown URL, or another requester's request: one identical page, so it never confirms that someone else's request exists. Unknown URLs and non-numeric ids, by any method, reach the web `fallback` route ([Web Routes](README.md#web-routes)), which runs in the `web` group, so their page shows the same signed-in header and role-aware link as a missing request's; a guest gets the same page, not Sign In. A known URL by the wrong method keeps the router's 405.
- **419:** rare by design. Laravel 13's `PreventRequestForgery` accepts same-origin posts by their `Sec-Fetch-Site` header, so current browsers never see it; a post from an expired session lands on Sign In instead ([S9](S9-messages-and-session-warning.md)) and returns to its page after sign-in. Only clients that send no `Sec-Fetch-Site` (older browsers, scripts) see this page, with no redirect back. Drafts are never kept in `localStorage`.
- **429:** sign-in throttling does not use this page; it puts its message on Email Address ([S1](S1-sign-in.md)).
- **400 and 413:** the 4xx fallback. A 400 is, among others, a request naming an untrusted host outside `local` and `testing` (SD-27); the page never names that host or links to it. A 413 is a form post larger than the server accepts (`post_max_size`), refused before anything reads the body, so no session starts and nothing is counted or saved.
- **500:** any unexpected exception; it is reported with its stack trace, and the page stays generic.
- **503:** maintenance mode (`php artisan down`). Every address, Sign In and unknown URLs included, gets this page with the Reference and no link; the guard runs before the `web` group, so no session starts, and `/up` keeps answering.
- **Any other 5xx** (for example a 502): the response keeps its status, and the page is the 500 page with its Reference, because `errors/5xx` reuses the 500 view, except that the eyebrow names the real code ("Error 502"); Laravel's own 5xx page never shows. Like the 500, it is reported with its stack trace and the correlation ID, so "It has been logged." holds; the 4xx pages and the 503 report nothing.

## Behaviour and Interactions

- Every HTTP exception renders through Laravel's own view lookup (`errors/{code}`, then `errors/4xx` or `errors/5xx`): `AccessDeniedHttpException` gets the 403 page with the policy's message, `NotFoundHttpException` the 404 page (Laravel's "No query results for model" text never shows), maintenance the 503 and any other 5xx `errors/5xx`. `bootstrap/app.php` sends any other `Throwable` to the generic 500 through `App\Http\Responses\ServerErrorPage`, which answers before Laravel's debug page whatever `APP_DEBUG` says; every error response carries `X-Correlation-ID`.
- The error pages use the shared header but mark no nav item (`navCurrent` false), so every 404 page is the same whichever route produced it. The 4xx views get `viewer` from the view composer; the 500 and 503 views do not.
- Views live in `resources/views/errors`. `401` and `402` render the 4xx fallback, because Laravel's own views for those codes would otherwise win over `errors/4xx`, and `5xx` reuses the 500 view, so Laravel's own 5xx view never wins either. The 5xx views read `Context::get('correlation_id')` and never print `$exception->getMessage()`.
- A renderer may pass `$reason` (403), `$retryAfter` (429), `$statusCode` (any other 4xx or 5xx, and the 500 page), `$reference` and `$viewer` (the signed-in viewer, for the header and the role-aware link). Without them the views read the exception's message, its `Retry-After` header and its status code, and `Context::get('correlation_id')`; with no viewer, a page shows the signed-out header, and a role-aware link is "Go to Sign In".
- The eyebrow's code is worked out once, in `App\Support\ErrorStatus::of()`, for the 4xx fallback and the 500 page (and so `errors/5xx`): a `$statusCode` passed in wins, then the HTTP exception's status code, then the page's default, 400 or 500.
- No forms and no JavaScript; the only control is the link.

## Accessibility Notes

- One H1 (the heading); the eyebrow sits above it and is not a heading.
- The Reference is real text in `<code>`, so it can be selected, copied or read aloud.
- Each code has its own page title; links name their destination, never "Click here".

## Requirements and Tests

- **Requirements:** R1.5 | R2.9 | R3.2 | R3.9 | R9.3 | RC.5 | RC.6
- **Tests:** T-006 | T-138 | T-141 | T-152 | T-178 (the untrusted-host 400) | T-179; T-117 covers the API's 500 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
