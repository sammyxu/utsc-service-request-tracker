# F03 | View Requests

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Milestones:** M0 | M1 | M3 | M4 | M5 | **Requirements:** R3.1 to R3.10 | RC.7 | RC.11

> **Settled 2026-12-06:** D-16 (404, not 403, for another requester's request; Q-06) | D-05 (provisional lifecycle: State filter options and detail-page dates) | Q-01 (official lifecycle table)

## In Short

- `GET /requests` renders My Requests for a requester and the Request Queue for an agent; `GET /api/v1/requests` returns the same scoped list (D-29).
- Requesters see only their own requests; another requester's request is a 404, identical to a missing id, everywhere (D-16).
- Agents see every request, final states included, and filter by State (Must) and Assigned To (Should).
- Lists, detail pages and API resources show the brief's seven items: Number, Title, State, Priority, Requester, Assigned Agent and dates.
- Lists sort by Last Updated, newest first (id tie-break), 15 per page; filters persist across pages.
- It also carries two project constraints that are Not Required by the Brief but binding: RC.7 (no `eval`, `exec` or `innerHTML` without sanitization) and RC.11 (WCAG 2.1 AA, including the session time-out warning) ([below](#project-constraints)).
- It holds the brief's mandatory test T-003 `a requester cannot view another requester's request` and its web twin T-006 ([below](#the-mandatory-test-t-003-and-its-web-twin)).

## The Brief Says

> 3 | View requests | Requesters see only their own requests. Agents see all requests and can filter by state. Each request shows its number, title, state, priority, requester, assigned agent and dates.

Feature 9 adds the matching test: "a requester cannot view another requester's request".

## What It Means

- **Scope comes first.** A requester's list is limited to `requester_id = caller` before any filter applies, so totals and pagination count only theirs; `requester_id` and `assigned_agent_id` parameters are ignored.
- **"Only" means invisible.** Another requester's request returns 404, not 403, so the app never confirms that it exists (OWASP API1:2023). 403 is the alternative Sam may choose (D-16, Q-06).
- **"Filter by state"** offers All States plus each lifecycle state; the web ignores unknown values and the API returns 400. The Assigned To filter is a Should: it is cheap and makes the feature easier to verify.
- **The seven items.** "SR-0042" comes from the id (D-12, A-12); requesters never see agents' email addresses (A-16); "dates" is plural, so detail pages add Assigned, Resolved and Closed or Cancelled (A-13), stored in UTC and shown in Toronto time (D-13).
- **Not included:** client-chosen sort, Find by Number and extra filters (Stretch); search and dashboards (out of scope); editing or deleting requests (A-05).

## User Stories

- As a requester, I want to list my own requests with their state and assigned agent, so that I can follow progress without contacting IT.
- As a requester, I want my requests hidden from other requesters, so that what I write stays private.
- As an agent, I want every request in one queue, newest activity first, so that nothing is missed.
- As an agent, I want to filter the queue by state and assignment, so that I can find the work to pick up.
- As an API client, I want `GET /api/v1/requests` to apply the UI's scope, filters, sort and pagination, so that scripts and the UI agree.

## Requirements and Acceptance Criteria

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Here that covers R3.4's six states, R3.6's dates and the seed numbers below. Types: E explicit | I implicit | S suggested (E and I are Must; S is a Should) | RC project constraint (Not Required by the Brief, but binding).

| ID | Source (Verbatim) | Type | Acceptance Criterion |
|---|---|---|---|
| R3.1 | "Requesters see only their own requests" | E | A requester's My Requests and `GET /api/v1/requests` contain only their requests; totals and pagination count only theirs. |
| R3.2 | "only" (and required test 3) | E | Another requester's request returns 404 for the web page, `GET /api/v1/requests/{id}`, its history and every action, identical to a missing id and carrying no request data. |
| R3.3 | "Agents see all requests" | E | An agent's Request Queue with no filter lists every request (paginated), final states included. |
| R3.4 | "and can filter by state" | E | The State filter (All States plus each lifecycle state; six in the PROVISIONAL lifecycle) narrows the queue and the applied value stays visible; `GET /api/v1/requests?state=in_progress` does the same; an unknown API value returns 400 `invalid_query_parameter`; the web ignores unknown values. |
| R3.5 | "Each request shows its number, title, state, priority, requester, assigned agent and dates" | E | Lists (both roles), detail pages and API resources show Number, Title, State, Priority, Requester, Assigned Agent ("Unassigned" when empty), Submitted and Last Updated. |
| R3.6 | (detail page) | I | The detail page adds Description, Category, the Assigned, Resolved and Closed or Cancelled dates when set, and History. |
| R3.7 | (list behaviour) | I | Lists sort by Last Updated, newest first (id tie-break), 15 per page; filters persist across pages. |
| R3.8 | (empty results) | I | Empty lists show a heading and a sentence ("No Requests Yet" or "No Matching Requests") instead of an empty table. |
| R3.9 | "only" | I | Requesters never see the Request Queue: `/requests` renders My Requests for them; agent-only pages and actions (Take Over confirm step, assignment) return 403. |
| R3.10 | "filter" | S | Agents also filter by Assigned To: Anyone \| Me \| Unassigned (web) and `assigned=me` or `assigned=unassigned` (API). |

### Project Constraints

These two project constraints (RC) are Not Required by the Brief but are binding. F03 is their home spec.

| ID | Source (Verbatim) | Acceptance Criterion |
|---|---|---|
| RC.7 | "No eval, exec or innerHTML without sanitization" | No Alpine, Livewire or Filament; no `eval`, `exec`, `new Function`, `innerHTML` or `{!! !!}`; Pest arch preset and CI greps enforce it. |
| RC.11 | "target WCAG 2.1 AA" | Labelled fields, error summary, keyboard operation, visible focus, contrast at least 4.5:1 for text, 3:1 for input borders, focus indicators and the current-item bar, and 6:1 for state and priority badges (`contrast.php` checks every `@contrast` pairing in `public/css/tokens.css`), state never shown by colour alone, and a session time-out warning that lets the user stay signed in (WCAG 2.2.1, Level A; see [Wireframes](../wireframes/README.md#accessibility-requirements)). |

Tests: RC.7 is covered by T-150, T-172, T-175, T-176, T-179 and T-190 (M0, M4 and M5); RC.11 by T-140, T-151, T-153, T-183, T-191 and T-194 (M4).

**Scenarios**

- **R3.2:** **Given** Riley's SR-0020, **when** Robin opens `/requests/20`, calls `GET /api/v1/requests/20` or its history, or sends `POST .../transitions` or `PUT .../assignee` for it, **then** each returns a 404 identical to a missing id apart from `correlation_id`, and SR-0020 is unchanged.
- **R3.4, R3.10:** **Given** the Request Queue, **when** an agent applies State: New and Assigned To: Unassigned, **then** only unassigned New requests are listed and the form and summary line show the applied values. `/requests?state=done` loads with the value ignored; `GET /api/v1/requests?state=done` returns 400.
- **R3.9:** **Given** Riley is signed in, **when** Riley opens `/requests`, **then** My Requests renders; the Take Over confirm page for Riley's own request is the 403 page with "Only agents can assign requests."

## Rules and Behaviour

F03 only reads. Roles, permissions and the lifecycle live in [03 Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).

- **One scope.** `ServiceRequest::scopeVisibleTo(User $user)` returns every request for agents and `requester_id = $user->id` for requesters (SD-08). Every list, count and filter uses it.
- **One enforcement point.** `Route::bind('serviceRequest', ...)` resolves through `visibleTo`, and `Route::pattern('serviceRequest', '[0-9]+')` keeps ids digits only (SD-07). No controller calls `ServiceRequest::find()`, `findOrFail()` or `where('id', ...)`.
- **Visibility before permission.** The binding runs before the policy: "If you cannot see it, you get 404. If you can see it but cannot do that, you get 403."
- **Lists.** One query object (`ListServiceRequests` with `ServiceRequestFilters`) serves both channels, sorting by `updated_at` descending, then `id` descending; pagination links keep the filters (`->withQueryString()`).
- **Filters.** `state` (`?state=` counts as absent) and `assigned` (`me` | `unassigned`). Unknown parameter names are ignored; non-string values such as `state[]=new` never cause a 500.

| Action | Guest | Owning Requester | Another Requester | Agent |
|---|---|---|---|---|
| List requests | 401 or redirect | Own only | Own only | All, with filters |
| View a request and its history | 401 or redirect | Yes | 404 | Yes |

### Display Items

| Brief Item | UI Label | Model Source | API Field |
|---|---|---|---|
| number | Number | `ServiceRequest::number` ("SR-0042") | `number` |
| title | Title | `title` | `title` |
| state | State | `state` | `state`, `state_label` |
| priority | Priority | `priority` | `priority`, `priority_label` |
| requester | Requester | `requester_id` | `requester` |
| assigned agent | Assigned Agent ("Unassigned" when empty) | `assigned_agent_id` | `assigned_agent` (`null` when unassigned) |
| dates | Submitted, Last Updated | `created_at`, `updated_at` | `created_at`, `updated_at` |

Single-request API responses add `description`, `category`, `category_label`, `assigned_at`, `resolved_at`, `closed_at`, `actions` and `history`; `requester` and `assigned_agent` carry `email` for agent callers only. Dates use the Toronto display format in [03](../plans-and-milestones/03-domain-and-data-design.md).

## Screens and Copy

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Here that covers the State filter options and status lines. Full copy: [wireframes](../wireframes/README.md).

- **[S2 My Requests](../wireframes/S2-my-requests.md)** (requester, `/requests`): H1 "My Requests"; "New Request" button; caption "Requests Submitted by Riley Requester"; no filter form. Summary line: "Showing 1 to 10 of 10 requests | Newest activity first". Empty state: H2 "No Requests Yet" with "When you submit a request, it will appear here so you can follow its progress."
- **[S5 Request Queue](../wireframes/S5-request-queue.md)** (agent, `/requests`): H1 "Request Queue"; H2 "Filter Requests" with State (All States, New, In Progress, On Hold, Resolved, Closed, Cancelled) and Assigned To (Anyone, Me, Unassigned); "Apply Filters"; "Clear Filters" only while filtered; Assigned Agent "Avery Agent (you)", a name, or "Unassigned". Summary line: "Showing 1 to 15 of 20 requests | State: All States | Assigned To: Anyone | Newest activity first". Empty states: H2 "No Requests Yet" ("New requests from campus users will appear here.") and H2 "No Matching Requests" ("No requests match these filters." plus Clear Filters).
- **[S4](../wireframes/S4-request-detail-requester.md) and [S6](../wireframes/S6-request-detail-agent.md) Request Detail** (`/requests/{id}`, page title "SR-0042 | Request Title"): H2 "Details" with Number, State, Priority, Category, Requester, Assigned Agent, Submitted, Last Updated, then Assigned, Resolved, Closed or Cancelled when set (agents also see "Requester Email"); H2 "Description"; H2 "History" ([F06](F06-history.md)); back link "Back to My Requests" or "Back to Request Queue". The status line falls back to "This request is :state." Actions belong to [F04](F04-work-a-request.md).
- **[S8 Error Pages](../wireframes/S8-error-pages.md):** 404 "Page Not Found" with "We could not find that page. Check the address, or use the link below to continue."; 403 "You Do Not Have Access to This Page" with the reason "Only agents can assign requests."

## API

All three endpoints are Must. The contract lives in [04 API Design](../plans-and-milestones/04-api-design.md) and [F07](F07-rest-api.md).

| Method | Path | Purpose | Who | Success | Error Codes (Besides 429, 500, 503) |
|---|---|---|---|---|---|
| GET | `/api/v1/requests` | List visible requests (requesters: own; agents: all) | Signed In | 200 | 400 `invalid_query_parameter`, 401 |
| GET | `/api/v1/requests/{id}` | One request with `actions` and `history` | Owner or Agent | 200 | 401, 404 `request_not_found` |
| GET | `/api/v1/requests/{id}/history` | History entries only, oldest first | Owner or Agent | 200 | 401, 404 `request_not_found` |

Query parameters: `state`, `assigned`, `page` (1 or more; past the end returns 200 with `data: []`) and `per_page` (1 to 100, default 15). Requesters may filter too, inside their own scope; `meta.filters` echoes the applied values.

The 404 body, identical for a missing id apart from `correlation_id`:

```json
{"message": "Request not found.", "code": "request_not_found", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

## Data

F03 never writes. The data model and the indexes behind the filters and sort live in [03](../plans-and-milestones/03-domain-and-data-design.md).

- **`service_requests`:** `id`, `requester_id`, `assigned_agent_id`, `title`, `description`, `category`, `priority`, `state`, `assigned_at`, `resolved_at`, `closed_at`, `created_at`, `updated_at`.
- **`users`:** `name` and `role`, plus `email` for agent viewers only.
- **`history_entries`:** read for History ([F06](F06-history.md)).

## Validation and Errors

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Here that covers the state codes in the `state` message. API only; the web ignores invalid values. Home: [04 API Design](../plans-and-milestones/04-api-design.md).

| Parameter | Rule | Message (400 `invalid_query_parameter`) |
|---|---|---|
| `state` | A state code | "Choose a valid state: new \| in_progress \| on_hold \| resolved \| closed \| cancelled." |
| `assigned` | `me` or `unassigned` | "Choose a valid assignment filter: me \| unassigned." |
| `page` | Integer of 1 or more | "Page must be a whole number of 1 or more." |
| `per_page` | Integer from 1 to 100 | "Per page must be a whole number from 1 to 100." |

The top-level `message` names every bad parameter: "1 query parameter is invalid: :list." or ":count query parameters are invalid: :list."

| Situation | Web | API |
|---|---|---|
| Another requester's request, or a missing numeric id | 404 page | 404 `request_not_found`, "Request not found." |
| Non-numeric id (`/requests/abc`) | 404 page | 404 `not_found`, "No API endpoint exists at this URL." |

## Edge Cases

- `/requests/SR-0042` and `/requests/abc` return 404; numbers are never parsed in v1. A very large id is a 404, never a 500 (T-113).
- `?state=` counts as absent; `state[]=new`, `NEW`, `In Progress` and `done` are 400 in the API and ignored on the web.
- A requester's `requester_id`, `assigned_agent_id` or `assigned=me` never widens the list.
- Rows with equal `updated_at` keep a stable order through the `id` tie-break, so pages never repeat or skip a row.

## Tests

The catalogue's home is [06 Test Strategy](../plans-and-milestones/06-test-strategy.md); [F09](F09-automated-tests.md) covers the suite.

### The Mandatory Test: T-003 and Its Web Twin

T-003 lives in `tests/Feature/Brief/BriefMinimumTest.php`, carries the groups `brief`, `f3` and `f9`, and uses the brief's words as its name. Its web twin T-006 sits in the same file. Neither depends on the lifecycle.

**T-003 `a requester cannot view another requester's request`** (API | Must | M3)

1. **Arrange:** a request submitted by Riley; a request submitted by Robin; Avery Agent; a missing id (highest id plus 1,000).
2. **Positive controls:** Riley and Avery each get 200 for `GET /api/v1/requests/{id}`.
3. **Act and assert:**
   - Robin gets 404 `request_not_found` with the message "Request not found."
   - The body equals Robin's body for the missing id once `correlation_id` is removed, and contains none of the title, description, number, "Riley" or any email.
   - Robin's `GET /api/v1/requests` returns exactly Robin's request id, with `meta.total` 1.
   - Robin also gets 404, not 403, for `GET .../history`, `POST .../transitions` and `PUT .../assignee` on that id.
   - Afterwards, Riley's request keeps its state, assigned agent, `updated_at` and history count.

**T-006 `a requester cannot view another requester's request in the web UI`** (WEB | Must | M4): Robin gets the 404 page ("Page Not Found") for Riley's request URL, without the title; Riley gets 200; Robin's My Requests lists exactly one row, Robin's own request, and not Riley's.

### Test Catalogue for F03

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Here that covers T-011, T-035, T-087, T-143 and T-148. Layers: U unit | INT feature without HTTP | API | WEB | STATIC code scan | BR browser.

**Must**

| ID | Layer | Intent |
|---|---|---|
| T-003 | API | **Brief test** (above) |
| T-006 | WEB | **Brief web twin** (above) |
| T-044 | API | assignment: owning requester → 403 `forbidden`; another requester → 404 (shared with F04) |
| T-051 | API | one request carries every display field, `actions` and `history` |
| T-085 | API | a requester's list and totals hold only their requests |
| T-086 | API | an agent's list holds every request |
| T-087 | API | agents filter by each state |
| T-088 | API | invalid `state` values → 400 listing the valid states, never 500 |
| T-089 | API | `requester_id` and `assigned_agent_id` never widen a requester's scope |
| T-090 | API | list items carry the seven display items |
| T-136 | WEB | My Requests lists only the requester's requests, all eight columns |
| T-141 | WEB | no agent controls for requesters; Take Over confirm page → 403 |
| T-142 | WEB | the queue lists every request; "Unassigned" when no agent |
| T-143 | WEB | State filter offers All States plus each state; applied and kept; invalid values ignored with a 200 |
| T-148 | WEB | every display item and date; emails only for agents |
| T-140 | WEB | RC.11: an invalid submission shows each message beside its field (`aria-invalid`, `aria-describedby`), an error summary linking to the fields, keeps input and prefixes the title with "Error: " (shared with F02) |
| T-150 | WEB | RC.7: user content is escaped in title, description and note (`<script>alert(1)</script>`, `<img src=x onerror=alert(1)>`) |
| T-172 | STATIC | RC.7: Pest `arch()->preset()->security()` plus no `dd`, `dump`, `ray`, `var_dump` (M0) |
| T-183 | WEB | RC.11: session time-out warning: `#session-timeout` on signed-in pages only; `POST /session/keep-alive` returns 204 with `Cache-Control: no-store` when signed in and never 204 when signed out |

**Should:** T-011 (U, state labels) | T-024 (API, another requester gets 404 on every action) | T-035 (INT, date columns set and cleared) | T-063 (U, SR-0001 and SR-12345) | T-077 (INT, policy matrix) | T-091 (API, pagination keeps filters) | T-092 (API, stable sort) | T-094 (API, empty list) | T-096 (API, `assigned` filters) | T-180 (U, Toronto format) | T-181 (WEB, `<time>` element) | T-151 (WEB, RC.11: page shell, labelled controls, `th scope`) | T-175 (STATIC, RC.7: no `{!! !!}` or `HtmlString`) | T-176 (STATIC, RC.7: no `innerHTML`, `eval` or `new Function`) | T-179 (WEB, RC.7: security headers and CSP; M5).

**Could:** T-093 (API, query count does not grow with rows) | T-137 (WEB, My Requests empty state) | T-192 (BR, requester journey; Stretch) | T-153 (WEB, RC.11: badges always carry text) | T-190 (BR, RC.7: no JavaScript errors on any page; Stretch) | T-191 (BR, RC.11: axe, no violations; Stretch) | T-194 (BR, RC.11: keyboard-only New Request; Stretch).

## Open Questions and Assumptions

The registers live in [01 Requirements Review](../plans-and-milestones/01-requirements-review.md); decisions are in [02 Project Plan](../plans-and-milestones/02-project-plan.md).

| ID | Question | Default | Effect on F03 |
|---|---|---|---|
| Q-01 | What is the official lifecycle table? | Answered 2026-12-06: it cannot be obtained, so the provisional lifecycle (D-05) stands | State filter options, status lines, detail dates |
| Q-06 | 422 or 400 for invalid fields; 404 or 403 for another requester's request? | Answered 2026-12-06: 422 and 404 (D-15, D-16), each a one-line switch | R3.2 and its tests |
| Q-12 | Neutral or U of T-inspired visual style? | Answered 2026-12-06: the U of T design tokens (`public/css/tokens.css`, D-34) | Styling, including the state and priority badge tones in [Badge Colours](../wireframes/README.md#badge-colours); no logos (A-21) |

Assumptions: **A-12** numbers derived from the id | **A-13** which dates each page shows, in Toronto time | **A-15** the status-code policy | **A-16** requesters see agents' names, not their email addresses | **A-21** U of T colours and type, but no U of T or UTSC logos.

## Definition of Done

- [ ] `scopeVisibleTo()`, the digits-only pattern and the `visibleTo` binding cover every route that takes a request.
- [ ] `GET /requests` renders My Requests or the Request Queue by role, with the eight columns, fixed sort, 15 rows per page and empty states.
- [ ] Both filters work in both channels; the web ignores invalid values and the API returns the exact 400 messages.
- [ ] Detail pages show every display item and the extra dates when set; only agents see email addresses.
- [ ] T-003, T-006 and every Must test above pass; Should and Could tests are written unless the cut line in [07 Milestones](../plans-and-milestones/07-milestones.md) applies.
- [ ] RC.7 and RC.11: T-140, T-150, T-172 and T-183 pass, and the manual accessibility check in the [wireframes README](../wireframes/README.md#accessibility-requirements) shows no serious or critical axe issues.
- [ ] The State filter options follow the provisional lifecycle (D-05); Sam confirmed D-16 on 2026-12-06.
