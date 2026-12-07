# S2 | My Requests

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Route:** /requests | **Seen By:** Requester

> **Settled 2026-12-06:** D-05 (provisional lifecycle: sample rows and state badges) | Q-01 (official lifecycle table)

## In Short

- The requester's home page: every request they submitted, newest activity first, 15 rows per page.
- One table shows the brief's seven display items in eight columns; the Requester cell reads "Riley Requester (you)".
- The request title is the row's only link; "New Request" beside the H1 is a link styled as a button.
- No filter form and no error states; with no requests, an empty state replaces the table.
- Same URL as the agent's [S5 Request Queue](S5-request-queue.md): `/requests` renders by role (D-29).

## Purpose

Lets a requester follow their own requests at a glance (brief feature 3: "Requesters see only their own requests") and open one for its details and History ([S4](S4-request-detail-requester.md)). Rows, totals and pages count only their own requests (R3.1).

## Wireframe (Desktop)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Legend as in the [README](README.md#how-to-read-the-wireframes); `{High}` is a priority badge. Riley Requester's 10 seeded requests ([Sample Requests](../plans-and-milestones/03-domain-and-data-design.md#sample-requests)), timed as if seeded at 4:30 p.m. on 6 Dec 2026. Drawn at 72rem: that width is set for the queue, and My Requests is assumed to match.

```text
+-------------------------------------------------------------------------------------------------+
| (shared header: Riley Requester | Requester; nav: My Requests (current), New Request)  [1]
+=================================================================================================+
| My Requests  [2]                                                             [ New Request ]  [3]
|
| Requests Submitted by Riley Requester  [4]
| Showing 1 to 10 of 10 requests | Newest activity first  [5]
|
| Number  Title [6]          State         Priority Requester  Assigned   Submitted    Last
|                                                              Agent                   Updated [7]
| ------- ------------------ ------------- -------- ---------- ---------- ------------ ------------
| SR-0020 _My laptop will    {New}         {High}   Riley      Unassigned 6 Dec 2026,  6 Dec 2026,
|         not connect to the                        Requester             2:30 p.m.    2:30 p.m.
|         Wi-Fi_                                    (you) [8]
| SR-0013 _Question about    {Resolved}    {Low}    Riley      Alex Agent 29 Nov 2026, 5 Dec 2026,
|         recycling an old                          Requester             11:20 a.m.   10:45 a.m.
|         desktop computer_                         (you)
| SR-0017 _Sign-in code      {New}         {High}   Riley      Avery      3 Dec 2026,  3 Dec 2026,
|         never arrives on                          Requester  Agent      8:30 a.m.    9:00 a.m.
|         my phone_                                 (you)
| (7 more rows: SR-0015 | SR-0009 | SR-0011 | SR-0003 | SR-0005 | SR-0007 | SR-0001)
| (10 requests fit on one page, so there is no pagination)
+-------------------------------------------------------------------------------------------------+
```

Empty state: a requester with no requests (no seeded account starts empty).

```text
+-------------------------------------------------------------------------------------------------+
| My Requests
|
| No Requests Yet  [9]
| When you submit a request, it will appear here so you can follow its progress.
| [ New Request ]  [10]
+-------------------------------------------------------------------------------------------------+
```

## Wireframe (Narrow Screen)

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Below 40rem the New Request button moves under the H1 and the table scrolls sideways inside a focusable region; `>>` marks the columns off to the right.

```text
+------------------------------------------+
| (shared header wraps; no hamburger menu)
+==========================================+
| My Requests
| [ New Request ]
|
| Requests Submitted by Riley Requester
| Showing 1 to 10 of 10 requests |
| Newest activity first
| +-- scroll region  [11] --------------+
| | Number  Title              State  >>
| | SR-0020 _My laptop will    {New}
| |         not connect to the
| |         Wi-Fi_
| | (9 more rows)
| +-------------------------------------+
| Scroll sideways to see more columns.  [12]
+------------------------------------------+
```

## Annotations

1. Shared header ([wireframes README](README.md)): My Requests is the current item (`aria-current="page"`, 3px underline bar); New Request leads to [S3](S3-new-request.md).
2. The only H1; nothing on this page produces a message block above it.
3. A link to `/requests/new` styled as a button, because it navigates; hidden while the list is empty.
4. `<caption id="requests-caption">`, naming the signed-in requester.
5. `id="requests-summary"`, referenced by the table's `aria-describedby`; separators render through `<x-meta>`.
6. Title cell: `<th scope="row">`, the request title as typed (never re-cased), wrapping and never truncated. It is the row's only link, so tab stops equal rows.
7. The sort column (`aria-sort="descending"`): `updated_at` descending, then `id` descending. Dates render through `<x-time>` and wrap after the comma.
8. Every row names the signed-in requester; the column stays so the list shows all seven brief display items literally.
9. A real H2. The empty state replaces the caption, the summary line and the table (R3.8).
10. The empty state's own New Request link; the one beside the H1 hides, so the page body has only one.
11. `role="region"`, labelled by the caption, with `tabindex="0"` so keyboard users can scroll it; the Number column is sticky.
12. Shown below 40rem only.

## Copy

| Element | Exact Copy | Case Rule |
|---|---|---|
| Page title | My Requests; from page 2, My Requests \| Page 2 of 3 | Title Case |
| H1 and nav item | My Requests | Title Case |
| Button (a link) | New Request | Title Case |
| Caption | Requests Submitted by :name (for example Requests Submitted by Riley Requester) | Title Case |
| Summary line | Showing :first to :last of :total requests \| Newest activity first | Sentence case |
| Column headers | Number \| Title \| State \| Priority \| Requester \| Assigned Agent \| Submitted \| Last Updated | Title Case |
| Requester cell | :name (you) | Name as stored |
| Assigned Agent cell | The agent's name, or Unassigned | Title Case |
| Dates | 6 Dec 2026, 2:30 p.m. (Toronto time; [Display Format](../plans-and-milestones/03-domain-and-data-design.md#display-format)) | n/a |
| Empty-state heading | No Requests Yet | Title Case |
| Empty-state text | When you submit a request, it will appear here so you can follow its progress. | Sentence case |
| Scroll hint | Scroll sideways to see more columns. | Sentence case |
| Pagination (more than 15 requests) | Previous \| Next \| Page :current of :last | Title Case |

## States

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **Seeded:** Riley sees 10 requests on one page, in this order: SR-0020 | SR-0013 | SR-0017 | SR-0015 | SR-0009 | SR-0011 | SR-0003 | SR-0005 | SR-0007 | SR-0001. Robin Requester sees only their own 10.
- **Empty:** shown only to a requester with no requests (T-137).
- **More than 15 requests:** pagination appears below the table, as in [S5](S5-request-queue.md), and the page title gains the page.
- **After a change:** any successful change, by anyone, updates Last Updated and moves the request to the top; a new submission opens on [S4](S4-request-detail-requester.md), then heads this list.
- **No validation or rejection states:** the page has no form of its own, so it never shows an error summary.
- **Errors:** the 500 page with its reference ([S8](S8-error-pages.md)); after the session ends, Sign In ("Sign in to continue.") returns here.

## Behaviour and Interactions

- `GET /requests` (`requests.index`, `auth`): `Web\ServiceRequestController@index` renders `service-requests/index.blade.php` with the requester's columns (`<x-request-table>`), through `ListServiceRequests` scoped by `ServiceRequest::scopeVisibleTo()` before anything else.
- Fixed sort and 15 rows per page; `?page=2` moves through the pages, and pagination links keep the query string.
- Title links open `/requests/{id}` ([S4](S4-request-detail-requester.md)); New Request opens `/requests/new` ([S3](S3-new-request.md)).
- Signing in lands here (the intended URL, else `/requests`), and `/` redirects here when signed in.
- No JavaScript is needed.

## Accessibility Notes

- A real table: `<caption>`, `<th scope="col">` headers and the Title cell as `<th scope="row">`; links are named by the request title, never "View".
- Badges carry text and a decorative icon, so colour never stands alone; inside the table the column header gives the context, so the hidden "State:" prefix used outside tables is not needed.
- Screen readers hear the summary line's separators as pauses, not "vertical line".
- The layout works at 320 CSS px and 200% zoom.

## Requirements and Tests

- **Requirements:** R1.1 | R2.1 | R3.1 | R3.2 | R3.5 | R3.7 | R3.8 | R3.9 | RG.5 | RC.11 | A-12 | A-13 | A-16
- **Tests:** T-006 | T-131 | T-136 | T-137 | T-151 | T-153 | T-181 | T-192 (Stretch) ([Test Strategy](../plans-and-milestones/06-test-strategy.md)); the API list shares the query object (T-085 | T-090 | T-092).
