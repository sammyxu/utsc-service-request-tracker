# S1 | Sign In

**Status:** Draft for Review | **Last Updated:** 2026-12-07 | **Route:** /sign-in | **Seen By:** Both (signed out)

> **Settled 2026-12-06:** D-24 (Demo Accounts panel, local only) | Q-10 (is the panel acceptable?)

## In Short

- The page every guest lands on: Email Address, Password and Sign In, handled by Laravel's session guard (D-20).
- A failed or throttled attempt shows one message on Email Address: the email is kept, the password is cleared, and the message never says which part was wrong.
- Success opens the page the user asked for, otherwise `/requests`: My Requests for requesters, Request Queue for agents.
- Below the form, the local-only Demo Accounts panel (D-24) signs in any of the four fictional accounts with one click, through the same `POST /sign-in`.
- No Remember Me, Forgot Password, registration or CAPTCHA; a note names UTORid sign-in as the campus replacement.

## Purpose

Brief feature 1: each role signs in with a seeded demo account, through the framework's own session guard rather than custom authentication (RC.9). Reviewers switch roles often, so the panel makes switching one click without adding a second way in; Sam accepted it on 2026-12-06 (Q-10); if it falls below the cut line, the README Demo Accounts table is the only list. Campus sign-in is named, not built ([Production Path](../plans-and-milestones/05-security-and-privacy-design.md#production-path)).

## Wireframe (Desktop)

Legend: [How to Read the Wireframes](README.md#how-to-read-the-wireframes). Signed out, in the local environment with demo features on. One column, max width 28rem; the layout is the same at every width, so there is no narrow-screen wireframe.

```text
+----------------------------------------------------------------------------------+
| _Skip to Main Content_  (visible on focus)  [1]
| Demo environment | All people and requests are fictional  [2]
| _Campus IT Service Request Tracker_  (no nav, no user block)  [3]
+==================================================================================+
|          Sign In  [4]
|          Sign in to submit and follow IT service requests.
|
|          Email Address
|          [__________________________________________________]  [5]
|          Password
|          [__________________________________________________]  [6]
|          [ Sign In ]
|          This demo uses local accounts. A campus deployment would
|          use UTORid sign-in instead.  [7]
|
|          Demo Accounts  [8]
|          Shown only in local environments. All accounts and data
|          are fictional.
|          +--------------------------------------------------------+
|          | Riley Requester | Requester  [9]
|          | riley.requester@example.com | Password: demo-password
|          | [ Sign In as Riley Requester ]  [10]
|          +--------------------------------------------------------+
|          | Avery Agent | Agent
|          | avery.agent@example.com | Password: demo-password
|          | [ Sign In as Avery Agent ]
|          +--------------------------------------------------------+
|          (four cards in seed order: Riley Requester, Robin Requester,
|          Avery Agent, Alex Agent; two are drawn)
+----------------------------------------------------------------------------------+
| Campus IT Service Request Tracker | All times are Eastern Time (Toronto)  [11]
+----------------------------------------------------------------------------------+
```

Failed attempt: Riley's email with a wrong password (sample input).

```text
+----------------------------------------------------------------------------------+
|          +--------------------------------------------------------+
|          | There Is a Problem  [12]
|          | _Your email address or password is incorrect._
|          +--------------------------------------------------------+
|          Sign In
|          Sign in to submit and follow IT service requests.
|
|        ! Email Address
|        ! Error: Your email address or password is incorrect.  [13]
|        ! [riley.requester@example.com_______________________]
|          Password
|          [__________________________________________________]  [14]
|          [ Sign In ]
|          (campus note and Demo Accounts panel as above)
+----------------------------------------------------------------------------------+
```

## Annotations

1. Skip link "Skip to Main Content", the first focusable element, targeting `<main id="main" tabindex="-1">`.
2. Environment banner: local only, when demo features are on.
3. Signed-out header ([Layout and Navigation](README.md#layout-and-navigation)): no nav, no user block, and neither the session time-out dialog nor the CSRF meta tag (T-183).
4. The only H1. Page title "Sign In | Campus IT Service Request Tracker".
5. `type="email"`, `autocomplete="username"`, `spellcheck="false"`. The server lowercases the email before use.
6. `type="password"`, `autocomplete="current-password"`; paste allowed; no show/hide toggle.
7. A sentence-case paragraph naming the production replacement (A-03).
8. H2. Rendered only when `config('demo.show_accounts')` is true **and** `app()->environment('local')`; no other environment shows it, whatever the flag says.
9. One card per account, rendered from `DemoSeeder::ACCOUNTS` and `DemoSeeder::PASSWORD`, so the panel cannot drift from the seeds. The name and role line is an H3.
10. Each button is a small form (`<x-csrf />`, hidden `email` and `password`) posting to `POST /sign-in`, so validation, throttling and session regeneration are the same as typing.
11. Footer, as on every page.
12. Error summary, first in `<main>` and focused on load; its link moves focus to Email Address. Page title "Error: Sign In | Campus IT Service Request Tracker".
13. The message sits between the label and the input; the typed email is kept, and the input gets `aria-invalid="true"`.
14. Cleared: passwords are never refilled.

## Copy

| Element | Exact Copy | Case Rule |
|---|---|---|
| Page title | Sign In (with errors: Error: Sign In) | Title Case |
| H1 and button | Sign In | Title Case |
| Intro | Sign in to submit and follow IT service requests. | Sentence case |
| Field labels | Email Address \| Password | Title Case |
| Campus note | This demo uses local accounts. A campus deployment would use UTORid sign-in instead. | Sentence case |
| Panel heading (H2) | Demo Accounts | Title Case |
| Panel intro | Shown only in local environments. All accounts and data are fictional. | Sentence case |
| Card heading (H3) | :name \| :role, for example "Riley Requester \| Requester" | Title Case |
| Card line | :email \| Password: demo-password | Label "Password:" in Title Case; values as seeded |
| Card button | Sign In as :name, for example "Sign In as Riley Requester" | Title Case |
| Error summary heading | There Is a Problem | Title Case |
| Credentials rejected (on Email Address) | Your email address or password is incorrect. | Sentence case |
| Throttled (on Email Address) | Too many sign-in attempts. Try again in :seconds seconds. (One second: "Try again in 1 second.") | Sentence case |

The four accounts and the demo password policy are in [Demo Accounts](../plans-and-milestones/03-domain-and-data-design.md#demo-accounts); every field message is in [Sign In and Token Issuance](../plans-and-milestones/04-api-design.md#sign-in-and-token-issuance). The page and panel copy lives in `lang/en/auth.php`, in its `sign_in` and `demo_accounts` groups; the shared shell copy is in `lang/en/app.php`.

## States

- **Default:** as drawn, with no message block.
- **Arriving with a message** ([S9](S9-messages-and-session-warning.md)): from a protected page, "Sign in to continue."; after Sign Out, "You have signed out."; after a post from an expired session, "Your session ended, so your last change was not saved. Sign in, then try again."
- **Validation error:** empty fields give "Enter your email address." and "Enter your password." in the error summary and beside each field; a malformed email gets the format message; a field sent as an array gets its field message, never a 500 (T-132).
- **Credentials rejected:** a wrong password and an unknown email get the same message on Email Address, so the page never confirms that an account exists (SD-05).
- **Throttled:** more than 5 attempts a minute for one email address from one IP address, or more than 20 from one IP address, are refused even with the right password (SD-04). The throttle message goes on Email Address; Sign In never shows the 429 page ([S8](S8-error-pages.md)).
- **Panel hidden:** the flag is off, or the environment is not `local` (even with the flag on). The page ends after the campus note (T-157).
- **Already signed in:** `/sign-in` redirects to `/requests` (`guest` middleware).

## Behaviour and Interactions

- The view (`auth/sign-in`) extends `layouts/minimal` and supplies its own message block (M4; Sam confirmed that layout on 2026-12-07, [DP-10](../plans-and-milestones/01-requirements-review.md#design-points-to-settle-during-the-build)). The environment banner reaches it through the same view composer as `layouts.app`.
- The form posts to `POST /sign-in` (`login.store`; `guest` and `throttle:sign-in` middleware) with `<x-csrf />`, `email` and `password`. It has `novalidate` while the inputs keep `required`, so every message comes from the server (D-30).
- `Auth\SignInRequest` validates; the password is never trimmed or logged. `SessionController` calls `Auth::attempt($credentials, false)`, so there is never a remember cookie, then `session()->regenerate()` (SD-03).
- **Success:** redirect to the intended URL, else `/requests`, which renders My Requests for requesters and Request Queue for agents. The header then shows ":name | :role" (R1.4).
- **Failure:** redirect back to Sign In (Post/Redirect/Get). When throttled, the `ThrottleRequestsException` from `login.store` also redirects back, with the throttle message on Email Address; the API answers 429 instead.
- **Sign Out** is the POST form in the signed-in header; it ends the session and redirects here with "You have signed out." (R1.3). Session settings: [Sessions and CSRF](../plans-and-milestones/05-security-and-privacy-design.md#sessions-and-csrf).

## Accessibility Notes

- Visible labels above the inputs and `autocomplete` tokens (1.3.5); paste allowed and no CAPTCHA or puzzle, so password managers work (3.3.8).
- The error summary keeps `role="alert"`; the inline message is linked to its input with `aria-describedby`.
- Card headings are H3s under the H2, so screen-reader users can jump from account to account; each button name is unique and starts with its visible text.
- The password in each card line is kept on one line (`white-space: nowrap`), so "demo-password" never breaks at its hyphen and cannot be misread; the line wraps before it instead.
- One column at every width: the page works at 320 CSS px and 200% zoom.

## Requirements and Tests

- **Requirements:** R1.1 | R1.2 | R1.3 | R1.7 | R1.10 | RG.8 | RC.9 | RC.11 | A-03
- **Tests:** T-130 | T-131 | T-132 | T-133 | T-134 | T-135 | T-151 | T-154 | T-157 | T-165 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
