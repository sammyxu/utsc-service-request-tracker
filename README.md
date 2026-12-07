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

- **Argon2 check:** `php -r "echo defined('PASSWORD_ARGON2ID') ? 'ok' : 'missing';"` prints `ok` when your PHP has Argon2 (through libargon2 or the sodium extension). If it prints `missing`, use the Docker quick start.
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

_Planned for the post-Must queue: a Docker path for reviewers without PHP 8.3. If it does not ship, this section goes and the native quick start above is the only one._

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

_Written in M5: each brief feature, where to see it in the app, and the tests that prove it._

## Guided Tour

I built this tour on seeded requests whose numbers never change, so you can see the brief's features working in about ten minutes. Every step in the browser works with the keyboard alone: Tab, Shift+Tab, Enter and Space, plus typing into the fields.

Start from fresh demo data: `composer demo:reset` (Docker: `docker compose exec app php artisan migrate:fresh --seed`). These steps change seeded requests, so a second run gives different results.

Sign in with the Demo Accounts panel on the Sign In page (one button per account), or with an email and password from [Demo Accounts](#demo-accounts). Sign Out is in the header. A request's page uses its plain id, so SR-0015 is `http://localhost:8000/requests/15`.

1. **Sign in as Riley Requester.** My Requests lists Riley's 10 requests, newest activity first. Open **SR-0013** (Resolved): the status line asks whether the problem is fixed, with Alex Agent's resolution note below it. Choose Confirm Resolution: a confirm step asks "Confirm the Resolution?", and Yes, Confirm Resolution closes the request ("Thanks for confirming. SR-0013 is now closed."). Or, instead, type what is still not working and choose Reopen Request: SR-0013 goes back to In Progress. Either way, History gains Riley's entry, with any note you typed.
2. **Submit a request.** Choose New Request and submit the empty form: the page comes back from the server with an error summary at the top and a message beside each field ("Enter a title." | "Enter a description." | "Select a category." | "Select a priority."), and each summary link moves to its field. Fill in all four fields and submit again: the request becomes **SR-0021** in state New ("Request SR-0021 has been submitted. You can follow its progress on this page.").
3. **Try another requester's request.** Open **SR-0020** from My Requests and copy its address (`/requests/20`). Sign out, sign in as **Robin Requester** and open that address: Page Not Found (404), the same page as for a number that does not exist, with nothing from Riley's request on it.
4. **Sign in as Avery Agent.** The Request Queue shows 21 requests on two pages (the 20 seeded plus SR-0021 from step 2). Set State to New and Assigned To to Unassigned, then choose Apply Filters: SR-0021, SR-0020 and SR-0019. Open **SR-0019** and choose Assign to Me: it is yours and still New. Back to Request Queue keeps the filters. Open **SR-0020** and choose Start Work: it becomes yours and moves to In Progress in one step ("SR-0020 is now assigned to you and in progress."), and History records both, the assignment first. Then choose Resolve Request without a note: the server asks for one ("Enter a note explaining what was done to resolve the request."). Type a note and choose Resolve Request again: SR-0020 is Resolved, with the note in History.
5. **Take over another agent's request.** Back in the queue, choose Clear Filters and open **SR-0015** (In Progress, assigned to Alex Agent, on the first page): there are no state buttons, only Take Over, because only the assigned agent can change the state. Choose Take Over, add a note if you like, and choose Yes, Take Over: "SR-0015 is now assigned to you instead of Alex Agent.", and History records the handoff ("Took over the request from Alex Agent."). The state buttons now appear.
6. **Look at a finished request.** Open **SR-0001** (Closed, on the queue's second page): there are no actions, only "No further changes can be made." History shows the whole path, oldest first: Riley submits it, Alex assigns it and starts work, Alex resolves it with a note, and Riley confirms the resolution ("Works now, thank you.").
7. **Ask the API for a change the lifecycle refuses.** Get a token for avery.agent@example.com, list the New requests (SR-0017 is one of them, assigned to Avery Agent), then send `{"to_state": "closed"}` for **SR-0017**: 409 `invalid_transition` naming the only allowed next state, "In Progress". The [Curl Walkthrough](#curl-walkthrough) explains each command.

```bash
BASE=http://localhost:8000/api/v1
TOKEN=$(curl -s -X POST "$BASE/tokens" -H 'Content-Type: application/json' -d '{"email":"avery.agent@example.com","password":"demo-password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')
curl -s "$BASE/requests?state=new" -H "Authorization: Bearer $TOKEN"
curl -s -i -X POST "$BASE/requests/17/transitions" -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"to_state":"closed"}'
```

The last command answers `HTTP/1.1 409 Conflict` with the message "SR-0017 cannot move from New to Closed. Allowed next states: In Progress." Nothing changes: SR-0017 stays New.

## Running the Tests

`composer test` runs the whole suite. It works straight after `composer install`; no `.env` file is needed. The suite needs PHP 8.3 or later with `pdo_sqlite`, and no database server, Node or network access. `composer ci` adds the style check, static analysis and a dependency audit.

_Completed in M5: the three required tests by name, coverage, and what the suite verifies beyond behaviour._

## API Reference

The API lives at `http://localhost:8000/api/v1` and speaks JSON only: every response is JSON, success or error, whatever the `Accept` header says. It uses the same Form Requests, policy and actions as the web pages, so a rule that holds in the browser holds here too. Changes are additive within v1; a breaking change would ship as `/api/v2`.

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

- **Who:** "Per the Lifecycle" means the [Lifecycle](#lifecycle) rules decide who may make each change. HEAD works on every GET, any of these URLs answers an unsupported method (OPTIONS included) with 405 and an `Allow` header, and a body too large for the server gets 413.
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

**List filters** (`GET /requests`): `state` (one state code), `assigned` (`me` or `unassigned`), `page` (1 or more) and `per_page` (1 to 100, default 15). A requester's list holds only their own requests, and filters only narrow it, so parameters such as `requester_id` are ignored. An invalid value, or a value sent as a list such as `state[]=new`, gets 400 `invalid_query_parameter` naming every bad parameter. The order is fixed, most recent activity first, and the `links` keep the filters. `meta` holds `current_page`, `per_page`, `from`, `to`, `total`, `last_page` and the applied `filters`.

**A request** looks like this (`GET /api/v1/requests/12` as Avery Agent, its assigned agent, with `history` shortened to one entry):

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
| 405 | A known URL with an unsupported method; `Allow` lists the methods it takes | `method_not_allowed` |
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

macOS, Linux, Git Bash or WSL. Run `composer demo:reset` first (Docker: `docker compose exec app php artisan migrate:fresh --seed`). The walkthrough changes SR-0019 and SR-0020, so a second run returns 409 at Start Work.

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

The tracker is a single Laravel 13 application (PHP 8.3+) with two thin delivery layers over one domain core. Server-rendered Blade pages serve requesters and agents in the browser, and a versioned JSON API under `/api/v1` serves other clients through Sanctum bearer tokens. Both layers use the same Form Requests for validation, the same policy for authorization and the same three actions (`SubmitServiceRequest`, `AssignServiceRequest` and `TransitionServiceRequest`), so every rule is enforced once. The allowed state transitions live in one declarative table, `app/Lifecycle/Lifecycle.php`, which also drives the buttons, the API's `actions` and the error messages. Each change runs in a single database transaction: a compare-and-swap update rejects stale or concurrent changes, and an append-only history entry records who acted, when, the previous and new state, and any note. SQLite is the default database, and the schema avoids SQLite-only features, so MySQL or PostgreSQL need only configuration.

```mermaid
flowchart TB
    Browser["Browser: Blade pages, session cookie, CSRF token"] --> Web["Web controllers"]
    Client["API client: curl or Postman, bearer token"] --> Api["API v1 controllers"]
    Web --> Shared["Form Requests and ServiceRequestPolicy (shared)"]
    Api --> Shared
    Shared --> Actions["Actions: SubmitServiceRequest, AssignServiceRequest, TransitionServiceRequest"]
    Actions --> Lifecycle["Lifecycle and ServiceRequestState: the rules as data"]
    Actions --> Models["Models: User, ServiceRequest, HistoryEntry"]
    Models --> DB[("SQLite in WAL mode, append-only history triggers")]
```

### Where to Look First

_Completed as the code lands: the lifecycle table, the transition action, the routes, `bootstrap/app.php`, the brief tests and the lifecycle test fixture._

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
5. **Update what describes the lifecycle:** this section (the test compares the table above with the fixture), the on-screen copy in `lang/en`, the state badges' colours and icons, T-016's list of action keys in `tests/Unit/Lifecycle/RuleTableTest.php` and the other hand-edited tests under Lifecycle-Dependent Rows in [`docs/plans-and-milestones/06-test-strategy.md`](docs/plans-and-milestones/06-test-strategy.md#lifecycle-dependent-rows), the assumptions, and the planning documents in `docs/`.
6. **Re-pick the example pairs and expected copy** in the brief tests, T-023 and T-029, and the examples in the Guided Tour and the Curl Walkthrough, if their states have gone.

No controller, policy, route, view logic or migration changes: `state` is a plain string column, and everything else asks the two files.

## Data Model

_Written in M5: the entity relationship diagram._

## Security Notes

_Written in M5._

## Accessibility

_Written in M5: the WCAG 2.1 AA target and what I tested._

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

_Draft: I complete this section in M5 from my log, [`docs/ai-usage-log.md`](docs/ai-usage-log.md)._

### Tools Used

Claude Code (Anthropic) with Claude Opus 5.5 and Claude Sonnet 5.5, in VS Code and in multi-agent workflows.

### What AI Helped With

- **Planning:** reviewing the brief and drafting the plans, feature specs and wireframes in `docs/`.
- **Visual style:** porting the U of T design tokens (`public/css/tokens.css`) and the uoft-brand skill (`.claude/skills/uoft-brand/`), with its contrast checker, from my Call Stipends project.
- **Building:** the Laravel skeleton and its security configuration, then each milestone's code and tests.
- **Assistant guidance:** `AGENTS.md`, which `CLAUDE.md` points to, records the conventions every AI tool follows here.

### What I Wrote or Reviewed by Hand

I write the three brief tests myself. The lifecycle test fixture (`tests/Fixtures/lifecycle.php`) was drafted by an agent that saw only the brief's table and the transcription rules, never the code, and I review it line by line against the brief. `app/Lifecycle/Lifecycle.php`, the actions, the policy, and the sign-in and token controllers also get a line-by-line review from me.

### How I Checked AI Output

The test suite and CI gates, Larastan at level 8, the Guided Tour and a list of hand-run probes, a Packagist check of every package an AI tool suggested, and no generated code merged unread.

### Data Shared with AI Tools

No secrets, real credentials or real personal data. The only credential AI tools see is the published demo password, and the `.env` file is never shared.

## What I Would Improve with More Time

_Completed in M5: a one-line reason for each item that does not have one yet._

In priority order:

1. **UTORid single sign-on (Shibboleth) or Microsoft Entra ID,** with roles from Grouper groups and a logged break-glass mode: it removes local passwords and is required for real use.
2. **Comments between requesters and agents, with agent-only internal notes:** transition notes are the only channel today, and every note is visible to the requester.
3. **Email notifications on state changes,** queued and sent after commit: requesters currently have to check the page.
4. **Response targets by priority (SLAs) that pause while On Hold,** with overdue flags in the queue.
5. **Auto-close resolved requests after a set number of days,** performed by a seeded system actor and recorded in History.
6. **Return to Queue, team queues and a dispatcher role** that can assign other agents.
7. **Attachments** with type and size limits, private storage and malware scanning.
8. **Search and Find by Number, more filters (category, priority, several states), sortable columns and saved views.**
9. **Triage edits to category and priority,** recorded in History.
10. **Reports:** volume, time to resolve, reopen rate.
11. **API maturity:** RFC 9457 problem details, `Idempotency-Key`, `ETag` with `If-Match`, and OpenAPI contract tests.
12. **Accessibility:** stacked cards on phones and automated axe checks in CI.
13. **Data protection:** an information risk assessment (uoft.me/Information-Risk-Assessment), a retention schedule, deactivating rather than deleting users, and tamper-evident history (entries signed with Ed25519).
14. **Production hardening:** managed PostgreSQL with least-privilege grants and history triggers, HTTPS with HSTS, a `__Host-` session cookie, PHP 8.4 or later, central logging with alerts, and CSP reporting.
15. **Wider CI:** MySQL and PostgreSQL jobs, a Docker job, browser and mutation testing, and an SBOM.
16. **A French interface.**
17. **U of T or UTSC logos and a self-hosted Trade Gothic Next,** once IITS approves logo use and a font licence allows self-hosting: the interface already uses the U of T colours, and the Content Security Policy allows fonts only from the app itself.
