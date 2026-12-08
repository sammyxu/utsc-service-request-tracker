# Planning Documents | Campus IT Service Request Tracker

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Related:** [Requirements Review](01-requirements-review.md) | [Project Plan](02-project-plan.md)

## In Short

- This is the front door to the plans, feature specs and wireframes. Planning is complete, and the build is under way: M0 (the skeleton), M1 (the domain core) and M2 (sign-in and demo data) are done. M3 (the JSON API) is built, reviewed and merged, and its exit waits only on the three brief tests T-001 to T-003, which Sam writes by hand. M4 (the web UI) is built, reviewed and merged, with its exit criteria met; the hand checks of its accessibility pass (VoiceOver with Safari, WebKit, real zoom, forced colours and reduced motion) remain. M5 (hardening and docs) and the whole post-Must queue are built, reviewed and merged into `build/v1` (2026-12-08), with all six CI jobs green at the merge, after which Sam removed `docker-smoke` so CI never builds the Docker image; of M5's exit criteria, only the three brief tests and a hand run of the native quick start on a fresh clone remain.
- On 2026-12-06 Sam confirmed all seven decisions and answered the three brief questions; on 2026-12-07 Sam supplied the brief's lifecycle table (Q-01). Sections 1, 3, 4 and 5 are still missing, so the plan proceeds on its defaults there. Nothing waits on Sam before M1; 16 smaller design points are settled during the build (Other Open Items for Sam).
- The app implements the brief's official lifecycle table, supplied on 2026-12-07 before M1: five states, seven rules over six edges, no cancellation ([Lifecycle](03-domain-and-data-design.md#lifecycle)). The provisional lifecycle is never built.
- The Must path is about 31 hours over M0 to M6, plus a post-Must queue of about 4.5 hours.

> **Settled 2026-12-06:** D-01 | D-02 | D-15 | D-16 | D-24 | Q-02 | Q-03.

> **Settled 2026-12-07:** Q-01 (Sam supplied the official lifecycle table) | D-05 | D-07. Nothing waits on Sam before M1.

> **Settled 2026-12-08:** DP-09 | DP-19 | the page CSP without `data:` in `img-src` | pagination links from the applied filters | a generic page for every other web 5xx | T-151's `f10` group | no second skip link on the Request Queue | Go Back after a failed keep-alive | no CI job builds the Docker image (`docker-smoke` removed).

## What This Project Is

The Campus IT Service Request Tracker is a small internal web application, built to a ten-feature brief from UTSC IITS, where campus users submit IT service requests and IT agents work them through to completion. It is planned as one Laravel 13 application (PHP 8.3+, SQLite) with server-rendered Blade pages and a versioned JSON API at `/api/v1`, both sharing one domain core.

## Where Things Stand

Planning is complete, and the build is under way. Claude Code drafted these documents with a multi-agent workflow on 2026-12-06; they are pending Sam's review, and the [AI Usage Log](../ai-usage-log.md) records how. The same day, Sam answered Q-12: the U of T design tokens (`public/css/tokens.css`) and the uoft-brand skill (`.claude/skills/uoft-brand/`) came over from the Call Stipends project (D-34). Sam then confirmed the seven decisions below and answered Q-01 to Q-03: sections 1, 3, 4 and 5 are missing from Sam's copy of the brief, and the brief's author cannot be contacted (Q-08), so the plan proceeds on its defaults there. On 2026-12-07, before M1, Sam supplied the brief's lifecycle table, and the documents were updated to it; M1 built it directly. [M0](07-milestones.md#m0-clarify-and-bootstrap-3-hours), [M1](07-milestones.md#m1-domain-core-6-hours) and [M2](07-milestones.md#m2-sign-in-roles-and-demo-data-25-hours) are done. [M3](07-milestones.md#m3-rest-api-6-hours), the versioned JSON API, is built and merged, with every catalogue test it lists green except the three brief tests, which Sam writes by hand. [M4](07-milestones.md#m4-web-ui-95-hours), the web UI, is built on its foundation (the stylesheets, the two layouts, the shared components, the error views and the scripts), reviewed and merged into `build/v1`, with every test it lists green and its exit criteria met; the hand checks of the manual accessibility pass remain. Sam asked for parallel work where it helps, so two M5 tasks (`SecurityHeaders` and the CORS check) and three post-Must queue items (the PHP 8.4 and 8.5 CI legs with `readme-smoke`, `GET /api/v1/meta` and `docs/api/openapi.yaml`) were built and merged beside the Must work on 2026-12-07. [M5](07-milestones.md#m5-hardening-and-docs-2-hours-then-the-post-must-queue) followed on 2026-12-08: trusted hosts and maintenance mode, the confirm dialogs (queue item 2), the Docker path (queue item 5, whose `docker-smoke` job ran once and passed before Sam removed it the same day), the coverage gate and the completed README with its screenshots, merged into `build/v1` at `b13de79`; the same day Sam settled DP-09 and DP-19 and seven smaller choices (listed above). Progress is tracked in the [Milestones](07-milestones.md) checkboxes and the [AI Usage Log](../ai-usage-log.md).

## Reading Path

If you read only three documents: this page, [01 Requirements Review](01-requirements-review.md) and [02 Project Plan](02-project-plan.md). Then read 03 to 07 in order. When a milestone starts, open the feature specs whose Milestones column in the [Feature Index](../features/README.md#feature-index) includes it, and the wireframes that milestone links in [07 Milestones](07-milestones.md) (S1 in M2, the rest in M4). Terms are defined in the [Glossary](03-domain-and-data-design.md#glossary).

## All Planned Documents

| Document | Purpose |
|---|---|
| This page | Status, reading path, decisions |
| [01 Requirements Review](01-requirements-review.md) | The brief, gaps, assumptions, open questions |
| [02 Project Plan](02-project-plan.md) | Scope, decisions, architecture |
| [03 Domain and Data Design](03-domain-and-data-design.md) | Lifecycle, history, data model |
| [04 API Design](04-api-design.md) | API contract and validation messages |
| [05 Security and Privacy Design](05-security-and-privacy-design.md) | Threats, security decisions, privacy |
| [06 Test Strategy](06-test-strategy.md) | Tooling, test catalogue, CI gates |
| [07 Milestones](07-milestones.md) | Tasks, exit criteria, cut line |
| [Feature Specs](../features/README.md) | Feature index and spec template |
| [F01 Sign-In and Roles](../features/F01-sign-in-and-roles.md) | Sign In, roles, demo accounts, tokens |
| [F02 Submit a Request](../features/F02-submit-a-request.md) | New Request form, validation, API create |
| [F03 View Requests](../features/F03-view-requests.md) | Lists, filters, visibility |
| [F04 Work a Request](../features/F04-work-a-request.md) | Assignment and state changes |
| [F05 Lifecycle Rules](../features/F05-lifecycle-rules.md) | Allowed transitions and rejections |
| [F06 History](../features/F06-history.md) | Append-only record of changes |
| [F07 REST API](../features/F07-rest-api.md) | Endpoints and status codes |
| [F08 Database](../features/F08-database.md) | Migrations, seeders, ERD |
| [F09 Automated Tests](../features/F09-automated-tests.md) | Brief tests and the wider suite |
| [F10 README](../features/F10-readme.md) | Required README sections |
| [Wireframes](../wireframes/README.md) | Conventions, routes, layout, accessibility, how the visual tokens are used |
| [S1 Sign In](../wireframes/S1-sign-in.md) | Sign-in form and Demo Accounts panel |
| [S2 My Requests](../wireframes/S2-my-requests.md) | The requester's list |
| [S3 New Request](../wireframes/S3-new-request.md) | The submit form |
| [S4 Request Detail, Requester View](../wireframes/S4-request-detail-requester.md) | Detail, History, requester actions |
| [S5 Request Queue](../wireframes/S5-request-queue.md) | The agent's list and filters |
| [S6 Request Detail, Agent View](../wireframes/S6-request-detail-agent.md) | Detail, History, agent actions |
| [S7 Confirm Steps](../wireframes/S7-confirm-steps.md) | Final changes and Take Over |
| [S8 Error Pages](../wireframes/S8-error-pages.md) | 403, 404, 419, 429, 500, 503, 4xx fallback, other 5xx |
| [S9 Messages and Session Warning](../wireframes/S9-messages-and-session-warning.md) | Messages and the time-out warning |
| [AI Usage Log](../ai-usage-log.md) | Record of AI-assisted work |

## Decisions Sam Confirmed

Sam confirmed all seven on 2026-12-06, choosing the recommended option each time. On 2026-12-07 Sam supplied the lifecycle table, which replaced D-05's provisional lifecycle before M1, and confirmed D-07 with the table's row 1. The case for each is in [Decisions Sam Confirmed](02-project-plan.md#decisions-sam-confirmed); all 34 decisions are in the [Decisions Register](02-project-plan.md#decisions-register). Needed By is the milestone in [07 Milestones](07-milestones.md) that first builds on the decision.

| ID | Decision | Confirmed Choice | Needed By | Details |
|---|---|---|---|---|
| D-01 | Stack | Laravel 13 on PHP ^8.3, Composer platform pinned to `8.3.0` | M0 (Q-07) | [02](02-project-plan.md#stack-and-versions) |
| D-02 | Front end | Server-rendered Blade, hand-written CSS, at most four small ES modules; no Node build | M0 (Q-07) | [02](02-project-plan.md#architecture) |
| D-05 | Lifecycle | The brief's official table, supplied 2026-12-07: five states, six edges, seven rules; agents start, hold, resume, resolve and close; requesters confirm or reopen their own resolved requests; no cancellation | M1 | [03](03-domain-and-data-design.md#transition-rules) |
| D-07 | Who changes state | Only the assigned agent; others get 403 `not_assignee` and must Take Over first. Start Work on an unassigned request assigns it to the agent who starts it (the table's row 1, confirmed 2026-12-07) | M1 | [03](03-domain-and-data-design.md#assignment-rules) |
| D-15 | Invalid input | 422 `validation_failed`; 400 for malformed JSON and query parameters | M3 | [04](04-api-design.md#status-code-policy) |
| D-16 | Another requester's request | 404, identical to a missing id; 403 for visible requests the role or assignment does not allow | M3 | [04](04-api-design.md#status-code-policy) |
| D-24 | Demo Accounts panel | Shown on Sign In only when `config('demo.show_accounts')` is true **and** `app()->environment('local')` | M2 | [S1](../wireframes/S1-sign-in.md) |

## Brief Questions

Sam answered all three on 2026-12-06: these parts are missing from Sam's copy of the brief, and the brief's author cannot be contacted (Q-08), so the plan proceeds on its defaults and the README states them as assumptions. On 2026-12-07 Sam supplied the lifecycle table (Q-01); sections 1, 3, 4 and 5 are still missing. All twelve questions are in [01](01-requirements-review.md#open-questions).

| ID | Missing Part | Outcome |
|---|---|---|
| Q-01 | The official lifecycle table | Answered 2026-12-07: Sam supplied the table as a screenshot; M1 implements it directly (D-05), and the provisional lifecycle is never built |
| Q-02 | Section 5 (AI Usage) | The plan's AI usage default applies; the README AI Usage section says section 5 was not in the copy received |
| Q-03 | Sections 1, 3 and 4 | The defaults stand: no stack mandate, about 30 hours or more, a private GitHub repository shared with the reviewers, local review only |

## Other Open Items for Sam

The document reviews found 17 smaller gaps and contradictions inside the design, and applying the official table added two more. None blocks M1. They are collected in one place, each with a proposed resolution and the milestone to settle it by, in [Design Points to Settle During the Build](01-requirements-review.md#design-points-to-settle-during-the-build) (DP-01 to DP-19). The official table settled DP-01 and DP-14 on 2026-12-07, and DP-17 was withdrawn with the Minimal Fallback. Since 2026-12-08 every one is settled; the last ones:

- **DP-02 and DP-04:** M1 built both as proposed (notes trimmed, blank notes treated as missing; creation and assignment entries always written), and M3's Form Requests added the line-break normalization of notes, which M4's web Form Requests inherit. M3 also built DP-03 (`bail` on the text fields) and DP-07 (04's precedence chain) as proposed.
- **DP-10:** settled 2026-12-07. Sign In stays on `layouts/minimal`, where M4 put it: Sam chose the layout as built over the proposed resolution.
- **DP-09:** settled 2026-12-08. On a Closed request neither role gets an Actions section, and the status line alone carries the closing copy: an agent's says "This request is closed. No further changes can be made.", so an agent no longer reads it twice, and a requester's keeps S4's "This request is closed. If you still need help, submit a new request."
- **DP-19:** settled 2026-12-08. Sam confirmed it as built: row 5's rule, "Requester confirms the issue is fixed", also limits an agent's Close Request (the agent closes once the requester has confirmed outside the tracker; the tracker does not check it, and the closing note stays optional).

The design-token import (D-34) adds one item without an ID:

- **Contrast check in CI:** whether `php .claude/skills/uoft-brand/scripts/contrast.php` runs in the CI `quality` job and in `composer ci`. Proposed: yes, from M0, since it needs only PHP; until then it is a manual step in M4 and in the pre-submission checklist.

## Timeline at a Glance

| Milestone | Hours |
|---|---|
| M0 Clarify and Bootstrap | 3 |
| M1 Domain Core | 6 |
| M2 Sign-In, Roles and Demo Data | 2.5 |
| M3 REST API | 6 |
| M4 Web UI | 9.5 |
| M5 Hardening and Docs | 2 |
| M6 Submission Readiness | 2 |
| **Must Path** | **About 31** (27 to 37) |

The **post-Must queue** (about 4.5 hours) follows M5's Must exit, in this order, and is cut from the end: CI legs on PHP 8.4 and 8.5 with `readme-smoke` | `confirm-dialog.js` | `GET /api/v1/meta` | `docs/api/openapi.yaml` | Docker (its `docker-smoke` job ran once, then was removed). Items 1, 3 and 4 were built on 2026-12-07, in parallel with the Must work at Sam's request for speed, and items 2 and 5 on 2026-12-08, with the rest of M5. See [07 Milestones](07-milestones.md#post-must-queue).

## How the Documents Fit Together

01 records what the brief asks, 02 decides how to build it, 03 to 05 design it, 06 proves it and 07 schedules it. Each fact has one home; other documents summarize it in at most three lines and link there.

| Home | Facts It Owns |
|---|---|
| 01 | Requirements, gaps, open questions, assumptions |
| 02 | Decisions register, scope, stack, architecture, risks, future improvements, README plan, AI usage approach |
| 03 | Roles and permissions, lifecycle, assignment, concurrency, history, identifiers, dates, data model, seed data |
| 04 | REST API, plus the validation rules and messages shared by web and API |
| 05 | Security, privacy, error handling, correlation ID, configuration changes |
| 06 | Test tooling and catalogue, CI gates |
| 07 | Milestones, tasks, cut line, probe list, pre-submission checklist |
| F01 to F10 | Per-feature acceptance criteria |
| Wireframes | Screens, layout, navigation, UI copy, accessibility, how the visual tokens are used (badge tone mapping included), JavaScript inventory |
| `public/css/tokens.css` | Visual token values (colour, type, shape, spacing, motion) and the `@contrast` pairings that `contrast.php` checks |
