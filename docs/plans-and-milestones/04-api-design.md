# API Design

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Related:** [Domain and Data Design](03-domain-and-data-design.md) | [Security and Privacy Design](05-security-and-privacy-design.md) | [Test Strategy](06-test-strategy.md) | [F07 REST API](../features/F07-rest-api.md)

> **Settled 2026-12-06:** D-15 (422 for invalid fields) | D-16 (404 for another requester's request)

> **Settled 2026-12-07:** Q-01 (the official lifecycle table, supplied by Sam) | D-05 (the official lifecycle) | D-07 (only the assigned agent makes agent changes, plus row 1)

> **Settled 2026-12-08:** pagination links built from the applied filters, web and API ([Filters, Sorting and Pagination](#filters-sorting-and-pagination))

## In Short

- One versioned JSON API at `/api/v1` lists, shows, creates, assigns and changes the state of requests (R7.1 to R7.13). It shares the web UI's validation rules and messages, policy and actions, so every rule is enforced once (D-03).
- Clients use Sanctum bearer tokens from `POST /api/v1/tokens`: 8 hours, revocable with `DELETE /api/v1/tokens/current`. The API never reads session cookies.
- Rule of thumb: 404 if you cannot see the request, 403 if you can see it but may not do that, 409 if its state forbids it. Invalid fields get 422; malformed JSON and bad query parameters get 400. Sam confirmed D-15 and D-16 on 2026-12-06 (Q-06); each is a one-line switch.
- Every error uses one JSON envelope (`message`, `code`, `correlation_id`, plus `errors` or conflict extensions); a 500 is always generic.
- This document also owns the validation rules and messages shared by web and API. Lifecycle-dependent parts (state codes, rejection examples, the Curl Walkthrough) follow the brief's lifecycle table (D-05), which Sam supplied on 2026-12-07 (Q-01).
- Elsewhere: lifecycle, assignment, history and seeds in [Domain and Data Design](03-domain-and-data-design.md); throttling keys, token storage and the correlation ID in [Security and Privacy Design](05-security-and-privacy-design.md); test IDs in [Test Strategy](06-test-strategy.md); acceptance criteria in [F07 REST API](../features/F07-rest-api.md).

## Conventions

These rules apply to every `/api/v1` endpoint (D-14).

| Topic | Rule |
|---|---|
| Base path | `/api/v1` (`bootstrap/app.php` `withRouting(api: ..., apiPrefix: 'api')` plus `Route::prefix('v1')->name('api.v1.')`). |
| Health check | `/up` is the project's own JSON route (`HealthController`, `{"status": "up"}`), because the framework page loads CDN assets that the CSP blocks. |
| Versioning | v1 changes are additive only (clients ignore unknown fields and show `*_label` for unknown codes); a breaking change ships as `/api/v2`. |
| Media type | JSON for every response, success or error (`application/json`), whatever the `Accept` header says. |
| Request bodies | JSON (`Content-Type: application/json`). An empty body means `{}`, and so does an empty JSON array, `[]`: PHP's `json_encode([])` writes an empty payload that way, and Laravel's test client sends `[]` on every `getJson()`, `putJson()` or `deleteJson()` without data. Any other array is not an object and gets 400 `malformed_json`. A body that looks like JSON (starts with `{` or `[`) but arrives without that header gets 400 `malformed_json` naming the header (curl's `-d` alone sends a form body). |
| Envelope | Success bodies are `{"data": ...}`; collections add `links` and `meta`; errors are top-level ([Error Envelope](#error-envelope)); 204 has no body. |
| Names | Keys are snake_case. Every key is always present (null when empty), except `email` on user summaries, which appears only for agent callers. |
| Codes and labels | States, categories and priorities travel as codes with a read-only `*_label` beside them (`"category": "account_access"`, `"category_label": "Account & Access"`). `role`, `actor_role` and `event` travel as codes only, except `role_label` on the current user (`/me` and token responses). |
| Identifiers | Integer `id` in URLs; `number` ("SR-0042") is display-only. |
| Timestamps | UTC ISO 8601 with seconds and `Z`, for example `"2026-12-06T19:30:00Z"`. Null dates are `null`, and the keys are always present. Time rules are in [Domain and Data Design](03-domain-and-data-design.md#identifiers-and-dates). |
| Text | Plain text, trimmed, never HTML; clients escape it; line breaks kept. |
| Input fields | Only documented fields are read (`$request->validated()`). Undocumented and server-set fields (`state`, `requester_id`, `assigned_agent_id`, `number`, `id`, `created_at`, `agent_id`) are ignored. |
| Methods | GET (and HEAD) read without side effects; POST creates a request, issues a token or performs a transition; PUT sets the assignee (idempotent); DELETE revokes a token. No PATCH and no request deletion. A plain `OPTIONS` on a known `/api/v1` URL is 405 `method_not_allowed` with `Allow`, like any other unsupported method (`RejectApiOptions`, appended to the global middleware after `HandleCors`); a CORS preflight is answered by `HandleCors` instead: 204 with no `Access-Control-Allow-Origin`, because CORS is closed (SD-19). |
| JSON encoding | `JSON_UNESCAPED_SLASHES \| JSON_UNESCAPED_UNICODE`. |

### Codes and Labels

The `state` and `action` rows come from the lifecycle (D-05). The API accepts codes only, so a label such as "Account & Access" in a request body is rejected with 422.

| Field | Codes (Labels) |
|---|---|
| `category` | `hardware` (Hardware) \| `software` (Software) \| `account_access` (Account & Access) \| `network` (Network) \| `other` (Other) |
| `priority` | `low` (Low) \| `medium` (Medium) \| `high` (High) |
| `role`, `actor_role` | `requester` (Requester) \| `agent` (Agent); the label appears only as `role_label` on `/me` and token responses |
| `state` | `new` (New) \| `in_progress` (In Progress) \| `on_hold` (On Hold) \| `resolved` (Resolved) \| `closed` (Closed, final) |
| `event` | `created` \| `assignee_changed` \| `state_changed` (codes only) |
| `action` | `start` \| `hold` \| `resume` \| `resolve` \| `close` \| `reopen` (the rule's button label travels as `label`, for example "Put on Hold") |

## Authentication

Every endpoint except `POST /api/v1/tokens` needs a Sanctum bearer token (RG.8). The browser UI uses the `web` session, never tokens, and a web session never authenticates the API (SD-18).

| Topic | Rule |
|---|---|
| Mechanism | Laravel Sanctum 4.5 personal access tokens, bearer only: `Authorization: Bearer <token>`. `User` uses `HasApiTokens`. |
| Sanctum configuration | `config/sanctum.php` sets `'guard' => []` (no session fallback on the API), `'expiration' => (int) env('SANCTUM_EXPIRATION', 480)` and `'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'srt_')`; `statefulApi()` is not called. |
| Token format | The token's id, a `\|`, then a secret that starts with the `srt_` prefix (`5\|srt_...`), so a leaked token is easy to spot in a scan. Clients send the whole string. |
| Abilities | `['*']`; authorization reads the user's current role on every request. |
| Expiry | Tokens expire after 480 minutes (8 hours). No refresh tokens. |
| Revocation | `DELETE /api/v1/tokens/current` revokes the calling token (204), after which it returns 401. |
| Pruning | `php artisan sanctum:prune-expired --hours=24` is scheduled daily in `routes/console.php`. |
| Storage | The plaintext token appears only in the issuance response (`Cache-Control: no-store, private`); Sanctum stores its SHA-256 digest (A-20). |

### Issuing a Token

`POST /api/v1/tokens` takes `email` (required, trimmed and lowercased, up to 254 characters), `password` (required, never trimmed or logged) and `device_name` (optional, up to 100 characters, default `api-client`). The controller calls `Auth::guard('web')->validate($credentials)` (timeboxed; `auth.timebox_duration` raised to `400000` µs because Argon2id verification measured about 160 ms), then `getLastAttempted()->createToken($deviceName, ['*'], now()->addMinutes(config('sanctum.expiration')))`. Never a hand-written `Hash::check()`.

Response 201:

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

Unknown email and wrong password return the identical 401 `invalid_credentials`; shape errors return 422 (messages under [Sign In and Token Issuance](#sign-in-and-token-issuance)).

### Throttling

Limiters are defined with `RateLimiter::for` in `AppServiceProvider`; Laravel 13 defines no `api` limiter by default.

| Limiter | Applies To | Limits | Key |
|---|---|---|---|
| `sign-in` | `POST /api/v1/tokens` and web `POST /sign-in` | 5 per minute, and 20 per minute | HMAC-SHA-256 digest (`LimiterKey`) of the lowercased email (empty when it is not a string) plus IP; digest of the IP alone |
| `api` | Every other `/api/v1` route | 60 per minute | User id (IP digest when unauthenticated) |

`ThrottleRequests::shouldHashKeys(false)` switches off Laravel's MD5 hashing of named-limiter keys. The keys are already HMAC-SHA-256 digests, so the cache table holds no plain email or IP addresses (SD-04 and SD-29 in [Security and Privacy Design](05-security-and-privacy-design.md)).

### Production Sign-In (Named, Not Built)

UTORid sign-in via Shibboleth (SAML) creates the same web session. API clients would use Microsoft Entra ID (OIDC) tokens or tokens issued only after SSO sign-in, and the password-for-token endpoint is turned off (`AUTH_MODE`, SD-31).

## Endpoints

| Method | Path | Purpose | Who | Success | Error Codes (Besides 429, 500, 503) | Tier |
|---|---|---|---|---|---|---|
| POST | `/api/v1/tokens` | Exchange email and password for a token | Anyone | 201 | 400 `malformed_json`, 401 `invalid_credentials`, 422 `validation_failed` | Must |
| DELETE | `/api/v1/tokens/current` | Revoke the token used on this call | Signed In | 204 | 401 | Must |
| GET | `/api/v1/me` | Current user and role | Signed In | 200 | 401 | Should |
| GET | `/api/v1/meta` | States, lifecycle rules, categories, priorities, roles | Signed In | 200 | 401 | Should (post-Must queue) |
| GET | `/api/v1/requests` | List visible requests (requesters: own; agents: all) | Signed In | 200 | 400 `invalid_query_parameter`, 401 | Must |
| POST | `/api/v1/requests` | Submit a request | Requester | 201 + `Location` | 400 `malformed_json`, 401, 403 `forbidden`, 422 `validation_failed` | Must |
| GET | `/api/v1/requests/{id}` | One request with `actions` and `history` | Owner or Agent | 200 | 401, 404 `request_not_found` | Must |
| GET | `/api/v1/requests/{id}/history` | History entries only, oldest first | Owner or Agent | 200 | 401, 404 `request_not_found` | Must |
| PUT | `/api/v1/requests/{id}/assignee` | Assign to Me, or Take Over with `take_over_from` | Agent | 200 | 400, 401, 403 `forbidden`, 404, 409 `already_assigned` \| `request_in_final_state`, 422 | Must |
| POST | `/api/v1/requests/{id}/transitions` | Move the request to another state | Per the Lifecycle | 200 | 400, 401, 403 `forbidden` \| `not_assignee`, 404, 409 `invalid_transition` \| `stale_state`, 422 | Must |

- **Who:** "Per the Lifecycle" means the transition rules decide who may make each change (rules in [Domain and Data Design](03-domain-and-data-design.md#transition-rules)). Any known URL can also return 405, and any body endpoint 413 ([Status-Code Policy](#status-code-policy)).
- **Single-request responses:** create, assign and transition return the full request with `history` and fresh `actions` ([Request Representation](#request-representation)). `GET .../history` returns the entries alone, unpaginated, oldest first.
- **Path parameter:** `{id}` is documentation notation. In `routes/api.php` and `routes/web.php` the parameter is always `{serviceRequest}` (D-11), so the global `Route::pattern('serviceRequest', '[0-9]+')` and the visibility binding `Route::bind('serviceRequest', ...)` through `visibleTo` (SD-07) cover every endpoint. No route declares `{id}`, and no controller calls `ServiceRequest::find()`, `findOrFail()` or `where('id', ...)`. The OpenAPI file names the path parameter `id`. `/api/v1/requests/abc` matches no route and returns 404 `not_found`. HEAD works on every GET.
- **Route middleware:** `throttle:sign-in` on token issuance; `auth:sanctum` and `throttle:api` on everything else in v1. The three GET request routes also ask the policy through `can:` middleware (SD-09): `can:viewAny,App\Models\ServiceRequest` on the list, and `can:view,serviceRequest` on one request and on its history; the routes with a body ask it in their Form Request's `authorize()`. `ForceJsonResponse` and `RejectMalformedJson` are prepended to the `api` group; `RejectApiOptions` runs globally, after `HandleCors` (see Methods under [Conventions](#conventions)).
- **Route names:** `api.v1.tokens.store` | `api.v1.tokens.destroy` | `api.v1.me.show` | `api.v1.meta.show` | `api.v1.requests.index` | `api.v1.requests.store` | `api.v1.requests.show` | `api.v1.requests.history.index` | `api.v1.requests.assignee.update` | `api.v1.requests.transitions.store`. The 404 renderer depends on the prefix: under `api.v1.requests.` a 404 is `request_not_found`, anywhere else `not_found` ([Security and Privacy Design](05-security-and-privacy-design.md#error-handling-and-the-correlation-id)).

### Request Bodies

Only these fields are read. Exact rules and messages are under [Validation Rules and Messages](#validation-rules-and-messages); the token body is under [Issuing a Token](#issuing-a-token).

| Endpoint | Field | Rule |
|---|---|---|
| `POST /requests` | `title` | Required string, 5 to 120 characters after trimming, no control characters |
| | `description` | Required string, 10 to 5,000 characters, tab and line breaks allowed, CRLF normalized to LF |
| | `category` | Required, a category code |
| | `priority` | Required, a priority code (no default) |
| `PUT /requests/{id}/assignee` | `take_over_from` | Optional whole number: the id of the agent you are taking over from (a JSON `true` is refused, never read as 1) |
| | `note` | Optional string, up to 2,000 characters, CRLF normalized to LF, recorded on the `assignee_changed` entry |
| `POST /requests/{id}/transitions` | `to_state` | Required, a state code |
| | `note` | Optional string, up to 2,000 characters, CRLF normalized to LF; required when the matching rule says so; `""` becomes null |
| | `expected_state` | Optional state code: the state the client last saw (concurrency guard) |

The assigned agent set by `PUT .../assignee` is always the caller: there is no way to assign another agent or to unassign in v1, and an `agent_id` field is ignored. The full list of assignment outcomes, in order, is in [Assignment Rules](03-domain-and-data-design.md#assignment-rules).

### The /me and /meta Endpoints

`GET /api/v1/me` returns `{"data": {"id", "name", "email", "role", "role_label"}}`, the same user object as the token response. For Avery Agent:

```json
{"data": {"id": 3, "name": "Avery Agent", "email": "avery.agent@example.com", "role": "agent", "role_label": "Agent"}}
```

`GET /api/v1/meta` returns `{"data": {"states": [{"code", "label", "final"}], "transitions": [{"from_state", "to_state", "role", "action", "label", "note_required", "assigned_agent_only", "assigns_if_unassigned"}], "categories": [{"code", "label"}], "priorities": [{"code", "label"}], "roles": [{"code", "label"}]}}`, all built from the enums and `Lifecycle::rules()` (`MetaController` and `MetaResource`). The reply is the same for every caller. Its shape is fixed; its states and transitions follow whichever lifecycle is in force.

### Method Not Allowed (405)

Every 405 carries an `Allow` header. The documented cases:

| Path | Methods That Get 405 | `Allow` |
|---|---|---|
| `/api/v1/requests/{id}` | `PUT`, `PATCH`, `DELETE` | `GET, HEAD` |
| `/api/v1/requests/{id}/transitions` | `GET` | `POST` |
| `/api/v1/requests/{id}/assignee` | `GET`, `POST`, `DELETE` | `PUT` |
| `/api/v1/requests/{id}/history` | `POST`, `PUT`, `PATCH`, `DELETE` | `GET, HEAD` |
| `/api/v1/requests` | `PUT`, `PATCH`, `DELETE` | `GET, HEAD, POST` |
| `/api/v1/tokens` | `GET`, `PUT`, `PATCH`, `DELETE` | `POST` |
| `/api/v1/tokens/current` | `GET`, `POST`, `PUT`, `PATCH` | `DELETE` |
| `/api/v1/me` | `POST`, `PUT`, `PATCH`, `DELETE` | `GET, HEAD` |

A plain `OPTIONS` on any of these URLs also gets 405 with the same `Allow`; a CORS preflight does not (see Methods under [Conventions](#conventions)). For `PUT` and `PATCH` on `/requests/{id}`, the message adds "To change a request's state, send POST /api/v1/requests/{id}/transitions." (with the real id).

## Status-Code Policy

| Status | Meaning in This API | Codes | Where |
|---|---|---|---|
| 200 | Read succeeded, or a state or assignment change succeeded (including an assignment no-op) | | GET endpoints, `PUT .../assignee`, `POST .../transitions` |
| 201 | A resource was created | | `POST /requests` (with `Location`), `POST /tokens` |
| 204 | Revoked; no body | | `DELETE /tokens/current` |
| 400 | The HTTP request itself is malformed (including a JSON-looking body sent without `Content-Type: application/json`), or, outside `local` and `testing`, its `Host` is neither `APP_URL`'s host nor a subdomain of it (SD-27) | `malformed_json`, `invalid_query_parameter`; `http_error` for an untrusted host | Any body endpoint; `GET /requests`; any URL, `/up` included, for an untrusted host |
| 401 | Not authenticated, or wrong credentials at token issuance | `unauthenticated`, `invalid_credentials` | Every protected endpoint; `POST /tokens` |
| 403 | The request is visible, but your role or assignment does not allow this action | `forbidden`, `not_assignee` | Create, assign, transition |
| 404 | No such route, or no request you can see (missing and someone else's look identical) | `not_found`, `request_not_found` | Any |
| 405 | Known URL, unsupported method, a plain `OPTIONS` included (`Allow` header) | `method_not_allowed` | Any |
| 409 | The body is valid, but the request's current state forbids it | `invalid_transition`, `stale_state`, `already_assigned`, `request_in_final_state` | Assign, transition |
| 413 | Body larger than the server accepts | `payload_too_large` | Any body endpoint |
| 422 | Body fields are invalid (one constant switches this to 400, D-15) | `validation_failed` | Create, assign, transition, token |
| 429 | Throttled (`Retry-After`) | `rate_limited` | Any; strictest on `POST /tokens` |
| 500 | Unexpected failure; generic message with the correlation ID | `server_error` | Any |
| 503 | Maintenance mode (`php artisan down`) | `service_unavailable` | Any |

Any other 4xx `HttpException` keeps its status and uses code `http_error` with "The request could not be completed (:status :reason).", where `:reason` is the status's standard name (for example "The request could not be completed (410 Gone)."). Any other 5xx keeps its status with code `server_error` and the generic 500 message, and is reported under its `correlation_id`, so the reference its message quotes matches a log line; 503 alone has its own code and is not reported ([Error Handling](05-security-and-privacy-design.md#error-handling-and-the-correlation-id)). A 403 that carries no policy message (for example `abort(403)`, or Laravel's default "This action is unauthorized.") gets "Your account does not have permission to do this." Not used: 406, 412, 415, 428 and 419 (419 is web-only; see [S8 Error Pages](../wireframes/S8-error-pages.md)).

Sam confirmed two choices here on 2026-12-06 (Q-06): 422 rather than 400 for invalid fields (D-15) and 404 rather than 403 for another requester's request (D-16). Each is a one-line switch; for D-15 it is the constant `ApiErrorResponse::VALIDATION_STATUS = 422`.

### Rule of Thumb for the README

> "If you cannot see it, you get 404. If you can see it but cannot do that, you get 403. If what you sent is fine but the request's state forbids it, you get 409."

### Questions the README Answers

The README's Status Codes subsection answers four questions. Only the last answer is final copy; the other three are written from the rationale in the [Decisions Register](02-project-plan.md#decisions-register).

| README Question | Answer or Basis |
|---|---|
| "Why 404 and Not 403 for Another Requester's Request?" | D-16: the API never confirms that someone else's request exists (OWASP API1:2023). The 404 is byte-identical to a missing id except `correlation_id`, and one enforcement point (route binding through `visibleTo`) covers every endpoint. |
| "Why 409 for a Disallowed Transition?" | D-17: RFC 9110 "conflict with the current state of the target resource". The body is valid; the request's state forbids the change. |
| "Why 422 for Validation, and When Is It 400?" | D-15: Laravel's default, and RFC 9110 (422 means well-formed content with invalid values). 400 is for malformed JSON, including a JSON body without a JSON `Content-Type`, and for invalid query parameter values. |
| "Why POST to /transitions and PUT for the Assignee?" | Final copy: "A state change is a command checked against the lifecycle and recorded in History, not a field edit, so it is a POST to the request's transitions and returns 200 with the updated request. Assigning yourself is a PUT because doing it twice has the same effect as doing it once." |

## Precedence (First Failure Wins)

The order holds for any lifecycle.

**All endpoints:**

1. 400 `malformed_json` (`RejectMalformedJson`, prepended to the `api` group, so it runs before authentication)
2. 401
3. 429
4. 404 (route binding through `visibleTo`)
5. 403 `forbidden` (the policy: the route's `can:` middleware on the GET request routes, the Form Request's `authorize()` elsewhere)
6. 422 (Form Request `rules()`)
7. Domain checks, below
8. 2xx

**`POST .../transitions` domain checks** (inside `TransitionServiceRequest`, in the transaction):

1. 409 `stale_state` (`expected_state` differs)
2. 409 `invalid_transition` (no rule for the pair in any role, including same state and leaving a final state)
3. 403 `forbidden` (the pair exists, but not for the caller's role)
4. 403 `not_assignee` (agent rule; the request is assigned to another agent, or is unassigned and the rule does not assign it to the caller; D-07). A requester rule on another requester's request is 403 `forbidden` at this step, which HTTP never reaches (the binding answers 404)
5. 422 `validation_failed` on `note` (note required)
6. Compare-and-swap, which also sets the assigned agent when rule 1 assigns an unassigned request (0 rows: 409 `stale_state`)
7. 200

Lifecycle comes before role, so a requester asking Closed to In Progress gets 409 "final state", not 403. Role comes before assignment, so another agent asking Resolved to In Progress gets 403 `forbidden` ("Only the requester can move :number to In Progress."), not `not_assignee`.

**`PUT .../assignee` checks:** 403 `forbidden` (requester) → 422 (`take_over_from`, `note`) → 409 `request_in_final_state` → 200 no-op (already the caller's) → 409 `already_assigned` or 200 (outcomes in [Assignment Rules](03-domain-and-data-design.md#assignment-rules)).

**`POST /tokens`:** 400 → 429 → 422 → 401 `invalid_credentials` → 201.

The sequence diagram of a transition request is in [Request Flow for a Transition](02-project-plan.md#request-flow-for-a-transition). T-030 checks combined errors against this order.

## Error Envelope

Every error response is `application/json` with this shape, built by `App\Http\Responses\ApiErrorResponse` (D-18):

| Member | Presence | Content |
|---|---|---|
| `message` | Always | Sentence case, user-safe, Canadian English; names the request number and state labels where relevant; lists joined with " \| " |
| `code` | Always | Stable snake_case code from `App\Enums\ErrorCode`; what clients switch on |
| `correlation_id` | Always | Same ULID as the `X-Correlation-ID` header and the log context |
| `errors` | 422 and 400 `invalid_query_parameter` only | Map of field or parameter name to a list of messages |
| Extensions | Per code | `current_state`, `requested_state`, `allowed_next_states`, `expected_state`, `assigned_agent`, `allowed_methods`, `retry_after`; `assigned_agent` is `{id, name, role}` without `email`, like history actors |

Never in an error body: exception class names, SQL, file paths, stack traces, `debug` blocks, or anything from a request the caller cannot see. How the correlation ID is generated and logged is in [Security and Privacy Design](05-security-and-privacy-design.md).

### Examples

**400 `malformed_json`**

```json
{"message": "The request body is not valid JSON.", "code": "malformed_json", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

A body that parses but is not an object (a non-empty array, a string, a number, `true`, `false` or `null`) gets "The request body must be a JSON object."; an empty array, `[]`, counts as `{}` (see Request bodies under [Conventions](#conventions)). A body that starts with `{` or `[` but arrives without a JSON `Content-Type` gets "The request body looks like JSON, but the Content-Type header is not application/json. Send it with Content-Type: application/json."

**400 `invalid_query_parameter`**

```json
{"message": "1 query parameter is invalid: state.", "code": "invalid_query_parameter", "errors": {"state": ["Choose a valid state: new | in_progress | on_hold | resolved | closed."]}, "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**401 `unauthenticated`** (header `WWW-Authenticate: Bearer`)

```json
{"message": "Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.", "code": "unauthenticated", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**401 `invalid_credentials`**

```json
{"message": "Your email address or password is incorrect.", "code": "invalid_credentials", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**403 `forbidden`**

```json
{"message": "Only requesters can submit requests.", "code": "forbidden", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**403 `not_assignee`**

```json
{"message": "Only the assigned agent can change the state of SR-0015. It is assigned to Alex Agent. Take it over if you need to work on it.", "code": "not_assignee", "assigned_agent": {"id": 4, "name": "Alex Agent", "role": "agent"}, "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**404 `request_not_found`** (identical for a missing id and another requester's request, apart from `correlation_id`)

```json
{"message": "Request not found.", "code": "request_not_found", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**404 `not_found`**

```json
{"message": "No API endpoint exists at this URL.", "code": "not_found", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**405 `method_not_allowed`** (header `Allow: GET, HEAD`)

```json
{"message": "The DELETE method is not allowed here. Allowed methods: GET | HEAD.", "code": "method_not_allowed", "allowed_methods": ["GET", "HEAD"], "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

For `PUT` or `PATCH` on `/api/v1/requests/12`, the message ends "Allowed methods: GET | HEAD. To change a request's state, send POST /api/v1/requests/12/transitions."

**409 `invalid_transition`**

```json
{"message": "SR-0017 cannot move from New to Closed. Allowed next states: In Progress.", "code": "invalid_transition", "current_state": "new", "requested_state": "closed", "allowed_next_states": ["in_progress"], "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**409 `stale_state`**

```json
{"message": "SR-0012 changed while you were viewing it, so your change was not made. It is now On Hold. Check the latest details, then try again.", "code": "stale_state", "expected_state": "in_progress", "current_state": "on_hold", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**409 `already_assigned`**

```json
{"message": "SR-0015 is already assigned to Alex Agent. Take it over if you need to work on it.", "code": "already_assigned", "assigned_agent": {"id": 4, "name": "Alex Agent", "role": "agent"}, "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**409 `request_in_final_state`**

```json
{"message": "SR-0004 is Closed, a final state, so its assignment cannot change.", "code": "request_in_final_state", "current_state": "closed", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**413 `payload_too_large`**

```json
{"message": "The request body is too large.", "code": "payload_too_large", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**422 `validation_failed`**

```json
{"message": "2 fields are invalid: title | category.", "code": "validation_failed", "errors": {"title": ["Enter a title."], "category": ["Select a valid category: hardware | software | account_access | network | other."]}, "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**429 `rate_limited`** (headers `Retry-After: 42`, `X-RateLimit-Limit`, `X-RateLimit-Remaining`)

```json
{"message": "Too many sign-in attempts. Try again in 42 seconds.", "code": "rate_limited", "retry_after": 42, "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

Other endpoints say "Too many requests. Try again in 42 seconds." Both are pluralized with `trans_choice`: "Try again in 1 second."

**500 `server_error`** (generic whatever `APP_DEBUG` is)

```json
{"message": "Something went wrong on our side. Try again in a few minutes. If it keeps happening, contact IT support and quote reference 01KC2Z8Q4N6V3J5T7W9X1Y2Z3A.", "code": "server_error", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

**503 `service_unavailable`**

```json
{"message": "The tracker is down for maintenance. Try again in a few minutes.", "code": "service_unavailable", "correlation_id": "01KC2Z8Q4N6V3J5T7W9X1Y2Z3A"}
```

## Request Representation

The example follows the seeded story of SR-0012.

`ServiceRequestResource` shapes every request. Single-request responses (view, create, assign, transition) add `history`; list items omit it. Example: `GET /api/v1/requests/12` as Avery Agent, the assigned agent after the Take Over.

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
      {"id": 51, "event": "created", "actor": {"id": 2, "name": "Robin Requester", "role": "requester"}, "actor_role": "requester", "from_state": null, "from_state_label": null, "to_state": "new", "to_state_label": "New", "from_agent": null, "to_agent": null, "note": null, "created_at": "2026-11-28T14:10:00Z"},
      {"id": 52, "event": "assignee_changed", "actor": {"id": 4, "name": "Alex Agent", "role": "agent"}, "actor_role": "agent", "from_state": null, "from_state_label": null, "to_state": null, "to_state_label": null, "from_agent": null, "to_agent": {"id": 4, "name": "Alex Agent", "role": "agent"}, "note": null, "created_at": "2026-11-28T14:30:00Z"},
      {"id": 53, "event": "state_changed", "actor": {"id": 4, "name": "Alex Agent", "role": "agent"}, "actor_role": "agent", "from_state": "new", "from_state_label": "New", "to_state": "in_progress", "to_state_label": "In Progress", "from_agent": null, "to_agent": null, "note": null, "created_at": "2026-11-28T14:40:00Z"},
      {"id": 54, "event": "assignee_changed", "actor": {"id": 3, "name": "Avery Agent", "role": "agent"}, "actor_role": "agent", "from_state": null, "from_state_label": null, "to_state": null, "to_state_label": null, "from_agent": {"id": 4, "name": "Alex Agent", "role": "agent"}, "to_agent": {"id": 3, "name": "Avery Agent", "role": "agent"}, "note": "Taking over while Alex is away this week.", "created_at": "2026-12-04T13:30:00Z"}
    ]
  }
}
```

History ids follow the seed order (SR-0001 to SR-0011 write 50 entries; see [Seed Data](03-domain-and-data-design.md#seed-data)). Timestamps depend on the seeding date; this example assumes seeding on 2026-12-07.

### Field Rules

- `requester` and `assigned_agent` are `UserSummaryResource` objects (`id`, `name`, `role`, plus `email` for agent callers only); `assigned_agent` is null when unassigned. History `actor`, `from_agent` and `to_agent` never carry `email`.
- History entries (`HistoryEntryResource`) are ordered by `created_at`, then `id`; what each event records is in [Event Types](03-domain-and-data-design.md#event-types).
- `actions` is a caller-specific hint computed in memory from the state, the assigned agent, the caller and `Lifecycle::availableTo()`; the server re-checks every call. `assign_to_me` is true when the caller is an agent and the request is unassigned and not final. `take_over` is true when the caller is an agent, another agent holds it and it is not final. `transitions` lists the rules the caller could use now.
- These fields satisfy the brief's "number, title, state, priority, requester, assigned agent and dates".

### Collection Envelope

`GET /api/v1/requests?state=new`, via `ServiceRequestCollection`. Its `paginationInformation()` drops Laravel's HTML-ish `meta.links` and adds `filters`:

```json
{
  "data": [{"id": 20, "number": "SR-0020", "state": "new", "assigned_agent": null}],
  "links": {
    "first": "http://localhost:8000/api/v1/requests?state=new&page=1",
    "last": "http://localhost:8000/api/v1/requests?state=new&page=1",
    "prev": null,
    "next": null
  },
  "meta": {"current_page": 1, "per_page": 15, "from": 1, "to": 4, "total": 4, "last_page": 1, "filters": {"state": "new", "assigned": null}}
}
```

Items are abbreviated here; real items carry every field above except `history`.

## Filters, Sorting and Pagination

| Parameter | Values | Default | Notes |
|---|---|---|---|
| `state` | One state code | All states | Satisfies the brief's "filter by state"; `?state=` (empty) counts as absent |
| `assigned` | `me` \| `unassigned` | Anyone | `me` = assigned to the caller (always empty for requesters); `?assigned=` (empty) counts as absent |
| `page` | Integer of 1 or more | 1 | A page past the end returns 200 with `data: []` and correct `meta`. Any page from `92233720368547758` (`intdiv(PHP_INT_MAX, 100)`) up, written in digits, even one too large for a 64-bit integer, is read as page `92233720368547758`, so its offset cannot overflow: it is past the end of any list, so it gets 200, `data: []` and `meta.current_page` `92233720368547758`, never 400 and never page 1's rows |
| `per_page` | Integer from 1 to 100 | 15 | |

An empty `page` or `per_page` also counts as absent.

- Requesters are scoped to `requester_id = caller` before any filter applies. Filters only narrow: `requester_id` or `assigned_agent_id` parameters are ignored, never widening.
- Invalid values return 400 `invalid_query_parameter` listing every bad parameter; unknown parameter names are ignored.
- A parameter whose value is not a single string (for example `state[]=new`) is invalid: the API returns 400 `invalid_query_parameter` with that parameter's message, and the web ignores it. `ServiceRequestFilters` checks `is_string()` before `tryFrom()`, so arrays never cause a 500.
- Sort is fixed: `updated_at` descending, then `id` descending (stable pagination). A client-chosen `sort` parameter is Stretch.
- Pagination links are built from the applied filters, `ServiceRequestFilters::query()` (which `ListServiceRequests` passes to the paginator's `appends()`), the same source as the web's "Back to Request Queue" link, never from the query string (Sam, 2026-12-08). They carry `state`, then `assigned`, then `per_page` only when the API read a valid one (the default 15 is never added), then `page`, in that order whatever order the address used. So a value the list ignored is never carried into Next or Previous, or into any other link the paginator builds, such as the web's "Go to Page :last": not a requester's `?state` or `?assigned` on the web, an empty value, an invalid web value, an unknown parameter such as `requester_id`, or `per_page` on the web. The API's links keep every applied filter and the `per_page` the call asked for, as in the [Collection Envelope](#collection-envelope) example.
- The web Request Queue uses the same query object (`App\Queries\ListServiceRequests` with `App\Queries\ServiceRequestFilters`) but ignores invalid values instead of failing.

## Standard Headers

| Header | When |
|---|---|
| `X-Correlation-ID` | Every response, web and API, errors included |
| `Content-Type: application/json` | Every API response except 204 |
| `Location` | 201 from `POST /requests` (absolute URL, for example `http://localhost:8000/api/v1/requests/21`) |
| `Allow` | 405 |
| `WWW-Authenticate: Bearer` | API 401 |
| `Retry-After`, `X-RateLimit-Limit`, `X-RateLimit-Remaining` | Throttled routes; `Retry-After` on 429 |
| `Cache-Control: no-store, private` | Token responses (`TokenController` sets `no-store`, and Symfony adds `private`) and every authenticated response (`SecurityHeaders`) |
| Security headers | SD-15 in [Security and Privacy Design](05-security-and-privacy-design.md) |

## Documentation Deliverables

The README is the primary API document; the OpenAPI file is a Should in the [post-Must queue](07-milestones.md#post-must-queue) (D-27). The full README outline is in the [README Plan](02-project-plan.md#readme-plan). Its API Reference section has these subsections:

| README Subsection | Content |
|---|---|
| Authentication | The token flow in [Authentication](#authentication) |
| Endpoints | The table in [Endpoints](#endpoints) without its Tier column, with a Who column using "Anyone", "Signed In", "Requester", "Agent", "Owner or Agent" and "Per the Lifecycle", and the note "URLs use the numeric id, not the number: SR-0019 is /api/v1/requests/19." The table sits between `<!-- api-endpoints:start -->` and `<!-- api-endpoints:end -->`; T-167 checks that it lists exactly the `api/*` routes, so the `GET /api/v1/meta` row joined it with the route on 2026-12-07. |
| Codes and Labels | Category, priority and state codes beside their labels, for example `account_access` \| Account & Access; the API accepts codes only |
| Status Codes | The [Status-Code Policy](#status-code-policy) plus the four questions above |
| Errors | The [Error Envelope](#error-envelope) |
| Curl Walkthrough | The [Curl Walkthrough](#curl-walkthrough) below |

Since 2026-12-07, when the file shipped, the README also points to `docs/api/openapi.yaml`.

**`docs/api/openapi.yaml`** (Should, post-Must queue; built 2026-12-07): `openapi: 3.1.0`; info title "Campus IT Service Request Tracker API", version `1.0.0`; server `http://localhost:8000/api/v1`; tags Authentication | Requests | Reference Data; bearer security scheme; Title Case `summary` values; one `Error` schema; `State` schema description "Lifecycle state code, from the brief's lifecycle table; `closed` is final."; linted with `npx @redocly/cli lint docs/api/openapi.yaml`, which passes with no errors and one expected warning, `no-server-example.com`, because the only server is localhost. Postman and Insomnia import it, so there is no Postman collection.

## Validation Rules and Messages

All messages are sentence case, Canadian English, without contractions, and identical in the web UI and the API. Validation messages live in each Form Request's `messages()`; the note-required messages live with their rules in `Lifecycle.php`; the domain rejections (lifecycle and assignment), the `:who` phrases and the policy denials live in `lang/en/errors.php`, and so do, under its `api` key, the error envelope's own messages (`malformed_json`, `invalid_query_parameter` and its four parameter messages, 401, 404, 405, 413, the top-level 422, 429, 500, 503 and `http_error`); the rest of the lifecycle copy lives in `lang/en/transitions.php`, and everything else in `lang/en/*.php`. Input is trimmed (`TrimStrings`) and empty strings become null (`ConvertEmptyStringsToNull`), so whitespace-only input counts as missing. Lists inside messages use " | ". The copy below is final: implement it exactly.

**One source, two classes (as built in M4).** Each of the three request Form Requests below is two classes with the same name: the shared one in `App\Http\Requests`, which the API uses, and the web's in `App\Http\Requests\Web`, which extends it. The shared class is the one source of the rules, the messages, `authorize()` and the line-break handling; the web class adds only where a rejected form goes back to (`$redirectRoute` or `getRedirectUrl()` by `form_id`, [Where Messages Appear](#where-messages-appear)), so the two channels cannot drift apart. M3 and M4 were built in parallel, so the web classes first carried their own copy of the rules, without `bail` and without `numeric` on `take_over_from`; Sam decided on 2026-12-07 to bring the web rules into line with the API's from one source, and the web classes now inherit them.

### Sign In and Token Issuance

`Auth\SignInRequest` (web) and `Api\IssueTokenRequest` (API):

| Field | Rules | Messages |
|---|---|---|
| `email` | `bail`, `required`, `string`, `email`, `max:254` (lowercased before use) | "Enter your email address." \| "Enter an email address in the correct format, like name@example.com." (`string` and `email`) \| "Email address must be 254 characters or fewer." |
| `password` | `bail`, `required`, `string`, `max:1024` (never trimmed, never logged) | "Enter your password." (`required` and `string`) \| "Password must be 1,024 characters or fewer." |
| `device_name` (token only) | `nullable`, `string`, `max:100` | "Device name must be text." \| "Device name must be 100 characters or fewer." |
| Credentials rejected | `Auth::attempt` or `validate` fails | "Your email address or password is incorrect." (web: on `email`; API: 401 `invalid_credentials`) |
| Throttled | `sign-in` limiter | "Too many sign-in attempts. Try again in :seconds seconds." (pluralized with `trans_choice`: "Try again in 1 second."; web: on `email`; API: 429 `rate_limited`) |

`lang/en/auth.php` overrides `failed` and `throttle` with these two messages; it also holds the three information messages Sign In shows after a redirect (`signed_out`, `sign_in_to_continue` and `session_ended`, worded in [S9](../wireframes/S9-messages-and-session-warning.md#copy)), and, since M4, the Sign In page's own copy in its `sign_in` and `demo_accounts` groups ([S1](../wireframes/S1-sign-in.md#copy)). A field sent as an array fails the `string` rule with its message, never a 500; `bail` stops each field at its first failure, so it gets one message, not two (the reasoning of DP-03). The `sign-in` limiter key treats a non-string email as empty (SD-04).

### Submit a Request

`StoreServiceRequestRequest`, in its API and web classes:

| Field | Rules (in This Order) | Messages |
|---|---|---|
| `title` | `bail`, `required`, `string`, `min:5`, `max:120`, `not_regex:/[\x00-\x1F\x7F]/u` | "Enter a title." \| "Title must be text." \| "Title must be at least 5 characters." \| "Title must be 120 characters or fewer." \| "Remove unsupported characters from the title." |
| `description` | `bail`, `required`, `string`, `min:10`, `max:5000`, `not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u` (CRLF normalized to LF in `prepareForValidation`) | "Enter a description." \| "Description must be text." \| "Description must be at least 10 characters." \| "Description must be 5,000 characters or fewer." \| "Remove unsupported characters from the description." |
| `category` | `required`, `Rule::enum(Category::class)` | "Select a category." \| "Select a valid category: hardware \| software \| account_access \| network \| other." |
| `priority` | `required`, `Rule::enum(Priority::class)` | "Select a priority." \| "Select a valid priority: low \| medium \| high." |

`bail` stops the title and the description at their first failure (DP-03), so a title sent as an array, a number or a boolean gets "Title must be text." and nothing more. Lengths count characters, not bytes (`mb_strlen`). Angle brackets are accepted, stored as typed and escaped on output; nothing is stripped. `authorize()` returns `Gate::forUser($this->user())->inspect('create', ServiceRequest::class)`, an `Illuminate\Auth\Access\Response` whose denial carries "Only requesters can submit requests." Never `can()`: a bare `false` makes Laravel throw its default "This action is unauthorized." and the policy's message is lost. Every `ServiceRequestPolicy` method returns `Response::allow()` or `Response::deny()` with the copy under [Authorization, Authentication and Other Messages](#authorization-authentication-and-other-messages).

### Change State

`StoreTransitionRequest`, in its API and web classes:

| Field | Rules | Messages |
|---|---|---|
| `to_state` | `required`, `Rule::enum(ServiceRequestState::class)` | "Choose the state to move this request to." \| "Choose a valid state: new \| in_progress \| on_hold \| resolved \| closed." |
| `note` | `bail`, `nullable`, `string`, `max:2000`, `not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u` (CRLF normalized to LF in `prepareForValidation`, DP-02) | "Note must be text." \| "Note must be 2,000 characters or fewer." \| "Remove unsupported characters from the note." |
| `note` (rule requires it) | Checked in `TransitionServiceRequest` (`NoteRequiredException`, 422 on `note`) | Rule 2: "Enter a note explaining why the request is on hold." \| Rule 4: "Enter a note explaining what was done to resolve the request." \| Rule 7: "Enter a note explaining what is still not working." |
| `expected_state` | `nullable`, `Rule::enum(ServiceRequestState::class)` | "Choose a valid expected state: new \| in_progress \| on_hold \| resolved \| closed." |

An empty `to_state` (`""`) becomes null, so it gets the required message, not the list of valid states. `authorize()` returns `Gate::forUser($this->user())->inspect('transition', $this->route('serviceRequest'))`; its denial carries "Only agents can change the state of a request." (reachable only if the lifecycle gives requesters no rules).

### Assignment

`UpdateAssigneeRequest`, in its API and web classes:

| Field | Rules | Messages |
|---|---|---|
| `take_over_from` | `bail`, `nullable`, `numeric`, `integer` | "Enter the ID of the agent you are taking over from." (`numeric` and `integer`) |
| `note` | `bail`, `nullable`, `string`, `max:2000`, control-character rule as above (CRLF normalized to LF, DP-02) | "Note must be text." \| "Note must be 2,000 characters or fewer." \| "Remove unsupported characters from the note." |

`numeric` comes before `integer` because the `integer` rule alone accepts a JSON `true` and reads it as 1, a real user id; with `numeric` first, `true` is refused with 422. `authorize()` returns `Gate::forUser($this->user())->inspect('assign', $this->route('serviceRequest'))`; its denial carries "Only agents can assign requests."

### List Query

API only; the web ignores invalid values.

| Parameter | Rule | Message (400 `invalid_query_parameter`) |
|---|---|---|
| `state` | A state code | "Choose a valid state: new \| in_progress \| on_hold \| resolved \| closed." |
| `assigned` | `me` or `unassigned` | "Choose a valid assignment filter: me \| unassigned." |
| `page` | Integer of 1 or more | "Page must be a whole number of 1 or more." |
| `per_page` | Integer from 1 to 100 | "Per page must be a whole number from 1 to 100." |

Top-level `message`: "1 query parameter is invalid: :list." or ":count query parameters are invalid: :list."

### Lifecycle Rejections

Domain exceptions raise these:

| Code (Status) | Situation | Message |
|---|---|---|
| `invalid_transition` (409) | Pair not in the lifecycle | ":number cannot move from :from to :to. Allowed next states: :allowed." (for example "SR-0017 cannot move from New to Closed. Allowed next states: In Progress.") |
| `invalid_transition` (409) | Target equals the current state | ":number is already :state." |
| `invalid_transition` (409) | Current state is final | ":number is :state, a final state, so its state cannot change." |
| `stale_state` (409) | `expected_state` differs, or the compare-and-swap matched no row | ":number changed while you were viewing it, so your change was not made. It is now :state. Check the latest details, then try again." |
| `forbidden` (403) | The pair exists, but not for the caller's role | "Only :who can move :number to :to." `:who` comes from the rules for the pair: "the requester" for a requester rule; "the assigned agent" for an assigned-agent rule, or for rule 1 on an assigned request; "an agent" for an any-agent rule, or for rule 1 on an unassigned request; two different phrases are joined with " or ". Examples: "Only the requester can move SR-0010 to In Progress." \| "Only an agent can move SR-0020 to In Progress." |
| `forbidden` (403) | Requester rule; the requester does not own the request (step 4 of the domain checks). Not reachable over HTTP, where the `{serviceRequest}` binding answers 404 first; only a direct call to `TransitionServiceRequest` gets it | The same "Only :who can move :number to :to.", with `:who` from every rule for the pair: "Only the requester can move SR-0010 to In Progress." (Reopen Request) \| "Only the assigned agent or the requester can move SR-0010 to Closed." |
| `not_assignee` (403) | Agent rule; request unassigned | "Assign :number to yourself before changing its state." Not reachable with the official lifecycle: the only rule leaving New, Start Work, accepts any agent while the request is unassigned. Kept for a later lifecycle change. |
| `not_assignee` (403) | Agent rule; another agent holds it | "Only the assigned agent can change the state of :number. It is assigned to :agent. Take it over if you need to work on it." |
| `validation_failed` (422) | Required note missing | The rule's message ([Change State](#change-state)) |

The `not_assignee` messages exist because only the assigned agent makes agent changes (D-07, confirmed by Sam through Q-05); Start Work on an unassigned request is the one exception (rule 1, confirmed on 2026-12-07).

### Assignment Rejections

| Code (Status) | Situation | Message |
|---|---|---|
| `forbidden` (403) | Caller is a requester | "Only agents can assign requests." |
| `request_in_final_state` (409) | Request is Closed | ":number is :state, a final state, so its assignment cannot change." |
| `already_assigned` (409) | Another agent holds it and no `take_over_from` was sent (or a race) | ":number is already assigned to :agent. Take it over if you need to work on it." |
| `already_assigned` (409) | `take_over_from` no longer matches the holder | ":number is now assigned to :agent, so it was not taken over. Check the latest details, then try again." |

### Authorization, Authentication and Other Messages

| Code (Status) | Message |
|---|---|
| `forbidden` (403), agent submitting | "Only requesters can submit requests." |
| `forbidden` (403), requester assigning | "Only agents can assign requests." |
| `forbidden` (403), `view` denied | "Your account does not have permission to do this." (the policy's `view`; over HTTP the binding answers 404 first, so only a caller that skips the binding gets it). The same message answers any 403 that carries no policy message, such as `abort(403)` |
| `request_not_found` (404) | "Request not found." (web: the 404 page) |
| `not_found` (404) | "No API endpoint exists at this URL." |
| `unauthenticated` (401) | "Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens." (web: redirect to Sign In with "Sign in to continue.") |
| `invalid_credentials` (401) | "Your email address or password is incorrect." |
| `method_not_allowed` (405) | "The :method method is not allowed here. Allowed methods: :allowed." (`PUT` or `PATCH` on a request adds "To change a request's state, send POST /api/v1/requests/:id/transitions.") |
| `payload_too_large` (413) | "The request body is too large." |
| `malformed_json` (400) | "The request body is not valid JSON." \| "The request body must be a JSON object." \| "The request body looks like JSON, but the Content-Type header is not application/json. Send it with Content-Type: application/json." |
| `validation_failed` (422), top-level | "1 field is invalid: :list." or ":count fields are invalid: :list." |
| `rate_limited` (429) | "Too many sign-in attempts. Try again in :seconds seconds." (token issuance) \| "Too many requests. Try again in :seconds seconds." (both pluralized with `trans_choice`: "... 1 second.") |
| `server_error` (500) | "Something went wrong on our side. Try again in a few minutes. If it keeps happening, contact IT support and quote reference :reference." |
| `service_unavailable` (503) | "The tracker is down for maintenance. Try again in a few minutes." |
| `http_error` (any other 4xx) | "The request could not be completed (:status :reason)." (`:reason` is the status's standard name: "The request could not be completed (410 Gone).") |

### Where Messages Appear

Screens: [S4](../wireframes/S4-request-detail-requester.md) | [S6](../wireframes/S6-request-detail-agent.md) | [S7](../wireframes/S7-confirm-steps.md).

| Kind | Web | API |
|---|---|---|
| Form Request validation | Redirect back (from a confirm step, to that confirm page); error summary plus inline message; input kept; title prefixed "Error: " | 422 with `errors` |
| Required note missing (`NoteRequiredException`, 422) | The detail page, with the message on the note field of the form named by `form_id` (the S6 shared note or the S4 reopen form; no confirm step requires a note). When that form is no longer on the page, the error summary's link goes to `#request-status`, where the unsaved note shows | 422 `validation_failed` on `note` |
| Domain rejection (409, domain 403) | Redirect to the detail page (`DomainRejectionRedirect`); error summary under the key `change`, linked to `#request-status`; a typed note is refilled in its form, or shown as text below the status line when its form is not on the page | Status and code from the exception |
| Policy denial (403) | 403 page showing the policy's message | 403 `forbidden` |
| Not found or invisible | 404 page | 404 `request_not_found` |
| Unexpected | 500 page with Reference | 500 `server_error` |

Every state-change and assignment form posts a hidden `form_id`: `change` (the S6 shared form), `reopen` (S4), `assign-to-me` (S6, its only field, DP-08), `confirm-closed` or `take-over` (S7). Each requester change made on the detail page gets a form of its own, named by its rule's action key, with the note field `:action-note`; with the official lifecycle that is only `reopen` and `reopen-note`. A confirm step for a final state is the form `confirm-{state}` (`confirm-closed`) with the note field `:action-note` (`close-note`); Take Over's are `take-over` and `take-over-note`. `App\Support\ElementIds` is the one source of the `:action-note` scheme (`ElementIds::note()`) and of the two fixed form ids, `change` (with its note field `note`) and `assign-to-me`; `ConfirmStep` names its own form ids and takes its note and hint ids from `ElementIds`. Views show `old()` values and `note` errors only in the form whose `form_id` equals `old('form_id')`. The error summary links `note` to that form's note field only while the form is on the page, and otherwise to `#request-status`, as it links `change`, `to_state`, `expected_state` and `take_over_from` (on a confirm step, `App\Support\ConfirmStep::anchors()` sends `note`, `change` and every hidden field the step posts, `form_id` included, to its note field), so a tampered post never leaves a dead link. The web `StoreTransitionRequest::getRedirectUrl()` and `UpdateAssigneeRequest::getRedirectUrl()` read `form_id` through `ConfirmStep::transitionPageFor()` and `ConfirmStep::takeOverPageFor()`, the one source of the confirm steps' `form_id` scheme, to choose the confirm page or the detail page: only a confirm step's own `form_id`, posted to its own endpoint, returns to its confirm page. The web `DomainRuleException` renderer always redirects to the detail page.

## Curl Walkthrough

This is the README walkthrough, labelled "macOS, Linux, Git Bash or WSL". Its 13 steps cover the core path (token, state filter, a valid change that also assigns the request, Assign to Me, an invalid change, another requester's request, create, revoke) plus the 401, 400 and 403 cases. Seed numbers follow [Seed Data](03-domain-and-data-design.md#seed-data). M6 runs it once on fresh seeds.

| Core Path Stage | Steps |
|---|---|
| Get a token | 1 |
| List with a state filter | 3 (valid), 4 (invalid) |
| A valid transition (Start Work, which also assigns) | 6 |
| Assign | 7 |
| An invalid transition (409) | 9 |
| Another requester's request (404) | 11 |
| Create | 12 (a requester creates; agents get 403 at step 8) |
| Revoke the token | 13 |

The README opens it with: "Run `composer demo:reset` first (Docker: `docker compose exec app php artisan migrate:fresh --seed`). The walkthrough changes SR-0019 and SR-0020, so a second run returns 409 at Start Work."

Commands use the published demo password literally, double-quote every header because tokens contain `|`, and write ids explicitly (SR-0019 is id 19). The token is read without jq; `-i` prints the status line and headers.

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

With the OpenAPI file, the README adds: "Postman: import docs/api/openapi.yaml, run Issue a Token, then paste data.token into the collection's Bearer Token."
