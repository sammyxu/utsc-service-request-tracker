# F07 | REST API

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Milestones:** M3 | M4 (web 500 page) | M5 (post-Must queue) | **Requirements:** R7.1 to R7.13 | RG.3 | RC.5

> **Settled 2026-12-06:** D-15 (422 for invalid fields) | D-16 (404 for another requester's request) | Q-03 (time box and cut line)

> **Settled 2026-12-07:** Q-01 (the official lifecycle table) | D-05 (the official lifecycle) | D-07 (assigned agent only, plus row 1)

## In Short

- A versioned JSON API under `/api/v1` lets a client get a token, list, view and create requests, assign one to themselves, change its state, read its history and revoke the token. Every response is JSON.
- Authentication is Sanctum bearer tokens only (8-hour expiry, `srt_` prefix, revocable); a browser session never authenticates the API.
- 404 if you cannot see the request, 403 if you may not do that, 409 if its state forbids it; 422 for invalid fields, 400 for malformed input. One error envelope; a 500 is always generic.
- API and web share the same validation rules and messages, policy and actions (R7.10); the web Form Requests extend the API's and add only their redirects, and `App\Support\AvailableActions` gives both channels their `actions` ([Validation Rules and Messages](../plans-and-milestones/04-api-design.md#validation-rules-and-messages)). The README API Reference is the Must documentation; `/meta` and the OpenAPI file, both post-Must queue items, were built on 2026-12-07.
- The full contract lives in [API Design](../plans-and-milestones/04-api-design.md).

## The Brief Says

> 7 | REST API | JSON endpoints that let a client at least list, view, create and change the state of requests, with appropriate HTTP methods and status codes (for example 200, 201, 400, 401, 403, 404). Document the endpoints in your README (or include an OpenAPI file or Postman collection).

The introduction asks for "a REST API" (RG.3), and feature 4's "assign a request to themselves" adds the assignment endpoint (R7.9). RC.5 is a project constraint (Not Required by the Brief): "unexpected failures show a generic message plus a correlation ID; details go only to server logs".

## What It Means

- **"At least list, view, create and change the state"** is a floor. The plan adds Assign to Me and Take Over (an agent must hold a request before changing it, D-07, or take it by starting work while it is unassigned), the history endpoint, token issue and revoke, and `/me` and `/meta`.
- **"Appropriate HTTP methods":** a state change is a command checked against the lifecycle and recorded in History, so it is a POST to `/transitions`; assigning yourself is an idempotent PUT. No PATCH, no request deletion (A-05).
- **"Status codes (for example ...)":** examples, not a complete list; each of the six is documented and tested, and A-15 states the choices (D-15, D-16, D-17).
- **"Document the endpoints":** the README API Reference is primary (D-27); the OpenAPI 3.1 file is a Should, and Postman imports it, so there is no Postman collection.
- **Not included:** refresh tokens, OAuth, CORS (A-19), webhooks, client-chosen sort, RFC 9457, `Idempotency-Key` and `ETag` (Stretch). The web UI never calls the API (D-03).

## User Stories

- As an API client, I want to exchange a demo account's email and password for a bearer token, so that I can call the API without a browser.
- As an API client, I want to list and view the requests I may see, with their history and my available actions, so that I know what to do next.
- As a requester, I want to create a request through the API and get its URL back, so that a script can follow it.
- As an agent, I want to assign a request to myself and change its state through the API, so that I can work requests from a tool.
- As an API client, I want one documented JSON error shape with stable codes, so that I can integrate without reading the code.

## Requirements and Acceptance Criteria

Types: E explicit | I implicit | S suggested | RC project constraint. Criteria are verbatim from the catalogue in the [Requirements Review](../plans-and-milestones/01-requirements-review.md).

| ID | Source (Verbatim) | Type | Acceptance Criterion | Tests |
|---|---|---|---|---|
| RG.3 | "a REST API" | E | With a valid token, the documented `/api/v1` endpoints return JSON resources with REST semantics; detail in R7. | T-110 |
| R7.1 | "JSON endpoints" | E | Every `/api/*` response, success or error, with or without `Accept: application/json`, is JSON; never HTML or a redirect to Sign In. | T-110, T-111, T-121, T-123 |
| R7.2 | "list" | E | `GET /api/v1/requests` returns 200 with the caller's visible requests, paginated and filterable by state. | T-085 |
| R7.3 | "view" | E | `GET /api/v1/requests/{id}` returns 200 with the display fields, description, category, `actions` and `history`; 404 when missing or invisible. | T-003, T-051, T-113, T-119, T-120 |
| R7.4 | "create" | E | `POST /api/v1/requests` by a requester returns 201 with `Location`; 422 invalid input; 401 without a token; 403 for an agent. | T-050, T-051 |
| R7.5 | "change the state of requests" | E | `POST /api/v1/requests/{id}/transitions` with `to_state`, `note`, `expected_state` returns 200 with the updated request; 401, 403, 404, 409 and 422 as documented. | T-020 |
| R7.6 | "appropriate HTTP methods" | E | GET reads with no side effects; POST creates and changes state; PUT assigns (idempotent); DELETE revokes a token; unsupported methods return 405 with `Allow`. | T-041, T-078, T-112 |
| R7.7 | "status codes (for example 200, 201, 400, 401, 403, 404)" | E | Each of the six example codes appears in at least one documented, tested case; 204, 405, 409, 413, 422, 429, 500 and 503 are documented where used. | T-030, T-062, T-073, T-088, T-112, T-114 |
| R7.8 | "Document the endpoints in your README (or include an OpenAPI file or Postman collection)" | E | README API Reference (authentication, endpoint table with who and codes, codes and labels, status-code table, curl walkthrough). `docs/api/openapi.yaml` (OpenAPI 3.1) is S, in the post-Must queue. | T-167 |
| R7.9 | "assign ... to themselves" (feature 4) | I | `PUT /api/v1/requests/{id}/assignee` assigns the caller: 200 (also when already theirs, with no change); 401; 403 for requesters; 404; 409 `already_assigned` or `request_in_final_state`. | T-040 |
| R7.10 | (parity) | I | API authorization and rules equal the UI's, because both call the same policy and actions, through Form Requests with the same rules and messages (the web classes extend the shared ones and add only their redirects; see 04). | T-173 |
| R7.11 | (error format) | I | All API errors share one JSON envelope (`message`, `code`, `correlation_id`; `errors` for validation; extensions for conflicts); 500 responses are generic. | T-062, T-114, T-115, T-117, T-122 |
| R7.12 | (tokens) | I | `POST /api/v1/tokens` issues an 8-hour token (201); `DELETE /api/v1/tokens/current` revokes it (204); both documented. | T-070, T-075, T-078 |
| R7.13 | (convenience) | S | `GET /api/v1/me` returns the current user and role; `GET /api/v1/meta` returns states, lifecycle rules, categories, priorities and roles. | T-076, T-079 |
| RC.5 | "unexpected failures show a generic message plus a correlation ID; details go only to server logs" | RC | Web 500 page and API 500 JSON are generic and carry the correlation ID, whatever `APP_DEBUG` says; the log line carries the same ID and the stack trace. | T-034, T-115, T-116, T-117, T-118, T-152 |

**Given, When, Then:**

- **R7.3 (brief test T-003):** Given Riley Requester's request, when Robin Requester calls `GET /api/v1/requests/{id}` for it, then the response is 404 `request_not_found` ("Request not found."), equal to Robin's response for a missing id apart from `correlation_id`; Robin's history, transition and assignment calls get 404 and change nothing.
- **R7.11 and RC.5:** Given `APP_DEBUG=true`, when an unexpected exception occurs, then the response is 500 `server_error` with the generic message and the correlation ID, and no message, class, SQL, path or trace; the log record carries the same ID (T-117).

## Rules and Behaviour

- **Tokens (D-14):** `Authorization: Bearer <token>` only (Sanctum `guard` `[]`, no `statefulApi()`). Issuance uses `Auth::guard('web')->validate()` (timeboxed) and returns the plaintext once (`Cache-Control: no-store, private`); tokens expire after 480 minutes, with no refresh tokens and a daily `sanctum:prune-expired --hours=24`. Authorization reads the current role on every call.
- **Throttling:** `sign-in` on token issuance (5 per minute per email and IP, 20 per minute per IP); `api` elsewhere (60 per minute per user); keys are HMAC-SHA-256 digests (A-20).
- **Visibility before permission (D-16):** the route binding resolves `{serviceRequest}` through `visibleTo`, so an invisible request is 404 on every endpoint; 403 is for visible requests the role or assignment does not allow.
- **First failure wins:** 400 `malformed_json` → 401 → 429 → 404 → 403 → 422 → domain checks (lifecycle before role) → 2xx.
- **Domain:** transitions follow `Lifecycle::rules()`; the assignee is always the caller (Take Over needs `take_over_from`); each command is one transaction with a compare-and-swap and an append-only history entry per change (Start Work on an unassigned request records the assignment, then the state change). Home: [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md); see [F04](F04-work-a-request.md), [F05](F05-lifecycle-rules.md), [F06](F06-history.md).
- **Correlation ID (RC.5, D-19):** a ULID in `X-Correlation-ID` on every response and `correlation_id` in errors; inbound values are ignored; logs carry the ID and stack trace, never bodies, passwords, tokens or emails. Home: [Security and Privacy Design](../plans-and-milestones/05-security-and-privacy-design.md).

## Screens and Copy

The API has no screens. Its reader-facing surface is the README API Reference: Authentication | Endpoints | Codes and Labels | Status Codes | Errors | Curl Walkthrough.

- **Endpoints:** Who values "Anyone", "Signed In", "Requester", "Agent", "Owner or Agent" and "Per the Lifecycle", between `<!-- api-endpoints:start -->` and `<!-- api-endpoints:end -->` (T-167), with the note "URLs use the numeric id, not the number: SR-0019 is /api/v1/requests/19."
- **Status Codes:** the table plus four explanations, such as "Why 404 and Not 403 for Another Requester's Request?" (README plan: [Project Plan](../plans-and-milestones/02-project-plan.md)).
- **Curl Walkthrough:** 13 steps on fresh seeds, one of them a Start Work that also assigns the request; home in [API Design](../plans-and-milestones/04-api-design.md).
- **Web counterparts:** the S8 500 page ("Something Went Wrong", "Reference: :reference | :time") is RC.5's web half ([S8 Error Pages](../wireframes/S8-error-pages.md)).

## API

The base path is `/api/v1`, and every response is JSON. The ten endpoints group as tokens (issue and revoke) | requests (list, view, create) | history | assignee | transitions | me and meta; tokens last 8 hours and travel as bearer tokens. The endpoint table, with methods, who may call, success codes and error codes, is in [API Design](../plans-and-milestones/04-api-design.md#endpoints), which is the home.

Endpoints are Must except `GET /api/v1/me` and `GET /api/v1/meta`, which are Should (`meta` in the post-Must queue). Routes name the parameter `{serviceRequest}` (digits only), so `/api/v1/requests/abc` is 404 `not_found`; HEAD works on every GET; other methods, a plain `OPTIONS` included, get 405 with `Allow`. Middleware: `throttle:sign-in` on token issuance, `auth:sanctum` and `throttle:api` elsewhere. Any other 4xx is `http_error`; outside `local` and `testing`, a call naming any host other than `APP_URL`'s (or a subdomain of it) is a 400 `http_error`, `/up` included (SD-27, T-178). Bodies, envelope, precedence, representation, filters and headers: [API Design](../plans-and-milestones/04-api-design.md).

**OpenAPI file (post-Must queue; built 2026-12-07):** `docs/api/openapi.yaml` (`openapi: 3.1.0`; `State` described as "Lifecycle state code, from the brief's lifecycle table; `closed` is final."), linted with `npx @redocly/cli lint docs/api/openapi.yaml`, which passes with one expected warning, `no-server-example.com` ([Documentation Deliverables](../plans-and-milestones/04-api-design.md#documentation-deliverables)).

## Data

`personal_access_tokens` (SHA-256 digests, `expires_at` 8 hours ahead), `users` (credentials, summaries), `service_requests` (read through `visibleTo`, written only by the three actions), `history_entries` (appended in the same transaction) and `cache` (rate limiter). Home: [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md); see [F08](F08-database.md).

## Validation and Errors

Body field rules and 422 messages belong to [F02](F02-submit-a-request.md), [F04](F04-work-a-request.md) and [F05](F05-lifecycle-rules.md) (with the 409 and domain 403 messages); token fields reuse the Sign In rules ([F01](F01-sign-in-and-roles.md)). Home: [API Design](../plans-and-milestones/04-api-design.md).

| Code | Message (Verbatim) |
|---|---|
| 422 `validation_failed` | "1 field is invalid: :list." or ":count fields are invalid: :list." |
| 400 `invalid_query_parameter` | "1 query parameter is invalid: :list." or ":count query parameters are invalid: :list."; per parameter "Choose a valid assignment filter: me \| unassigned." \| "Page must be a whole number of 1 or more." \| "Per page must be a whole number from 1 to 100." |
| 400 `malformed_json` | "The request body is not valid JSON." \| "The request body must be a JSON object." \| "The request body looks like JSON, but the Content-Type header is not application/json. Send it with Content-Type: application/json." |
| 401 `unauthenticated` | "Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens." |
| 401 `invalid_credentials` | "Your email address or password is incorrect." |
| 404 `request_not_found` \| `not_found` | "Request not found." \| "No API endpoint exists at this URL." |
| 405 `method_not_allowed` | "The :method method is not allowed here. Allowed methods: :allowed." (`PUT` or `PATCH` on a request adds the transitions hint) |
| 413 `payload_too_large` | "The request body is too large." |
| 429 `rate_limited` | "Too many requests. Try again in :seconds seconds." (token issuance: "Too many sign-in attempts. Try again in :seconds seconds.") |
| 500 `server_error` | "Something went wrong on our side. Try again in a few minutes. If it keeps happening, contact IT support and quote reference :reference." |
| 503 `service_unavailable` | "The tracker is down for maintenance. Try again in a few minutes." |
| Other 4xx `http_error` | "The request could not be completed (:status :reason)." |

The `state` parameter's message lists the five state codes (D-05): "Choose a valid state: new | in_progress | on_hold | resolved | closed."

## Edge Cases

| Case | Expected | Tests |
|---|---|---|
| No token and `Accept: */*` | JSON 401, never a redirect | T-110 |
| JSON body without `Content-Type: application/json` (curl `-d` alone) | 400 `malformed_json` naming the header | T-062 |
| An empty body, or an empty JSON array `[]`, sent as JSON | Read as `{}`, so validation answers (422 for a create with no fields), never 400 | T-062 |
| `/api/v1/requests/abc`, or an out-of-range id | 404, never 500: `not_found` for `abc` (no route matches), `request_not_found` for digits that name no request | T-112, T-113 |
| A plain `OPTIONS` on a known URL | 405 `method_not_allowed` with `Allow`; a CORS preflight gets 204 with no `Access-Control-Allow-Origin` | T-112 |
| Another requester's request, on any endpoint | 404 as for a missing id; nothing changes | T-003, T-024 |
| `?state=done` or `?state[]=new` | 400 `invalid_query_parameter`, never 500 | T-088 |
| Server-set fields, or scope-widening parameters | Ignored | T-052, T-089 |
| `PUT` or `PATCH` on a request | 405, `Allow: GET, HEAD`, transitions hint | T-112 |
| A session cookie, or a revoked, expired or garbage token | 401 | T-074, T-123 |
| Sixth token request in a minute | 429 with `Retry-After` | T-072 |
| A body larger than PHP's `post_max_size` | 413 `payload_too_large` before the body is read; nothing written | T-114 |
| `php artisan down` | 503 `service_unavailable` on every call (no `Retry-After` without `--retry`); `/up` keeps answering | T-114 |
| A `Host` other than `APP_URL`'s host or a subdomain, outside `local` and `testing` | 400 `http_error`, `/up` included; the host appears nowhere in the answer | T-178 |

## Tests

Home: [Test Strategy](../plans-and-milestones/06-test-strategy.md). The brief's mandatory test T-003 belongs here; brief tests T-001 and T-002 ([F09](F09-automated-tests.md)) also run over `/transitions`.

| ID | Layer | Intent | Tier | Milestone |
|---|---|---|---|---|
| T-003 | API | **Brief test:** another requester's request is 404, as for a missing id | Must | M3 |
| T-020 | API | Transition matrix over HTTP: allowed → 200; the other role's pairs → 403; others → 409, nothing written | Must | M3 |
| T-030 | API | Combined errors follow the documented precedence | Should | M3 |
| T-034 | INT | A failing history insert rolls the change back | Should | M1 |
| T-040 | API | Assign to Me: 200, `assigned_at` set, `assignee_changed` entry | Must | M3 |
| T-041 | API | Assigning yourself again: 200, no change | Should | M3 |
| T-050 | API | Create: 201, `Location`, New, one `created` entry | Must | M3 |
| T-051 | API | View returns every display field, `actions` and `history` | Must | M3 |
| T-062 | API | Bad, non-object or unlabelled JSON → 400 `malformed_json` | Must | M3 |
| T-070 | API | Token issuance: 201, Bearer, `expires_at` about 8 hours ahead | Must | M3 |
| T-073 | API | No token → 401 with `WWW-Authenticate: Bearer`, every endpoint | Must | M3 |
| T-075 | INT | Tokens are stored as digests | Could | M3 |
| T-076 | API | `/me` returns id, name, email, role and role label | Should | M3 |
| T-078 | API | Revoke → 204; the token then gets 401 | Must | M3 |
| T-079 | API | `/meta` rules equal the fixture | Should | M5 |
| T-195 | API | Start Work on an unassigned request assigns it: two entries | Must | M3 |
| T-085 | API | A requester's list holds only their own requests | Must | M3 |
| T-088 | API | Invalid state filters → 400 `invalid_query_parameter`, never 500 | Must | M3 |
| T-110 | API | An `Accept: */*` client gets a JSON 401, not a redirect | Must | M3 |
| T-111 | API | The same client gets a JSON 422, not a redirect | Must | M3 |
| T-112 | API | Unknown route → 404 `not_found`; wrong method → 405 with `Allow` | Must | M3 |
| T-113 | API | Non-numeric and out-of-range ids → 404, never 500 | Should | M3 |
| T-114 | API | One envelope for 400, 401, 403, 404, 405, 409, 413, 422, 429, 503 and any other 4xx (`http_error`); the 413 writes nothing, and the 503 (`php artisan down`) leaves `/up` answering | Must | M3 |
| T-115 | API | `X-Correlation-ID` on every response, repeated in errors | Must | M3 |
| T-116 | API | Inbound correlation headers are replaced | Should | M3 |
| T-117 | API | Generic 500 with `APP_DEBUG=true`; the log has the ID, no body, password, token, email or note | Must | M3 |
| T-118 | API | No debug keys in 404, 409 and 422 bodies | Should | M3 |
| T-119 | API | No `password`, `remember_token` or hashes; `email` for agents only | Must | M3 |
| T-120 | API | Timestamps are UTC with `Z` | Should | M3 |
| T-121 | API | JSON content type, `nosniff`, closed CORS | Could | M5 |
| T-122 | API | The `api` limiter's 429 envelope with `Retry-After` | Could | M3 |
| T-123 | API | A signed-in web session gets 401 from the API | Should | M3 |
| T-152 | WEB | Generic 404 and 500 pages; the 500 page shows the reference | Should | M4 |
| T-167 | DOC | The README endpoint table equals the `api/*` routes | Must | M3 |
| T-173 | STATIC | Route and arch audit: no `DB` in controllers, auth, `serviceRequest` | Should | M1 |

## Open Questions and Assumptions

Sam settled these questions on 2026-12-06, and Q-01 and Q-05 again on 2026-12-07 with the official table; details are in the [Requirements Review](../plans-and-milestones/01-requirements-review.md).

| ID | Effect on F07 |
|---|---|
| Q-01 (answered 2026-12-07: the official table) | The rules behind `/transitions`, `actions`, `/meta` and the walkthrough follow it; no route or controller depends on it |
| Q-03 (answered 2026-12-06: about 30 hours or more) | Only if the build runs late: the cut line drops OpenAPI, then `/meta`; the under-10-hours cuts to `/me`, `/meta` and `/history` do not apply |
| Q-05 (answered 2026-12-06: assigned agent only) | `not_assignee` stays (D-07); Start Work on an unassigned request assigns the caller (rule 1; `assigns_if_unassigned` in `/meta`) |
| Q-06 (answered 2026-12-06: 422 and 404) | Each is a one-line switch (D-15, D-16; `ApiErrorResponse::VALIDATION_STATUS` for D-15); about 60 assertions follow |
| A-15 | The README states the status-code policy |
| A-19 | Clients are scripts and tools, so CORS stays closed |
| A-20 | Token digests and limiter keys are lookup digests, not password hashing |

## Definition of Done

- [ ] Every Must endpoint works under `/api/v1` with the documented middleware, codes and messages.
- [ ] Every `/api/*` response is JSON, whatever the `Accept` header says.
- [ ] The Must tests above pass, including T-003; 200, 201, 400, 401, 403 and 404 each appear in a passing test.
- [ ] One error envelope everywhere; a 500 stays generic with `APP_DEBUG=true`.
- [ ] The README API Reference is complete, and its endpoint table passes T-167.
- [ ] `composer ci` is green; M3 closes with `feat: add versioned JSON API`.
- [ ] The Curl Walkthrough runs as written on fresh seeds (M6).
- [x] If reached: `/meta` passes T-079, and the OpenAPI file passes the Redocly lint. **Done 2026-12-07:** T-079 is green, and the lint passes with one expected warning, `no-server-example.com`.
