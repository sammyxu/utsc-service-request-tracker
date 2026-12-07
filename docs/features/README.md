# Feature Specs

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Related:** [Planning Documents](../plans-and-milestones/README.md) | [Wireframes](../wireframes/README.md)

> **Settled 2026-12-06:** D-01 | D-02 | D-05 | D-07 | D-15 | D-16 | D-24 | Q-01 | Q-02 | Q-03 (each spec names its own; the case for each decision is in [Decisions Sam Confirmed](../plans-and-milestones/02-project-plan.md#decisions-sam-confirmed), and the questions in [Open Questions](../plans-and-milestones/01-requirements-review.md#open-questions))

## In Short

- Ten specs, F01 to F10, one per feature in the brief. Together they own all 118 requirements (12 general, 94 feature, 12 constraint), each in exactly one spec.
- Every spec follows the same template, so each kind of content is always in the same place.
- Specs say when a feature is done; the facts behind them live in the plan documents and wireframes, which the specs link to.
- Anything that depends on the brief's missing lifecycle table carries a Provisional callout.

## Feature Index

| Spec | Feature | Summary | Requirements (Count) | Milestones | Key Tests |
|---|---|---|---|---|---|
| [F01](F01-sign-in-and-roles.md) | Sign-In and Roles | Sign In and Sign Out, two roles enforced on every route, four seeded demo accounts, API tokens with revocation | RG.5, RG.6, RG.8, RG.9, R1.1 to R1.10, RC.1, RC.2, RC.9 (17) | M0 to M4 | T-130, T-131, T-070, T-073, T-160 |
| [F02](F02-submit-a-request.md) | Submit a Request | New Request form and API create, with server validation, an error summary and inline errors | RG.4, R2.1 to R2.11 (12) | M1, M3, M4 | T-050, T-053, T-056, T-138, T-140 |
| [F03](F03-view-requests.md) | View Requests | My Requests (own only), Request Queue (all, filter by state), the detail page; API list and view | R3.1 to R3.10, RC.7, RC.11 (12) | M0, M1, M3 to M5 | T-003, T-085, T-087, T-136, T-142 |
| [F04](F04-work-a-request.md) | Work a Request | Assign to Me, Take Over with a confirm step, state changes by the assigned agent | R4.1 to R4.8 (8) | M1, M3, M4 | T-040, T-042, T-021, T-146 |
| [F05](F05-lifecycle-rules.md) | Lifecycle Rules | Server-enforced lifecycle (official or provisional); every other transition rejected with a clear message | RG.7, R5.1 to R5.8, RC.6 (10) | M1, M3, M4 | T-001, T-002, T-013, T-020, T-025 |
| [F06](F06-history.md) | History | Append-only history of every state change (who, when, previous and new state, note), on the request and in the API | R6.1 to R6.9 (9) | M1 to M4 | T-100, T-102, T-103, T-106, T-149 |
| [F07](F07-rest-api.md) | REST API | JSON API under `/api/v1`: list, view, create, assign, change state, history, token revocation, documented status codes | RG.3, R7.1 to R7.13, RC.5 (15) | M3 to M5 | T-110, T-114, T-115, T-117, T-062 |
| [F08](F08-database.md) | Database | SQLite with committed migrations and seeders; 20 demo requests covering every state | RG.2, RG.12, R8.1 to R8.7, RC.3, RC.4, RC.10 (12) | M0 to M2, M5 | T-107, T-160, T-162, T-164, T-168 |
| [F09](F09-automated-tests.md) | Automated Tests | The brief's three tests with web twins, the Must catalogue, `composer test` and CI | R9.1 to R9.7, RC.8 (8) | M0 to M5 | T-001 to T-006 |
| [F10](F10-readme.md) | README | Every required README section plus reviewer aids, with three machine-checked tables | RG.1, RG.10, RG.11, R10.1 to R10.11, RC.12 (15) | M0 to M6 | T-165, T-166, T-167 |

- **Key Tests** come from the README's Brief Coverage table; each spec lists all its tests. **Milestones** are where behaviour is built; tests may land later.
- **ID Prefixes:** RG general | R1 to R10 one per brief feature | RC project constraints (Not Required by the Brief, but binding).
- **Types:** E explicit | I implicit | A assumption | S suggested. E and I are Must; A is documented; S is in scope unless marked Stretch.

## How to Read a Spec

Each spec opens with a status line (status, date, milestones, owned requirement IDs) and, where a decision affects it, a "Waiting on Sam" callout ("Settled" with the date once Sam has answered), then these headings in this order:

| Heading | What It Holds |
|---|---|
| In Short | Three to six bullets |
| The Brief Says | The brief's row, verbatim |
| What It Means | Interpretation, scope boundaries, exclusions, linked assumptions (A-xx) |
| User Stories | As a requester, agent or API client, I want ..., so that ... |
| Requirements and Acceptance Criteria | Each owned R-ID with its verbatim source and criterion; Given/When/Then where it helps |
| Rules and Behaviour | Business rules, permissions, state effects |
| Screens and Copy | Screens S1 to S9, Title Case labels, sentence-case messages |
| API | Endpoints, status codes, error codes |
| Data | Tables and fields touched |
| Validation and Errors | The exact rules and messages |
| Edge Cases | Unusual inputs, races, failure paths |
| Tests | T-IDs with intent and tier; the brief's three mandatory tests are marked |
| Open Questions and Assumptions | The Q-xx and A-xx that affect the feature |
| Definition of Done | Checkboxes |

## How the Specs Relate to the Plans and Wireframes

Each fact has one home. A spec states its feature's acceptance criteria and links to the home of everything else, repeating facts only as short summaries; if a summary and its home disagree, the home is right.

| Document | Home Of | Specs Use It In |
|---|---|---|
| [01 Requirements Review](../plans-and-milestones/01-requirements-review.md) | The brief, gaps, open questions, assumptions | The Brief Says; Open Questions and Assumptions |
| [02 Project Plan](../plans-and-milestones/02-project-plan.md) | Decisions, scope, stack, architecture, risks, README plan, AI usage approach, future improvements | What It Means; decision IDs (D-xx) |
| [03 Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md) | Roles and permissions, lifecycle, assignment, concurrency, history, identifiers and dates, data model, seed data | Rules and Behaviour; Data |
| [04 API Design](../plans-and-milestones/04-api-design.md) | REST API contract; validation rules and messages for web and API | API; Validation and Errors |
| [05 Security and Privacy Design](../plans-and-milestones/05-security-and-privacy-design.md) | Security, privacy, error handling, correlation ID, configuration changes | Validation and Errors; Edge Cases |
| [06 Test Strategy](../plans-and-milestones/06-test-strategy.md) | Test tooling and catalogue, CI gates | Tests |
| [07 Milestones](../plans-and-milestones/07-milestones.md) | Milestones, tasks, cut line, probe list, pre-submission checklist | Status line; Definition of Done |
| [Wireframes](../wireframes/README.md) | Screens, layout, navigation, UI copy, accessibility, how the visual tokens are used (badge tone mapping included; the values live in `public/css/tokens.css`), JavaScript inventory | Screens and Copy |

## The Provisional Convention

The lifecycle table that features 4 and 5 call "the table below" was not in the pasted brief, and it cannot be obtained (Q-01, answered 2026-12-06). Every table, rule, message, seed row or test that depends on the lifecycle uses the provisional lifecycle (D-05) and carries this callout:

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **Most affected:** F04, F05, F06 (history content), F08 (seeds), F09 (fixture and matrix) and F10 (Lifecycle section).
- **If the table ever turns up:** the drop-in updates the F04 to F06 specs and the wireframes, then deletes the PROVISIONAL markers in the planning documents.
- **Submission gate (M6):** Sam's copy of the brief genuinely lacks the table (confirmed 2026-12-06), so the provisional lifecycle ships with assumption A-01.

## Spec Template

```markdown
# F0n | Feature Name in Title Case

**Status:** Draft for Review | **Last Updated:** YYYY-MM-DD | **Milestones:** M? | **Requirements:** R?.1 to R?.n

> **Waiting on Sam:** D-xx (reason) | Q-xx (reason)

## In Short
## The Brief Says
## What It Means
## User Stories
## Requirements and Acceptance Criteria
## Rules and Behaviour
## Screens and Copy
## API
## Data
## Validation and Errors
## Edge Cases
## Tests
## Open Questions and Assumptions
## Definition of Done
```
