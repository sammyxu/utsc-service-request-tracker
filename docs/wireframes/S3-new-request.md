# S3 | New Request

**Status:** Draft for Review | **Last Updated:** 2026-12-07 | **Route:** /requests/new | **Seen By:** Requester

## In Short

- The requester's form for the brief's four fields: Title, Description, Category (five radios) and Priority (three radios). All are required and nothing is preselected.
- The server is the only source of messages (D-30): the form has `novalidate`, inputs keep `required`, and limits are hints, never `maxlength`.
- A rejected submission returns with a focused error summary ("There Is a Problem"), a message beside each failing field, every value kept, and "Error: " at the start of the page title.
- Success opens the new request's detail page ([S4](S4-request-detail-requester.md)) with "Request SR-0021 has been submitted. You can follow its progress on this page."
- Agents never see the form: they have no New Request nav item, and `GET /requests/new` shows the 403 page.

## Purpose

Brief feature 2. The form is one column, explains each choice in plain words and keeps everything typed when something is wrong, so a requester who is unsure how to describe a problem can still fill it in. Because every message comes from the server, reviewers can see the brief's "Validate input on the server, not only in the browser" working in the browser itself.

## Wireframe (Desktop)

Legend: [How to Read the Wireframes](README.md#how-to-read-the-wireframes). Riley Requester, empty form. Max width 40rem.

```text
+----------------------------------------------------------------------------------+
| (shared header: Riley Requester | Requester; New Request is the current item)  [1]
+==================================================================================+
| _Back to My Requests_
| New Request  [2]
| Tell us what is wrong and an IT agent will pick it up. All fields are required.
|
| Title  [3]
| A short summary, for example: Laptop will not connect to the Wi-Fi. 5 to 120
| characters.
| [______________________________________________________________]
|
| Description  [4]
| Include what happened, when it started, what you have tried and any error
| messages. Do not include passwords. 10 to 5,000 characters.
| [                                                              ]
| [______________________________________________________________]  (8 rows)
|
| Category  [5]
| Choose the closest match.
| ( ) Hardware
|     Laptops, desktops, printers, monitors and other equipment
| ( ) Software
|     Installing, updating or using an application
| ( ) Account & Access
|     Sign-in problems, passwords, shared drives and permissions
| ( ) Network
|     Wi-Fi, wired connections and VPN
| ( ) Other
|     Anything that does not fit the categories above
|
| Priority  [6]
| Choose how much this affects your work.
| ( ) Low
|     A minor issue or a question. Your work is not affected.
| ( ) Medium
|     Your work is affected, but you have a workaround.
| ( ) High
|     You cannot work, or many people are affected.
|
| [ Submit Request ]  [7]
+----------------------------------------------------------------------------------+
```

Rejected submission: Riley typed a four-character title, chose Hardware and skipped Priority (sample text).

```text
+----------------------------------------------------------------------------------+
| +------------------------------------------------------------------------------+
| | There Is a Problem  [8]
| | _Title must be at least 5 characters._
| | _Select a priority._
| +------------------------------------------------------------------------------+
| _Back to My Requests_
| New Request
| Tell us what is wrong and an IT agent will pick it up. All fields are required.
|
| ! Title  [9]
| ! A short summary, for example: Laptop will not connect to the Wi-Fi. 5 to 120
| ! characters.
| ! Error: Title must be at least 5 characters.  [10]
| ! [Help__________________________________________________________]
|
| Description
| (hint as above)
| [My laptop shows a black screen after the latest update. I have restarted ]
| [it twice.                                                                ]  [11]
|
| Category
| (o) Hardware   ( ) Software   ( ) Account & Access   ( ) Network   ( ) Other
| (hints as above)
|
| ! Priority  [12]
| ! Choose how much this affects your work.
| ! Error: Select a priority.
| ! ( ) Low   ( ) Medium   ( ) High   (option hints as above)
|
| [ Submit Request ]
+----------------------------------------------------------------------------------+
```

## Wireframe (Narrow Screen)

Below 40rem the form stays one column, hints wrap under each option, and the button goes full width.

```text
+------------------------------------------+
| (Title, Description and Category as on   |
| desktop, wrapped)                        |
| Priority                                 |
| Choose how much this affects your work.  |
| ( ) Low                                  |
|     A minor issue or a question. Your    |
|     work is not affected.                |
| (Medium and High alike)                  |
| [            Submit Request            ] |
+------------------------------------------+
```

## Annotations

1. Shared header ([Layout and Navigation](README.md#layout-and-navigation)); New Request carries `aria-current="page"`.
2. The only H1. The intro says once that every field is required; each input also carries `required`, which screen readers announce.
3. Text input `title`. The hint uses the brief's own example and states the limits; no `maxlength`, which would silently cut pasted text.
4. Textarea `description`, 8 rows. "Do not include passwords." because people paste them into IT requests (SD-30).
5. `<fieldset>` with the legend "Category": five radios, each with its own hint, none preselected. The group hint and any error belong to the fieldset.
6. The same pattern, with Low, Medium and High in that order and none preselected, so priority is a conscious choice.
7. The only button. There is no Cancel button: the back link and the nav cover leaving, and dismiss controls say Go Back.
8. Error summary, first in `<main>` and focused on load ([S9](S9-messages-and-session-warning.md)). One link per message, in field order: to `#title` or `#description`, or to a radio group's first option (`#category-hardware`, `#priority-low`).
9. A field in error is identified by its message and `aria-invalid` (annotation 10), never by colour alone.
10. The message sits between the hint and the input, starts with a visually hidden "Error:", and follows the hint in `aria-describedby` (`title-hint`, then `title-error`). The input gets `aria-invalid="true"`.
11. Every value is kept with `old()`, radio choices included.
12. A radio-group error sits on the `<fieldset>`.

## Copy

| Element | Exact Copy | Case Rule |
|---|---|---|
| Page title | New Request (with errors: Error: New Request) | Title Case |
| Back link | Back to My Requests | Title Case |
| H1 and nav item | New Request | Title Case |
| Intro | Tell us what is wrong and an IT agent will pick it up. All fields are required. | Sentence case |
| Labels and legends | Title \| Description \| Category \| Priority | Title Case |
| Title hint | A short summary, for example: Laptop will not connect to the Wi-Fi. 5 to 120 characters. | Sentence case |
| Description hint | Include what happened, when it started, what you have tried and any error messages. Do not include passwords. 10 to 5,000 characters. | Sentence case |
| Category hint | Choose the closest match. | Sentence case |
| Priority hint | Choose how much this affects your work. | Sentence case |
| Button | Submit Request | Title Case |
| Button while submitting | Submitting… | Sentence case (status text) |
| Error summary heading | There Is a Problem | Title Case |
| Inline prefix (visually hidden) | Error: | n/a |

| Option | Label | Hint (Sentence Case) |
|---|---|---|
| `hardware` | Hardware | Laptops, desktops, printers, monitors and other equipment |
| `software` | Software | Installing, updating or using an application |
| `account_access` | Account & Access | Sign-in problems, passwords, shared drives and permissions |
| `network` | Network | Wi-Fi, wired connections and VPN |
| `other` | Other | Anything that does not fit the categories above |
| `low` | Low | A minor issue or a question. Your work is not affected. |
| `medium` | Medium | Your work is affected, but you have a workaround. |
| `high` | High | You cannot work, or many people are affected. |

Every validation message and rule is in [Submit a Request](../plans-and-milestones/04-api-design.md#submit-a-request); the success message is in [S9](S9-messages-and-session-warning.md#copy).

## States

- **Default:** empty, with nothing preselected.
- **Empty submission** (Guided Tour step 2): four messages in field order, "Enter a title." | "Enter a description." | "Select a category." | "Select a priority." Whitespace-only text counts as empty.
- **Too short, too long or unsupported characters:** for example "Title must be at least 5 characters." or "Description must be 5,000 characters or fewer."; lengths count characters, not bytes.
- **Tampered post:** an off-list category or priority, or a field sent as an array, gets its message (for example "Select a valid category: hardware | software | account_access | network | other." or "Title must be text."), never a 500 (T-140).
- **Agent:** `GET /requests/new` and `POST /requests` show the 403 page with "Only requesters can submit requests." ([S8](S8-error-pages.md)).
- **Session ended while typing:** the warning appears five minutes before the 60-minute idle limit ([S9](S9-messages-and-session-warning.md)). A later post lands on Sign In with "Your session ended, so your last change was not saved. Sign in, then try again." and returns here after sign-in; drafts are never kept in `localStorage`.

## Behaviour and Interactions

- `GET /requests/new` (`requests.create`; `auth`, `can:create,App\Models\ServiceRequest`) renders the form. It posts to `POST /requests` (`requests.store`) with `<x-csrf />`, `title`, `description`, `category` and `priority`; radio values are the option codes above.
- `App\Http\Requests\Web\StoreServiceRequestRequest` extends `POST /api/v1/requests`'s own Form Request and inherits its rules and messages ([Validation Rules and Messages](../plans-and-milestones/04-api-design.md#validation-rules-and-messages)), so both channels give identical messages; its `authorize()` inspects the policy, so the 403 page shows the policy's own message rather than Laravel's default.
- **Failure:** redirect back to `/requests/new` (Post/Redirect/Get) with the errors and old input; the error summary takes focus, and the page title becomes "Error: New Request | Campus IT Service Request Tracker".
- **Success:** `SubmitServiceRequest` creates the request in the initial state plus its `created` history entry, in one transaction. The server sets the state, requester, assigned agent, number and dates, and ignores posted values for them (R2.7). Redirect to `/requests/{id}` ([S4](S4-request-detail-requester.md)).
- `submit-once.js` blocks a second submit, sets `aria-disabled` and changes the button text to "Submitting…"; without JavaScript the form works the same.

## Accessibility Notes

- Visible labels above the inputs, never placeholders; a `<fieldset>` and `<legend>` per radio group, with the group's hint and error on the fieldset.
- Summary links move focus to the field, and `scroll-margin-top` on fields keeps the label and hint in view; failing inputs get `aria-invalid="true"` (WCAG 3.3.1 and 3.3.3). Below 40rem the margin grows to 12.5rem, capped by the viewport height so the control itself stays on screen. Known limit at 320 by 200 CSS px (400% zoom of 1280 by 800): a field with a multi-line hint and an error (Description here, the Note on S6) cannot fit its label, hint, error and control, so the control stays in view and about 13px of the label is cut.
- Paste is always allowed, there is no `maxlength`, and typed values survive an error (3.3.7). The opt-in browser test T-194 completes the form by keyboard alone.

## Requirements and Tests

- **Requirements:** R2.1 | R2.2 | R2.3 | R2.4 | R2.5 | R2.6 | R2.7 | R2.9 | R2.11 | RG.4 | RG.5 | RC.11 | A-04 | A-14
- **Tests:** web T-138 | T-139 | T-140 | T-151; shared rules through the API T-053 | T-054 | T-055 | T-056 | T-057 | T-060 | T-061 | T-064; opt-in browser suite T-192 | T-194 ([Test Strategy](../plans-and-milestones/06-test-strategy.md))
