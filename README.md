# Campus IT Service Request Tracker

[![CI](https://github.com/sammyxu/utsc-service-request-tracker/actions/workflows/ci.yml/badge.svg)](https://github.com/sammyxu/utsc-service-request-tracker/actions/workflows/ci.yml)

I built the Campus IT Service Request Tracker to a ten-feature brief from UTSC IITS: campus users submit IT service requests, and IT agents work them through to completion. It is one Laravel 13 application (PHP 8.3 or later, SQLite) with server-rendered pages for people and a versioned JSON API at `/api/v1` for other clients. Both share one domain core, so every rule is enforced in one place.

## Contents

- [Quick Start (Native PHP)](#quick-start-native-php)
- [Quick Start (Docker)](#quick-start-docker)
- [Demo Accounts](#demo-accounts)
- [Brief Coverage](#brief-coverage)
- [Guided Tour](#guided-tour)
- [Running the Tests](#running-the-tests)
- [API Reference](#api-reference)
- [Architecture Overview](#architecture-overview)
- [Lifecycle](#lifecycle)
- [Data Model](#data-model)
- [Security Notes](#security-notes)
- [Accessibility](#accessibility)
- [Assumptions](#assumptions)
- [AI Usage](#ai-usage)
- [What I Would Improve with More Time](#what-i-would-improve-with-more-time)

## Quick Start (Native PHP)

You need PHP 8.3 or later with Argon2 support, and Composer 2. Nothing else: no Node, no database server.

- **Argon2 check:** `php -r "echo defined('PASSWORD_ARGON2ID') ? 'ok' : 'missing';"` prints `ok` when your PHP has Argon2 (through libargon2 or the sodium extension). If it prints `missing`, use the Docker Quick Start.
- **Extensions:** `pdo_sqlite`, `mbstring`, `openssl`, `dom`, `xml`, `xmlwriter`, `ctype`, `fileinfo` and `tokenizer`. On Ubuntu: `sudo apt install php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml unzip`. After cloning, `composer check-platform-reqs --lock` lists anything missing.

```bash
git clone https://github.com/sammyxu/utsc-service-request-tracker.git && cd utsc-service-request-tracker
composer setup
composer dev
```

Then open `http://localhost:8000` and sign in with one of the [demo accounts](#demo-accounts). To start again from fresh demo data, run `composer demo:reset`.

- `composer setup` is a full reset: it rebuilds the database and generates a new key.
- Start the app with `composer dev` (it runs `php artisan serve`). Laravel 13's `php artisan dev` needs Node and is not used here.

## Quick Start (Docker)

If you would rather not install PHP, Docker runs the same app in a container. You need Docker with Compose v2 (Docker Desktop, or Docker Engine with the Compose plugin). Nothing else: the image brings PHP 8.3 with Argon2 and every extension the app needs.

```bash
git clone https://github.com/sammyxu/utsc-service-request-tracker.git && cd utsc-service-request-tracker
docker compose up --build
```

Then open `http://localhost:8000` (the log prints `0.0.0.0`, which some browsers will not open) and sign in with one of the [demo accounts](#demo-accounts). Stop the app with Ctrl+C.

- The container is published on 127.0.0.1 only, so other computers on your network cannot reach the demo.
- The first start generates an app key, builds the SQLite database and seeds the demo data. The key and the database stay on the `app-data` volume, so they survive a restart, and the key is never printed. Every later start migrates and seeds again, which changes nothing once the demo data is in place, so your changes survive too.
- Run the tests with `docker compose run --rm app php artisan test`. They use an in-memory database, so the demo data is left alone.
- To start again from fresh demo data, run `docker compose down -v`, then `docker compose up`, which also generates a new key. While the app is running, `docker compose exec app php artisan migrate:fresh --seed` does the same and keeps the key.
- If something else already uses port 8000, such as `composer dev`, stop it first.
- I built this image for local review, not for production: the app runs as an unprivileged user (uid 10001) and is served by `php artisan serve`.

## Demo Accounts

The demo seeder creates four fictional accounts, two per role: Riley Requester and Robin Requester are requesters, and Avery Agent and Alex Agent are agents. Two agents let you see assignment, Take Over and the rule that only a request's assigned agent makes agent changes (an agent who starts work on an unassigned request becomes its assigned agent). The table below matches the seeder exactly, and a test signs in with every row, so it cannot drift.

<!-- demo-accounts:start -->
| Name | Role | Email | Password |
|---|---|---|---|
| Riley Requester | Requester | riley.requester@example.com | demo-password |
| Robin Requester | Requester | robin.requester@example.com | demo-password |
| Avery Agent | Agent | avery.agent@example.com | demo-password |
| Alex Agent | Agent | alex.agent@example.com | demo-password |
<!-- demo-accounts:end -->

These accounts exist only for local review. The demo seeder runs only when `APP_ENV` is `local` or `testing`, and the Docker setup listens on 127.0.0.1 only, so these published passwords never reach a deployment that sets `APP_ENV=production`.

## Brief Coverage

Each of the brief's ten features, where to see it working on fresh demo data, and the tests that prove it. The request numbers are the [Guided Tour](#guided-tour)'s. Every test's name starts with its ID, so `composer test -- --filter=T-130` runs it and `grep -rn 'T-130' tests` finds it. The six brief tests (T-001 to T-006) are the exception: they carry the brief's own words as names, and `composer test -- --group=brief` runs them.

| Brief Feature | Where to See It | Key Tests |
|---|---|---|
| 1 Sign-In and Roles | Sign In and its Demo Accounts panel; the header ("Riley Requester \| Requester"); Avery opening New Request gets a 403 page with the reason ("Only requesters can submit requests."); API tokens ([Authentication](#authentication)) | T-130, T-131, T-070, T-073, T-160 |
| 2 Submit a Request | New Request as Riley (submit it empty to see the server's messages); `POST /api/v1/requests` | T-050, T-053, T-056, T-138, T-140 |
| 3 View Requests | My Requests as Riley; Request Queue as Avery with the State filter; SR-0020 as Robin (404) | T-003, T-085, T-087, T-136, T-142 |
| 4 Work a Request | SR-0019 as Avery (Assign to Me); SR-0020 (Start Work assigns it); SR-0015 (Take Over); `PUT .../assignee` | T-040, T-042, T-021, T-146, T-195 |
| 5 Lifecycle Rules | Actions on SR-0020 and SR-0013; SR-0017 through the API (409); [Lifecycle](#lifecycle) | T-001, T-002, T-013, T-020, T-025 |
| 6 History | History on SR-0001 (the whole path) and SR-0012 (a takeover); the API's `history` | T-100, T-102, T-103, T-106, T-149 |
| 7 REST API | [API Reference](#api-reference) and [Curl Walkthrough](#curl-walkthrough); [`docs/api/openapi.yaml`](docs/api/openapi.yaml) | T-110, T-114, T-115, T-117, T-062 |
| 8 Database | `database/migrations`; `database/seeders`; [Data Model](#data-model) | T-107, T-160, T-162, T-164, T-168 |
| 9 Automated Tests | `composer test`; `composer test -- --group=brief`; CI ([Running the Tests](#running-the-tests)) | T-001 to T-006 |
| 10 README | This file | T-165, T-166, T-167 |

**Extras that make the features easier to check:** the Assigned To filter beside State | creation and assignment in History | Take Over and the confirm steps | double-submit protection | the session time-out warning | `GET /api/v1/me`, `GET /api/v1/meta` and the `actions` hints | the OpenAPI file | error pages with a Reference | the local-only Demo Accounts panel and the environment banner | the Docker path | CI on PHP 8.3, 8.4 and 8.5, with `readme-smoke` | the Guided Tour, this table, Security Notes and Accessibility | my [AI usage log](docs/ai-usage-log.md).

**Deliberately not built,** to keep the tool small and simple, as the brief asks (several are under [What I Would Improve with More Time](#what-i-would-improve-with-more-time)): email or Teams notifications | comments or conversation threads | agent-only internal notes | attachments | SLAs, due dates and escalation | admin screens for users, roles or categories | single sign-on (named, not built) | registration, password reset, two-factor sign-in and Remember Me | assigning to another agent, team queues and routing by category | editing or deleting requests | cancelling or withdrawing a request | triage edits to category or priority | dashboards and reports | full-text search | real-time updates | auto-close after a set number of days | satisfaction surveys | merging or linking requests | links to an asset inventory | a French interface | accounts with more than one role | submitting on someone's behalf | a public deployment | a configurable workflow engine | webhooks.

## Guided Tour

I built this tour on seeded requests whose numbers never change, so you can see the brief's features working in about ten minutes. Every step in the browser works with the keyboard alone: Tab, Shift+Tab, Enter and Space, the arrow keys to choose a radio option, plus typing into the fields.

Start from fresh demo data: `composer demo:reset` (Docker: `docker compose exec app php artisan migrate:fresh --seed`). These steps change seeded requests, so a second run gives different results.

Sign in with the Demo Accounts panel on the Sign In page (one button per account), or with an email and password from [Demo Accounts](#demo-accounts). Sign Out is in the header. A request's page uses its plain id, so SR-0015 is `http://localhost:8000/requests/15`. Confirm Resolution, Close Request and Take Over ask you to confirm first: in a dialog, or on a page of its own when JavaScript is off. [Screenshots](#screenshots) of three of the screens follow the steps.

1. **Sign in as Riley Requester.** My Requests lists Riley's 10 requests, newest activity first. Open **SR-0013** (Resolved): the status line asks whether the problem is fixed, with Alex Agent's resolution note below it. Choose Confirm Resolution: a confirm step asks "Confirm the Resolution?", and Yes, Confirm Resolution closes the request ("Thanks for confirming. SR-0013 is now closed."). Or, instead, type what is still not working and choose Reopen Request: SR-0013 goes back to In Progress. Either way, History gains Riley's entry, with any note you typed.
2. **Submit a request.** Choose New Request and submit the empty form: the page comes back from the server with an error summary at the top and a message beside each field ("Enter a title." | "Enter a description." | "Select a category." | "Select a priority."), and each summary link moves to its field. Fill in all four fields and submit again: the request becomes **SR-0021** in state New ("Request SR-0021 has been submitted. You can follow its progress on this page.").
3. **Try another requester's request.** Open **SR-0020** from My Requests and copy its address (`/requests/20`). Sign out, sign in as **Robin Requester** and open that address: Page Not Found (404), the same page as for a number that does not exist, with nothing from Riley's request on it.
4. **Sign in as Avery Agent.** The Request Queue shows 21 requests on two pages (the 20 seeded plus SR-0021 from step 2). Set State to New and Assigned To to Unassigned, then choose Apply Filters: SR-0021, SR-0020 and SR-0019. Open **SR-0019** and choose Assign to Me: it is yours and still New. Back to Request Queue keeps the filters. Open **SR-0020** and choose Start Work: it becomes yours and moves to In Progress in one step ("SR-0020 is now assigned to you and in progress."), and History records both, the assignment first. Then choose Resolve Request without a note: the server asks for one ("Enter a note explaining what was done to resolve the request."). Type a note and choose Resolve Request again: SR-0020 is Resolved, with the note in History.
5. **Take over another agent's request.** Back in the queue, choose Clear Filters and open **SR-0015** (In Progress, assigned to Alex Agent, on the first page): there are no state buttons, only Take Over, because only the assigned agent can change the state. Choose Take Over, add a note if you like, and choose Yes, Take Over: "SR-0015 is now assigned to you instead of Alex Agent.", and History records the handoff ("Took over the request from Alex Agent."). The state buttons now appear.
6. **Look at a finished request.** Open **SR-0001** (Closed, on the queue's second page): there is no Actions section, and the status line says "This request is closed. No further changes can be made." History shows the whole path, oldest first: Riley submits it, Alex assigns it and starts work, Alex resolves it with a note, and Riley confirms the resolution ("Works now, thank you.").
7. **Ask the API for a change the lifecycle refuses.** Get a token for avery.agent@example.com, list the New requests (SR-0017 is one of them, assigned to Avery Agent), then send `{"to_state": "closed"}` for **SR-0017**: 409 `invalid_transition` naming the only allowed next state, "In Progress". The [Curl Walkthrough](#curl-walkthrough) explains each command.

```bash
BASE=http://localhost:8000/api/v1
TOKEN=$(curl -s -X POST "$BASE/tokens" -H 'Content-Type: application/json' -d '{"email":"avery.agent@example.com","password":"demo-password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')
curl -s "$BASE/requests?state=new" -H "Authorization: Bearer $TOKEN"
curl -s -i -X POST "$BASE/requests/17/transitions" -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"to_state":"closed"}'
```

The last command answers `HTTP/1.1 409 Conflict` with the message "SR-0017 cannot move from New to Closed. Allowed next states: In Progress." Nothing changes: SR-0017 stays New.

### Screenshots

Taken on fresh demo data at 1280px. My Requests, as Riley Requester sees it after signing in:

![My Requests signed in as Riley Requester: a table of Riley's 10 requests, newest activity first, with each request's number, title, state, priority, requester, assigned agent, and submitted and last updated dates](docs/screenshots/my-requests.png)

The Request Queue as Avery Agent, filtered to In Progress:

![Request Queue signed in as Avery Agent, with State set to In Progress and Assigned To set to Anyone: four requests, three assigned to Avery Agent and SR-0015 assigned to Alex Agent](docs/screenshots/request-queue.png)

SR-0012 as Avery Agent, its assigned agent, after taking it over from Alex Agent:

![The page for SR-0012, VPN disconnects every few minutes, as Avery Agent: the In Progress state, the details, a note field with the Resolve Request and Put on Hold buttons, and a History of four entries, oldest first, ending with Avery Agent taking the request over from Alex Agent with a note](docs/screenshots/request-detail.png)

## Running the Tests

`composer test` runs the whole suite, more than 900 tests on in-memory SQLite. It works straight after `composer install`; no `.env` file is needed. The suite needs PHP 8.3 or later with `pdo_sqlite`, and no database server, Node or network access: a test that tries an outbound HTTP call fails.

| Command | What It Runs |
|---|---|
| `composer test` | The whole suite |
| `composer test -- --group=brief` | The brief's three required tests and their web twins |
| `composer test -- --group=f5` | One feature's tests, here the lifecycle's; any group from `f1` to `f10` works |
| `composer test -- --filter=T-013` | The tests for one row of the test catalogue, by its ID |
| `composer test -- --parallel` | The whole suite in parallel |
| `composer test:coverage` | The suite with line coverage of `app/`, failing below the coverage minimum. That minimum is set in one place, the `--min` of the `test:coverage` script in `composer.json`. Needs PCOV or Xdebug; the script sets `XDEBUG_MODE=coverage`. |
| `composer ci` | `composer validate --strict`, the Pint style check, Larastan at level 8 with no baseline, the suite, then `composer audit` |
| `docker compose run --rm app php artisan test` | The suite inside the Docker image |

- **The three required tests** are in `tests/Feature/Brief/BriefMinimumTest.php`, named in the brief's own words: `a valid transition succeeds`, `an invalid transition is rejected` and `a requester cannot view another requester's request`. They call the API. Their web twins make the same checks through the pages, and their names add " in the web UI". `composer test -- --group=brief` runs all seven cases, because the invalid transition is tried twice: out of a final state, and skipping a step.
- **The lifecycle has its own test oracle,** `tests/Fixtures/lifecycle.php`, transcribed from the brief's table independently of the code. The lifecycle tests compare `app/Lifecycle/Lifecycle.php` with it, so a mistyped rule cannot pass its own test: T-013 checks every ordered pair of states for each role, and T-020 tries every pair over HTTP as the assigned agent.
- **Coverage:** line coverage of `app/` is about 96%, and `app/Lifecycle` is fully covered.
- **Beyond behaviour,** the suite also checks the README's Demo Accounts, Lifecycle and Endpoints tables against the seeder, the fixture and the routes (T-165 to T-167) | Argon2id password hashing and the AES-256-GCM cipher (T-170, T-171) | no MD5, SHA-1, DES, 3DES, RC4, ECB or AES-CBC in project code (T-174) | no `eval`-style JavaScript, unescaped Blade output, inline scripts or `style` attributes (T-172, T-175, T-176) | no secrets or app keys in tracked files (T-177) | the security headers and Content Security Policy (T-179) | the architecture rules, such as controllers never touching the database, and every route needing a signed-in user except Sign In, token issuance, the health check, the redirect from `/` and the not-found page (T-173).
- **CI** (`.github/workflows/ci.yml`) runs on pushes to `main`, on pull requests and by hand, with read-only permissions and every action pinned to a commit SHA. `quality` runs Composer's validate and audit, Pint, Larastan, the guard greps (unescaped Blade output, eval-style or unsafe DOM JavaScript, inline scripts, event-handler and `style` attributes, weak cryptography, TLS verification turned off, a committed `->only()` and a committed app key), a check that `.env` is not tracked, and gitleaks over the full history. `tests` runs the suite with no `.env`: on PHP 8.3 through `composer test:coverage`, so CI enforces the same coverage minimum, and on 8.4 and 8.5 in random order. `readme-smoke` follows the native Quick Start on a fresh runner, gets an API token for the first requester in the Demo Accounts table and lists their requests, and checks that Sign In loads without an `X-Powered-By` header. CI does not build the Docker image. A `docker-smoke` job did once, on 8 Dec 2026, and passed: it followed the Docker Quick Start, made the same Sign In check, confirmed that the port is published on 127.0.0.1 only, that every process runs as the image's unprivileged user and that the app key was generated and never printed, then signed in as the first demo requester and ran the suite in the container. I removed the job the same day, so if you change the Docker files, run `docker compose up --build` yourself.

## API Reference

The API lives at `http://localhost:8000/api/v1` and speaks JSON only: every response is JSON, success or error, whatever the `Accept` header says, except a 204, which has no body. It uses the same validation rules and messages, policy and actions as the web pages, so a rule that holds in the browser holds here too. Changes are additive within v1; a breaking change would ship as `/api/v2`.

The same contract is also an OpenAPI 3.1 file, [`docs/api/openapi.yaml`](docs/api/openapi.yaml). Postman: import docs/api/openapi.yaml, run Issue a Token, then paste data.token into the collection's Bearer Token.

### Authentication

The API takes Sanctum bearer tokens, never the browser's session cookie. I exchange a demo account's email and password for a token, then send it on every call as `Authorization: Bearer <token>`.

```bash
curl -s -X POST http://localhost:8000/api/v1/tokens -H 'Content-Type: application/json' \
  -d '{"email":"avery.agent@example.com","password":"demo-password","device_name":"my-laptop"}'
```

```json
{
  "data": {
    "token": "5|srt_EXAMPLEONLYnotarealtoken",
    "token_type": "Bearer",
    "expires_at": "2026-12-06T23:04:05Z",
    "user": {"id": 3, "name": "Avery Agent", "email": "avery.agent@example.com", "role": "agent", "role_label": "Agent"}
  }
}
```

- **Fields:** `email` (required, up to 254 characters; trimmed and lowercased), `password` (required, never trimmed or logged) and `device_name` (optional, up to 100 characters, default `api-client`).
- **Lifetime:** a token lasts 8 hours, and there are no refresh tokens. `DELETE /api/v1/tokens/current` revokes the token that makes the call (204), after which it gets 401. Expired tokens are pruned daily (`sanctum:prune-expired --hours=24`).
- **Storage:** the plaintext token appears only in this one response, sent with `Cache-Control: no-store`; the database keeps its SHA-256 digest. Each token is its id, a `|`, then a secret that starts with `srt_` (as in `5|srt_...` above), so a leaked one is easy to spot in a scan.
- **Failures:** an unknown email and a wrong password get the same 401 `invalid_credentials`, so the API never reveals which accounts exist. A missing, garbled, revoked or expired token gets 401 `unauthenticated` with `WWW-Authenticate: Bearer`.
- **Throttling:** token requests allow 5 attempts a minute for one email from one address, and 20 a minute from one address; every other endpoint allows 60 calls a minute per user. Over the limit, the answer is 429 `rate_limited` with `Retry-After`. The limiter's keys are HMAC-SHA-256 digests, so the cache holds no plain email or IP addresses.
- **In production** I would turn the password-for-token endpoint off and issue tokens through UTORid single sign-on (Shibboleth) or Microsoft Entra ID instead.

### Endpoints

URLs use the numeric id, not the number: SR-0019 is /api/v1/requests/19.

<!-- api-endpoints:start -->
| Method | Path | Purpose | Who | Success | Error Codes (Besides 429, 500, 503) |
|---|---|---|---|---|---|
| POST | `/api/v1/tokens` | Exchange email and password for a token | Anyone | 201 | 400 `malformed_json`, 401 `invalid_credentials`, 422 `validation_failed` |
| DELETE | `/api/v1/tokens/current` | Revoke the token used on this call | Signed In | 204 | 401 |
| GET | `/api/v1/me` | Current user and role | Signed In | 200 | 401 |
| GET | `/api/v1/meta` | States, lifecycle rules, categories, priorities, roles | Signed In | 200 | 401 |
| GET | `/api/v1/requests` | List visible requests (requesters: own; agents: all) | Signed In | 200 | 400 `invalid_query_parameter`, 401 |
| POST | `/api/v1/requests` | Submit a request | Requester | 201 + `Location` | 400 `malformed_json`, 401, 403 `forbidden`, 422 `validation_failed` |
| GET | `/api/v1/requests/{id}` | One request with `actions` and `history` | Owner or Agent | 200 | 401, 404 `request_not_found` |
| GET | `/api/v1/requests/{id}/history` | History entries only, oldest first | Owner or Agent | 200 | 401, 404 `request_not_found` |
| PUT | `/api/v1/requests/{id}/assignee` | Assign to Me, or Take Over with `take_over_from` | Agent | 200 | 400, 401, 403 `forbidden`, 404, 409 `already_assigned` \| `request_in_final_state`, 422 |
| POST | `/api/v1/requests/{id}/transitions` | Move the request to another state | Per the Lifecycle | 200 | 400, 401, 403 `forbidden` \| `not_assignee`, 404, 409 `invalid_transition` \| `stale_state`, 422 |
<!-- api-endpoints:end -->

- **Who:** "Per the Lifecycle" means the [Lifecycle](#lifecycle) rules decide who may make each change.
- **Methods:** HEAD works on every GET. Any of these URLs answers an unsupported method, a plain OPTIONS included, with 405 and an `Allow` header. A CORS preflight (an OPTIONS with `Access-Control-Request-Method`) is different: it gets an empty 204 with no `Access-Control-Allow-Origin`, because no other origin may call the API.
- **Size:** a body larger than PHP's `post_max_size` gets 413 `payload_too_large`. If `display_errors` is on in your php.ini, as on many development builds, PHP prints its own warning before the app runs, and the answer becomes a 200 with that warning ahead of the error body. The Docker image uses PHP's production settings, where it is off.
- **Single-request responses** (view, create, assign and transition) return the whole request with its `history` and the caller's fresh `actions`. List items carry every field except `history`.
- **Bodies are JSON objects** sent with `Content-Type: application/json`; an empty body, or an empty JSON array `[]`, counts as `{}`. Only the fields below are read, so server-owned fields such as `state`, `requester_id`, `assigned_agent_id`, `number` or `agent_id` are ignored.

| Endpoint | Field | Rule |
|---|---|---|
| `POST /requests` | `title` | Required, 5 to 120 characters after trimming, no control characters |
| | `description` | Required, 10 to 5,000 characters; tabs and line breaks allowed |
| | `category` | Required, a category code |
| | `priority` | Required, a priority code |
| `PUT /requests/{id}/assignee` | `take_over_from` | Optional: the id of the agent you are taking the request over from |
| | `note` | Optional, up to 2,000 characters, recorded with the assignment |
| `POST /requests/{id}/transitions` | `to_state` | Required, a state code |
| | `note` | Optional, up to 2,000 characters, and required where the lifecycle says so |
| | `expected_state` | Optional: the state you last saw, so a change based on an out-of-date view is refused |

The assigned agent set by `PUT .../assignee` is always the caller: v1 has no way to assign someone else or to unassign.

**List filters** (`GET /requests`): `state` (one state code), `assigned` (`me` or `unassigned`), `page` (1 or more) and `per_page` (1 to 100, default 15). A requester's list holds only their own requests, and filters only narrow it, so parameters such as `requester_id` are ignored. An invalid value, or a value sent as a list such as `state[]=new`, gets 400 `invalid_query_parameter` naming every bad parameter. The order is fixed, most recent activity first, and the `links` keep the applied filters and `per_page`, never a parameter the list ignored. `meta` holds `current_page`, `per_page`, `from`, `to`, `total`, `last_page` and the applied `filters`.

**A request** looks like this (`GET /api/v1/requests/12` as Avery Agent, its assigned agent, with `history` shortened to one entry). The demo data is dated relative to the day you seed it, so your times will differ:

```json
{
  "data": {
    "id": 12,
    "number": "SR-0012",
    "title": "VPN disconnects every few minutes",
    "description": "The VPN disconnects every few minutes when I work from home.",
    "category": "network",
    "category_label": "Network",
    "priority": "high",
    "priority_label": "High",
    "state": "in_progress",
    "state_label": "In Progress",
    "requester": {"id": 2, "name": "Robin Requester", "role": "requester", "email": "robin.requester@example.com"},
    "assigned_agent": {"id": 3, "name": "Avery Agent", "role": "agent", "email": "avery.agent@example.com"},
    "created_at": "2026-11-28T14:10:00Z",
    "updated_at": "2026-12-04T13:30:00Z",
    "assigned_at": "2026-12-04T13:30:00Z",
    "resolved_at": null,
    "closed_at": null,
    "actions": {
      "assign_to_me": false,
      "take_over": false,
      "transitions": [
        {"to_state": "on_hold", "to_state_label": "On Hold", "action": "hold", "label": "Put on Hold", "note_required": true},
        {"to_state": "resolved", "to_state_label": "Resolved", "action": "resolve", "label": "Resolve Request", "note_required": true}
      ]
    },
    "links": {
      "self": "http://localhost:8000/api/v1/requests/12",
      "history": "http://localhost:8000/api/v1/requests/12/history"
    },
    "history": [
      {"id": 51, "event": "created", "actor": {"id": 2, "name": "Robin Requester", "role": "requester"}, "actor_role": "requester", "from_state": null, "from_state_label": null, "to_state": "new", "to_state_label": "New", "from_agent": null, "to_agent": null, "note": null, "created_at": "2026-11-28T14:10:00Z"}
    ]
  }
}
```

- Every key is always present, with `null` when empty, except `email` on people: agents see it, requesters never see an agent's. History people never carry an email.
- Dates are UTC in ISO 8601 with seconds and `Z`.
- `actions` is a hint for clients, computed for the caller; the server checks every call again.

### Codes and Labels

The API sends and accepts codes; each code travels with a read-only `*_label` beside it for display. A label in a request body, such as "Account & Access" for a category, is refused with 422.

| Field | Code | Label |
|---|---|---|
| `category` | `hardware` | Hardware |
| `category` | `software` | Software |
| `category` | `account_access` | Account & Access |
| `category` | `network` | Network |
| `category` | `other` | Other |
| `priority` | `low` | Low |
| `priority` | `medium` | Medium |
| `priority` | `high` | High |
| `state` | `new` | New |
| `state` | `in_progress` | In Progress |
| `state` | `on_hold` | On Hold |
| `state` | `resolved` | Resolved |
| `state` | `closed` | Closed |

- Closed is the only final state.
- `role` and `actor_role` are `requester` or `agent`. They travel as codes only, except `role_label` on the current user (`/me` and the token response).
- History `event` is `created`, `assignee_changed` or `state_changed`, as a code only.
- A transition's `action` is `start`, `hold`, `resume`, `resolve`, `close` or `reopen`; its button label travels as `label`, for example "Put on Hold".

### Status Codes

> "If you cannot see it, you get 404. If you can see it but cannot do that, you get 403. If what you sent is fine but the request's state forbids it, you get 409."

| Status | Meaning in This API | Codes |
|---|---|---|
| 200 | A read succeeded, or a state or assignment change succeeded (including assigning yourself again, which changes nothing) | |
| 201 | A request or a token was created; a new request also gets `Location` | |
| 204 | The token was revoked; no body | |
| 400 | The HTTP request itself is malformed: broken JSON, a body that is not a JSON object (an empty `[]` counts as `{}`), a JSON body sent without `Content-Type: application/json`, or an invalid list filter | `malformed_json` \| `invalid_query_parameter` |
| 401 | No valid token, or wrong credentials at token issuance | `unauthenticated` \| `invalid_credentials` |
| 403 | The request is visible, but your role or assignment does not allow this | `forbidden` \| `not_assignee` |
| 404 | No such endpoint, or no request you can see: a missing id and someone else's request look identical | `not_found` \| `request_not_found` |
| 405 | A known URL with an unsupported method, a plain OPTIONS included; `Allow` lists the methods it takes | `method_not_allowed` |
| 409 | The body is fine, but the request's current state forbids the change | `invalid_transition` \| `stale_state` \| `already_assigned` \| `request_in_final_state` |
| 413 | The body is larger than the server accepts | `payload_too_large` |
| 422 | One or more body fields are invalid, including a missing required note | `validation_failed` |
| 429 | Too many calls; `Retry-After` says how long to wait | `rate_limited` |
| 500 | Something unexpected failed; the message is generic and carries the reference | `server_error` |
| 503 | The tracker is down for maintenance | `service_unavailable` |

Any other 4xx uses the code `http_error` with a generic message. When several things are wrong, the first failure wins, in this order: 400 for the body, 401, 429, 404, 403, 422, then the lifecycle's own checks. So a requester asking to move a Closed request back to In Progress gets 409 because it is final, not 403.

#### Why 404 and Not 403 for Another Requester's Request?

A 403 would confirm that the request exists. The API never tells anyone that someone else's request is there (OWASP API1:2023, broken object-level authorization), so another requester's request gets a 404 that is byte for byte the one for an id that does not exist, apart from `correlation_id`. One check enforces it everywhere: the route binding looks requests up only among the ones the caller may see.

#### Why 409 for a Disallowed Transition?

The body is well formed and every field is valid; what forbids the change is the request's current state. RFC 9110 defines 409 as a conflict with the current state of the target resource, which is exactly this case, and it lets a client tell "fix your input" (422) apart from "the request has moved on" (409). The body names the current state, the requested state and the allowed next states.

#### Why 422 for Validation, and When Is It 400?

422 means the content is well formed but its values are invalid, which is Laravel's default and what RFC 9110 describes. 400 is for requests that are broken before any field can be checked: JSON that does not parse, a body that is not a JSON object (an empty `[]` aside), a JSON body sent without a JSON `Content-Type` (curl's `-d` on its own), and invalid list filters in the query string.

#### Why POST to /transitions and PUT for the Assignee?

A state change is a command checked against the lifecycle and recorded in History, not a field edit, so it is a POST to the request's transitions and returns 200 with the updated request. Assigning yourself is a PUT because doing it twice has the same effect as doing it once.

### Errors

Every error has the same JSON shape:

| Member | Present | Content |
|---|---|---|
| `message` | Always | A plain, sentence-case explanation that names the request number and states where relevant |
| `code` | Always | A stable snake_case code: switch on this, not on the message |
| `correlation_id` | Always | The same value as the `X-Correlation-ID` header, which every response carries |
| `errors` | 422 and 400 `invalid_query_parameter` | Each invalid field or parameter with its messages |
| Extensions | Some codes | `current_state`, `requested_state`, `allowed_next_states`, `expected_state`, `assigned_agent` (id, name and role, never an email), `allowed_methods`, `retry_after` |

```json
{"message": "2 fields are invalid: title | category.", "code": "validation_failed", "errors": {"title": ["Enter a title."], "category": ["Select a valid category: hardware | software | account_access | network | other."]}, "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

```json
{"message": "SR-0017 cannot move from New to Closed. Allowed next states: In Progress.", "code": "invalid_transition", "current_state": "new", "requested_state": "closed", "allowed_next_states": ["in_progress"], "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

```json
{"message": "Only the assigned agent can change the state of SR-0015. It is assigned to Alex Agent. Take it over if you need to work on it.", "code": "not_assignee", "assigned_agent": {"id": 4, "name": "Alex Agent", "role": "agent"}, "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

An unexpected failure always gets the same generic 500, even with `APP_DEBUG=true`: "Something went wrong on our side. Try again in a few minutes. If it keeps happening, contact IT support and quote reference 01KC2Z8Q4N6V3J5T7W9X1Y2Z3A." The details go only to the server log, under the same correlation ID, which the web pages show as "Reference". An error body never contains exception names, SQL, file paths, stack traces or anything from a request you cannot see, and the server never echoes a correlation ID that a client sends.

### Curl Walkthrough

macOS, Linux, Git Bash or WSL. Run `composer demo:reset` first (Docker: `docker compose exec app php artisan migrate:fresh --seed`). The walkthrough changes SR-0019 and SR-0020 and creates SR-0021, so a second run lists SR-0021 first, returns 409 at Start Work and creates SR-0022.

The commands use the published demo password, double-quote every header because tokens contain `|`, and write ids explicitly (SR-0019 is id 19). The token is read without jq, and `-i` prints the status line and headers.

```bash
BASE=http://localhost:8000/api/v1
BODY='{"title":"Request a docking station for my laptop","description":"I need a docking station so I can use two monitors at my desk.","category":"hardware","priority":"low"}'
# Optional: remove -i and add | jq to pretty-print a response body.
```

**1. Get a Token as Avery Agent (201)**

```bash
TOKEN=$(curl -s -X POST "$BASE/tokens" -H 'Content-Type: application/json' -d '{"email":"avery.agent@example.com","password":"demo-password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')
```

Docker only? Copy data.token from the response into TOKEN.

**2. List Requests Without a Token (401)**

```bash
curl -s -i "$BASE/requests"
```

Expect 401 `unauthenticated` with `WWW-Authenticate: Bearer`.

**3. List New Requests (200)**

```bash
curl -s -i "$BASE/requests?state=new" -H "Authorization: Bearer $TOKEN"
```

Expect four New requests, SR-0020 first, with `meta.total` 4.

**4. List with an Invalid State (400)**

```bash
curl -s -i "$BASE/requests?state=done" -H "Authorization: Bearer $TOKEN"
```

Expect 400 `invalid_query_parameter`: "1 query parameter is invalid: state."

**5. View SR-0019 (200)**

```bash
curl -s -i "$BASE/requests/19" -H "Authorization: Bearer $TOKEN"
```

SR-0019 is New and unassigned: `actions.assign_to_me` is true, `actions.transitions` offers only Start Work (`"action": "start"`, `"note_required": false`), because starting work on an unassigned request assigns it to you, and `history` holds one `created` entry.

**6. Start Work on SR-0019 (200)**

```bash
curl -s -i -X POST "$BASE/requests/19/transitions" -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"to_state":"in_progress"}'
```

`state` is `in_progress`, `assigned_agent` is Avery Agent and `assigned_at` equals `updated_at`; `history` gains two entries with the same `created_at`: `assignee_changed` (from none to Avery Agent), then `state_changed` (New to In Progress). On a second run this step returns 409 `invalid_transition`: "SR-0019 is already In Progress."

**7. Assign to Me on SR-0020 (200)**

```bash
curl -s -i -X PUT "$BASE/requests/20/assignee" -H "Authorization: Bearer $TOKEN"
```

`assigned_agent` is now Avery Agent and `state` stays `new`; `actions.assign_to_me` is false, `actions.transitions` offers Start Work, and `history` gains an `assignee_changed` entry. A second run returns 200 with no change.

**8. Submit a Request as Avery (403)**

```bash
curl -s -i -X POST "$BASE/requests" -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d "$BODY"
```

Expect 403 `forbidden`: "Only requesters can submit requests."

**9. Close SR-0017 Straight from New (409)**

```bash
curl -s -i -X POST "$BASE/requests/17/transitions" -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"to_state":"closed"}'
```

SR-0017 is New and assigned to Avery Agent. Expect 409 `invalid_transition`: "SR-0017 cannot move from New to Closed. Allowed next states: In Progress."

**10. Get a Token as Robin Requester (201)**

```bash
TOKEN=$(curl -s -X POST "$BASE/tokens" -H 'Content-Type: application/json' -d '{"email":"robin.requester@example.com","password":"demo-password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')
```

Avery's token stays valid until it expires.

**11. View SR-0020 as Robin (404)**

```bash
curl -s -i "$BASE/requests/20" -H "Authorization: Bearer $TOKEN"
```

SR-0020 is Riley's. Expect 404 `request_not_found`: "Request not found." The body matches `$BASE/requests/9999` apart from `correlation_id`.

**12. Submit a Request as Robin (201)**

```bash
curl -s -i -X POST "$BASE/requests" -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d "$BODY"
```

Expect 201 with `Location: http://localhost:8000/api/v1/requests/21`: SR-0021, state `new`, unassigned, with one `created` entry.

**13. Revoke the Token (204)**

```bash
curl -s -i -X DELETE "$BASE/tokens/current" -H "Authorization: Bearer $TOKEN"
```

Expect 204 with no body; the same token then gets 401.

## Architecture Overview

The tracker is a single Laravel 13 application (PHP 8.3+) with two thin delivery layers over one domain core. Server-rendered Blade pages serve requesters and agents in the browser, and a versioned JSON API under `/api/v1` serves other clients through Sanctum bearer tokens. Both layers use the same validation rules and messages, the same policy for authorization and the same three actions (`SubmitServiceRequest`, `AssignServiceRequest` and `TransitionServiceRequest`), so every rule is enforced once. The allowed state transitions live in one declarative table, `app/Lifecycle/Lifecycle.php`, which also drives the buttons, the API's `actions` and the error messages. Each change runs in a single database transaction: a compare-and-swap update rejects stale or concurrent changes, and an append-only history entry records who acted, when, the previous and new state, and any note. SQLite is the default database, and the schema avoids SQLite-only features, so MySQL or PostgreSQL need only configuration.

```mermaid
flowchart TB
    Browser["Browser: Blade pages, session cookie, CSRF token"] --> Web["Web controllers"]
    Client["API client: curl or Postman, bearer token"] --> Api["API v1 controllers"]
    Web --> Shared["Form Requests (one set of rules and messages) and ServiceRequestPolicy (shared)"]
    Api --> Shared
    Shared --> Actions["Actions: SubmitServiceRequest, AssignServiceRequest, TransitionServiceRequest"]
    Actions --> Lifecycle["Lifecycle and ServiceRequestState: the rules as data"]
    Actions --> Models["Models: User, ServiceRequest, HistoryEntry"]
    Models --> DB[("SQLite in WAL mode, append-only history triggers")]
```

### Where to Look First

- **`app/Lifecycle/Lifecycle.php`:** the brief's table as seven typed rules, with the queries that the buttons, the API's `actions` and the error messages use. Plain PHP: no database, no HTTP.
- **`app/Actions/TransitionServiceRequest.php`:** the only code that writes `state`. It checks the rule, the caller and the note in the order the API documents, then saves the change and its history entry in one transaction, with a compare-and-swap update.
- **`routes/web.php` and `routes/api.php`:** every page and endpoint, with no logic. Each `{serviceRequest}` is looked up only among the requests the caller may see, so the rest are a 404.
- **`bootstrap/app.php`:** the middleware order (correlation ID first, then the security headers) and how every exception becomes a page or the JSON error envelope.
- **`tests/Feature/Brief/BriefMinimumTest.php`:** the brief's three required tests, named in its words, and their web twins.
- **`tests/Fixtures/lifecycle.php`:** the test oracle, transcribed from the brief's table independently of the code.

### Key Decisions

- A server-rendered UI that shares the domain with the API: no Node, and a strict Content Security Policy.
- The lifecycle as typed data, checked by tests against an independent fixture that is never generated from application code.
- Compare-and-swap updates instead of row locks.
- 404 for requests you cannot see.
- 409 for state conflicts.
- Argon2id password hashing and AES-256-GCM encryption from the first commit.

## Lifecycle

The lifecycle is the brief's table "Lifecycle: allowed state transitions", implemented as written: five states, and seven rules over six moves between them. Where the table says "Agent", I read it as the request's assigned agent, and an agent who starts work on an unassigned request becomes its assigned agent, as the table's first row says (see [Assumptions](#assumptions)). The states are in `app/Enums/ServiceRequestState.php` and the rules in `app/Lifecycle/Lifecycle.php`; no other production code names a pair of states, and the server enforces the rules for the web pages and the API alike.

### States

| State | Code | Assigned Agent | Meaning |
|---|---|---|---|
| New | `new` | Optional | Submitted and waiting for an agent. Every request starts here. |
| In Progress | `in_progress` | Required | An agent is working on it. |
| On Hold | `on_hold` | Required | Paused while the agent waits for something, such as a part, a vendor or an approval. The latest note explains why. |
| Resolved | `resolved` | Required | The agent believes it is fixed. The requester confirms the resolution or reopens the request. |
| Closed | `closed` | Required (kept) | Finished. No further changes can be made. Closed is the only final state. |

### Allowed State Changes

The brief's table as I implemented it, one row per rule. The Who and Note Rule cells use fixed phrases, because a test reads this table back and compares it with the lifecycle test fixture.

<!-- lifecycle-table:start -->
| From | To | Who | Note Rule |
|---|---|---|---|
| New | In Progress | Assigned agent, or any agent while unassigned, who becomes the assigned agent | Optional |
| In Progress | On Hold | Assigned agent | Required (hold reason) |
| On Hold | In Progress | Assigned agent | Optional |
| In Progress | Resolved | Assigned agent | Required (resolution notes) |
| Resolved | Closed | Requester (own request) | Optional |
| Resolved | Closed | Assigned agent | Optional |
| Resolved | In Progress | Requester (own request) | Required (reason) |
<!-- lifecycle-table:end -->

The brief's last row: "Closed is final. No further changes are allowed."

- **Names in the app,** in the table's order: Start Work | Put on Hold | Resume Work | Resolve Request | Confirm Resolution (the requester) | Close Request (the assigned agent) | Reopen Request.
- **Any other change is refused with 409, and nothing is written:** the same state, skipping a step (New to Resolved), going back (In Progress to New) and anything out of Closed. For a skipped or backward step the message names the request, its state and the allowed next states, for example "SR-0017 cannot move from New to Closed. Allowed next states: In Progress." The same state gets "SR-0017 is already New.", and a change out of Closed gets "SR-0001 is Closed, a final state, so its state cannot change."
- **An allowed change by the wrong person is refused with 403:** agents cannot reopen a request, a requester cannot make an agent's change (Start Work | Put on Hold | Resume Work | Resolve Request), and an agent who is not the assigned agent takes the request over first. Another requester's request is a 404, the same as one that does not exist. A missing required note is refused with 422.
- **Assignment is separate from the lifecycle:** Assign to Me and Take Over change the assigned agent, never the state. Start Work on an unassigned request does both in one step, and History records two entries: the assignment, then the state change.
- **Stale pages and races:** each change is checked against the request as it is when the change is saved, so a change based on an out-of-date page, or one that loses a race with another agent, is refused with 409 and writes nothing.

### Diagram

```mermaid
stateDiagram-v2
    direction LR
    state "In Progress" as InProgress
    state "On Hold" as OnHold

    [*] --> New : Requester submits
    New --> InProgress : Start Work (assigned agent, or any agent while unassigned, who becomes the assigned agent)
    InProgress --> OnHold : Put on Hold (assigned agent, hold reason required)
    OnHold --> InProgress : Resume Work (assigned agent)
    InProgress --> Resolved : Resolve Request (assigned agent, resolution notes required)
    Resolved --> Closed : Confirm Resolution (requester) or Close Request (assigned agent)
    Resolved --> InProgress : Reopen Request (requester, reason required)
    Closed --> [*]

    note right of Closed
        Closed is final.
        No further changes are allowed.
    end note
```

### Changing the Lifecycle

If the lifecycle changes, for example after a clarified brief or a reviewer's request, the change is two production files and one independently written test fixture, followed by the seeds, copy and documents. I expect it to take about two hours.

1. **Transcribe the new table into `tests/Fixtures/lifecycle.php`,** independently of the code: by hand, or by an AI agent that sees only the new table and the transcription rules, and then I review it line by line. The fixture's header names its source. Its shape and transcription rules are under Test Oracle in [`docs/plans-and-milestones/06-test-strategy.md`](docs/plans-and-milestones/06-test-strategy.md#test-oracle).
2. **Run `composer test -- --group=f5`.** Each failure is a place where the code still differs from the new table.
3. **Edit the two production files:** `app/Enums/ServiceRequestState.php` (cases, labels, `requiresAssignedAgent()` and `setsResolvedAt()`) and the rule list in `app/Lifecycle/Lifecycle.php`. "Assigned agent" is `assignedAgentOnly: true`, "any agent" is `assignedAgentOnly: false`, and "the assigned agent, or any agent while unassigned" adds `assignsIfUnassigned: true`.
4. **Update the demo seeder's story paths,** so every seeded path stays legal and every state stays covered, then run `composer demo:reset`.
5. **Update what describes the lifecycle:** this section (the test compares the table above with the fixture), the state and action schemas and the examples in [`docs/api/openapi.yaml`](docs/api/openapi.yaml), the on-screen copy in `lang/en`, the state badges' colours and icons, T-016's list of action keys in `tests/Unit/Lifecycle/RuleTableTest.php` and the other hand-edited tests under Lifecycle-Dependent Rows in [`docs/plans-and-milestones/06-test-strategy.md`](docs/plans-and-milestones/06-test-strategy.md#lifecycle-dependent-rows), the assumptions, and the planning documents in `docs/`.
6. **Re-pick the example pairs and expected copy** in the brief tests, T-023 and T-029, and the examples in the Guided Tour and the Curl Walkthrough, if their states have gone.

No controller, policy, route, view logic or migration changes: `state` is a plain string column, and everything else asks the two files.

## Data Model

Three tables of my own, `users`, `service_requests` and `history_entries`, plus Sanctum's `personal_access_tokens`. The migrations are in `database/migrations`, and every one rolls back cleanly.

```mermaid
erDiagram
    USERS ||--o{ SERVICE_REQUESTS : "submits (requester_id)"
    USERS |o--o{ SERVICE_REQUESTS : "is assigned (assigned_agent_id)"
    SERVICE_REQUESTS ||--|{ HISTORY_ENTRIES : "has history (service_request_id)"
    USERS ||--o{ HISTORY_ENTRIES : "acts (actor_id)"
    USERS |o--o{ HISTORY_ENTRIES : "previous or new agent (from_agent_id, to_agent_id)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "holds (tokenable, polymorphic)"

    USERS {
        bigint id PK
        string name
        string email UK
        string password "Argon2id hash"
        string role "requester or agent"
        string remember_token "nullable, unused"
        timestamp created_at
        timestamp updated_at
    }
    SERVICE_REQUESTS {
        bigint id PK "number SR-0042 is derived from id"
        bigint requester_id FK
        bigint assigned_agent_id FK "nullable"
        string title "5 to 120 characters"
        text description "10 to 5,000 characters"
        string category
        string priority
        string state
        timestamp assigned_at "nullable"
        timestamp resolved_at "nullable"
        timestamp closed_at "nullable, set entering Closed"
        timestamp created_at "Submitted"
        timestamp updated_at "Last Updated"
    }
    HISTORY_ENTRIES {
        bigint id PK
        bigint service_request_id FK
        string event "created, assignee_changed, state_changed"
        bigint actor_id FK
        string actor_role "role at the time"
        string from_state "nullable"
        string to_state "nullable"
        bigint from_agent_id FK "nullable"
        bigint to_agent_id FK "nullable"
        text note "nullable, up to 2,000 characters"
        timestamp created_at
    }
    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        text name
        string token UK "SHA-256 digest"
        text abilities "nullable"
        timestamp last_used_at "nullable"
        timestamp expires_at "nullable, 8 hours"
        timestamp created_at
        timestamp updated_at
    }
```

- **Request numbers** such as SR-0042 are not stored: they come from the id, with at least four digits, so two requests can never get the same one.
- **`state` is a plain string column,** with no database enum, default or check: the lifecycle in code owns the valid values, so a lifecycle change needs no migration. Category and priority are strings too, checked by PHP enums when they come in and cast to them on the models.
- **History is append-only.** Only the three actions write entries, each in the same transaction as the change it records. The model refuses updates and deletes, SQLite triggers block them in the database, and every foreign key restricts deletion, so neither a request with history nor a user it names can be deleted. `actor_role` keeps the actor's role at the time of the change.
- **Times are stored in UTC** and shown in Toronto time. A request's `updated_at` (Last Updated) is always the time of its latest history entry.
- **Framework tables:** `sessions` (encrypted payloads), `cache` and `cache_locks` (the rate limiter's store), and the skeleton's queue tables, which nothing uses. There is no `password_reset_tokens` table, because there is no password reset, and `users` also keeps the skeleton's unused `email_verified_at` column.
- **Seed data:** `DemoSeeder` creates the four demo accounts and 20 requests by replaying each request's story through the same three actions with the clock set back, so every seeded path is legal and every state, category and priority appears. It runs only when `APP_ENV` is `local` or `testing`.
- **Other databases:** the schema avoids SQLite-only features, so MySQL or PostgreSQL need only configuration. The append-only triggers are SQLite only; in production on either, the app's database user would get only `SELECT` and `INSERT` on `history_entries`.

## Security Notes

The security configuration was in place before the first account was seeded or the first key generated, and the tests named in [Running the Tests](#running-the-tests) keep it there.

- **Passwords:** hashed with Argon2id (64 MiB of memory, time cost 4, one thread). The hash driver is the literal `'argon2id'`, not Laravel's default bcrypt, and a test checks that new hashes start with `$argon2id$`.
- **Encryption:** AES-256-GCM (`app.cipher`), instead of Laravel's default AES-256-CBC. It protects the cookies and the stored session payloads.
- **No weak cryptography** in project code: no MD5, SHA-1, DES, 3DES, RC4, ECB or AES-CBC, which a test and a CI grep enforce. Three edge cases, so nothing is hidden:
  - Laravel itself, outside my code, uses SHA-1 in session key names and an HMAC-SHA1 tag that binds each cookie value to its name inside the encrypted cookie. Confidentiality and integrity still come from AES-256-GCM.
  - Laravel's rate limiter would hash its keys with MD5, so I switched that off. The limiter's keys are HMAC-SHA-256 digests instead, so the cache holds no plain email or IP addresses.
  - Sanctum stores a SHA-256 digest of each API token. It is a lookup digest of a long random value, not a password hash or encryption.
- **Sign-in:** Laravel's session guard for the pages and Sanctum bearer tokens for the API, with no authentication code of my own, and no registration, password reset or Remember Me. Sign-in is throttled (5 attempts a minute for one email from one address, 20 from one address) without locking accounts. An unknown email and a wrong password get the same message, in the same time.
- **Sessions:** encrypted, stored in the database, ended after 60 idle minutes or when the browser closes, and regenerated at sign-in. No request deletes sessions: expired ones are collected hourly by `php artisan session:garbage-collect` from the scheduler, so in production run `php artisan schedule:run` every minute from cron (the demo does not need it). The cookie is `HttpOnly` and `SameSite=Lax`, and secure outside local development and testing. A warning offers Stay Signed In five minutes before the end.
- **Visibility before permission:** a request the caller cannot see is a 404 on every page and endpoint, identical to one that does not exist, because the route binding looks requests up only among the ones the caller may see. One policy checks roles, and the lifecycle action checks every change on the server.
- **Server-owned fields** such as `state`, `requester_id` and `assigned_agent_id` never come from input: only validated fields are read.
- **CSRF:** every web form that changes something is a POST with a token, Sign Out included. The forms that only open a page (the queue filters and the confirm-step buttons) are GET forms with no token, so it never appears in a URL. The API takes bearer tokens only and ignores the session cookie, so it needs no CSRF token, and CORS is closed.
- **Output and the Content Security Policy:** Blade escaping only (`{{ }}`, never `{!! !!}`), and text is shown as plain text. Pages get `default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'`, plus `upgrade-insecure-requests` in production, and JSON gets `default-src 'none'; frame-ancestors 'none'`. That works because there are no inline scripts, event-handler attributes, `style` attributes or `data:` URLs, and no `eval`, `innerHTML` or similar anywhere in the JavaScript.
- **Other headers:** `X-Content-Type-Options: nosniff` | `Referrer-Policy: same-origin` | `X-Frame-Options: DENY` | `Permissions-Policy` and `Cross-Origin-Opener-Policy` on pages | HSTS in production over HTTPS | `Cache-Control: no-store, private` on signed-in responses | no `X-Powered-By`.
- **SQL:** bound parameters only, through Eloquent and the query builder, and the list filters use a fixed list of columns.
- **Errors:** an unexpected failure shows a generic message with a Reference (the correlation ID), whatever `APP_DEBUG` says, and the details go only to the log, under the same ID. Logs hold ids and codes, never passwords, tokens, titles, descriptions, notes or email addresses, and the database layer masks bound values in its error messages. `APP_DEBUG` is forced off in production.
- **Secrets:** `.env` is never committed and `.env.example` holds no secrets; the tests use a throwaway key. CI fails on a tracked `.env` or an app key in any tracked file, and gitleaks scans the full history.
- **Demo data:** fictional people at `example.com`, with no Canadian identifiers. `DemoSeeder` refuses every environment except `local` and `testing`, even with `--force`, and the Demo Accounts panel appears only when `APP_ENV` is `local`.
- **Privacy:** the app collects only each person's name, email address and role: no UTORid, student or employee number, or phone number. The sessions table also keeps each session's IP address and user agent until the session expires, and failed or throttled sign-ins log the IP address. Requesters see agents' names but not their email addresses. The description hint says "Do not include passwords.", and every note field an agent fills in says that the requester can see the note.
- **Platform:** outside local development and testing, the app trusts only `APP_URL`'s host and its subdomains, and a request naming any other `Host` gets a 400, so a deployment must set `APP_URL` to the address it is served at; destructive commands such as `migrate:fresh` are refused in production; maintenance mode answers 503 while the health check keeps answering. TLS verification stays on, and the app makes no outbound HTTP calls. `composer.lock` is committed, `composer audit` runs in CI and Dependabot checks weekly. The Docker container runs as an unprivileged user, with no Linux capabilities and no way to gain privileges.
- **Production sign-in** (named, not built): UTORid through Shibboleth, or Microsoft Entra ID, with roles from group membership and the password-for-token endpoint turned off. Only `SessionController` and `TokenController` touch passwords, so the change stays small.

## Accessibility

The target is WCAG 2.1 AA (AODA requires WCAG 2.0 AA), plus the WCAG 2.2 items that cost nothing.

- **Every page works without JavaScript.** The small scripts add to the pages, for example the confirm dialogs and double-submit protection; the session time-out warning is the one that conformance relies on.
- **Session time-out warning:** five minutes before the 60-minute idle limit, signed-in pages open a warning, and Stay Signed In extends the session any number of times (WCAG 2.2.1, Level A).
- **Forms and messages:** labels sit above the fields, with hints and errors tied to them. After a failed submit, an error summary at the top takes focus and links to each field, and every message arrives with a page load and takes focus.
- **Tables** are real tables with captions and row headers. Below 40rem they scroll sideways in a focusable region with the Number column kept in view, and the pages reflow at 320 CSS px.
- **Colour and focus:** state and priority badges always carry their text and a distinct icon, so colour never stands alone. Focus shows as a 3px ring, in U of T Yellow inside the blue header, and buttons and fields are at least 44px tall. Motion appears only when the browser allows it.
- **Confirm steps:** with JavaScript, Confirm Resolution, Close Request and Take Over open a modal dialog. Focus moves to its heading, the page behind it is inert, and Go Back or Esc closes it and returns focus to the button that opened it, keeping any note typed so far. Without JavaScript, the same step opens as a page of its own, with the same form.
- **What was tested:** axe-core found no violations on 132 page states (every screen at 1280px and 320px, as a guest and as each role), and the Nu HTML Checker passed. The Guided Tour was walked by keyboard alone in Chrome, with the Tab order, focus rings and error-summary links checked on the way. The three confirm dialogs were also checked by keyboard in Chrome, as a requester and as an agent (the focus, the inert page, Esc, Go Back, the kept note and the page without JavaScript), and axe-core found no violations while each was open. 320px and 640px viewports stood in for 400% and 200% zoom, and forced colours were checked in Chrome's emulation. Every colour pairing the design relies on is annotated in `public/css/tokens.css` and checked by `php .claude/skills/uoft-brand/scripts/contrast.php`; every badge's text is at least 6:1 on its background.
- **Not checked yet:** VoiceOver with Safari, a run in Safari's engine (WebKit), real 200% and 400% browser zoom, real Windows forced colours and reduced motion.
- **Known gap:** without JavaScript, the 60-minute session still ends without a warning.

## Assumptions

The brief leaves some points open, and parts of it were missing from my copy, so I made these assumptions.

| # | Assumption | Why |
|---|---|---|
| 1 | Each user has exactly one role, Requester or Agent. Staff, faculty and students are all Requesters. Roles come from seeding here and from SSO group membership in production. | The brief names two roles |
| 2 | Demo accounts are seeded. There is no registration, password reset or Remember Me. In production, sign-in would use UTORid (Shibboleth) or Microsoft Entra ID single sign-on. | "Seeded demo accounts"; internal tool |
| 3 | Only requesters submit requests. Agents get 403, and there is no submitting on someone's behalf. | "A requester creates a request" |
| 4 | Requests cannot be edited or deleted after submission, which keeps the history trustworthy. A request that is no longer needed is resolved with a note, then closed. | History integrity |
| 5 | Agents assign requests only to themselves. Taking over another agent's request is an explicit, recorded action. There is no unassign action in this version. | "assign a request to themselves" |
| 6 | Where the lifecycle table says "Agent", I read it as the request's assigned agent. An agent who starts work on an unassigned request becomes its assigned agent, as the table says; to work on a request assigned to someone else, an agent takes it over first, and History records the handover. | One accountable person per request; the table's row 1 assigns the agent who starts work (D-07, which I confirmed on 2026-12-07) |
| 7 | Requesters act only on their own resolved requests: Confirm Resolution closes the request, and Reopen Request, which needs a reason, sends it back to the same agent. The table describes the requester's close as confirming that the issue is fixed, so the button says Confirm Resolution. | The table's rows 5 and 6 |
| 8 | Notes are optional except a hold reason, resolution notes and a reason for reopening, which the table requires. Notes are at most 2,000 characters, and every note is visible to the requester. | The table names three required notes; the requester needs to know why |
| 9 | History records the submission, each assignment change and every state change, oldest first. Starting work on an unassigned request records two entries: the assignment, then the state change. Rejected attempts go to the application log, not to History. | "Record every state change" |
| 10 | Closed is final, as the table says: no state or assignment changes. A follow-up is a new request. | The table: "Closed is final. No further changes are allowed." |
| 11 | Request numbers are shown as SR-0042, derived from the database id (at least four digits). URLs use the plain id. | Race-free and readable |
| 12 | Lists show Submitted and Last Updated; the detail page adds Assigned, Resolved and Closed when they are set. Times are stored in UTC and shown in Toronto time. | "dates" is plural |
| 13 | Title 5 to 120 characters, description 10 to 5,000, note up to 2,000. Text is trimmed and stored as plain text. | Bounded, readable input |
| 14 | Status codes: 422 for invalid fields; 400 for malformed JSON or query parameters; 404 for a request you cannot see, including another requester's; 403 for a visible request your role or assignment does not allow; 409 for lifecycle, stale-page and assignment conflicts. | D-15, D-16, D-17 |
| 15 | Requesters see agents' names but not their email addresses. Agents see requesters' names and email addresses. | Data minimization |
| 16 | English only (Canadian English). | Scope |
| 17 | Reviewers run the app locally with fictional data. There is no hosted demo, and the repository holds no secrets. | Demo-only credentials |
| 18 | API clients are scripts and tools such as curl or Postman. No browser application on another origin calls the API, so CORS stays closed. | Bearer-token API |
| 19 | Sanctum stores a SHA-256 digest of each API token. It is a lookup digest of a long random token, not a password hash or encryption. Rate-limiter keys are HMAC-SHA-256 digests for the same reason, so the cache table holds neither MD5 values nor plain email or IP addresses. | Approved-crypto list names no lookup digest |
| 20 | The interface uses U of T colours and type, but no U of T or UTSC logos. Trade Gothic Next, the U of T typeface, appears only where it is installed; everywhere else the app uses Arial, the brand's web fallback, because it loads no web fonts. | U of T style chosen for this project (Q-12, D-34); logo use needs IITS approval |
| 21 | Notifications, comments, attachments, SLAs, admin screens and search are deliberately out of scope (see [What I Would Improve with More Time](#what-i-would-improve-with-more-time)). | "simple", "small" |
| 22 | Requesters cannot reply inside the tracker. An agent who needs information contacts the requester directly; comments are listed under What I Would Improve with More Time. | Comments are out of scope |
| 23 | There is no way to cancel a request, because the brief's lifecycle has no Cancelled state. If a request is no longer needed, the requester tells IT support outside the tracker, and the agent who holds it, or for an unassigned request the agent who starts work on it, takes it through In Progress to Resolved with a note saying so. The requester can then confirm the resolution, or the agent closes it. | The table has no Cancelled state, and every other transition must be rejected |
| 24 | Agents cannot reopen a resolved request; only its requester can, with a reason, as the table says. An agent who finds that more work is needed asks the requester to reopen it. | The table gives Reopen to the requester only |
| 25 | An agent can close a resolved request for the requester once the requester has confirmed the fix outside the tracker, for example by phone or email, and the closing note can say so. The tracker cannot check that confirmation, so it does not ask for one, and the note is optional. | The table lets the requester or an agent close a resolved request, with the rule "Requester confirms the issue is fixed", and sets no note rule for it (DP-19) |

## AI Usage

The copy of the brief I received did not include section 5, which this section answers, so it covers what such a section usually asks for: the tools, what they did, what I checked and what they saw.

I logged each significant AI-assisted step as I went, in [`docs/ai-usage-log.md`](docs/ai-usage-log.md): what was asked, what was produced, what I decided and how it was checked. From commit `043a938` on, every AI-assisted commit ends with a `Co-Authored-By` trailer naming the assistant, though three merge commits have none. Before it, the commits of the plans, the design tokens and "MVP1" (M0, with the first decision and lifecycle updates to the plans) carry no trailer, although AI helped with all three, as the log records.

### Tools Used

- **Claude Code** (Anthropic), run from VS Code, for everything listed below.
- **Claude Opus 5.5** for the analyses, design, code, tests and writing, and **Claude Sonnet 5.5** for reviewing and fixing the planning documents.
- **Multi-agent workflows** for most steps. A milestone typically had a build agent, or several builders working in parallel, each in its own git worktree; reviewers, each with its own lens (such as security, tests, or fidelity to the plans) and each paired with an adversarial verifier; a fix round; and an agent that checked the exit criteria.
- **Project guidance for the assistant:** `AGENTS.md`, which `CLAUDE.md` points to, records the conventions every AI tool follows here (the planning documents are the spec, plus the security, architecture, naming, writing and testing rules). Styling work goes through the uoft-brand skill (`.claude/skills/uoft-brand/`), adapted from my Call Stipends project's brand skill, with a new contrast checker.

### What AI Helped With

- **Planning:** seven specialist analyses of the brief (requirements, domain and lifecycle, REST API, security and privacy, testing, architecture and stack, and UX), which an architect agent reconciled into one design. Six critics then raised 103 issues; the architect applied 70 fixes and recorded its reasons for the 19 it rejected or only partly adopted. Writer agents drafted the 29 planning documents in `docs/` (8 plans, 11 feature files and 10 wireframe files), and a scripted cross-document audit found 25 more issues, all fixed.
- **Visual style:** porting the U of T design tokens (`public/css/tokens.css`) and the uoft-brand skill from my Call Stipends project, with a new PHP contrast checker. Four adversarial reviews raised 47 findings and a second round 19 more, and the confirmed ones were fixed. The Call Stipends Filament skill and its logos were left out.
- **Decisions:** Claude Code explained each open decision and brief question, recommended an option and set out the trade-offs. When the brief's lifecycle table turned up, an agent wrote a change specification from it and my reading of it, and writer agents applied it to the plans.
- **The lifecycle test fixture:** at my request, one isolated agent drafted `tests/Fixtures/lifecycle.php`. It saw only the brief's table, my decisions on reading it and the transcription rules, never the design or any code.
- **Building, milestone by milestone:** the Laravel skeleton and its security configuration (M0); the domain core, with the lifecycle, actions, policy and history written test-first (M1); sign-in and the demo data (M2); the JSON API (M3); the web pages (M4); the security headers, the meta endpoint, the OpenAPI file and the extra CI jobs (the first M5 work); then one source of validation rules and available actions for the web and the API. AI also wrote the tests for each step, including the web twins of the brief tests.
- **A PHP 8.3 fix:** an early, scripted run of the probe list found that on PHP 8.3, with several PHP workers, a lost race could answer 500 instead of 409, because Laravel takes SQLite's write lock when a transaction begins only on PHP 8.4 or later. I chose to fix it rather than require PHP 8.4, and `app/Database/SQLiteConnection.php` now takes the lock on 8.3 too.
- **The rest of M5 and M6a:** the platform guards (trusted hosts and maintenance mode); the confirm dialogs, with one source for each confirm step's page and dialog; the Docker path, whose `docker-smoke` CI job built the image once and passed before I decided to remove the job; then my decisions of 8 Dec 2026 (no Actions section on a Closed request, a page Content Security Policy without `data:` images, pagination links built from the applied filters, and a generic page for any other 5xx error) and the last small fixes.
- **Writing:** the README, section by section as each milestone landed, with its three screenshots, and documentation passes that brought the planning documents in line with the code as built.

### What I Wrote or Reviewed by Hand

- **The key decisions are mine,** made after Claude Code set out the options: the stack and the server-rendered pages without Node, the status codes (422 for invalid fields, 404 for another requester's request), the Demo Accounts panel, reading the lifecycle table's "Agent" as the request's assigned agent, the U of T visual style, having the fixture drafted rather than writing it myself, and one source of rules for the web and the API. The later choices are mine too: fixing the PHP 8.3 write lock rather than requiring PHP 8.4, the decisions of 8 Dec 2026 above, and removing the `docker-smoke` job. I also supplied the brief's lifecycle table.
- **The three brief tests,** `a valid transition succeeds`, `an invalid transition is rejected` and `a requester cannot view another requester's request`, I write by hand. Their web twins were drafted by AI.
- **Line by line:** these were drafted by AI, and I review each one line by line against the brief and the plans before I submit, so I can explain every line: `tests/Fixtures/lifecycle.php` | `app/Lifecycle/Lifecycle.php` and `app/Lifecycle/TransitionRule.php` | the three actions in `app/Actions` | `app/Policies/ServiceRequestPolicy.php` | the sign-in and token controllers, `app/Http/Controllers/Auth/SessionController.php` and `app/Http/Controllers/Api/V1/TokenController.php`. My log marks each one as its review is done.
- **The environment file:** AI tools are not allowed to read or write `.env` files, so I copied `.env.example` into place myself.
- **Commits:** I approved committing each milestone on its own branch.

### How I Checked AI Output

- **A green `composer ci` at the end of every milestone:** Composer validation, Pint, Larastan at level 8 with no baseline, the whole suite and `composer audit`. From M2 on, every GitHub Actions job also passed after each milestone's merge.
- **Independent review of every milestone:** reviewers with separate lenses, each paired with an adversarial verifier, then a fix round and, for most milestones, a check against the exit criteria. M3's review, for example, confirmed and fixed 15 findings, among them a huge page number that returned page 1's requests, and `take_over_from: true` read as user 1.
- **Independent test data:** the drafted fixture matched, value for value, a separate derivation that its agent never saw. The lifecycle tests ran red before the rule files existed and green after, and they compare the rules with the fixture, never with themselves. The expected seed data (T-164) was copied from the planning documents by a script that never read the seeder.
- **Mutation spot checks** in M1, M3, M4 and M6a, and for the PHP 8.3 fix: deliberate breaks to the code, each caught by the tests.
- **The probe list, run early:** a scripted run of its 19 probes against the build. 18 passed, and probe 17 failed only on its own wording, which was corrected. The same run found the PHP 8.3 defect above.
- **Real browsers and real HTTP:** axe-core and the Nu HTML Checker on every screen, the Guided Tour walked by keyboard alone in Chrome, the three confirm dialogs checked by keyboard and axe-core in Chrome, no Content Security Policy violations on 30 page loads in Chrome, the Curl Walkthrough run end to end on fresh seeds, and, for the PHP 8.3 fix, five rounds of eight parallel Start Work posts over HTTP with four PHP workers: one 200 and seven 409s in every round.
- **Documents:** the contrast checker on every colour pairing, the Redocly lint on the OpenAPI file, and a link and anchor checker over `docs/`. During planning, claims about Laravel were checked against its documentation and a scratch install of the framework and Sanctum.

### Data Shared with AI Tools

- **Shared:** the brief as I received it, including the lifecycle table as a screenshot; this repository's code and documents; and, for the visual style, my Call Stipends project's styling files (its brand skill, styling guidelines and design tokens), read only.
- **Not shared:** no secrets, real credentials or real personal data. The only credential AI tools see is the published demo password, and my permission settings stop them from reading or writing any `.env` file.
- **Demo data:** the people are fictional, at `example.com`, with no Canadian identifiers.

## What I Would Improve with More Time

In priority order, each with the reason it matters:

1. **UTORid single sign-on (Shibboleth) or Microsoft Entra ID,** with roles from Grouper groups and a logged break-glass mode: it removes local passwords and is required for real use.
2. **Comments between requesters and agents, with agent-only internal notes:** transition notes are the only channel today, and every note is visible to the requester.
3. **Email notifications on state changes,** queued and sent after commit: requesters currently have to check the page.
4. **Response targets by priority (SLAs) that pause while On Hold,** with overdue flags in the queue: today nothing tells an agent which requests are late.
5. **Auto-close resolved requests after a set number of days,** performed by a seeded system actor and recorded in History: a requester who never confirms leaves the request Resolved until an agent closes it.
6. **Return to Queue, team queues and a dispatcher role** that can assign other agents: today an agent can take a request but never hand it back or route it to a colleague.
7. **Attachments** with type and size limits, private storage and malware scanning: a screenshot of an error often explains a problem faster than a description, but uploads need that care.
8. **Search and Find by Number, more filters (category, priority, several states), sortable columns and saved views:** State and Assigned To are enough for 20 requests, not for a real queue.
9. **Triage edits to category and priority,** recorded in History: requesters sometimes choose the wrong ones, and no one can correct them today.
10. **Reports:** volume, time to resolve and reopen rate, so IT can see where the work goes and plan for it.
11. **API maturity:** RFC 9457 problem details, `Idempotency-Key`, `ETag` with `If-Match`, and OpenAPI contract tests: standard error bodies, safe retries, and a test that keeps `docs/api/openapi.yaml` true to the code.
12. **Accessibility:** stacked cards on phones, a second skip link past the Request Queue filters, and automated axe checks in CI: narrow screens scroll tables sideways today, a keyboard user tabs through the filters before reaching the queue, and axe is not part of CI.
13. **Data protection:** an information risk assessment (uoft.me/Information-Risk-Assessment), a retention schedule, deactivating rather than deleting users, and tamper-evident history (entries signed with Ed25519): all needed before real personal data goes in.
14. **Production hardening:** managed PostgreSQL with least-privilege grants and history triggers, HTTPS with HSTS, a `__Host-` session cookie, PHP 8.4 or later, central logging with alerts, and CSP reporting: SQLite and `php artisan serve` suit a local review, not a campus service.
15. **Wider CI:** MySQL and PostgreSQL jobs, browser and mutation testing, and an SBOM: the schema avoids SQLite-only features, but only SQLite is tested.
16. **A French interface:** the copy already lives in `lang/en`, so French is mostly translation.
17. **U of T or UTSC logos and a self-hosted Trade Gothic Next,** once IITS approves logo use and a font licence allows self-hosting: the interface already uses the U of T colours, and the Content Security Policy allows fonts only from the app itself.
