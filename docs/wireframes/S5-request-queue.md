# S5 | Request Queue

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Route:** /requests | **Seen By:** Agent

> **Settled 2026-12-07:** Q-01 (the official lifecycle table) | D-05 (the official lifecycle: State filter options and sample rows)

> **Settled 2026-12-08:** pagination links built from the applied filters | no second skip link

## In Short

- The agent's home page: every request, final states included, newest activity first, 15 rows per page.
- A "Filter Requests" GET form with State and Assigned To; Clear Filters shows only while filtered.
- Eight columns, the category in muted text under the title; Assigned Agent reads "Avery Agent (you)", another agent's name or "Unassigned".
- The summary line and page title read back the applied filters; invalid filter values are ignored, never reported.
- Two empty states: "No Requests Yet" and "No Matching Requests".

## Purpose

Gives agents one place to see every request and narrow it to the work at hand (brief feature 3: "Agents see all requests and can filter by state"), then open one to work it ([S6](S6-request-detail-agent.md)). Requesters never see it: `/requests` renders [S2 My Requests](S2-my-requests.md) for them (R3.9, D-29).

## Wireframe (Desktop)

Legend as in the [README](README.md#how-to-read-the-wireframes); `{High}` is a priority badge and `[ Anyone v ]` a select. Avery Agent on page 1 of the 20 seeded requests ([Sample Requests](../plans-and-milestones/03-domain-and-data-design.md#sample-requests)), timed as if seeded at 4:30 p.m. on 6 Dec 2026. Max width 72rem.

```text
+-------------------------------------------------------------------------------------------------+
| (shared header: Avery Agent | Agent; nav: Request Queue (current))  [1]
+=================================================================================================+
| Request Queue  [2]
|
| Filter Requests  [3]
| State                    Assigned To
| [ All States        v ]  [ Anyone            v ]  [ Apply Filters ]  [4]
|
| Requests  [5]
| Showing 1 to 15 of 20 requests | State: All States | Assigned To: Anyone | Newest activity first
|
| Number  Title [6]          State         Priority Requester  Assigned   Submitted    Last
|                                                              Agent [8]               Updated [7]
| ------- ------------------ ------------- -------- ---------- ---------- ------------ ------------
| SR-0020 _My laptop will    {New}         {High}   Riley      Unassigned 6 Dec 2026,  6 Dec 2026,
|         not connect to the                        Requester             2:30 p.m.    2:30 p.m.
|         Wi-Fi_
|         Network [9]
| SR-0019 _I need access to  {New}         {Medium} Robin      Unassigned 6 Dec 2026,  6 Dec 2026,
|         a shared drive_                           Requester             11:30 a.m.   11:30 a.m.
|         Account & Access
| (13 more rows, listed under States)
|
| Previous  Page 1 of 2  _Next_  [10]
+-------------------------------------------------------------------------------------------------+
```

Filtered to Assigned To: Me (page title "Request Queue | Assigned to Me"), then filters that match nothing.

```text
+-------------------------------------------------------------------------------------------------+
| Filter Requests
| State                    Assigned To
| [ All States        v ]  [ Me                v ]  [ Apply Filters ]  _Clear Filters_  [11]
|
| Requests
| Showing 1 to 9 of 9 requests | State: All States | Assigned To: Me | Newest activity first
| SR-0017 _Sign-in code      {New}         {High}   Riley      Avery      3 Dec 2026,  3 Dec 2026,
|         never arrives on                          Requester  Agent      8:30 a.m.    9:00 a.m.
|         my phone_                                            (you)
|         Account & Access
| (8 more rows)
+-------------------------------------------------------------------------------------------------+
| (filter form: State Closed, Assigned To Unassigned, Clear Filters)
|
| No Matching Requests  [12]
| No requests match these filters.
| _Clear Filters_
+-------------------------------------------------------------------------------------------------+
```

## Wireframe (Narrow Screen)

Below 40rem the selects and the button stack, the summary line wraps, and the table scrolls sideways with its hint, as in [S2](S2-my-requests.md#wireframe-narrow-screen).

```text
+------------------------------------------+
| Request Queue
|
| Filter Requests
| State
| [ All States                         v ]
| Assigned To
| [ Anyone                             v ]
| [ Apply Filters ]
| (Requests caption, summary line, table)
+------------------------------------------+
```

## Annotations

1. Shared header ([wireframes README](README.md)): Request Queue is the agent's only nav item, marked current; agents get no New Request link (R2.9).
2. The only H1.
3. `<x-queue-filters>`: a `<form method="get">` labelled by its H2.
4. Labels sit above the selects; State lists All States, then each state from `ServiceRequestState::cases()`. Only Apply Filters submits. Apply Filters is a secondary button and Clear Filters a link, which keeps dark fills rare on a page whose subject is the table.
5. Caption (`id="requests-caption"`) and summary line (`id="requests-summary"`, the table's `aria-describedby`), which reads back the applied filters. Both sit above the scroll region: the visible title is `aria-hidden="true"`, and the real `<caption>`, with the same text, is visually hidden, so screen readers hear it once.
6. Title cell: `<th scope="row">`, the request title as typed, wrapping, never truncated; the row's only link.
7. The sort column (`aria-sort="descending"`): `updated_at` descending, then `id` descending.
8. A name, with " (you)" after the signed-in agent's, or "Unassigned", never a dash; requester emails appear only on [S6](S6-request-detail-agent.md).
9. Category in muted text, not a column: the brief's display items leave it out, and the table already has eight columns.
10. `<nav aria-label="Pagination">`, shown only with more than one page: "Previous" is plain text on page 1, the current page has `aria-current="page"`, and links keep the applied filters, and nothing else.
11. A link to `/requests`, shown only while a filter is applied.
12. A real H2 that replaces the caption, summary line and table; the form above keeps the applied values.

## Copy

| Element | Exact Copy | Case Rule |
|---|---|---|
| Page title | Request Queue, plus each applied filter ("Assigned to Me" for Me) and, from page 2, the page: Request Queue \| In Progress \| Assigned to Me \| Page 2 of 3 | Title Case |
| H1 and nav item | Request Queue | Title Case |
| Filter form | Filter Requests (H2) \| State \| Assigned To \| Apply Filters \| Clear Filters | Title Case |
| State options | All States \| New \| In Progress \| On Hold \| Resolved \| Closed | Title Case |
| Assigned To options | Anyone \| Me \| Unassigned | Title Case |
| Caption | Requests | Title Case |
| Summary line | Showing :first to :last of :total requests \| State: :state \| Assigned To: :assigned \| Newest activity first; for a list of one, Showing 1 to 1 of 1 request | Sentence case; inserted labels keep Title Case |
| Column headers | Number \| Title \| State \| Priority \| Requester \| Assigned Agent \| Submitted \| Last Updated | Title Case |
| Assigned Agent cell | :name (you) \| :name \| Unassigned | Title Case |
| Pagination | Previous \| Next \| Page :current of :last | Title Case |
| No requests at all | Heading "No Requests Yet"; text "New requests from campus users will appear here." | Title Case; sentence case |
| Filters match nothing | Heading "No Matching Requests"; text "No requests match these filters." | Title Case; sentence case |
| A page past the end | Heading "No Requests on This Page"; text "This list ends on page :last."; link "Go to Page :last" | Title Case; sentence case; Title Case |

## States

- **Seeded:** 20 requests on two pages. Page 1: SR-0020 | SR-0019 | SR-0013 | SR-0008 | SR-0018 | SR-0017 | SR-0012 | SR-0016 | SR-0014 | SR-0015 | SR-0009 | SR-0011 | SR-0003 | SR-0010 | SR-0005. Page 2: SR-0006 | SR-0007 | SR-0004 | SR-0002 | SR-0001.
- **Filtered:** values persist across pages. State: New with Assigned To: Unassigned lists SR-0020 and SR-0019 in the seeds; Guided Tour step 4 runs it after SR-0021 is submitted, so it also lists SR-0021.
- **No Requests Yet:** no request exists and no filter is applied.
- **No Matching Requests:** filters match nothing, as State: Closed with Assigned To: Unassigned does in the seeds.
- **Past the end:** a page number beyond the last page of a list that has requests shows "No Requests on This Page" in place of the table, with a link to the last page that keeps the filters, a 200 status and no pagination; the filter form stays, and the page title keeps its pattern ("Request Queue | In Progress | Assigned to Me | Page 5 of 2").
- **Invalid filter values:** `?state=done`, `?assigned=everyone` or `?state[]=new` load with a 200; the value is ignored, the select shows All States or Anyone, and the summary line reads back what was applied. Only the API answers 400 ([List Query](../plans-and-milestones/04-api-design.md#list-query)); this page never shows an error summary.
- **Errors:** the 500 page ([S8](S8-error-pages.md)); after the session ends, Sign In returns to the same filtered URL.

## Behaviour and Interactions

- `GET /requests` (`requests.index`, `auth`) renders the agent's columns through `ListServiceRequests` and `ServiceRequestFilters`, the query object behind `GET /api/v1/requests` ([Filters, Sorting and Pagination](../plans-and-milestones/04-api-design.md#filters-sorting-and-pagination)).
- Parameters: `state` (a state code), `assigned` (`me`, the signed-in agent, or `unassigned`) and `page`; All States and Anyone send empty values, meaning no filter. Unknown parameter names are ignored, `per_page` included, so the page size is always 15; non-string values never cause a 500.
- Filtered URLs can be bookmarked; the queue URL as last shown is kept in the session (key `requests_list_url`), so "Back to Request Queue" on [S6](S6-request-detail-agent.md) returns to it. It is rebuilt from the filters the list applied, in the filter form's order (State, Assigned To, then the page), so it matches the URL Apply Filters sends, and a value the list ignored is dropped.
- Previous, Next and "Go to Page :last" come from the same source as "Back to Request Queue", the applied filters (`ServiceRequestFilters::query()`: `state`, then `assigned`, then `page`), never from the query string (Sam, 2026-12-08), so a value the list ignored (an invalid or empty value such as `?state=done` or `?state=`, an unknown parameter such as `requester_id`, or `per_page`) is never carried into them. Only page 1 differs: the paginator's Previous writes `page=1`, which the back link and Apply Filters leave out ([Filters, Sorting and Pagination](../plans-and-milestones/04-api-design.md#filters-sorting-and-pagination)).
- No JavaScript. Find by Number, client-chosen sort, category, priority and multi-state filters, and stacked cards on phones are Stretch ([Project Plan](../plans-and-milestones/02-project-plan.md#stretch)).

## Accessibility Notes

- One H1; the filter form is named by its H2, and both empty states are real H2s.
- The selects have visible labels and never submit on change (WCAG 3.2.2).
- Each filter and page combination has its own page title, so browser history and screen readers can tell views apart.
- One skip link, Skip to Main Content, as on every page: Sam confirmed on 2026-12-08 that the queue keeps it as built and gets no second skip link.
- Table, badge and scroll-region semantics are as in [S2](S2-my-requests.md#accessibility-notes).

## Requirements and Tests

- **Requirements:** R1.1 | R2.9 | R3.3 | R3.4 | R3.5 | R3.7 | R3.8 | R3.9 | R3.10 | RG.6 | RC.11 | A-12 | A-13
- **Tests:** T-131 | T-142 | T-143 | T-151 | T-153 | T-181 | T-193 (Stretch) ([Test Strategy](../plans-and-milestones/06-test-strategy.md)); API twins on the same query object: T-086 | T-087 | T-088 | T-091 | T-092 | T-094 | T-096.
