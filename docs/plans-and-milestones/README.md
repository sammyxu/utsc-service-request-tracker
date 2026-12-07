# Planning Documents | Campus IT Service Request Tracker

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Related:** [Requirements Review](01-requirements-review.md) | [Project Plan](02-project-plan.md)

## In Short

- This is the front door to the plans, feature specs and wireframes. Planning is complete; nothing is coded yet.
- Seven decisions and three blocking questions wait on Sam, each with a default the plan already follows; smaller open items without IDs are listed under Other Open Items for Sam.
- The pasted brief lacks the lifecycle table, so lifecycle-dependent content stays provisional until the official table replaces it; a late table takes about two hours ([Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table)).
- The Must path is about 31 hours over M0 to M6, plus a post-Must queue of about 4.5 hours.

> **Waiting on Sam:** D-01 | D-02 | D-05 | D-07 | D-15 | D-16 | D-24 | Q-01 | Q-02 | Q-03

## What This Project Is

The Campus IT Service Request Tracker is a small internal web application, built to a ten-feature brief from UTSC IITS, where campus users submit IT service requests and IT agents work them through to completion. It is planned as one Laravel 13 application (PHP 8.3+, SQLite) with server-rendered Blade pages and a versioned JSON API at `/api/v1`, both sharing one domain core.

## Where Things Stand

Planning is complete and nothing is coded yet. Claude Code drafted these documents with a multi-agent workflow on 2026-12-06; they are pending Sam's review, and the [AI Usage Log](../ai-usage-log.md) records how. Next is [M0](07-milestones.md#m0-clarify-and-bootstrap-3-hours): Sam pastes the full brief (lifecycle table, sections 1, 3, 4 and 5), settles Q-07 (D-01 and D-02) and bootstraps the skeleton. The other decisions below are needed by the milestone that first builds on them.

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
| [Wireframes](../wireframes/README.md) | Conventions, routes, layout, accessibility, tokens |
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

## Decisions Waiting on Sam

The plan follows each default until Sam confirms or overrides it. The case for each is in [Decisions Needing Sam's Confirmation](02-project-plan.md#decisions-needing-sams-confirmation); all 34 decisions are in the [Decisions Register](02-project-plan.md#decisions-register). Needed By is the milestone in [07 Milestones](07-milestones.md) that first builds on the decision.

> **Provisional.** The official lifecycle table was not in the pasted brief. This section uses the provisional lifecycle (D-05) and changes when the official table arrives. See [Dropping In the Official Table](03-domain-and-data-design.md#dropping-in-the-official-table).

| ID | Decision | Recommended Default | Needed By | Details |
|---|---|---|---|---|
| D-01 | Stack | Laravel 13 on PHP ^8.3, Composer platform pinned to `8.3.0` | M0 (Q-07) | [02](02-project-plan.md#stack-and-versions) |
| D-02 | Front end | Server-rendered Blade, hand-written CSS, at most four small ES modules; no Node build | M0 (Q-07) | [02](02-project-plan.md#architecture) |
| D-05 | Stand-in lifecycle | Six states, nine edges, 14 rules: assigned-agent rules for every edge, plus requester Cancel Request, Confirm Resolution and Reopen Request | M1, if Q-01 is still open | [03](03-domain-and-data-design.md#transition-rules) |
| D-07 | Who changes state | Only the assigned agent; others get 403 `not_assignee` and must Assign to Me or Take Over first | M1 | [03](03-domain-and-data-design.md#assignment-rules) |
| D-15 | Invalid input | 422 `validation_failed`; 400 for malformed JSON and query parameters | M3 | [04](04-api-design.md#status-code-policy) |
| D-16 | Another requester's request | 404, identical to a missing id; 403 for visible requests the role or assignment does not allow | M3 | [04](04-api-design.md#status-code-policy) |
| D-24 | Demo Accounts panel | Shown on Sign In only when `config('demo.show_accounts')` is true **and** `app()->environment('local')` | M2 | [S1](../wireframes/S1-sign-in.md) |

## Blocking Questions

Work proceeds on the defaults meanwhile. All twelve questions are in [01](01-requirements-review.md#open-questions), with a [ready-to-send note](01-requirements-review.md#clarifying-questions-for-the-briefs-author) for the brief's author if Q-08 allows contact.

| ID | Missing Answer | What It Unblocks |
|---|---|---|
| Q-01 | The official lifecycle table | M0 exit; M1 builds the official lifecycle directly; the M6 submission gate |
| Q-02 | Section 5 (AI Usage) | M1 start; how AI may be used in M1 to M5; the README AI Usage section |
| Q-03 | Sections 1, 3 and 4 | M0 exit; D-01, D-02, D-28, scope tiers, cut line and hours |

## Other Open Items for Sam

The document reviews found 17 smaller gaps and contradictions inside the design. None blocks M0. They are collected in one place, each with a proposed resolution and the milestone to settle it by, in [Design Points to Settle During the Build](01-requirements-review.md#design-points-to-settle-during-the-build) (DP-01 to DP-17). The ones to look at first:

- **DP-01:** how an official "Assigned" state would be recorded in History (only matters if Q-01 brings one).
- **DP-02:** trimming and line-break handling for notes.
- **DP-04:** promoting the creation and assignment history entries from Should to Must.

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
| Wireframes | Screens, layout, navigation, UI copy, accessibility, visual tokens, JavaScript inventory |
