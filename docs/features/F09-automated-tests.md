# F09 | Automated Tests

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Milestones:** M0 to M5 | **Requirements:** R9.1 to R9.7, RC.8

> **Settled 2026-12-06:** D-05 (provisional lifecycle) | D-07 (assigned agent only) | D-15 (422 for invalid fields) | D-16 (404 for another requester's request) | Q-01 (official lifecycle table) | Q-02 (section 5, AI use) | Q-03 (time box)

## In Short

- The brief's three minimum tests use the brief's exact words as their names, in `tests/Feature/Brief/BriefMinimumTest.php`: each runs through the API (T-001 to T-003, M3) and has a web twin (T-004 to T-006, M4).
- `composer test` runs the whole suite offline straight after `composer install`, with no `.env`; `composer test -- --group=brief` runs the seven brief cases.
- "At minimum" is a floor: the default suite has 152 test IDs (78 Must, 65 Should, 9 Could), about 335 cases, plus 5 opt-in browser tests.
- Lifecycle tests compare the app with a hand-written oracle, `tests/Fixtures/lifecycle.php`, never generated from application code.
- GitHub Actions runs Pint, Larastan level 8, `composer audit`, guard greps and the suite on every push. The full catalogue, tooling and CI gates live in [Test Strategy](../plans-and-milestones/06-test-strategy.md).

## The Brief Says

> | # | Feature | Expectations |
> |---|---|---|
> | 9 | Automated tests | At minimum, test: a valid transition succeeds; an invalid transition is rejected; a requester cannot view another requester's request. |

The transition tests depend on the lifecycle table that features 4 and 5 call "the table below", which was not in the pasted brief; their example pairs are provisional (D-05), because the table cannot be obtained (Q-01).

## What It Means

- **Naming and Channels:** named in the brief's words so reviewers find them (D-25); each runs through the API and has a web twin whose name ends with " in the web UI".
- **Valid Transition:** an allowed change by the permitted actor returns success, saves the state and writes exactly one history entry (actor, previous state, new state, note).
- **Invalid Transition:** a pair outside the lifecycle returns 409 `invalid_transition` with the exact lifecycle message naming both states, and writes nothing. Two cases: leaving a final state, and skipping a step.
- **Another Requester's Request:** 404, identical to a missing id (D-16), in the API and the web, and absent from the other requester's list.
- **"At minimum"** (R9.4): the catalogue also covers 401, role 403s, validation, visibility, filters, assignment, the full transition matrix, notes, history, the error envelope and the seeders.
- **RC.8:** the app makes no outbound HTTP calls, and the suite blocks any that slip in.
- **Not Included:** browser and axe tests (opt-in `composer test:browser`, Stretch), mutation testing (Stretch), MySQL and PostgreSQL CI jobs (Stretch).
- **Assumptions:** none is specific to Feature 9; the suite pins A-07 to A-11 (lifecycle and history), A-14 (limits), A-15 (status codes) and A-16 (email visibility), listed in [Requirements Review](../plans-and-milestones/01-requirements-review.md).

## User Stories

- As a **requester**, I want a test proving no other requester can open or list my request, so that I can trust the tracker with what I write.
- As an **agent**, I want tests proving only allowed changes succeed and each one is recorded, so that I can rely on a request's state and History.
- As an **API client**, I want status and error codes pinned by tests, so that my integration does not break silently.
- As a **reviewer**, I want the brief's tests runnable by name with one command, so that I can check Feature 9 quickly.
- As **Sam**, I want a fast, deterministic suite that runs on a bare clone, so that every milestone ends on a green `composer ci`.

## Requirements and Acceptance Criteria

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Types: E explicit | I implicit | S suggested | Constraint (Not Required by the Brief, binding on the design).

| ID | Source (Verbatim) | Type | Acceptance Criterion | Verified By |
|---|---|---|---|---|
| R9.1 | "a valid transition succeeds" | E | A test named `a valid transition succeeds`: the assigned agent moves In Progress to Resolved with a note through the API; 200, state saved, one history entry (actor, previous, new, note). PROVISIONAL example pair; re-pick per step 6 of Dropping In the Official Table. | T-001, T-004 (M3) |
| R9.2 | "an invalid transition is rejected" | E | A test named `an invalid transition is rejected`: Closed to In Progress and New to Resolved (PROVISIONAL example pairs; re-pick per step 6); 409 `invalid_transition` whose body names both states (`current_state`, `requested_state`) and carries the exact lifecycle-rejection message; state unchanged; no history entry. | T-002, T-005 (M3) |
| R9.3 | "a requester cannot view another requester's request" | E | A test named `a requester cannot view another requester's request`: 404 identical to a missing id through the API and the web; absent from the other requester's list. | T-003, T-006 (M3) |
| R9.4 | "At minimum" | I | Further tests cover 401, role 403s, validation per field, agent visibility, filters, assignment, the full transition matrix against a hand-written fixture, note rules, history content and order, the error envelope and the seeder. | Whole catalogue (M1 to M5) |
| R9.5 | (one command) | I | `composer test` runs the whole suite offline straight after `composer install`, with no `.env`, deterministically and in seconds: `Tests\TestCase::createApplication()` sets an ephemeral in-memory key when `app.key` is empty, and no `APP_KEY` value is ever committed. | CI `tests` job, run with no `.env` (M0) |
| R9.6 | (documentation) | I | README Running the Tests gives the command, what is covered and the three required test names. | Manual: README review (M5) |
| R9.7 | (automation) | S | GitHub Actions runs Pint, Larastan, `composer audit` and the suite on PHP 8.3, 8.4 and 8.5 on every push, with a README badge. | CI, all jobs (M0, M5) |
| RC.8 | "keep TLS verification on" | Constraint | The app makes no outbound HTTP calls; no code disables certificate verification (a CI guard greps for TLS-disabling options); tests call `Http::preventStrayRequests()`. | CI grep of `.github/guards/tls-off.txt`; `Http::preventStrayRequests()` in `TestCase` (M0) |

The full arrangement of each brief test is in [Test Strategy](../plans-and-milestones/06-test-strategy.md); the messages are in [API Design](../plans-and-milestones/04-api-design.md).

**R9.1 | `a valid transition succeeds` (T-001, API)**

- **Given** Riley Requester's request, assigned to Avery Agent and In Progress, built through the three actions with the clock frozen at `2026-12-01 14:00:00` (UTC), then moved on five minutes;
- **When** Avery sends `POST /api/v1/requests/{id}/transitions` with `{"to_state": "resolved", "note": "  Replaced the network card.  ", "expected_state": "in_progress"}`;
- **Then** the response is 200 with `X-Correlation-ID`, `data.state` `resolved`, `data.state_label` `Resolved` and `data.resolved_at` `2026-12-01T14:05:00Z`; the row is `resolved`;
- **And** exactly one new `state_changed` entry records Avery (`actor_role` `agent`), `in_progress` to `resolved` and the trimmed note "Replaced the network card."; it is the last item of `data.history`, and a fresh `GET` agrees.

**R9.2 | `an invalid transition is rejected` (T-002, API, run with `APP_DEBUG=true`)**: the assigned agent, sending a note, tries two pairs.

| Case | Given | When | Then: 409 `invalid_transition` |
|---|---|---|---|
| `from a final state` | A Closed request | `to_state` `in_progress` | "SR-000N is Closed, a final state, so its state cannot change."; `current_state` `closed`; `requested_state` `in_progress`; `allowed_next_states` `[]` |
| `skipping a step` | A New request assigned to Avery | `to_state` `resolved` | "SR-000N cannot move from New to Resolved. Allowed next states: In Progress \| Cancelled."; `allowed_next_states` `["in_progress", "cancelled"]` |

**And** in both cases, five minutes later, the state, assigned agent, `updated_at` and history count are unchanged; there are no `exception`, `file`, `line` or `trace` keys; and `correlation_id` equals `X-Correlation-ID`.

**R9.3 | `a requester cannot view another requester's request` (T-003, API)**

- **Given** one request each from Riley and Robin, and a missing id (the highest id plus 1,000); as positive controls, Riley and Avery each get 200 for Riley's request;
- **When** Robin sends `GET /api/v1/requests/{id}` for Riley's request;
- **Then** Robin gets 404 `request_not_found` ("Request not found."), equal to the missing-id body once `correlation_id` is removed, and free of the title, description, number, "Riley" and any email;
- **And** Robin's `GET /api/v1/requests` returns only Robin's request (`meta.total` 1), and Robin's `GET .../history`, `POST .../transitions` and `PUT .../assignee` on that id also return 404 (not 403), leaving Riley's request unchanged.

**Web Twins** (same file):

| ID | Test Name | Acceptance |
|---|---|---|
| T-004 | `a valid transition succeeds in the web UI` | Avery posts the detail-page form (`to_state` `resolved`, note, hidden `expected_state` `in_progress`); redirect to `requests.show`; the page shows "SR-000N is now resolved. The requester can confirm the fix or reopen it.", the Resolved badge and the note in History. |
| T-005 | `an invalid transition is rejected in the web UI` | A forged post with `to_state` `closed` on a New request assigned to Avery; redirect to the detail page; the error summary contains the 409 message; nothing written. |
| T-006 | `a requester cannot view another requester's request in the web UI` | Robin gets the 404 page ("Page Not Found") for Riley's request URL, without the title; Riley gets 200; Robin's My Requests lists exactly one row, Robin's own request, and not Riley's. |

## Rules and Behaviour

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- **What the Brief Tests Prove:** an allowed change saves the state and appends one history entry in the same transaction (T-001, T-004); a pair outside the lifecycle is rejected with 409 before anything is written (T-002, T-005); an invisible request is a 404 everywhere (T-003, T-006). The rules live in [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).
- **Positive Controls:** every denial test also shows the permitted actor succeeding on the same data.
- **Nothing Written:** every rejection asserts that the state, assigned agent, `updated_at` and history count are unchanged after moving the clock.
- **Real Paths:** data for history and invariant tests is built through the actions, never with factories alone; limits (5, 120, 10, 5,000, 2,000) and copy are literals in tests.
- **Oracle:** `tests/Fixtures/lifecycle.php` is transcribed by hand (D-06): six states, two final, 14 allowed rows, read as the datasets `'state pairs'` (36 cases) and `'allowed rules'` (14 cases).
- **Isolation:** in-memory SQLite with `RefreshDatabase`, frozen time, `Sleep::fake()`, `Http::preventStrayRequests()`; `Tests\TestCase::createApplication()` throws unless the database is `:memory:` or its name contains `test`.

## Screens and Copy

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

Feature 9 has no screen of its own. The web twins cover:

| Screen | Test | What It Checks |
|---|---|---|
| [S6 Request Detail, Agent View](../wireframes/S6-request-detail-agent.md) | T-004, T-005 | Resolve Request through the shared form; the Resolved badge and the note in History; a rejected post shows the 409 message under "There Is a Problem" |
| [S9 Messages and Session Warning](../wireframes/S9-messages-and-session-warning.md) | T-004 | "SR-000N is now resolved. The requester can confirm the fix or reopen it." |
| [S8 Error Pages](../wireframes/S8-error-pages.md) | T-006 | Page Not Found, without the request's title |
| [S2 My Requests](../wireframes/S2-my-requests.md) | T-006 | Exactly one row: Robin's own request |

The README's Running the Tests section is in [F10 README](F10-readme.md).

## API

| Method | Path | Brief Test | Expected |
|---|---|---|---|
| POST | `/api/v1/requests/{id}/transitions` | T-001, T-002, T-003 | 200; 409 `invalid_transition`; 404 `request_not_found` for Robin |
| GET | `/api/v1/requests/{id}` | T-001, T-003 | 200 for Riley and Avery; 404 for Robin |
| GET | `/api/v1/requests` | T-003 | 200; only Robin's request, `meta.total` 1 |
| GET | `/api/v1/requests/{id}/history` | T-003 | 404 for Robin |
| PUT | `/api/v1/requests/{id}/assignee` | T-003 | 404 for Robin |

The brief's example codes each appear in a passing test before M3 exits: 200 (T-001) | 201 (T-050) | 400 (T-062, T-088) | 401 (T-073) | 403 (T-061) | 404 (T-003). Contract and envelope: [API Design](../plans-and-milestones/04-api-design.md).

## Data

- T-001 asserts `service_requests.state`, `assigned_agent_id`, `updated_at` and `resolved_at`, and the new `history_entries` row (`event`, `from_state`, `to_state`, `actor_id`, `actor_role`, `note`, `created_at`); rejections assert those values and the row count unchanged.
- Never `DatabaseTruncation`, `migrate:fresh` or `db:wipe` in a test: the append-only triggers block `DELETE FROM` on `history_entries`.
- Brief-test data comes from the actions, not the demo seeds; seeders and migrations are tested under [F08 Database](F08-database.md). Schema: [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).

## Validation and Errors

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

The messages the brief tests assert, from [API Design](../plans-and-milestones/04-api-design.md) (the patterns would stay if the official table ever turned up; only the example states would change):

| Code (Status) | Situation | Message |
|---|---|---|
| `invalid_transition` (409) | Pair not in the lifecycle | ":number cannot move from :from to :to. Allowed next states: :allowed." |
| `invalid_transition` (409) | Current state is final | ":number is :state, a final state, so its state cannot change." |
| `request_not_found` (404) | Missing or invisible request | "Request not found." (web: the 404 page) |

Error bodies always carry `message`, `code` and `correlation_id` and never debug keys, even with `APP_DEBUG=true` (T-002, T-118). On the web, a domain rejection redirects to the detail page with the message in the error summary, linked to `#request-status` (T-005). Correlation ID and 500 handling: [Security and Privacy Design](../plans-and-milestones/05-security-and-privacy-design.md).

## Edge Cases

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

- A padded note is trimmed before saving (T-001).
- Same state is rejected, not ignored: "SR-000N is already In Progress." (T-029).
- An unknown or malformed `to_state` (`done`, `IN_PROGRESS`, `42`, an array) gives 422, never 500 (T-028).
- Robin owns a request, so T-003's list check fails if scoping breaks.
- Another requester gets 404 on every action (T-024); the owner asking for an agent-only pair gets 403 (T-023).
- Races: stale `expected_state` gives 409 `stale_state` (T-031); a double submit writes one entry (T-032); T-033 forces a compare-and-swap race.
- Harness traps: `getJson()` hides the Sign In redirect, so T-110 and T-111 send `Accept: */*`; `Sanctum::actingAs()` skips token parsing, so T-073, T-074 and T-123 use real tokens.

## Tests

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

### The Brief's Mandatory Tests

T-001 to T-003 are the brief's mandatory tests; T-004 to T-006 are their web twins. All carry the `brief` group.

| ID | Layer | Tier | Milestone | Groups |
|---|---|---|---|---|
| T-001 | API | Must (brief mandatory) | M3 | `brief`, `f4`, `f5`, `f6`, `f9` |
| T-002 | API | Must (brief mandatory) | M3 | `brief`, `f5`, `f9` |
| T-003 | API | Must (brief mandatory) | M3 | `brief`, `f3`, `f9` |
| T-004 to T-006 | WEB | Must (web twins) | M4 | `brief` plus feature groups |

### How They Run

| Command | What It Runs |
|---|---|
| `composer test` | `config:clear`, then the whole default suite (about 6 to 10 seconds serial, about 3 with `--parallel`) |
| `composer test -- --group=brief` | The seven brief cases (T-002 has two) |
| `composer test:coverage` | The suite with `--min=85`; needs PCOV or Xdebug |
| `composer ci` | `composer validate --strict`, Pint, Larastan, the tests, `composer audit` |

### The Rest of the Suite at a Glance

Default suite, counted from the catalogue; the 5 opt-in BR browser tests (Could, Stretch) come on top:

| Tier | U | INT | API | WEB | CLI | DOC | STATIC | Total |
|---|---|---|---|---|---|---|---|---|
| Must | 3 | 4 | 45 | 20 | 3 | 2 | 1 | 78 |
| Should | 7 | 6 | 30 | 13 | 3 | 1 | 5 | 65 |
| Could | 0 | 3 | 3 | 3 | 0 | 0 | 0 | 9 |

The Must tier alone proves every brief feature. The cut line never drops the brief tests, their twins or the lifecycle matrix (T-013, T-020); see [Milestones](../plans-and-milestones/07-milestones.md).

### Continuous Integration

GitHub Actions (`.github/workflows/ci.yml`): `quality` (PHP 8.3, from M0) runs Pint, Larastan, `composer audit`, the guard greps (TLS-off for RC.8), the `.env` check and gitleaks; `tests` runs `composer install` with no `.env` on 8.3 from M0, with coverage enforced from M5, and on 8.4 and 8.5 from the post-Must queue; `readme-smoke` and `docker-smoke` join from the queue.

## Open Questions and Assumptions

| ID | Effect on Feature 9 |
|---|---|
| Q-01 (answered 2026-12-06: cannot be obtained) | Only if the official table ever turns up: fixture transcribed by hand from it; `--group=f5` shows each difference; re-pick the pairs in T-001, T-002, T-023 and T-029 if their states disappear |
| Q-02 (answered 2026-12-06: cannot be obtained) | The default stands: the fixture and the brief tests are hand-written and logged as such in the [AI Usage Log](../ai-usage-log.md) |
| Q-03 (answered 2026-12-06: about 30 hours or more) | The full suite is planned; the cut line applies only if the build runs late |
| Q-04, Q-05 (D-07; answered 2026-12-06) | Requester rules and `not_assignee` tests (T-037, T-159, T-021, T-022) stay as planned |
| Q-06 (D-15, D-16; answered 2026-12-06: 422 and 404) | About 60 assertions; T-003 and T-006 assert 404 |
| A-01 | Genuine-gap case (applies, 2026-12-06): the suite ships on the provisional fixture |

## Definition of Done

- [ ] T-001 to T-006 pass in `tests/Feature/Brief/BriefMinimumTest.php`, named exactly as above.
- [ ] `composer test -- --group=brief` runs seven cases, all green.
- [ ] `composer test` passes on a bare clone after `composer install`: offline, no `.env`, in seconds.
- [ ] The fixture is hand-transcribed from the provisional lifecycle (D-05; the official table cannot be obtained) with its "TEST ORACLE" header.
- [ ] All 78 Must tests are green; every Should or Could test that was built is green.
- [ ] 200, 201, 400, 401, 403 and 404 each appear in a passing test (M3 exit).
- [ ] CI `quality` and the 8.3 `tests` leg are required from M0; coverage of `app/` is at least 85% from M5.
- [ ] The TLS guard grep passes and `TestCase` calls `Http::preventStrayRequests()` (RC.8).
- [ ] README Running the Tests names the three required tests (R9.6).
- [ ] If the official table ever turns up: the pairs are re-picked and PROVISIONAL markers removed.
