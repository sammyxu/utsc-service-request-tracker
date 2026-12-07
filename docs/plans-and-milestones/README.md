# Planning Documents | Campus IT Service Request Tracker

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Related:** [Requirements Review](01-requirements-review.md) | [Project Plan](02-project-plan.md)

## In Short

- This is the front door to the plans, feature specs and wireframes. Planning is complete; no application code exists yet, only the U of T design tokens and the uoft-brand skill (D-34).
- On 2026-12-06 Sam confirmed all seven decisions and answered the three brief questions: the missing parts of the brief cannot be obtained, so the plan proceeds on its defaults. Nothing waits on Sam before M0; 14 smaller design points are settled during the build (Other Open Items for Sam).
- The brief's lifecycle table cannot be obtained, so the app is built and submitted on the provisional lifecycle (D-05), which the README states as assumption A-01. If the table ever turns up, applying it takes about two hours ([Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table)).
- The Must path is about 31 hours over M0 to M6, plus a post-Must queue of about 4.5 hours.

> **Settled 2026-12-06:** D-01 | D-02 | D-05 | D-07 | D-15 | D-16 | D-24 | Q-01 | Q-02 | Q-03. Nothing waits on Sam before M0.

## What This Project Is

The Campus IT Service Request Tracker is a small internal web application, built to a ten-feature brief from UTSC IITS, where campus users submit IT service requests and IT agents work them through to completion. It is planned as one Laravel 13 application (PHP 8.3+, SQLite) with server-rendered Blade pages and a versioned JSON API at `/api/v1`, both sharing one domain core.

## Where Things Stand

Planning is complete and no application code exists yet. Claude Code drafted these documents with a multi-agent workflow on 2026-12-06; they are pending Sam's review, and the [AI Usage Log](../ai-usage-log.md) records how. The same day, Sam answered Q-12: the U of T design tokens (`public/css/tokens.css`) and the uoft-brand skill (`.claude/skills/uoft-brand/`) came over from the Call Stipends project (D-34). Sam then confirmed the seven decisions below and answered Q-01 to Q-03: the lifecycle table and sections 1, 3, 4 and 5 are missing from Sam's copy of the brief, and the brief's author cannot be contacted (Q-08), so the plan proceeds on its defaults. Next is [M0](07-milestones.md#m0-clarify-and-bootstrap-3-hours): bootstrap the skeleton.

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
| [S8 Error Pages](../wireframes/S8-error-pages.md) | 403, 404, 419, 429, 500, 503, 4xx fallback |
| [S9 Messages and Session Warning](../wireframes/S9-messages-and-session-warning.md) | Messages and the time-out warning |
| [AI Usage Log](../ai-usage-log.md) | Record of AI-assisted work |

## Decisions Sam Confirmed

Sam confirmed all seven on 2026-12-06, choosing the recommended option each time. The case for each is in [Decisions Sam Confirmed](02-project-plan.md#decisions-sam-confirmed); all 34 decisions are in the [Decisions Register](02-project-plan.md#decisions-register). Needed By is the milestone in [07 Milestones](07-milestones.md) that first builds on the decision.

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

| ID | Decision | Confirmed Choice | Needed By | Details |
|---|---|---|---|---|
| D-01 | Stack | Laravel 13 on PHP ^8.3, Composer platform pinned to `8.3.0` | M0 (Q-07) | [02](02-project-plan.md#stack-and-versions) |
| D-02 | Front end | Server-rendered Blade, hand-written CSS, at most four small ES modules; no Node build | M0 (Q-07) | [02](02-project-plan.md#architecture) |
| D-05 | Lifecycle | Six states, nine edges, 14 rules: assigned-agent rules for every edge, plus requester Cancel Request, Confirm Resolution and Reopen Request; built and submitted, since the official table cannot be obtained | M1 | [03](03-domain-and-data-design.md#transition-rules) |
| D-07 | Who changes state | Only the assigned agent; others get 403 `not_assignee` and must Assign to Me or Take Over first | M1 | [03](03-domain-and-data-design.md#assignment-rules) |
| D-15 | Invalid input | 422 `validation_failed`; 400 for malformed JSON and query parameters | M3 | [04](04-api-design.md#status-code-policy) |
| D-16 | Another requester's request | 404, identical to a missing id; 403 for visible requests the role or assignment does not allow | M3 | [04](04-api-design.md#status-code-policy) |
| D-24 | Demo Accounts panel | Shown on Sign In only when `config('demo.show_accounts')` is true **and** `app()->environment('local')` | M2 | [S1](../wireframes/S1-sign-in.md) |

## Brief Questions

Sam answered all three on 2026-12-06: these parts are missing from Sam's copy of the brief, and the brief's author cannot be contacted (Q-08), so the plan proceeds on its defaults and the README states them as assumptions. All twelve questions are in [01](01-requirements-review.md#open-questions).

| ID | Missing Part | Outcome |
|---|---|---|
| Q-01 | The official lifecycle table | The provisional lifecycle (D-05) is built and submitted, with assumption A-01; the M6 gate's genuine-gap case applies |
| Q-02 | Section 5 (AI Usage) | The plan's AI usage default applies; the README AI Usage section says section 5 was not in the copy received |
| Q-03 | Sections 1, 3 and 4 | The defaults stand: no stack mandate, about 30 hours or more, a private GitHub repository shared with the reviewers, local review only |

## Other Open Items for Sam

The document reviews found 17 smaller gaps and contradictions inside the design. None blocks M0. They are collected in one place, each with a proposed resolution and the milestone to settle it by, in [Design Points to Settle During the Build](01-requirements-review.md#design-points-to-settle-during-the-build) (DP-01 to DP-17). DP-01, DP-14 and DP-17 no longer apply: the first two depend on the official table, and the third on a time box under 10 hours. The ones to look at first:

- **DP-02:** trimming and line-break handling for notes.
- **DP-04:** promoting the creation and assignment history entries from Should to Must.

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

The **post-Must queue** (about 4.5 hours) follows M5's Must exit, in this order, and is cut from the end: CI legs on PHP 8.4 and 8.5 with `readme-smoke` | `confirm-dialog.js` | `GET /api/v1/meta` | `docs/api/openapi.yaml` | Docker with `docker-smoke`. See [07 Milestones](07-milestones.md).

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
