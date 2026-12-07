# F02 | Submit a Request

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Milestones:** M1, M3, M4 | **Requirements:** R2.1 to R2.11 (plus RG.4)

> **Settled 2026-12-06:** D-15 (422 for invalid fields; Q-06) | D-01 and D-02 (Laravel 13, Blade; Q-07) | D-05 (provisional lifecycle: the initial state) | Q-01 (official lifecycle table) | Q-03 (a stack mandate in the missing brief sections)

## In Short

- Requesters submit a title, description, category and priority on New Request (`/requests/new`) or through `POST /api/v1/requests`; both run the same Form Request, policy and action (D-03).
- The server is the only validator (D-30): errors return with a focused "There Is a Problem" summary, inline messages and the input kept; the API returns 422 `validation_failed` with the same messages (D-15).
- Category is Hardware, Software, Account & Access, Network or Other; priority is Low, Medium or High. Titles run 5 to 120 characters and descriptions 10 to 5,000, as trimmed plain text (A-14).
- The server sets the state, requester, assigned agent, number and timestamps, and writes a `created` history entry in the same transaction; client values for those fields are ignored.
- Agents cannot submit: no New Request link, and 403 with "Only requesters can submit requests." on the web and the API (A-04).
- Success redirects to the new request with "Request SR-0021 has been submitted. You can follow its progress on this page."; the API returns 201 with `Location`.

## The Brief Says

> | # | Feature | Expectations |
> |---|---|---|
> | 2 | Submit a request | A requester creates a request with: title, description, category (Hardware, Software, Account & Access, Network, Other) and priority (Low, Medium, High). Validate input on the server, not only in the browser, and show clear error messages. |

## What It Means

- **"A requester creates a request":** only requesters submit, always as themselves (A-04). The form and the API create (R2.10) share one core (D-03); F02 owns **RG.4** ("and a user interface") through the form (T-139).
- **The four fields** are all required; category and priority are the brief's lists word for word, carried as codes (`account_access`) and shown as labels ("Account & Access"). Priority has no default.
- **"Validate input on the server ... and show clear error messages":** the browser never validates (`novalidate`), so every post meets the same rules and the messages say what to do (D-30; WCAG 3.3.1, 3.3.3). The brief sets no limits, so the plan adds them (A-14).
- **History starts at submission** with a `created` entry (R2.8, D-09), so the timeline shows who submitted and when.
- **Not included:** editing or deleting after submission (A-05), attachments, saved drafts, triage edits to category or priority, and notifications (A-22). See [Project Plan](../plans-and-milestones/02-project-plan.md#out-named-in-the-readme-not-built).

## User Stories

- As a requester, I want to describe an IT problem and choose a category and priority, so that an IT agent can pick it up.
- As a requester, including one using a screen reader, I want each error listed at the top and beside its field, with my input kept, so that I can fix it quickly.
- As an API client, I want one JSON POST to create a request and return it with its URL, so that scripts can submit requests.
- As an agent, I want every request to come from its requester's own account, so that I know who needs help.

## Requirements and Acceptance Criteria

Types: E explicit | I implicit | A assumption (documented in the README). E and I are Must.

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Only R2.7 and R2.8 depend on it: they name the initial state, New (`Lifecycle::initialState()`).

| ID | Source (Verbatim) | Type | Acceptance Criterion |
|---|---|---|---|
| R2.1 | "A requester creates a request" | E | A valid New Request submission saves the request, redirects to its detail page with "Request SR-0021 has been submitted. You can follow its progress on this page." and lists it in My Requests. |
| R2.2 | "with: title, description, category ... and priority" | E | The form has exactly these four inputs, each with a visible label, all required. |
| R2.3 | "category (Hardware, Software, Account & Access, Network, Other)" | E | Category offers exactly these five labels (ampersand included), none preselected; the server rejects any other value. |
| R2.4 | "priority (Low, Medium, High)" | E | Priority offers Low, Medium, High in that order, none preselected; the server rejects any other value. |
| R2.5 | "Validate input on the server, not only in the browser" | E | Submissions that bypass the browser (curl, edited form) with missing, blank, too short, too long or off-list values are rejected and nothing is saved: the web form returns with errors; the API returns 422 `validation_failed` with per-field errors. |
| R2.6 | "and show clear error messages" | E | Each error appears beside its field and in a focused error summary headed "There Is a Problem"; messages are sentence case and say what to do ("Enter a title."); input is kept; the API returns the same messages per field. |
| R2.7 | (fields the system sets) | I | The server sets state (`new`), requester (signed-in user), assigned agent (none), number and timestamps; client-sent values for these fields are ignored. |
| R2.8 | "Record every state change" (feature 6) | A | History starts with a `created` entry (no previous state, then New) by the requester. |
| R2.9 | "A requester creates" | A | Agents have no New Request link; `GET /requests/new` returns 403 and `POST /api/v1/requests` returns 403 `forbidden`. |
| R2.10 | "create" (feature 7) | I | API create returns 201 with `Location` and the new request, history included. |
| R2.11 | (input limits) | A | Title 5 to 120 characters, description 10 to 5,000, both trimmed; plain text, escaped on output, line breaks kept; limits shown as hint text. |

F02 also owns this general requirement:

| ID | Source (Verbatim) | Type | Acceptance Criterion |
|---|---|---|---|
| RG.4 | "and a user interface" | E | Features 2 to 6 work end to end in the browser for both roles, with no API client or database tool. |

**Given, When, Then (R2.5):** given Riley Requester is signed in, when the New Request form is submitted with an empty title, then it returns with "Enter a title." beside Title and in the error summary, the other input kept and nothing written; when the same fields go to `POST /api/v1/requests`, then the response is 422 `validation_failed` with `"title": ["Enter a title."]`.

## Rules and Behaviour

### Who May Submit

- `ServiceRequestPolicy::create` allows requesters only and denies with "Only requesters can submit requests." (A-04), at every entry point: `can:create,App\Models\ServiceRequest` on `GET /requests/new`, and `StoreServiceRequestRequest::authorize()` on `POST /requests` and `POST /api/v1/requests`.
- `authorize()` returns `Gate::forUser($this->user())->inspect('create', ServiceRequest::class)`, never `can()`, so the policy's message survives.
- The requester is always the signed-in user or the token's owner. Agents see no New Request link; hidden links are never the only guard (R1.5). Matrix: [Permissions Matrix](../plans-and-milestones/03-domain-and-data-design.md#permissions-matrix).

### Submission Flow

1. `auth` (web) or `auth:sanctum` with `throttle:api` (API, after `RejectMalformedJson`) admits the caller.
2. `StoreServiceRequestRequest` gets trimmed input with empty strings as null (`TrimStrings`, `ConvertEmptyStringsToNull`), normalizes CRLF to LF in the description (`prepareForValidation()`), asks the policy, then runs the rules.
3. The thin web or `Api\V1` controller passes only validated values (typed `category(): Category`, `priority(): Priority`) to `SubmitServiceRequest::handle()`, which `DemoSeeder` also uses for the 20 sample requests.
4. In one transaction the action inserts the request in the initial state (`Lifecycle::initialState()`, see [Lifecycle](../plans-and-milestones/03-domain-and-data-design.md#lifecycle)) and its `created` entry, stamped with one `now()`; `service_request.submitted` is logged with ids and codes only (`#[\SensitiveParameter]` on `$title` and `$description`, SD-21). The web redirects to `requests.show`; the API returns 201.

### Server-Owned Fields and Mass Assignment

- `ServiceRequest` declares `#[Fillable(['title', 'description', 'category', 'priority'])]`, controllers pass only `$request->validated()`, and `Model::shouldBeStrict(! app()->isProduction())` applies outside production (SD-11, T-178).
- Undocumented and server-set fields (`state`, `requester_id`, `assigned_agent_id`, `number`, `id`, `created_at`, `agent_id`) are ignored, not rejected: the allow-list already makes them harmless, so the create still succeeds with the server's values ([Data](#data)).

### Text Handling

- Plain text, never HTML: angle brackets are accepted, stored as typed and escaped on output (Blade `{{ }}` only); nothing is stripped; no Markdown or auto-linking (SD-14).
- Description line breaks are kept (CRLF stored as LF) and shown with `white-space: pre-wrap`. Lengths count characters after trimming.

### After Submission

The request appears in the requester's My Requests and in every agent's Request Queue; nobody is notified (A-22). It is never edited or deleted (A-05): the API answers `PUT`, `PATCH` and `DELETE` on `/api/v1/requests/{id}` with 405.

## Screens and Copy

Full copy: [S3 New Request](../wireframes/S3-new-request.md) | [Wireframes](../wireframes/README.md).

- **S3** (`/requests/new`): page title and H1 "New Request"; back link "Back to My Requests"; intro "Tell us what is wrong and an IT agent will pick it up. All fields are required."; Title, hint "A short summary, for example: Laptop will not connect to the Wi-Fi. 5 to 120 characters."; Description, hint "Include what happened, when it started, what you have tried and any error messages. Do not include passwords. 10 to 5,000 characters."; radio fieldsets Category and Priority; button "Submit Request".
- **Options** (each with a hint in S3): Hardware (`hardware`) | Software (`software`) | Account & Access (`account_access`) | Network (`network`) | Other (`other`); Low (`low`) | Medium (`medium`) | High (`high`).
- **Form rules:** `novalidate` while inputs keep `required`; no `maxlength`; no radio preselected; no Cancel button ("Cancel" means cancelling a request here).
- **Errors:** page title "Error: New Request | Campus IT Service Request Tracker"; the summary "There Is a Problem" (`role="alert"`, focused) links each message in field order, radio groups to their first option (`#priority-low`); failing inputs get `aria-invalid="true"` and `aria-describedby`; radio errors sit on the `<fieldset>`.
- **Success:** [S4](../wireframes/S4-request-detail-requester.md) opens with the success message, focused ([S9](../wireframes/S9-messages-and-session-warning.md)); its H1 is the title as typed.
- **Entry and denial:** nav "New Request" and the [S2](../wireframes/S2-my-requests.md) button; agents get the [S8](../wireframes/S8-error-pages.md) 403 page with the policy's message.

## API

| Method | Path | Purpose | Who | Success | Error Codes (Besides 429, 500, 503) | Tier |
|---|---|---|---|---|---|---|
| POST | `/api/v1/requests` | Submit a request | Requester | 201 + `Location` | 400 `malformed_json`, 401, 403 `forbidden`, 422 `validation_failed` | Must |

- **Body:** a JSON object with `title`, `description`, `category` and `priority`; category and priority are codes, never labels. Checks run 400 → 401 → 429 → 403 → 422 → 201, so an agent's invalid body gets 403.
- **201:** `Location` holds the absolute URL (`http://localhost:8000/api/v1/requests/21`), which returns the same resource (T-051); the body is the full [request representation](../plans-and-milestones/04-api-design.md#request-representation), with `actions` and a one-entry `history`.
- **Contract:** [Endpoints](../plans-and-milestones/04-api-design.md#endpoints) | [F07 REST API](F07-rest-api.md) | worked example: [Curl Walkthrough](../plans-and-milestones/04-api-design.md#curl-walkthrough), step 12.

## Data

- **`service_requests`**, one row: `title`, `description`, `category` and `priority` from validated input; `state` from `Lifecycle::initialState()`; `requester_id` the caller; `assigned_agent_id`, `assigned_at`, `resolved_at` and `closed_at` null; `created_at` and `updated_at` the command's single `now()` (UTC).
- **`history_entries`**, one row: `event` `created`, the requester as actor (`actor_role` `requester`), `from_state` null, `to_state` the initial state, no agents, `note` null, the same `created_at`.
- **`number`** is derived, never stored (D-12): after fresh seeds the next submission is SR-0021. Home: [Service Requests](../plans-and-milestones/03-domain-and-data-design.md#service-requests) | [Event Types](../plans-and-milestones/03-domain-and-data-design.md#event-types).

## Validation and Errors

`StoreServiceRequestRequest`, shared by web and API (home: [Submit a Request](../plans-and-milestones/04-api-design.md#submit-a-request)):

| Field | Rules (in This Order) | Messages |
|---|---|---|
| `title` | `required`, `string`, `min:5`, `max:120`, `not_regex:/[\x00-\x1F\x7F]/u` | "Enter a title." \| "Title must be text." \| "Title must be at least 5 characters." \| "Title must be 120 characters or fewer." \| "Remove unsupported characters from the title." |
| `description` | `required`, `string`, `min:10`, `max:5000`, `not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u` (CRLF normalized to LF in `prepareForValidation`) | "Enter a description." \| "Description must be text." \| "Description must be at least 10 characters." \| "Description must be 5,000 characters or fewer." \| "Remove unsupported characters from the description." |
| `category` | `required`, `Rule::enum(Category::class)` | "Select a category." \| "Select a valid category: hardware \| software \| account_access \| network \| other." |
| `priority` | `required`, `Rule::enum(Priority::class)` | "Select a priority." \| "Select a valid priority: low \| medium \| high." |

Web: back to New Request with the summary and inline messages, string input refilled; a policy denial shows the 403 page. API: 422 with `errors` per field and the top-level "1 field is invalid: :list." or ":count fields are invalid: :list."; shared 400, 401, 413 and 429 messages: [F07](F07-rest-api.md).

## Edge Cases

| Case | Expected | Tests |
|---|---|---|
| Whitespace-only title or description | Trimmed to null: "Enter a title." or "Enter a description." | T-054 |
| A padded short title; 120 × "é" | Counted in characters after trimming: padding cannot reach the minimum; the accents fit | T-057 to T-059 |
| A tab or line break in the title | "Remove unsupported characters from the title." | T-064 |
| `<script>alert(1)</script>` as the title | Accepted; shown as text everywhere | T-150, probe 3 |
| `printer`, `HARDWARE`, "Account & Access", `urgent`, `Low`; a radio edited to "Urgent" | 422 listing the codes; the same message on the web | T-056, probe 2 |
| An array, number or boolean; `title[]=x` on the web | 422 or the summary, never 500; an array is not refilled. It fails `string`, `min:5` and `not_regex` together (no `bail`), so up to three title messages may show; T-140 requires only "Title must be text." | T-055, T-140 |
| `state`, `requester_id` or `assigned_agent_id` sent | Ignored; 201 with the server's values | T-052, probe 13 |
| A guest, or a session that expired while typing | Sign In with "Sign in to continue." or, after a post, "Your session ended, so your last change was not saved. Sign in, then try again."; nothing saved | T-135, probe 15 |
| A double-click on Submit Request | `submit-once.js` (Should) blocks it; create is not idempotent (`Idempotency-Key` is Stretch); no catalogue test covers it | Manual |

## Tests

Run: `composer test -- --group=f2`; catalogue: [Test Strategy](../plans-and-milestones/06-test-strategy.md#submitting-viewing-and-listing-requests-t-050-to-t-064-t-085-to-t-096). None of the brief's three mandatory tests (T-001 to T-003) belongs to F02.

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

T-050 and T-100 assert the initial state, New.

| ID | Layer | Intent | Tier |
|---|---|---|---|
| T-050 | API | Create: 201, `Location`, number, New, requester = self, unassigned, dates, one `created` entry | Must |
| T-052 | API | Server-owned fields ignored | Must |
| T-053 | API | Each required field missing: 422 with its message; nothing written | Must |
| T-054 | API | Whitespace-only title and description: the required message | Must |
| T-055 | API | Wrong types (array, number, boolean): 422, never 500 | Should |
| T-056 | API | Off-list category and priority values: 422 listing the codes | Must |
| T-057 | API | Title 4 and 121 refused, 5 and 120 accepted; description 9 and 5,001 refused, 10 and 5,000 accepted | Must |
| T-058 | API | Characters, not bytes (120 × "é" accepted) | Should |
| T-059 | API | Whitespace trimmed; accents and emoji round-trip | Should |
| T-060 | API | Several invalid fields: every error at once | Should |
| T-061 | API | Agent cannot create: 403 `forbidden` with the policy's message | Must |
| T-064 | API | Control characters in the title refused | Should |
| T-100 | API | Creation recorded: no previous state, then New, by the requester | Must |
| T-138 | WEB | Labelled fields; exact categories and priorities; none preselected; an agent gets the 403 page | Must |
| T-139 | WEB | A valid submission redirects to the new request with the success message | Must |
| T-140 | WEB | Inline messages, linked summary, input kept, "Error: " title prefix; `title[]=x` never 500 | Must |
| T-178 | INT | Strict models outside production | Could |
| T-192 | BR | Requester journey: sign in, submit, see it in My Requests (Stretch) | Could |

Owned elsewhere: T-004 (with T-139, proves RG.4) | T-051 | T-062 | T-123 | T-150. Under 10 hours, T-050, T-053 and T-061 stay ([Under 10 Hours](../plans-and-milestones/07-milestones.md#under-10-hours)).

## Open Questions and Assumptions

- **Q-06 (D-15):** 422 or 400 for invalid fields? Answered 2026-12-06: 422; `ApiErrorResponse::VALIDATION_STATUS = 422` would switch it, and the field-validation tests follow. The web form is unaffected.
- **Q-01 (D-05):** the official table cannot be obtained (answered 2026-12-06), so the initial state stays `new`; if the table ever turns up and renames it ("Open" for `new`), R2.7, R2.8, T-050 and T-100 follow.
- **Q-07 (D-01, D-02) | Q-03:** server-rendered Blade on Laravel 13, confirmed 2026-12-06; the missing brief sections cannot be obtained. **Q-11:** the 403 page names "IT support".
- **Assumptions:** A-04 | A-05 | A-14 | A-22. Home: [Requirements Review](../plans-and-milestones/01-requirements-review.md#interpretations-and-assumptions).

## Definition of Done

- [ ] Every Must test above is green; each Should test is green or recorded as cut.
- [ ] On fresh seeds, the empty form shows the server's messages and a valid one becomes SR-0021 (Guided Tour step 2).
- [ ] Avery has no New Request link, and the 403 page on `/requests/new` shows "Only requesters can submit requests."
- [ ] Probe list items 1, 2, 3 and 13 pass ([Milestones](../plans-and-milestones/07-milestones.md#probe-list)).
- [ ] New Request passes the manual keyboard and screen-reader checks.
- [ ] The README lists `POST /api/v1/requests` (T-167) and the category and priority codes beside their labels.
- [x] D-15 confirmed (2026-12-06).
- [ ] `composer ci` is green at the M1, M3 and M4 commits.
