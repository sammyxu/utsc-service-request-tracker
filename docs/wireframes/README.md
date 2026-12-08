# Wireframes

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Related:** [Planning Documents](../plans-and-milestones/README.md) | [Feature Specs](../features/README.md)

> **Settled 2026-12-06:** D-02 (server-rendered Blade, no Node build; Q-07) | D-16 (404 for another requester's request; S4, S8 and the Web Routes) | D-24 (Demo Accounts panel; Q-10). Each screen file names its own.

> **Settled 2026-12-07:** Q-01 (the official lifecycle table) | D-05 (the official lifecycle) | D-07 (only the assigned agent makes agent changes, plus row 1; S6 and S7)

## In Short

- Nine screens, S1 to S9: server-rendered Blade pages that all work without JavaScript. The one script WCAG conformance relies on is the session time-out warning.
- One shared layout: skip link, a header with the role's navigation, one message block, the H1, and a footer that names the time zone.
- This README is the home for web routes, layout and navigation, copy conventions, accessibility requirements, the badge tone mapping and how the visual tokens are used (their values live in `public/css/tokens.css`), the JavaScript inventory, and views and components. Each screen file holds its own wireframe, copy, states and tests.
- The target is WCAG 2.1 AA plus the WCAG 2.2 items that cost nothing.
- Anything built on the lifecycle (S4, S6 and S7, the state badges, the State filter and the per-change messages) follows the brief's table, which Sam supplied on 2026-12-07.

## How to Read the Wireframes

- Low fidelity: wireframes fix content, order and hierarchy, not spacing. A box is the page at its maximum width; the shared header and footer are drawn in full here and on S1, and elsewhere as "(shared header: ...)".
- Legend: `[ Button ]` button or button-styled link | `{State badge}` | `_link_` | `[____]` field | `( )` radio, `(o)` selected | `!` field in error | `[1]` callout, explained under Annotations.
- Sample data is the seeded demo data: four fictional accounts and SR-0001 to SR-0020, seeded on 6 Dec 2026, in Toronto time ([Seed Data](../plans-and-milestones/03-domain-and-data-design.md#seed-data)). Other typed text is labelled sample text.
- Copy tables are verbatim and win over the drawings; `:name`-style placeholders are filled at run time.
- Screen files use these headings, in order: In Short | Purpose | Wireframe (Desktop) | Wireframe (Narrow Screen), only where the layout changes | Annotations | Copy | States | Behaviour and Interactions | Accessibility Notes | Requirements and Tests.

## Screen Inventory

The full page title is "{Page} | Campus IT Service Request Tracker". Screen files write the digits-only `{serviceRequest}` parameter as `{id}`.

| Screen | Route | Page Title ({Page} Part) |
|---|---|---|
| [S1 Sign In](S1-sign-in.md) | `GET /sign-in` (signed out) | Sign In |
| [S2 My Requests](S2-my-requests.md) | `GET /requests` (requester) | My Requests; from page 2, "My Requests \| Page 2 of 3" |
| [S3 New Request](S3-new-request.md) | `GET /requests/new` (requester) | New Request |
| [S4 Request Detail, Requester View](S4-request-detail-requester.md) | `GET /requests/{id}` (owner) | SR-0042 \| Request Title (request title cut to 60 characters, never re-cased) |
| [S5 Request Queue](S5-request-queue.md) | `GET /requests` (agent) | Request Queue plus applied filters and page, for example "Request Queue \| In Progress \| Assigned to Me \| Page 2 of 3" |
| [S6 Request Detail, Agent View](S6-request-detail-agent.md) | `GET /requests/{id}` (agent) | SR-0042 \| Request Title |
| [S7 Confirm Steps](S7-confirm-steps.md) | `GET /requests/{id}/transitions/{state}` and `GET /requests/{id}/assignee/take-over` | Close SR-0042?, Confirm Resolution of SR-0042? or Take Over SR-0042? |
| [S8 Error Pages](S8-error-pages.md) | Any URL, on error | One per code, for example Access Denied (403) and Page Not Found (404) |
| [S9 Messages and Session Warning](S9-messages-and-session-warning.md) | Every page; the dialog on signed-in pages | None (no page of its own) |

## Web Routes

All web routes are in `routes/web.php` (sign-in routes in `routes/auth.php`), in the `web` middleware group (session, `PreventRequestForgery` CSRF protection, bindings). `{serviceRequest}` is digits only and resolves through `ServiceRequest::visibleTo($user)`, so a missing or invisible request is a 404. Page titles are in the [Screen Inventory](#screen-inventory); the JSON API is in the [API Design](../plans-and-milestones/04-api-design.md).

| Method | URI | Route Name | Middleware | Controller Action | Who |
|---|---|---|---|---|---|
| GET | `/` | `home` | | Redirect: guests to `/sign-in`, signed in to `/requests` | Everyone |
| GET | `/sign-in` | `login` | `guest` | `Auth\SessionController@create` | Guests |
| POST | `/sign-in` | `login.store` | `guest`, `throttle:sign-in` | `Auth\SessionController@store` | Guests |
| POST | `/sign-out` | `logout` | `auth` | `Auth\SessionController@destroy` | Signed in |
| POST | `/session/keep-alive` | `session.keep-alive` | `auth` | `Auth\KeepAliveController@store` (204, `Cache-Control: no-store, private`) | Signed in |
| GET | `/requests` | `requests.index` | `auth` | `Web\ServiceRequestController@index` | Both roles |
| GET | `/requests/new` | `requests.create` | `auth`, `can:create,App\Models\ServiceRequest` | `Web\ServiceRequestController@create` | Requesters (agents get 403) |
| POST | `/requests` | `requests.store` | `auth` | `Web\ServiceRequestController@store` | Requesters |
| GET | `/requests/{serviceRequest}` | `requests.show` | `auth` | `Web\ServiceRequestController@show` | Owner, agents |
| PUT | `/requests/{serviceRequest}/assignee` | `requests.assignee.update` | `auth` | `Web\AssigneeController@update` | Agents |
| GET | `/requests/{serviceRequest}/assignee/take-over` | `requests.assignee.confirm` | `auth`, `can:assign,serviceRequest` | `Web\AssigneeController@confirm` | Agents |
| POST | `/requests/{serviceRequest}/transitions` | `requests.transitions.store` | `auth` | `Web\TransitionController@store` | Per the lifecycle |
| GET | `/requests/{serviceRequest}/transitions/{state}` | `requests.transitions.confirm` | `auth` | `Web\TransitionController@confirm` | Per the lifecycle |
| Any | `/{fallbackPlaceholder}`: any other URL except `/api` and `/api/*` | `fallback` | (none) | `Web\FallbackController`: the 404 page, or the router's 405 with `Allow` (200 with `Allow` for `OPTIONS`) when another route matches by a different method | Everyone |

- `GET /up` (route name `health`) is registered in `bootstrap/app.php` outside the `web` group, so it starts no session, and it is the one address maintenance mode leaves open; every other URL then gets the [S8](S8-error-pages.md) 503 page.
- The `fallback` route is registered last (`->fallback()`) and runs in the `web` group without `auth`, so an unknown URL or a non-numeric id gets the [S8](S8-error-pages.md) 404 page with the signed-in header and role link, and a guest gets the same page rather than Sign In. `/api` URLs are left to the API's JSON 404 and 405. For guests on unknown URLs the `web` group also starts a session, and a cross-site POST to an unknown URL gets 419 from the CSRF check before the 404.
- The two confirm routes render only when their change applies now; otherwise they return 404 or 403, or redirect to the detail page with an information message ([S7](S7-confirm-steps.md)). `requests.transitions.confirm` also checks the policy's `transition` ability after the non-final 404, so it refuses the same callers as `POST .../transitions`.
- The assignment form uses method spoofing (`@method('PUT')`); every POST form carries the CSRF token through `<x-csrf />`, never `@csrf`, which adds `autocomplete="off"`, an attribute the HTML standard (and so the Nu HTML Checker) does not allow on a hidden input. GET forms (the queue filters and the confirm-step triggers) and the session dialog's `method="dialog"` form carry none, so the token never appears in a URL. Every state-change and assignment form posts a hidden `form_id` ([Where Messages Appear](../plans-and-milestones/04-api-design.md#where-messages-appear)). Assign to Me posts only `form_id` `assign-to-me` (DP-08); the Take Over confirm form posts `take_over_from` and an optional `note`.
- **Redirects** (Post/Redirect/Get throughout): sign-in goes to the intended URL, else `/requests` | a guest on a protected page goes to `/sign-in` with "Sign in to continue." (after a POST from an expired session: "Your session ended, so your last change was not saved. Sign in, then try again."; after signing in, the user returns to the page they came from) | a signed-in user on `/sign-in` goes to `/requests` | sign-out goes to `/sign-in` with "You have signed out." | create, assign and change go to `/requests/{id}` with a success message ([S9](S9-messages-and-session-warning.md#copy)) | a rejected change returns to `/requests/{id}` in its current state with the error summary, except validation errors from a confirm step, which return to that confirm step; typed notes are kept.

## Layout and Navigation

Every page, desktop, signed in as Riley Requester on My Requests:

```text
+----------------------------------------------------------------------------------+
| _Skip to Main Content_  (first focusable element; visible on focus)  [1]
| Demo environment | All people and requests are fictional  [2]
| _Campus IT Service Request Tracker_  [3]
| My Requests   New Request                  Riley Requester | Requester  [ Sign Out ]
| ===========  [4]                                                             [5]
+==================================================================================+
| (error summary or success or information message, never both)  [6]
| (back link and eyebrow, on detail and confirm pages)
| Page Heading (H1)
| (page content)
+----------------------------------------------------------------------------------+
| Campus IT Service Request Tracker | All times are Eastern Time (Toronto)  [7]
+----------------------------------------------------------------------------------+
```

`<html lang="en-CA">`; a viewport without zoom limits; the U of T font stack (`--font-sans`: Trade Gothic Next where it is installed, otherwise Arial); no web fonts or CDNs. The header is a U of T Blue band with white text and no logo (A-21). There is no sticky header and no hamburger menu: below 40rem nothing is hidden, and the header items wrap in DOM order.

1. Skip link "Skip to Main Content", the first element in `<body>`, before the header, targeting `<main id="main" tabindex="-1">`. When focused it shows in normal flow on the light page, with room on every side for the standard focus ring, and never over the U of T Blue band, where that ring would disappear.
2. Environment banner "Demo environment | All people and requests are fictional" (sentence case): local only, when demo features are on.
3. Product name "Campus IT Service Request Tracker", linking to `/`.
4. `<nav aria-label="Main">` with a `<ul>`. The current item has `aria-current="page"` and a 3px underline bar; detail and confirm pages keep the parent's bar without `aria-current`. Error pages mark no item (`navCurrent` false on `layouts.app`), so every 404 page is the same whichever route produced it.
5. User block ":name | :role" and a Sign Out button (POST form). Signed-in layouts also render `<meta name="csrf-token" content="{{ csrf_token() }}">` and the session time-out dialog.
6. `<main>` opens with the error summary or the flash message (never both), then the H1 ([S9](S9-messages-and-session-warning.md)).
7. Footer: "Campus IT Service Request Tracker | All times are Eastern Time (Toronto)".

| Viewer | Nav Items | Home After Sign-In | User Block |
|---|---|---|---|
| Requester | My Requests \| New Request | My Requests (`/requests`) | Riley Requester \| Requester |
| Agent | Request Queue | Request Queue (`/requests`) | Avery Agent \| Agent |
| Signed out | None | n/a | None |

- **Page titles:** "{Page} | Campus IT Service Request Tracker"; when an error summary shows, "Error: {Page} | Campus IT Service Request Tracker". Examples: "SR-0042 | My laptop will not connect to the Wi-Fi" and the [Screen Inventory](#screen-inventory).
- **Separators:** inline items render through `<x-meta>`: items in `<span>` elements with `<span class="sep"><span aria-hidden="true"> | </span><span class="visually-hidden">, </span></span>` between them, so sighted users see " | " and screen readers hear a pause ("Avery Agent, Agent, 6 Dec 2026, 2:30 p.m.") instead of "vertical line". `<title>` keeps literal pipes.
- **Session time-out warning (D-32):** see [S9](S9-messages-and-session-warning.md) and the Accessibility Requirements below.

## Copy Conventions

These rules cover every screen, message and document (RC.12).

- **Canadian English:** colour, behaviour, centre, catalogue, licence (noun).
- **Title Case** for headings, page titles, field labels and legends, option labels, column headers, nav items, tab names and button labels. Articles, conjunctions and prepositions of four letters or fewer stay lowercase mid-phrase ("Assign to Me", "Put on Hold", "What I Would Improve with More Time"); verb particles are capitalized ("Take Over", "Sign In"); the first and last words are always capitalized. A full-sentence heading stays Title Case ("You Do Not Have Access to This Page").
- **Sentence case** for body copy, intros, hints, flash and status messages, error messages and dialog bodies. A state, category or priority label inserted through a placeholder keeps its Title Case ("SR-0017 cannot move from New to Closed."); hand-written sentences describe the condition in lowercase ("SR-0042 is now on hold.").
- **Messages** have no contractions and are identical in the web UI and the API. Validation messages live in each Form Request's `messages()`, domain rejections and policy denials in `lang/en/errors.php`, other lifecycle copy in `Lifecycle.php` and `lang/en/transitions.php`, everything else in `lang/en/*.php` (home: [04 API Design](../plans-and-milestones/04-api-design.md#validation-rules-and-messages)).
- **Where the screen copy lives:** views and components take their copy from the lang files. The shell (layouts, header, footer, environment banner, message and badge prefixes, the session dialog and the S8 pages) is in `lang/en/app.php`; the S1 page and the Demo Accounts panel in `lang/en/auth.php` (`sign_in`, `demo_accounts`); the lists, New Request and the detail pages, the pagination and the table's scroll hint included, in `lang/en/requests.php`; History in `lang/en/history.php`; the change forms, hints, the confirm steps for final states and the success messages in `lang/en/transitions.php`, each group keyed by role or action key with a `fallback` ([Changing the Lifecycle](../plans-and-milestones/03-domain-and-data-design.md#changing-the-lifecycle)); Assign to Me, Take Over and its confirm step, the other-agent notice and the assignment messages in `lang/en/actions.php` (a final request has no Actions section, so it needs no notice of its own: DP-09, settled 2026-12-08).
- **Separators:** " | " between inline items and in lists inside messages, never a middle dot.
- **Words:** request, not ticket, case or incident | State, not Status | Requester, not user, customer, submitter or requestor | Agent, not technician or staff | Assigned Agent, not owner, and not "assignee" in UI copy | Number (SR-0042), not a raw database id | History, not audit log or activity | Note, not comment (comments are out of scope) | Sign In and Sign Out, not Log In, Login or Log Out | change or move in UI copy, not transition | Assign to Me, not Take, Claim or Grab | Unassigned, not None, N/A or a dash | Go Back to dismiss, never Cancel (Go Back says what happens) | Wi-Fi, not WiFi or wifi | email, not e-mail | campus user, not client or end user.

## Accessibility Requirements

WCAG 2.1 AA (AODA's floor is WCAG 2.0 AA) plus the WCAG 2.2 items that cost nothing (RC.11). Screen files add their own notes.

- **Tables:** real tables with `<caption>`, `<th scope="col">` and the Title cell as `<th scope="row">`. The table's title and summary line sit above the scroll region: the visible title is `aria-hidden="true"`, and the `<caption>`, with the same text, is visually hidden, so screen readers hear it once. Below 40rem the table sits in a focusable sideways-scrolling region (`role="region"`, labelled by the caption, `tabindex="0"`) with a sticky Number column and the hint "Scroll sideways to see more columns."; `table-scroll.js` keeps a focused Title link clear of the sticky column ([JavaScript Inventory](#javascript-inventory)).
- **Badges:** state and priority badges always carry text plus a decorative icon (`aria-hidden="true"`), with a distinct icon shape for each state and each priority, because some share a tone; colour never stands alone; outside tables, a visually hidden "State:" or "Priority:" prefix. No icon is an upward chevron, which would read as the U of T caret.
- **Forms:** visible labels above inputs (never placeholders as labels); hints linked with `aria-describedby` (ids `title-hint`, then `title-error`); `aria-invalid="true"` on failing text inputs, textareas and selects, never on radios (ARIA does not allow it on the radio role); a radio group's error, its message and `aria-describedby`, sits on the `<fieldset>`; field ids unique on each page (`note`, `reopen-note`, `close-note`, `take-over-note`); every id built from another id, name or action key comes from `App\Support\ElementIds`, the one source of each scheme, so a control, its hint and error and the error summary's link always agree: a hint or error is the control's id plus `-hint` or `-error` (the Actions hints `start-hint` and `assign-to-me-hint`, and a confirm trigger's `confirm-closed-hint`, included), a radio is its group's name plus its value with underscores as hyphens (`category-account-access`), and a form's note field is its action key plus `-note`; it also holds the S6 shared form's `change` and `note` and Assign to Me's `assign-to-me`, while a confirm step's form ids are `ConfirmStep`'s; input kept on error when the old value is a string (otherwise the field is empty; passwords are never refilled); paste always allowed.
- **Focus:** `outline: var(--focus-width) solid var(--color-focus); outline-offset: var(--focus-offset);` (3px and 2px) on `:focus-visible`; inside the U of T Blue header the ring uses `--color-focus-inverse` (U of T Yellow), because a U of T Blue ring would not show there; DOM order equals visual order; buttons, text inputs, textareas and selects at least 44 px tall, and each radio's label row (`--control-min-height`); no sticky header (2.4.11).
- **Headings and names:** one H1 per page; unique page titles per page, filter and page number; links named by the request title (never "View" or "Click here"); accessible names start with the visible text (extra context as trailing hidden text, for example "Assign to Me (SR-0046)").
- **Messages:** they arrive with a page load and take focus; the error summary also keeps `role="alert"` (the GOV.UK pattern), and there are no other live regions. No animation by default (the dialog fades in and rises into place only inside `prefers-reduced-motion: no-preference`).
- **Reflow:** works at 320 CSS px and 200% zoom; `rem` sizing; no clipped containers.
- **Session time-out (D-32):** every signed-in layout renders `<dialog id="session-timeout">`, opened 5 minutes before the 60-minute idle limit; Stay Signed In extends the session any number of times (2.2.1, Level A). Without JavaScript the session still ends without a warning, and the project README's Accessibility section says so.
- **Manual check before submission** (about 45 minutes): keyboard-only journey, VoiceOver with Safari, 200% and 400% zoom, forced colours, reduced motion, axe DevTools on every screen (no serious or critical issues), Nu HTML Checker. What M4 covered and what remains, the M5 confirm dialogs included: the M4 manual accessibility task in [07 Milestones](../plans-and-milestones/07-milestones.md#m4-web-ui-95-hours).

### Badge Colours

This table is the home of the mapping; the values live only in `public/css/tokens.css`. Each state, priority and message type maps to a tone pair there: the ink (`--tone-<hue>-ink`) is the text and icon, and a message's border, and the tint (`--tone-<hue>-tint`) is the background. Badges carry a transparent 1px border that shows only in forced colours. The Icon column names each Heroicon (v2.2.0, 20 solid, MIT), drawn as `<x-icon.{name} />`. Every ink is at least 6:1 on its tint, which the checker (`php .claude/skills/uoft-brand/scripts/contrast.php`) verifies; its `--tokens` option lists the hex values. A new state needs a mapping and an icon, not a new token, and until it is mapped it shows in grey with the question-mark icon. In Progress and Medium share amber, and On Hold, Low and unmapped states share grey, so every badge carries its text and a distinct icon. The error summary and field errors use `--color-danger` (U of T Magenta) on white rather than a tone pair.

| Badge, Message or Banner | Tone | Icon |
|---|---|---|
| New | Blue | `sparkles` |
| In Progress | Amber | `play-circle` |
| On Hold | Grey | `pause-circle` |
| Resolved | Green | `check-circle` |
| Closed | Slate | `lock-closed` |
| High | Magenta | `exclamation-triangle` |
| Medium | Amber | `minus-circle` |
| Low | Grey | `arrow-down-circle` |
| Any unmapped state | Grey | `question-mark-circle` (an unmapped priority falls back to it too) |
| Success message | Green | `check-circle` |
| Information message | Teal | `information-circle` |
| Environment banner | Amber | None |

## Visual Tokens

U of T style (D-34, which answers Q-12), hand-written in `public/css/{tokens, base, layout, components}.css` with no build step (D-02). `public/css/tokens.css`, ported from the Call Stipends project, is already in place and is the only home of token values: `base.css`, `layout.css` and `components.css` use its roles and tone pairs, never a literal colour or a brand token. The uoft-brand skill (`.claude/skills/uoft-brand/SKILL.md`) holds the rules, and its checker (`php .claude/skills/uoft-brand/scripts/contrast.php`) recomputes every `@contrast` pairing in `tokens.css`, exiting 0 only when all of them pass; `--tokens` lists every colour token as hex. There are no U of T or UTSC logos (A-21) and no dark mode.

- **Colours (roles):** `--color-text`, `--color-text-muted` (hints, metadata, the footer) and `--color-heading` (U of T Blue) | `--color-page`, `--color-surface` and `--color-surface-alt` (tinted panels: Demo Accounts, Latest Note, queue filters) | `--color-border-input` (3:1, for input edges) and `--color-border-subtle` (decorative) | `--color-accent` (U of T Blue) with `--color-on-accent` | `--color-link`, a deep teal because the brand teal falls below 4.5:1 on the tinted panel, always underlined, with `--color-link-hover` | `--color-header-bg` (U of T Blue), `--color-header-text`, `--color-header-text-muted` and `--color-nav-current` (sky blue) | `--color-focus` (U of T Blue) and `--color-focus-inverse` (U of T Yellow, inside the header) | `--color-danger` (U of T Magenta) | `--color-banner-text` on `--color-banner-bg` (the amber tone) | `--color-backdrop` behind an open dialog.
- **Type:** `--font-sans` "Trade Gothic Next", Arial, sans-serif, with no web font loaded (the CSP's `font-src 'self'` and the no-CDN rule exclude Adobe Fonts), so Arial renders wherever Trade Gothic Next is not installed; weights 400 and 700 only (Arial has no 600 or 800 face); 1rem for body copy, hints and error messages; 0.875rem for metadata and badges only; H1 1.75rem, H2 1.25rem, H3 1.125rem; line height 1.5 (headings 1.25); tabular numerals.
- **Shape and motion:** a 10px radius for cards, buttons, text inputs, textareas, selects, messages and dialogs; pill badges; subtle shadows tinted with U of T Blue; only dialogs animate, fading in and rising slightly inside `prefers-reduced-motion: no-preference`.
- **Max widths:** queue 72rem, detail 52rem, forms, confirm steps and error pages 40rem, dialogs 32rem, sign-in 28rem. **Breakpoints:** 40rem and 64rem.
- **Buttons:** primary filled U of T Blue with white text; secondary outlined U of T Blue; danger filled U of T Magenta, used only for the final "Yes" in a confirm step. In the header band, Sign Out is outlined in `--color-header-text` and on hover inverts to a white fill with a U of T Blue label; the product name, nav items and user name stay white at rest, on hover and when pressed, the role uses `--color-header-text-muted`, and focus uses the yellow ring. The session dialog's Sign Out is a secondary button.
- **Icons:** Heroicons (MIT) inline SVG, one anonymous component per icon (`resources/views/components/icon/{name}.blade.php` holding the literal SVG with `aria-hidden="true" focusable="false"`, presentation attributes only, no `style=`), used as `<x-icon.check-circle />`; never `file_get_contents()`, `HtmlString` or `{!! !!}`.

## JavaScript Inventory

External `type="module"` files in `public/js`, loaded with `<script type="module" src="/js/...">`; no inline scripts, event-handler attributes or `style=""`; no `eval`, `new Function`, `innerHTML`, `outerHTML` or `insertAdjacentHTML`, which keeps the strict CSP enforceable ([Headers and CSP](../plans-and-milestones/05-security-and-privacy-design.md#headers-and-csp)). Every page works without JavaScript; `session-timeout.js` is the one script WCAG conformance relies on (2.2.1).

| File | About | Does |
|---|---|---|
| `session-timeout.js` | 95 lines | Must (M4). Opens `#session-timeout` (`showModal()`, focus on its H2) 5 minutes before `data-lifetime-minutes` elapses since page load, and checks again when a background tab becomes visible, because its timer can fire late; Stay Signed In, and Esc on the warning, post to `/session/keep-alive` with the `X-CSRF-TOKEN` header from the meta tag and restart the timer on a 204; any other response shows the failure text and Go Back, which (like Esc from then on) closes the dialog so typed text can be copied from the page; never pings unprompted, and stays idle unless the layout renders `data-keep-alive-url`, which it does on every signed-in page now that the `session.keep-alive` route exists (M4); `textContent` only |
| `confirm-dialog.js` | 90 lines | Post-Must queue item 2 (2026-12-08). Loaded only on detail pages with a confirm-step trigger (S4, S6), from the layout's "dialogs" stack. Intercepts the one-button GET form `[data-confirm-dialog]`; on a trigger's first use it finds the `<template>` whose content holds the dialog that `data-confirm-dialog` names, clones it into the page with `importNode` (never an HTML string) and keeps it, so a typed note survives Go Back; `showModal()` opens it with focus on its H2; Esc and Go Back close it and return focus to the trigger; it stops Go Back's submit event (`formmethod="dialog"`), so `submit-once.js` never marks the form busy; it closes a dialog left open when a page is restored from the back-forward cache; without `showModal()` or the dialog, the trigger opens the confirm page ([S7](S7-confirm-steps.md)) |
| `submit-once.js` | 45 lines | Loaded on every page. Blocks a second submit of any POST form; the clicked button keeps its name and value (`aria-disabled`, never `disabled`, which would drop them) and its text changes to "Submitting…" via `textContent`; a page restored from the back-forward cache gets its buttons back, child nodes and all, so hidden context such as " (SR-0046)" stays hidden |
| `focus-on-load.js` | 5 lines | Loaded on every page (M4), because Chrome did not reliably honour `autofocus` after a redirect and sometimes left focus on `<body>`. Moves focus to the page's one message block (the error summary or the success or information message, which carry `autofocus` and `tabindex="-1"`), never takes focus from an element already focused, and leaves a page restored from the back-forward cache as it was |
| `table-scroll.js` | 10 lines | Should (M4). Loaded by the table component, so pages without a table never load it. On `focusin` inside a `.table-scroll` region, scrolls a focused control outside the sticky Number column into view (`block` and `inline` `nearest`), so the region's scroll padding keeps it clear of that column; without it the region still scrolls with the arrow keys |

## Views and Components

- **Views** (`resources/views/`): S1 `auth/sign-in` | S2 and S5 `service-requests/index` | S3 `service-requests/create` | S4 and S6 `service-requests/show` | S7 `service-requests/confirm`, the one view both confirm controllers render, each with an `App\Support\ConfirmStep` (from `transition()` or `takeOverFor()`) | S8 `errors/{401, 402, 403, 404, 419, 429, 500, 503, 4xx, 5xx}` (401 and 402 render the 4xx fallback, and 5xx reuses the 500 view with its own code in the eyebrow, so Laravel's own views for those codes never win) | layouts `layouts/{app, minimal}` with the partials `layouts/partials/{head, header, footer}` (minimal: Sign In, 500, 503 and any other 5xx, with no database, session or auth calls of its own; Sign In stays on it, as Sam settled on 2026-12-07, [DP-10](../plans-and-milestones/01-requirements-review.md#design-points-to-settle-during-the-build)). `layouts/app` has a "dialogs" stack after the footer, outside `<main>`, for what components push there: the confirm-step dialog templates and `confirm-dialog.js`.
- **Components** (`resources/views/components/`), built in the M4 foundation: back-link, badge/state, badge/priority, button, confirm-step, csrf, details and details/item, empty-state, environment-banner, error-page, error-summary, eyebrow, field/text, field/textarea, field/select, field/radios, field/hint, field/error, flash, history and history/item, icon/{name}, latest-note, messages, meta and meta/sep, page-header, pagination, request-status, session-timeout, table, unsaved-note. The screens build demo-accounts, queue-filters, request-actions and request-table from these, and add the class component `App\View\Components\Time` (`<x-time :at="$date" />`). M5 added confirm-trigger (`:step`, `:variant`: a step's one-button GET trigger form, with `data-confirm-dialog`) and confirm-dialog (`:step`: a `<template>` holding the `<dialog>` around `<x-confirm-step>`), and confirm-step now takes `:step` (and `:dialog` true in the dialog), so one template renders a `ConfirmStep` for both its page and its dialog; request-actions builds each step once and pushes the dialogs onto the "dialogs" stack only when a trigger is on the page. The table component loads `table-scroll.js`. `.button-group` is a row that wraps at every width; `.button-group--stack-narrow` stacks it, full width, below 40rem, and only S3's submit, S5's filter actions and the S6 agent actions use it.
- **Copy:** `lang/en/{actions, app, auth, errors, history, requests, transitions}.php` (which file holds what: [Copy Conventions](#copy-conventions)).

## Requirements and Tests

- **Requirements:** RG.10 | R1.4 | RC.7 | RC.11 | RC.12
- **Tests:** T-151 | T-153 | T-175 | T-176 | T-179 | T-183 | T-190 | T-191 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
