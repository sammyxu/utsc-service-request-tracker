# F08 | Database

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Milestones:** M0 (configuration) | M1 (schema) | M2 (seeders) | M5 (README Data Model) | **Requirements:** R8.1 to R8.7 | RG.2 | RG.12 | RC.3 | RC.4 | RC.10

> **Settled 2026-12-06:** D-05 (provisional lifecycle behind the seed stories) | Q-01 (official lifecycle table) | Q-03 (time box and cut line)

## In Short

- SQLite by default (`database/database.sqlite`, WAL, `busy_timeout` 5000, foreign keys on), so reviewers install no database server; tests use in-memory SQLite (D-04).
- No SQLite-only SQL except two driver-guarded history triggers, so MySQL or PostgreSQL need only configuration changes.
- Committed migrations create `users`, `service_requests` and `history_entries` plus the framework tables, with restrictive foreign keys, NOT NULL constraints and named indexes; all roll back cleanly.
- One command (`composer setup` or `composer demo:reset`) seeds four fictional accounts and 20 requests replayed through the three actions; seeding twice duplicates nothing, and `DemoSeeder` refuses to run outside `local` and `testing`.
- The seeds cover every state, category and priority and both brief examples (SR-0019, SR-0020); their stories follow the provisional lifecycle. Schema and seed rows: [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md#data-model).

## The Brief Says

> 8 | Database | Persist data in a relational database (for example SQLite, MySQL or PostgreSQL). Include the schema or migrations, and seed data, in your repository.

The introduction's "a small web application with a database" (RG.2) and its two example requests (RG.12) also land here. RC.3, RC.4 and RC.10 are project constraints (Not Required by the Brief) on secrets, the demo seeder and fictional data.

## What It Means

- **"Persist data in a relational database":** a SQLite file, so data survives restarts with nothing to set up; the brief names SQLite first (D-04).
- **"(for example SQLite, MySQL or PostgreSQL)":** any relational database is fine. Portability (R8.2) is checked by code review; MySQL 8.4 and PostgreSQL 17 CI jobs are [Stretch](../plans-and-milestones/02-project-plan.md#stretch).
- **"Include the schema or migrations":** the migrations are the schema (R8.3), and the README adds the Mermaid ERD (R8.7).
- **"and seed data":** the demo accounts that feature 1 needs, plus 20 requests that put every state and the main paths on screen; replaying them through the actions proves each path is legal (D-23).
- **Not included:** `ENUM` or `CHECK` constraints; deleting requests or users (requests are cancelled); a stored request number (D-12); the skeleton's `password_reset_tokens` table and `test@example.com` user.
- **Assumptions:** A-05 | A-12 | A-13 | A-18 (effects under [Open Questions and Assumptions](#open-questions-and-assumptions)).

## User Stories

- As a requester, I want my requests and their history to survive a restart, so that I can follow them over several days.
- As an agent, I want a queue that already holds requests in every state, so that I can try every action straight after setup.
- As an API client, I want fresh seeds to give the same ids every time, so that the Curl Walkthrough runs as written.
- As a reviewer, I want one command to rebuild the demo data, so that I can restart the Guided Tour from a known state.

## Requirements and Acceptance Criteria

Types: E explicit | I implicit | S suggested | RC project constraint. The R8 rows live here; the [Requirements Review](../plans-and-milestones/01-requirements-review.md) summarizes them and lists RG and RC in full.

| ID | Source (Verbatim) | Type | Acceptance Criterion | Tests |
|---|---|---|---|---|
| RG.2 | "with a database" | E | Data survives an application restart (SQLite file); detail in R8. | T-168; Manual: data survives a restart |
| RG.12 | "My laptop will not connect to the Wi-Fi" or "I need access to a shared drive" | S | Seed data includes both examples word for word (SR-0020 and SR-0019). | T-164 |
| R8.1 | "Persist data in a relational database" | E | SQLite file `database/database.sqlite` by default, surviving restarts; tests use in-memory SQLite. | T-168 |
| R8.2 | "(for example SQLite, MySQL or PostgreSQL)" | I | Migrations and queries avoid SQLite-only SQL (except the driver-guarded history triggers), so MySQL or PostgreSQL need only configuration changes. | Code review; Stretch MySQL and PostgreSQL CI jobs |
| R8.3 | "Include the schema or migrations" | E | Committed migrations create `users`, `service_requests` and `history_entries` (plus framework tables) with the foreign keys, NOT NULL constraints and indexes in the [Data Model](../plans-and-milestones/03-domain-and-data-design.md#data-model). | T-107, T-168, T-169 |
| R8.4 | "and seed data, in your repository" | E | Committed `DatabaseSeeder` and `DemoSeeder` create the demo accounts and 20 sample requests with one command (`composer setup` or `composer demo:reset`). | T-160 |
| R8.5 | (repeatable seeding) | I | `php artisan migrate:fresh --seed` always produces the same accounts, requests and history paths; seeding never duplicates accounts. | T-161; probe 17; `readme-smoke` |
| R8.6 | (something to see) | I | Seeds cover every state, both requesters, both agents, unassigned requests, every category and priority, with matching history. | T-164 |
| R8.7 | (schema at a glance) | S | The README Data Model section includes the Mermaid ERD. | Manual (README review) |
| RC.3 | ".env is never committed; .env.example holds no secrets; APP_KEY is generated at install" | RC | `.gitignore` covers `.env*` except `.env.example`; `.env.example` has an empty `APP_KEY` and no secret values; CI fails if `.env` is tracked. | T-177 |
| RC.4 | "the demo seeder must refuse to run in production" | RC | `DemoSeeder` throws outside `local` and `testing`, even with `--force`. | T-162 |
| RC.10 | "obviously fictional people and reserved domains (example.com or .test)" | RC | Seeds and factories use fictional names at `example.com`; no Canadian identifiers of any kind. | T-163 |

R8.5, R8.6 and RG.12 depend on the seed stories:

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

**Given, When, Then:**

- **RG.2 (manual):** Given a request submitted while `composer dev` runs, when the server is stopped and started again, then the request, its number and its history are unchanged.
- **RC.4 (T-162):** Given `APP_ENV=production`, when `php artisan db:seed --force` runs, then `DatabaseSeeder` skips `DemoSeeder`; when `php artisan db:seed --class=DemoSeeder --force` runs, then `DemoSeeder::run()` throws and nothing is written.

## Rules and Behaviour

- **Connection (D-04):** `DB_CONNECTION=sqlite` with `journal_mode` `'wal'`, `busy_timeout` 5000, `foreign_key_constraints` true and `transaction_mode` `'IMMEDIATE'` (honoured on PHP 8.4+ only); `mask_bindings_in_exception_messages` is `true` on every connection (SD-21). Home: [Configuration Changes from Laravel Defaults](../plans-and-milestones/05-security-and-privacy-design.md#configuration-changes-from-laravel-defaults).
- **Portability (R8.2):** enum-like columns are strings validated by PHP enums and cast on the models, with no `ENUM`, `CHECK` or database default on `state`; the compare-and-swap uses `whereNullSafeEquals`, never `whereRaw`, and there is no `lockForUpdate()`. The history triggers run only when `DB::getDriverName() === 'sqlite'`; on MySQL or PostgreSQL the application's database user gets only `SELECT` and `INSERT` on `history_entries` (README production note).
- **Migrations and integrity:** the order is users, cache, jobs, personal access tokens, service requests, history entries, history triggers, and every `down()` works (T-168). Every foreign key uses `restrictOnDelete()`; timestamps come from one `now()` per command, stored in UTC, never from database defaults. Homes: [Foreign Key Behaviour and Integrity](../plans-and-milestones/03-domain-and-data-design.md#foreign-key-behaviour-and-integrity) and [Concurrency Handling](../plans-and-milestones/03-domain-and-data-design.md#concurrency-handling).
- **Seeding (D-23, SD-24):** `DatabaseSeeder` calls `DemoSeeder` only when `app()->environment(['local', 'testing'])`, and `DemoSeeder::run()` checks again and throws otherwise (an allowlist, so `--force` cannot bypass it). Accounts use `updateOrCreate` by email; requests are created only when `service_requests` is empty.
- **Replay:** each seeded step runs through the three actions under `Date::setTestNow($at)`, so an illegal path fails loudly, and each request's whole path is replayed before the next, so history ids follow the table order. `DemoSeeder::PASSWORD` is hashed with Argon2id at seed time; no hash literals ([Demo Password Policy](../plans-and-milestones/03-domain-and-data-design.md#demo-password-policy)).
- **Commands:** `composer setup` is a deliberate full reset: it creates `database/database.sqlite` (`post-create-project-cmd` never runs after `git clone`) and runs `migrate:fresh --seed`, as `composer demo:reset` does. Neither passes `--force`: in production Laravel prompts, `prohibitDestructiveCommands` refuses and `DemoSeeder` refuses ([Composer Scripts](../plans-and-milestones/02-project-plan.md#composer-scripts)). Docker keeps the database on its named volume ([Docker Path](../plans-and-milestones/02-project-plan.md#docker-path)).
- **Secrets (RC.3, SD-22):** `.env*` is git-ignored except `.env.example`, which has an empty `APP_KEY` and no secrets; `.dockerignore` lists `.env` and `database/*.sqlite*`; the SQLite file sits outside `public/`. Home: [Secrets and Configuration](../plans-and-milestones/05-security-and-privacy-design.md#secrets-and-configuration).

## Screens and Copy

F08 has no screens; its data is what every screen shows first ([Wireframes](../wireframes/README.md)).

- **README Demo Accounts:** the [Demo Accounts](../plans-and-milestones/03-domain-and-data-design.md#demo-accounts) table between `<!-- demo-accounts:start -->` and `<!-- demo-accounts:end -->` (T-165), with the notice "These accounts exist only for local review. The demo seeder runs only when `APP_ENV` is `local` or `testing`, and the Docker setup listens on 127.0.0.1 only, so these published passwords never reach a deployment that sets `APP_ENV=production`."
- **README Data Model:** the validated [Entity Relationship Diagram](../plans-and-milestones/03-domain-and-data-design.md#entity-relationship-diagram), copied verbatim (R8.7).
- **On fresh seeds:** [S2 My Requests](../wireframes/S2-my-requests.md) for Riley Requester shows "Showing 1 to 10 of 10 requests | Newest activity first"; [S5 Request Queue](../wireframes/S5-request-queue.md) shows "Showing 1 to 15 of 20 requests | State: All States | Assigned To: Anyone | Newest activity first" over two pages; [S1 Sign In](../wireframes/S1-sign-in.md) renders the local-only Demo Accounts panel from `DemoSeeder::ACCOUNTS` (D-24).

## API

F08 adds no endpoints; the API writes these tables only through the shared actions ([F07](F07-rest-api.md), [API Design](../plans-and-milestones/04-api-design.md)).

- **Demo accounts:** `POST /api/v1/tokens` with a seeded email and `demo-password` returns 201; `readme-smoke` reads both from the README Demo Accounts table, then expects a non-empty `data` from `GET /api/v1/requests`.
- **Ids:** requests get ids 1 to 20 in submission order, so "URLs use the numeric id, not the number: SR-0019 is /api/v1/requests/19." SR-0001 to SR-0011 write 46 history entries, so SR-0012's are ids 47 to 50 ([Request Representation](../plans-and-milestones/04-api-design.md#request-representation)).
- **Failures:** an out-of-range id is 404, never 500 (T-113); a failed write rolls back and returns the generic 500 `server_error` with the correlation ID (T-034, T-117).

## Data

Columns, types, defaults, indexes and the ERD: [Data Model](../plans-and-milestones/03-domain-and-data-design.md#data-model).

| Table | Holds | Key Points |
|---|---|---|
| `users` | Accounts and roles | Skeleton migration, edited: `role` string(16), default `'requester'`, not mass-assignable; `email` unique, stored lowercased; `password` Argon2id hash |
| `service_requests` | Requests | `requester_id`; `assigned_agent_id` (null means "Unassigned"); `title` string(120); `category`, `priority` and `state` strings with enum casts; explicit non-null `created_at` and `updated_at` |
| `history_entries` | Append-only history | Request, actor and agent foreign keys; `event`, `actor_role`, `from_state`, `to_state`, `note`; `created_at` only; triggers `history_entries_block_update` and `history_entries_block_delete` |
| `personal_access_tokens` | API tokens | From `php artisan install:api`; `token` string(64) unique (SHA-256 digest) |
| `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Sessions; rate limiter | Skeleton tables; the `jobs` tables are kept, unused |

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

| Seeded | Coverage |
|---|---|
| Accounts | 4 (ids 1 to 4): Riley Requester and Robin Requester (Requester), Avery Agent and Alex Agent (Agent), at `first.last@example.com` |
| Requests | 20, oldest first, from "D-21 09:15" (21 days before seeding, Toronto time; not decision D-21) to "now -2 h" |
| States | New 4 (2 unassigned), In Progress 4, On Hold 2, Resolved 3, Closed 3, Cancelled 4 |
| Categories and Priorities | Hardware 6, Software 4, Account & Access 4, Network 4, Other 2 \| High 5, Medium 8, Low 7 |
| People | Riley 10, Robin 10 \| Avery 9, Alex 8, unassigned 3 |
| History | 70 entries, counted from the paths |

SR-0019 and SR-0020 are the brief's examples (RG.12); SR-0018 has a 119-character title and a three-line description written with `\n` escapes; SR-0012 records a Take Over. Rows, descriptions and paths: [Sample Requests](../plans-and-milestones/03-domain-and-data-design.md#sample-requests); test factories: [Factories (Tests Only)](../plans-and-milestones/03-domain-and-data-design.md#factories-tests-only).

## Validation and Errors

F08 adds no input fields: the rules for what it stores (title 5 to 120 characters, description 10 to 5,000, note up to 2,000, enum codes) live in [F02](F02-submit-a-request.md), [F05](F05-lifecycle-rules.md) and [Validation Rules and Messages](../plans-and-milestones/04-api-design.md#validation-rules-and-messages). Messages raised below the interface:

| Raised By | Message (Verbatim) |
|---|---|
| `DemoSeeder::run()` outside `local` and `testing` | `RuntimeException('DemoSeeder creates accounts with published passwords and runs only in the local or testing environment.')` |
| `composer setup` without Argon2id (exit code 1) | "This PHP build cannot hash passwords with Argon2id. Use a PHP build with Argon2 or sodium support, or the Docker quick start." |
| `Tests\TestCase::createApplication()` on a non-test database | `RuntimeException('Tests must use an in-memory or test database; refusing to use '.$db.'.')` |
| SQLite trigger on raw `UPDATE` or `DELETE` | `RAISE(ABORT, 'history_entries is append-only')` |

Requesters and agents never see these; a database failure shows only the generic 500 with its reference (RC.5).

## Edge Cases

| Case | Expected | Tests |
|---|---|---|
| `db:seed` twice | No duplicates; passwords still work | T-161 |
| `db:seed --class=DemoSeeder --force` in production, `staging` or a mistyped environment | Throws; nothing written | T-162 |
| `migrate:fresh` in production | Laravel prompts; `prohibitDestructiveCommands` refuses | Configuration (SD-27) |
| Raw `UPDATE` or `DELETE` on `history_entries` | The SQLite trigger aborts it | T-107 |
| Deleting a request that has history | The foreign key refuses | T-169 |
| Two writers at once | PHP 8.4+ serializes writers with IMMEDIATE transactions; on 8.3, "database is locked" is retried with a fresh reload | T-033 |
| A test aimed at a real database | `createApplication()` refuses unless the database is `:memory:` or its name contains `test` | Setup guard |
| `DatabaseTruncation`, `migrate:fresh` or `db:wipe` in a test | Never used: the trigger blocks `DELETE FROM`, and `db:wipe` runs `VACUUM` inside the test transaction and fails | T-161, T-168 |
| The official table changes the states | No migration (`state` is `string(32)`) | T-164, re-run |

## Tests

Home: [Test Strategy](../plans-and-milestones/06-test-strategy.md#database-seeders-and-readme-t-160-to-t-169). None of the brief's three mandatory tests belongs here; they build their data through the actions, not the seeds ([F09](F09-automated-tests.md)).

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

| ID | Layer | Intent | Tier | Milestone |
|---|---|---|---|---|
| T-107 | INT | SQLite triggers refuse raw `UPDATE` and `DELETE` on `history_entries` | Should | M1 |
| T-160 | CLI | Demo seeding creates the four documented accounts with the right roles | Must | M2 |
| T-161 | CLI | Seeding twice creates no duplicates, and passwords still work | Should | M2 |
| T-162 | CLI | `DemoSeeder` refuses outside `local` and `testing`, even with `--force`; nothing written | Must | M2 |
| T-163 | CLI | Seeded and factory-made people use `example.com` only; no identifier-like values | Should | M2 |
| T-164 | CLI | **PROVISIONAL:** every seeded history is a legal fixture path ending at the current state; seeds cover every state, category and priority | Should | M2 |
| T-168 | CLI | Migrations roll back and re-run cleanly (`migrate:rollback`, then `migrate`) | Must | M2 |
| T-169 | INT | Foreign keys are enforced (a request with history cannot be deleted) | Could | M1 |
| T-177 | STATIC | `.env.example` has an empty `APP_KEY`, `APP_DEBUG=false` and no secrets; no tracked app key literal; `.dockerignore` lists `.env` and `database/*.sqlite*` | Should | M0 |

**Related:** T-033 ([F05](F05-lifecycle-rules.md)) | T-034 and T-106 ([F06](F06-history.md)) | T-165 ([F01](F01-sign-in-and-roles.md)). **Beyond the suite:** `readme-smoke` (post-Must queue) | [probe 17](../plans-and-milestones/07-milestones.md#probe-list) | the manual restart check (RG.2) | README review (R8.7) | code review (R8.2).

## Open Questions and Assumptions

Sam settled these questions on 2026-12-06; details are in the [Requirements Review](../plans-and-milestones/01-requirements-review.md#open-questions).

| ID | Effect on F08 |
|---|---|
| Q-01 (answered 2026-12-06: cannot be obtained) | Only if the official table ever turns up: it re-derives the `DemoSeeder` story paths (SR-0001, SR-0002, SR-0004, SR-0006, SR-0007 and SR-0009 use requester rules), then `composer demo:reset`; no migration changes |
| Q-03 (answered 2026-12-06: about 30 hours or more) | Only if the build runs late: the cut line drops the Docker path first and `readme-smoke` last from the queue, then Should tests not yet written. The under-10-hours [minimal lifecycle](../plans-and-milestones/03-domain-and-data-design.md#minimal-fallback) does not apply, so the seed paths stay |
| Q-04 (answered 2026-12-06: requester rights stay) | The six seeds that use requester rules stay as planned (D-05) |
| A-05 | No delete paths; every foreign key restricts deletion |
| A-12 | The number is derived from the id and never stored |
| A-13 | Timestamps are stored in UTC and shown in Toronto time |
| A-18 | Local review with fictional data; no secrets in the repository |

**Not yet settled (no ID), for Sam:** the README notice quoted under Screens and Copy mentions the Docker setup, but Docker is post-Must queue item 5 and the first thing the cut line drops, so a variant without that clause is needed if Docker does not ship | `prohibitDestructiveCommands` has no test of its own, so the refusal of `migrate:fresh` in production rests on configuration (SD-27) | if the post-Must queue is cut, only the manual probe 17 covers repeatable `migrate:fresh --seed` (R8.5), because `readme-smoke` is in that queue.

## Definition of Done

- [ ] `composer setup` creates, migrates and seeds `database/database.sqlite`; data survives a restart.
- [ ] The SQLite settings and masked bindings match the configuration table.
- [ ] Migrations match the Data Model; the only raw SQL is the driver-guarded triggers.
- [ ] One command seeds the four accounts and 20 requests through the actions, with no hash literals.
- [ ] T-160, T-162 and T-168 (Must) pass; T-107, T-161, T-163, T-164 and T-177 (Should) pass; T-169 (Could) if reached.
- [ ] Probe 17 passes.
- [ ] The README shows the ERD, and its Demo Accounts table and notice match the seeder.
- [ ] `git log -p` shows no `.env` or database files (M6).
- [ ] `composer ci` is green; M2 closes with `feat: add session sign-in and demo seeders`.
- [ ] If the official table ever turns up: the seed paths are re-derived and replay cleanly, and T-164 passes.
