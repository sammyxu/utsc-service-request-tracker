# Security and Privacy Design

**Status:** Draft for Review | **Last Updated:** 2026-12-08 | **Related:** [Project Plan](02-project-plan.md) | [Domain and Data Design](03-domain-and-data-design.md) | [API Design](04-api-design.md) | [Test Strategy](06-test-strategy.md)

> **Settled 2026-12-06:** D-01 (Laravel 13 stack) | D-02 (server-rendered Blade, no Node build, no Alpine, Livewire or Filament) | D-15 (422 for invalid fields) | D-16 (404 for another requester's request) | D-24 (local-only Demo Accounts panel) | Q-03 (stack and hosting)

> **Settled 2026-12-07:** Q-01 (the official lifecycle table) | D-05 (the official lifecycle) | D-07 (only the assigned agent makes agent changes, plus row 1)

> **Settled 2026-12-08:** the page policy's `img-src 'self'`, without `data:` ([Headers and CSP](#headers-and-csp)) | a generic page with the Reference for every web 5xx other than 500 and 503 (SD-20)

## In Short

- Framework authentication only: the Laravel 13.45 session guard for the web and Sanctum 4.5 bearer tokens (8-hour, revocable) for the API; UTORid via Shibboleth or Microsoft Entra ID is the named production path.
- Argon2id and AES-256-GCM from the first commit; no MD5, SHA-1, DES, 3DES, RC4 or ECB in project code.
- Visibility before permission: a request the caller cannot see is a 404, identical to a missing one. One policy checks roles and one action enforces the lifecycle, both on the server.
- Blade escaping, backed by a strict CSP with no `'unsafe-eval'` or `'unsafe-inline'`; no Alpine, Livewire or Filament.
- Unexpected failures show a generic message and a correlation ID ("Reference"), whatever `APP_DEBUG` says; logs hold ids and codes, never secrets or request text.
- Only name, email and role are collected; demo data is fictional, and the demo seeder refuses to run outside `local` and `testing`.

## Principles and Commitments

The project constraints are not required by the brief, but they bind the design; their verbatim text is in [Requirements Review](01-requirements-review.md).

| Commitment | IDs |
|---|---|
| Argon2id for passwords (Laravel's default is bcrypt), set before the first seed | RC.1, SD-01 |
| AES-256-GCM for encryption (Laravel's default is AES-256-CBC), set before `APP_KEY` is generated at install | RC.2, SD-02 |
| No MD5, SHA-1, DES, 3DES, RC4 or ECB in project code; the framework's own SHA-1 use and the SHA-256 lookup digests are documented (A-20) | SD-29 |
| No secrets in the repository: `.env` is never committed, `.env.example` holds no secrets, gitleaks scans the full history | RC.3, SD-22 |
| TLS verification stays on: no outbound HTTP calls, a CI guard against TLS-disabling options, `Http::preventStrayRequests()` in tests | RC.8 |
| Eval-free JavaScript: no `eval`, `exec`, `new Function`, `innerHTML` or `{!! !!}`, and no Alpine, Livewire or Filament | RC.7, SD-14, SD-16 |
| The framework's vetted authentication, with no custom authentication or session code; UTORid via Shibboleth or Microsoft Entra ID in production | RC.9, SD-03, SD-06, SD-31 |
| A generic message plus the correlation ID for unexpected failures, with details only in server logs; clear, specific messages for expected errors | RC.5, RC.6, SD-20 |
| Obviously fictional demo people at `example.com`, and a demo seeder that refuses outside `local` and `testing`, even with `--force` | RC.4, RC.10, SD-24, SD-30 |

RC.11 (WCAG 2.1 AA) and RC.12 (Canadian English) belong to the [wireframes](../wireframes/README.md) and the writing conventions.

## Threat Model Summary

A STRIDE-lite pass over accounts, requests, history and tokens. It assumes local review with fictional data (A-18), no browser client on another origin (A-19) and one role per user (A-02). Agents are trusted staff, but the lifecycle binds them and History attributes every change. **Trust boundaries:** browser to web (session cookie plus CSRF token) | client to `/api/v1` (bearer token) | app to SQLite and logs | later, the SSO identity provider.

| Asset | STRIDE | Threat | Mitigation | Decisions |
|---|---|---|---|---|
| Accounts | Spoofing | Password guessing or email probing | `sign-in` limiter, no lockout; one failure message; timeboxed checks | SD-04, SD-05 |
| Accounts | Spoofing | Session fixation, or a session left open on a shared computer | Session regenerated at sign-in; 60-minute idle limit; no Remember Me | SD-03, SD-26 |
| Accounts | Spoofing | Published demo passwords reach a deployment | Seeder allowlist; local-only Demo Accounts panel | SD-24, D-24 |
| Accounts | Information disclosure | A copied database exposes passwords | Argon2id; hashes never serialized | SD-01, SD-12 |
| Accounts | Elevation of privilege | A requester becomes an agent | `role` is not fillable | SD-11 |
| Requests | Information disclosure | Editing the id to read another requester's request | Visibility binding returns 404; scoped lists | SD-07, SD-08 |
| Requests | Elevation of privilege | Acting outside one's role | Policy in Form Request `authorize()`; route audit | SD-09 |
| Requests | Tampering | Forged server-owned fields, skipped states or races | Fillable list; one writer of `state`; compare-and-swap | SD-10, SD-11 |
| Requests | Tampering | Cross-site posts, SQL injection or stored script | CSRF tokens; bound parameters; escaping and a strict CSP | SD-14 to SD-18 |
| Requests | Denial of service | Oversized input or unbounded lists | Length limits; bounded `per_page`; the `api` limiter | SD-13 |
| History | Tampering, repudiation | Rewriting an entry or denying a change | Append-only model and triggers; each entry names its actor and commits with the change | SD-10, SD-25 |
| History | Information disclosure | A note the requester should not see | No internal notes; note hints say the requester can see them | SD-30 |
| Tokens | Spoofing | Replay of a leaked token | 8-hour expiry; revocation; daily pruning; `srt_` prefix | SD-06 |
| Tokens | Information disclosure | A token leaks from the database or logs | SHA-256 digest at rest (A-20); never logged | SD-06, SD-21 |
| Tokens | Spoofing | A browser session cookie authenticates the API | Bearer-only guard; CORS closed | SD-06, SD-18, SD-19 |

Cross-cutting: error details (SD-20, SD-23), committed secrets (SD-22), clickjacking (SD-15) and dependencies (SD-28).

## Security Decisions

Each item names its Laravel 13.45 or Sanctum 4.5 mechanism. Tier MUST applies to this submission unless an item is marked SHOULD; LATER is named, not built. [Verification](#verification) maps each item to its tests.

### Authentication

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-01 | Passwords hashed with Argon2id (memory 65536 KiB, time 4, threads 1, verify on), set before the first seed | `php artisan config:publish hashing`; literal `'driver' => 'argon2id'`; `password` cast `'hashed'` | MUST |
| SD-03 | Web sign-in with the framework session guard; no custom auth | `SessionController`: `Auth::attempt($credentials, false)`, `session()->regenerate()`; sign-out `Auth::logout()`, `session()->invalidate()`, `session()->regenerateToken()`; no Fortify, starter kit, registration, reset or Remember Me | MUST |
| SD-04 | Sign-in throttling, no account lockout | `RateLimiter::for('sign-in')`: `Limit::perMinute(5)->by('email-ip:'.LimiterKey::digest((is_string($email = $request->input('email')) ? Str::lower($email) : '').'\|'.$request->ip()))` and `Limit::perMinute(20)->by('ip:'.LimiterKey::digest((string) $request->ip()))`; `App\Support\LimiterKey::digest()` returns `hash_hmac('sha256', $value, (string) config('app.key'))`; `ThrottleRequests::shouldHashKeys(false)` in `AppServiceProvider::boot()` (Laravel's own key hashing is MD5); `throttle:sign-in` on `POST /sign-in` and `POST /api/v1/tokens`; an array-valued email never reaches `Str::lower()` | MUST |
| SD-05 | No user enumeration | One message for unknown email and wrong password; credentials checked only through `Auth::attempt()` or `Auth::guard('web')->validate()` (timeboxed); `auth.timebox_duration` = 400000 | MUST |
| SD-06 | API tokens: Sanctum bearer only, 8-hour expiry, revocable, prefixed | `install:api`; `HasApiTokens`; `sanctum.guard` `[]`; `sanctum.expiration` 480; `token_prefix` `srt_`; `DELETE /tokens/current`; daily `sanctum:prune-expired --hours=24`; no `statefulApi()` | MUST |
| SD-31 | Production SSO path (named, not built) | Seams now, SSO later; the full mechanism is in [Production Path](#production-path) | LATER |

No Fortify: it honours a posted `remember`, a 400-day cookie on shared campus computers (D-20). Token issuance and limiters: [API Design](04-api-design.md#authentication).

**Demo Accounts panel (D-24):** its "Sign In as Riley Requester" buttons post to the normal `POST /sign-in`, so there is no second authentication path. It renders only when `config('demo.show_accounts')` is true **and** `app()->environment('local')`, and it puts the demo password in the page HTML (Q-10).

### Authorization

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-07 | Visibility before permission: invisible requests are 404, identical to missing | `Route::bind('serviceRequest', fn (string $value) => ServiceRequest::query()->visibleTo(request()->user())->findOrFail($value))` plus `Route::pattern('serviceRequest', '[0-9]+')`; every route names the parameter `{serviceRequest}`, never `{id}`; `auth` runs before bindings; one 404 body | MUST |
| SD-08 | Every list, count and filter is scoped | `ServiceRequest::scopeVisibleTo(User $user)` (agents: all; requesters: `requester_id = $user->id`); filters only narrow; no global scope tied to `auth()` | MUST |
| SD-09 | Role checks on every protected route | `ServiceRequestPolicy` through Form Request `authorize()` and `can:` middleware; route audit test over `Route::getRoutes()` | MUST (audit SHOULD) |
| SD-10 | Lifecycle enforced on the server in one transaction | `TransitionServiceRequest` is the only writer of `state`; compare-and-swap `UPDATE`; rejection writes nothing | MUST |
| SD-11 | Server-owned fields never come from input | `#[Fillable(['title', 'description', 'category', 'priority'])]` on `ServiceRequest` (the Laravel 13 skeleton style; `$fillable` is equivalent); `$request->validated()` only; `role` not fillable on `User`; `Model::shouldBeStrict(! app()->isProduction())` | MUST |

Check placement and failure order: [Authorization Model](#authorization-model).

### Input and Output

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-12 | Output shaped by API Resources only | `ServiceRequestResource` (lists through `ServiceRequestCollection`), `HistoryEntryResource`, `UserSummaryResource` (`email` for agent callers only), `CurrentUserResource`, `TokenResource` (the only place the plaintext token appears), `MetaResource` (codes and labels from the enums, rules from `Lifecycle::rules()`); `User` hides `password` and `remember_token` (`#[Hidden]`); the skeleton's `GET /api/user` stub is replaced by `GET /api/v1/me` | MUST |
| SD-13 | Server-side validation, bounded input | Form Requests on both channels, with one set of rules and messages ([API Design](04-api-design.md#validation-rules-and-messages)); control-character `not_regex` rules; `per_page` bounded | MUST |
| SD-14 | Output encoding, no unescaped HTML | Blade `{{ }}` only; zero `{!! !!}` in `resources/views` and no `HtmlString` in `app` or views (icons are anonymous components holding literal SVG); line breaks via CSS `white-space: pre-wrap`; no Markdown or auto-linking; user data never inside `<script>`, `<style>`, `on*`, `href` or `src`; `old()` values are echoed only when they are strings | MUST |
| SD-17 | SQL injection: bound parameters only | Query builder and Eloquent; no input in `DB::raw`, `whereRaw`, `orderByRaw`, `DB::statement` or `DB::unprepared`; filter columns whitelisted in `ServiceRequestFilters` | MUST |

### Sessions and CSRF

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-18 | CSRF on every web POST form; API exempt by design | Laravel 13 `PreventRequestForgery` defaults (no `except`, no `allowSameSite()`; same-origin posts pass by `Sec-Fetch-Site`, cross-site posts need the token); the token field on every POST form, through `<x-csrf />`, which renders `@csrf` without `autocomplete="off"`; GET forms (the queue filters and the confirm-step triggers) and the session dialog's `method="dialog"` form carry none, so the token never appears in a URL ([Web Routes](../wireframes/README.md#web-routes)); POST sign-out; API is bearer-only and ignores session cookies | MUST |
| SD-26 | Sessions hardened for shared campus computers | `SESSION_LIFETIME=60`, `SESSION_ENCRYPT=true`, `SESSION_EXPIRE_ON_CLOSE=true` (the cookie ends when the browser closes; the server still enforces the idle limit), `SESSION_DRIVER=database`, the cleanup lottery off (`lottery` `[0, 100]`) with `session:garbage-collect` scheduled hourly instead, because a cleanup inside a request could delete the expired session that request then saves and lose its flashed message and return URL (found by M6 probe 15 on 2026-12-08), JSON serialization, `http_only` true, `same_site` `lax`, secure cookie outside `local` and `testing`, `SESSION_DOMAIN` null; the time-out warning keeps the 60-minute limit accessible (D-32) | SHOULD |

Stay Signed In on the time-out warning posts to `POST /session/keep-alive` (204) with the `X-CSRF-TOKEN` header: a POST, because extending a session changes state ([S9](../wireframes/S9-messages-and-session-warning.md)).

### Headers and CSP

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-15 | Security headers and strict CSP | `App\Http\Middleware\SecurityHeaders` prepended globally, straight after `AssignCorrelationId`, so every response, error pages included, leaves with the headers in the table below; `X-Powered-By` removed from the response, and from PHP's own headers with `header_remove()` while `headers_sent()` is false (once output has started the call would warn and turn the 413 into a logged `server_error`). With `display_errors` On, as in the Homebrew development `php.ini` under `composer dev`, PHP prints its startup warning for an oversized body before the app runs, so the client gets HTTP 200 `text/html` with the warning, then the 413 envelope or page, without `X-Correlation-ID` or the security headers; with `display_errors` Off (`php.ini-production`, as in the Docker image) it is a real 413 with every header. The Docker image also sets `expose_php=Off`, which `docker-smoke` read in the running container on its one run (2026-12-08), before the job was removed | MUST |
| SD-16 | No eval-style execution; no Alpine, Livewire or Filament | Plain Blade plus optional vanilla modules; Pest `arch()->preset()->security()`; CI greps for `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `new Function`, `eval(` | MUST |
| SD-19 | CORS closed | `php artisan config:publish cors`; `allowed_origins` `[]`; `supports_credentials` false | SHOULD |

| Header | Value | Sent On |
|---|---|---|
| `Content-Security-Policy` | `default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'`, plus `upgrade-insecure-requests` in production | Pages |
| `Content-Security-Policy` | `default-src 'none'; frame-ancestors 'none'` | JSON responses |
| `X-Content-Type-Options` | `nosniff` | Pages and JSON |
| `Referrer-Policy` | `same-origin` | Pages and JSON |
| `X-Frame-Options` | `DENY` | Pages and JSON |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` | Pages only |
| `Cross-Origin-Opener-Policy` | `same-origin` | Pages only |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` | Production over HTTPS only (`$request->isSecure()`), pages and JSON |
| `Cache-Control` | `no-store, private` | Authenticated responses |

**Which Responses Are Which.** A JSON response is any response to a request under `api/` (its empty 204s and CORS preflight answers included) or any response whose `Content-Type` contains `json`, such as `/up`; every other response is a page and gets the page policy, `Permissions-Policy` and `Cross-Origin-Opener-Policy`. An authenticated response is one where a guard the request already used holds a user: the `auth` or `auth:sanctum` middleware, Sign In, or a page that asked who is signed in. The middleware only asks a guard that is already resolved, so it never starts reading a session or a token itself. Every other response keeps its own `Cache-Control`: Laravel's default `no-cache, private`, or what the controller set, as on token responses ([Standard Headers](04-api-design.md#standard-headers)).

The policy is enforceable because there is no Alpine and no build tool, and it blocks injected script even if escaping failed (D-22). Views carry no inline scripts, event-handler attributes or `style=""` ([JavaScript inventory](../wireframes/README.md)).

### Errors and Logging

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-20 | Generic 5xx with a correlation ID, whatever `APP_DEBUG` says | `AssignCorrelationId` (first global middleware, `Str::ulid()`, `Context::add('correlation_id', ...)`, `X-Correlation-ID`); exception renderer always returns the generic page or JSON; every web 5xx gets a generic page with the Reference: `errors/500`, `errors/503`, or `errors/5xx` for any other, which reuses the 500 view with the real status code in its eyebrow (Sam, 2026-12-08); a 5xx HTTP exception other than 503 is reported with its stack trace and the correlation ID, like any unexpected exception, so the 500 page's "It has been logged." holds for it too; 5xx views never print exception messages | MUST |
| SD-21 | Logging without secrets or personal data | Never log passwords, hashes, tokens, `Authorization` or `Cookie` headers, session ids, bodies, titles, descriptions, notes or emails; `#[\SensitiveParameter]` on password and token parameters and on `$title`, `$description` and every `$note` parameter of the actions; `mask_bindings_in_exception_messages` set to `true` on every database connection (otherwise a failed insert logs the bound title, description or note, and a failed session write logs the session id); `LOG_STACK=daily`, kept 14 days; the Docker image sets `zend.exception_ignore_args=On`, which `docker-smoke` read in the running container on its one run (2026-12-08), before the job was removed; the events listed below; ids and codes only | MUST |

**Log events (SD-21),** each at info level with these context keys and nothing else; every line written during an HTTP request also carries the correlation ID from `Context`:

| Event | Context |
|---|---|
| `auth.signed_in`, `auth.signed_out` | `user_id` |
| `auth.failed` | `user_id` (only if the account exists), `ip`; `channel` `api` when it comes from `POST /api/v1/tokens` |
| `auth.throttled` | `route` (`login.store` or `api.v1.tokens.store`; no other route logs it), `ip` |
| `token.created`, `token.revoked` | `user_id`, `token_id` |
| `service_request.submitted` | `service_request_id`, `actor_id` |
| `service_request.assigned` | `service_request_id`, `actor_id`, `from_agent_id`, `to_agent_id` |
| `service_request.transitioned` | `service_request_id`, `actor_id`, `from_state`, `to_state` |
| `domain.rejected` | `code`, `status`, `user_id`, `route`, `service_request_id` |
| `authz.denied` | `user_id`, `route`, `service_request_id` |

Domain rejections (403, 409 and the 422 for a missing required note) are logged as `domain.rejected`, and policy denials as `authz.denied`; neither is written to History, and field-validation failures are not logged.

### Secrets and Configuration

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-22 | Secrets stay out of the repository | `.gitignore` covers `.env*` except `.env.example`; `.env.example` has no secrets, an empty `APP_KEY` and `APP_DEBUG=false`; `key:generate` at setup; tests use an ephemeral in-memory key, so no key is committed anywhere; `.dockerignore` carries every `.gitignore` pattern in Docker's syntax between its gitignore markers (T-177 rebuilds the block from the `.gitignore` files and compares, and under Docker's matching rules no `.env` file, database, `vendor/`, log or cache reaches the image), plus `.git`, SQLite files anywhere and scratch folders; no `VITE_*` secrets; CI fails if `.env` is tracked or any tracked file holds an app key literal; gitleaks (a pinned, checksum-verified release) scans the full history with `--redact` in the `quality` job | MUST |
| SD-23 | Debug can never be on in production | `config/app.php` `'debug' => env('APP_ENV', 'production') === 'production' ? false : (bool) env('APP_DEBUG', false)` | SHOULD |
| SD-24 | Demo seeder refuses non-demo environments | `DatabaseSeeder` calls `DemoSeeder` only for `local` and `testing`; `DemoSeeder::run()` throws otherwise (an allowlist, so `staging` and typos are refused and `--force` cannot bypass it) | MUST |
| SD-27 | Platform guards | `DB::prohibitDestructiveCommands(app()->isProduction())`, so in production `db:wipe` and the migrate commands that drop or roll back tables refuse to run; `Date::use(CarbonImmutable::class)`, so `now()` is immutable; `$middleware->trustHosts()`: outside `local` and `testing` only `APP_URL`'s host and its subdomains are trusted, so there `APP_URL` must be the address the app is served at, and a request with any other `Host` header, `/up` included, gets 400 (the 4xx fallback page on the web, `http_error` "The request could not be completed (400 Bad Request)." on the API) before a link, redirect or `Location` header can be built from that host; in `local` (`composer dev`, and the Docker demo, whose `.env` comes from `.env.example`) and `testing` any host is answered; `$middleware->preventRequestsDuringMaintenance(except: [$healthCheck])`: while `php artisan down` is on, every page gets the S8 503 page and every API call the 503 `service_unavailable` envelope, both with the correlation ID, and the health check keeps answering | SHOULD |

### Data Protection

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-02 | Encryption uses AES-256-GCM, set before the first `key:generate` | `config/app.php` `'cipher' => 'AES-256-GCM'`; `APP_KEY` from `php artisan key:generate`; rotation via `APP_PREVIOUS_KEYS` | MUST |
| SD-25 | Append-only history | `HistoryEntry` `updating` and `deleting` throw `LogicException`; `UPDATED_AT = null`; SQLite triggers; `restrictOnDelete()`; no routes | MUST (triggers SHOULD) |
| SD-29 | Approved-crypto edge cases documented | No MD5, SHA-1, DES, 3DES, RC4 or ECB in project code (arch preset plus grep); the guard patterns live in `.github/guards/weak-crypto.txt` and run case-insensitively. README notes that Laravel itself, outside project control, uses SHA-1 in session key names and an HMAC-SHA1 tag that binds each cookie value to its name inside the AES-256-GCM-encrypted cookie (confidentiality and integrity come from AES-256-GCM); that the project switches off Laravel's MD5 rate-limiter keys (SD-04); and that Sanctum's SHA-256 token digest is a lookup hash (A-20); avoid `MustVerifyEmail` and `Password::uncompromised()` | MUST |
| SD-30 | Privacy by design | Collect only name, email and role. The sessions table also holds each session's IP address and user agent until it expires, `auth.failed` and `auth.throttled` log the IP, and logs rotate daily and are kept for 14 days. Fictional seeds and factories at `example.com`; no Canadian identifiers; description hint "Do not include passwords."; every agent-facing note field tells the agent that the requester can see it; SQLite file outside `public/` (`chmod 600` on servers) | MUST |

The ordering matters: changing the hash driver after users exist breaks sign-in under `HASH_VERIFY` (D-21). Trigger SQL: [Immutability](03-domain-and-data-design.md#immutability).

### Dependencies

| ID | Decision | Mechanism | Tier |
|---|---|---|---|
| SD-28 | Dependency hygiene | Commit `composer.lock`; `composer audit` and `composer validate --strict` in CI; Dependabot weekly; no runtime npm dependencies; every AI-suggested package checked on Packagist before installing | SHOULD |

`laravel/tinker` moves to `require-dev`: PsySH evaluates input by design, so it never ships in a `--no-dev` install.

### Not Doing (Proportionality)

Field-level encryption | hash-chained history (HMAC-SHA-256 is not on the approved list; Ed25519 signing is a future improvement) | CAPTCHA | account lockout | password complexity rules | IP allowlists | JWTs | UUID route keys "for security" | demo 2FA (UTORMFA comes with Shibboleth) | WAF.

## Authorization Model

Each check lives in exactly one place; who may do what is in the [Permissions Matrix](03-domain-and-data-design.md#permissions-matrix).

| Check | Mechanism | Result |
|---|---|---|
| Signed in | `auth` (web) or `auth:sanctum` (API) route middleware | Redirect to Sign In or 401 `unauthenticated` |
| Can see the request | `Route::bind('serviceRequest', ...)` resolving through `ServiceRequest::visibleTo($user)`, digits only | 404 `request_not_found` |
| Role may do this kind of action at all | `ServiceRequestPolicy`: `viewAny` (true), `view` (visible), `create` (requester), `assign` (agent), `transition` (agent, or the owning requester when any requester rule exists) via Form Request `authorize()`, which returns `Gate::inspect()` | 403 `forbidden` with the policy's message (the web 403 page shows it) |
| Pair allowed, role on the edge, assigned agent (or an unassigned request for Start Work), note | `TransitionServiceRequest` using `Lifecycle` | 409, 403, 422 in precedence order |
| Takeover, final state, idempotence | `AssignServiceRequest` | 200, 409 |

- The policy never decides per-transition rules; the lifecycle never touches HTTP. Views and resources ask `Lifecycle::availableTo()` and the policy instead of computing permissions.
- Visibility is enforced only by the route binding, never `Response::denyAsNotFound()`. Form Requests return `Gate::inspect()`, never `can()`: a bare `false` makes Laravel throw its default "This action is unauthorized." and the policy's message is lost.
- First failure wins: 400 → 401 → 429 → 404 → 403 → 422 → domain checks → 2xx. Lifecycle comes before role, so a requester asking Closed to In Progress gets 409, not 403 ([Precedence](04-api-design.md#precedence-first-failure-wins)).

## Error Handling and the Correlation ID

**Correlation ID (D-19).** `AssignCorrelationId`, the first global middleware, calls `App\Support\CorrelationId::start()`, which runs `$id = (string) Str::ulid()` and `Context::add('correlation_id', $id)` (every log line then carries it), and sends `X-Correlation-ID: $id` on the response; `CorrelationId::current()` gives the error envelope and the header on error responses the same ID. Inbound correlation headers are ignored, which removes a log-injection surface. JSON key `correlation_id`; UI label "Reference".

**Rendering (D-18).** `bootstrap/app.php` `withExceptions()` renders JSON when `shouldRenderJsonWhen(fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson())`.

| Exception | API | Web |
|---|---|---|
| `DomainRuleException` | `ApiErrorResponse` with the exception's status, code, message and context | `App\Http\Responses\DomainRejectionRedirect`: redirect to `requests.show` with `withErrors([$e->field() ?? 'change' => $e->getMessage()])->withInput()`; `form_id` decides which form shows a required-note error (no confirm step requires a note) |
| `ValidationException` | 422 envelope with `errors` (status from `VALIDATION_STATUS`) | Laravel's redirect: back, or to the confirm page that `getRedirectUrl()` picks from `form_id` |
| `AuthenticationException` | 401 `unauthenticated` with `WWW-Authenticate: Bearer` | Redirect to `login` with "Sign in to continue." (after a non-GET request: "Your session ended, so your last change was not saved. Sign in, then try again.") |
| `AccessDeniedHttpException` | 403 `forbidden` with the policy's message | 403 page showing the same message |
| `NotFoundHttpException` | `request_not_found` when the matched route is under `api.v1.requests.`, otherwise `not_found` | 404 page; an unknown web URL reaches the `fallback` route (`Web\FallbackController`) inside the `web` group, so its 404 page shows the signed-in header like any other |
| `MethodNotAllowedHttpException`, `PostTooLargeException` | 405 with `Allow`; 413 `payload_too_large` | Same statuses; on the web, `Web\FallbackController` rebuilds the router's 405 with `Allow` (200 with `Allow` for `OPTIONS`), and a form post over `post_max_size` gets the 4xx fallback with its 413 before anything reads the body, so no session starts and the sign-in limiter counts nothing |
| `MalformedJsonException`, `InvalidQueryParameterException`, `InvalidCredentialsException` (API only) | 400 `malformed_json`; 400 `invalid_query_parameter` with `errors`; 401 `invalid_credentials` with `WWW-Authenticate: Bearer` | Not raised on the web |
| Any other `HttpExceptionInterface` | A 4xx keeps its status with `http_error` (an untrusted `Host` outside `local` and `testing` is a 400, SD-27); a 5xx other than 503 keeps its status with the generic `server_error` body ([Status-Code Policy](04-api-design.md#status-code-policy)) and is reported | [S8](../wireframes/S8-error-pages.md) pages; any other 4xx gets the 4xx fallback, and any other 5xx keeps its status with `errors/5xx`, which reuses the generic 500 view with the Reference and its own code in the eyebrow ("Error 502"), whatever `APP_DEBUG` says (Sam, 2026-12-08), and is reported |
| `ThrottleRequestsException` | 429 with `retry_after` | `login.store`: back to Sign In with the throttle message on Email Address |
| Maintenance (503) | `service_unavailable`, with no `Retry-After` unless `php artisan down --retry` sets one | 503 page on the minimal layout, with the Reference and no link; the guard runs before the `web` group, so no session starts and a guest on a protected page is not sent to Sign In. `/up` keeps answering on both |
| Any other `Throwable` | Generic 500 `server_error` | `App\Http\Responses\ServerErrorPage`: the generic `errors/500` view whatever `APP_DEBUG` says (it returns null for JSON callers, HTTP exceptions, thrown responses, validation, authentication and domain rejections, which render as above) |

- Laravel converts `AuthorizationException` and `ModelNotFoundException` before render callbacks run; `getMessage()` keeps the policy's text, and the default "No query results for model [App\Models\ServiceRequest] 42" is never shown. Any other `HttpExceptionInterface` with status 404 maps the same way.
- A `DomainRuleException` is logged at info as `domain.rejected` (code, status, user id, route name, request id) and never reported as an error (`ShouldntReport`); a policy denial is logged as `authz.denied` (SD-21). Each is logged once, for the web and the API alike, by a logging callback registered before the renderers; `DomainRejectionRedirect` writes no log line of its own.
- The web renderers (`DomainRejectionRedirect`, `ServerErrorPage`) are registered before the API envelope, and each decides "JSON caller" through `ApiErrorResponse::wanted()`, the same test `shouldRenderJsonWhen()` uses.
- Any other `Throwable` gets the generic 500 **whatever `APP_DEBUG` is**, reported with its stack trace; the log context carries the correlation ID and Laravel adds the user id.
- An HTTP exception is an expected answer and is not reported, unless it is a failure on the server's side: any 5xx but 503 (such as `abort(502)`) is reported like any other `Throwable`, with its stack trace and the correlation ID, so the Reference on its page or in its `server_error` envelope finds a log line. `bootstrap/app.php` calls `stopIgnoring(HttpException::class)`, then a `dontReportWhen()` filter skips every 4xx and every 503, maintenance included. That filter and `ApiErrorResponse` share the one rule, `App\Support\ErrorStatus::isServerFailure()`, so the report and the envelope cannot drift apart.
- `respond()` adds `X-Correlation-ID` to every error response. 5xx views use the minimal layout, read `Context::get('correlation_id')` and never print `$exception->getMessage()`. Local debugging uses `php artisan pail`, not the debug page.
- Error bodies never carry exception class names, SQL, file paths, stack traces, `debug` blocks or anything from a request the caller cannot see. Envelope and messages: [Error Envelope](04-api-design.md#error-envelope); pages: [S8](../wireframes/S8-error-pages.md).

## Configuration Changes from Laravel Defaults

Every change from the Laravel 13 skeleton, in one place.

| Setting | Laravel 13 Default | This Project | Why |
|---|---|---|---|
| `config/hashing.php` (published): `driver` | `env('HASH_DRIVER', 'bcrypt')` | `'argon2id'` (literal) | SD-01 |
| `config/app.php`: `cipher` | `'AES-256-CBC'` | `'AES-256-GCM'` | SD-02 |
| `config/app.php`: `debug` | `(bool) env('APP_DEBUG', false)` | `env('APP_ENV', 'production') === 'production' ? false : (bool) env('APP_DEBUG', false)` | SD-23 |
| `config/app.php`: `display_timezone` (new) | n/a | `env('APP_DISPLAY_TIMEZONE', 'America/Toronto')` | D-13 |
| `config/app.php`: `name` | `env('APP_NAME', 'Laravel')` | `env('APP_NAME', 'Campus IT Service Request Tracker')` | RG.10 |
| `config/auth.php`: `timebox_duration` (new key) | framework default 200000 | `400000` | SD-05 |
| `config/session.php`: `lifetime` | 120 | 60 (`SESSION_LIFETIME`) | D-32 |
| `config/session.php`: `encrypt` | false | true (`SESSION_ENCRYPT`) | SD-26 |
| `config/session.php`: `expire_on_close` | `env('SESSION_EXPIRE_ON_CLOSE', false)` | `env('SESSION_EXPIRE_ON_CLOSE', true)` | SD-26 |
| `config/session.php`: `secure` | `env('SESSION_SECURE_COOKIE')` | `env('SESSION_SECURE_COOKIE', ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true))` | SD-26 |
| `config/sanctum.php`: `guard` | `['web']` | `[]` | D-14 |
| `config/sanctum.php`: `expiration` | null | `(int) env('SANCTUM_EXPIRATION', 480)` | SD-06 |
| `config/sanctum.php`: `token_prefix` | `env('SANCTUM_TOKEN_PREFIX', '')` | `env('SANCTUM_TOKEN_PREFIX', 'srt_')` | Recognizable in leak scans |
| `config/sanctum.php`: `routes` (new key) | absent (route registered) | `false` | Bearer-only API needs no `/sanctum/csrf-cookie` (D-14) |
| `config/filesystems.php`: `disks.local.serve` | `true` | `false` | No file-serving or signed-upload routes (RG.8, SD-09) |
| `config/cors.php` (published): `allowed_origins` | `['*']` | `[]` | SD-19 |
| `config/database.php` (sqlite): `busy_timeout` | null | 5000 | [Concurrency](03-domain-and-data-design.md#concurrency-handling) |
| `config/database.php` (sqlite): `journal_mode` | null | `'wal'` | Concurrency |
| `config/database.php` (sqlite): `transaction_mode` | `'DEFERRED'` | `'IMMEDIATE'` | Concurrency (Laravel applies it on PHP 8.4+; `App\Database\SQLiteConnection`, registered in `AppServiceProvider::register()`, on 8.3) |
| `config/database.php` (every connection: sqlite, mysql, mariadb, pgsql, sqlsrv): `mask_bindings_in_exception_messages` (new key) | absent in the skeleton (false) | `true` (literal) | SD-21 |
| `config/database.php` (mysql, mariadb): `isolation_level` (new key) | absent (the server default, REPEATABLE READ on InnoDB) | `'READ COMMITTED'` | The reload after a lost compare-and-swap sees the current row ([Concurrency](03-domain-and-data-design.md#concurrency-handling)); PostgreSQL defaults to READ COMMITTED |
| `config/demo.php` (new): `show_accounts` | n/a | `(bool) env('DEMO_SHOW_ACCOUNTS', false)` | D-24 |
| `bootstrap/app.php`: routing | `withRouting(web: ..., commands: ..., health: '/up')` | `withRouting(web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/auth.php'], api: __DIR__.'/../routes/api.php', commands: ..., then: fn () => Route::get($healthCheck, HealthController::class)->name('health'))`, with `$healthCheck = '/up'` declared once above it, the path the maintenance exception also uses; no `health:` argument | [API Design](04-api-design.md) and web routes ([Wireframes](../wireframes/README.md)) |
| `bootstrap/app.php`: middleware | skeleton | prepend `AssignCorrelationId`, `SecurityHeaders`; append `RejectApiOptions` (after `HandleCors`, so a plain `OPTIONS` on an API URL is the JSON 405); `api(prepend: [ForceJsonResponse::class, RejectMalformedJson::class])`; `redirectGuestsTo(fn () => route('login'))`; `redirectUsersTo(fn () => route('requests.index'))`; `trustHosts()`; `preventRequestsDuringMaintenance(except: [$healthCheck])` (SD-27) | [API Design](04-api-design.md) and [Security Decisions](#security-decisions) |
| `bootstrap/app.php`: exceptions | skeleton | [Error Handling and the Correlation ID](#error-handling-and-the-correlation-id) | D-18 |
| `app/Providers/AppServiceProvider.php`: `boot()` | empty | `Model::shouldBeStrict(! $this->app->isProduction())`; `Date::use(CarbonImmutable::class)`; `DB::prohibitDestructiveCommands($this->app->isProduction())`; `ThrottleRequests::shouldHashKeys(false)`; `RateLimiter::for('sign-in', ...)`, `RateLimiter::for('api', ...)` with `LimiterKey` digests (SD-04); `Route::pattern('serviceRequest', '[0-9]+')`; `Route::bind('serviceRequest', ...)` (one binding for the web and the API); view composers giving the layouts and the 4xx error views `viewer`, and both layouts `showEnvironmentBanner` (the 500 and 503 views make no session or authentication calls) | [API Design](04-api-design.md) and [Security Decisions](#security-decisions) |
| `routes/console.php`: schedule | skeleton example | `Schedule::command('sanctum:prune-expired --hours=24')->daily()` and `Schedule::command('session:garbage-collect')->hourly()` | SD-06, SD-26 |
| `config/session.php`: `lottery` | `[2, 100]` | `[0, 100]`: no request deletes sessions | SD-26 |
| `lang/en/auth.php` (new; merges with the framework's file): `failed`, `throttle`, `signed_out`, `sign_in_to_continue`, `session_ended`, and the groups `sign_in` and `demo_accounts` (M4) | Laravel copy | The two sign-in messages in [API Design](04-api-design.md), the three Sign In information messages in [S9](../wireframes/S9-messages-and-session-warning.md#copy), and the Sign In page and Demo Accounts panel copy in [S1](../wireframes/S1-sign-in.md#copy) | Copy rules |
| `phpunit.xml`: env and flags | `BCRYPT_ROUNDS=4` and others | remove `BCRYPT_ROUNDS`; add `ARGON_MEMORY=1024`, `ARGON_TIME=1`, `ARGON_THREADS=1`, `APP_DEBUG=false`, `LOG_CHANNEL='null'` (quoted, because `env()` reads a bare `null` as PHP null, which names no channel and sends log lines to the emergency log; tests that assert log records switch to a Monolog `TestHandler` channel of their own; nothing floods the output); no `APP_KEY` (tests set an ephemeral key); keep in-memory SQLite, `CACHE_STORE=array`, `SESSION_DRIVER=array`; `failOnRisky`, `failOnWarning`, `failOnDeprecation`, `failOnEmptyTestSuite`, `beStrictAboutOutputDuringTests`; suites Unit, Feature, Arch | [Test Strategy](06-test-strategy.md) |
| `phpstan.neon` (new): `parseModelCastsMethod` | n/a (Larastan's default is `false`) | `true` | A documented Larastan parameter, not a baseline or an ignore: without it Larastan reads only the `casts()` PHPDoc and treats enum-cast attributes as strings |
| `.env.example`: contents | skeleton | `APP_NAME="Campus IT Service Request Tracker"`, `APP_ENV=local`, `APP_KEY=` (empty), `APP_DEBUG=false`, `APP_URL=http://localhost:8000`, `APP_DISPLAY_TIMEZONE=America/Toronto`, `LOG_CHANNEL=stack`, `LOG_STACK=daily`, `LOG_DAILY_DAYS=14`, `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=60`, `SESSION_ENCRYPT=true`, `SESSION_EXPIRE_ON_CLOSE=true`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `MAIL_MAILER=log`, `MAIL_FROM_ADDRESS="it-requests@example.com"`, `SANCTUM_EXPIRATION=480`, `DEMO_SHOW_ACCOUNTS=true` (commented: honoured only when `APP_ENV=local`); comments give production values; no AWS, Redis, Memcached, Vite or `BCRYPT_ROUNDS` lines; no secrets | SD-22 |
| `.gitignore`: env files | `.env`, `.env.backup`, `.env.production` | `.env*` with `!.env.example`, keeping the skeleton's `/auth.json`, `/storage/*.key` and `/vendor` lines | SD-22 |
| `.gitignore`: Claude Code files | skeleton (check at M0) | `/.claude/settings.local.json` ignored; `.claude/skills/` (the uoft-brand skill and `contrast.php`) tracked, so `.claude/` is never ignored as a whole | D-34; personal settings stay local |
| `.gitattributes`: line endings | the repository's `* text=auto` | the skeleton's `* text=auto eol=lf` with its diff and export-ignore lines, plus `*.sh text eol=lf` and `*.sqlite binary` | Windows checkouts keep LF (Pint, the Docker entrypoint, README parsing) |
| Removed files | skeleton | `package.json`, `vite.config.js`, `.npmrc`, `resources/css/app.css`, `resources/js/*`, `resources/views/welcome.blade.php` (the `/` closure becomes the `home` redirect), `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`, `password_reset_tokens` table, the `test@example.com` seed user, the skeleton's Laravel Boost `AGENTS.md` and `CLAUDE.md` (replaced with project conventions) | D-02 |

The Docker image (not a production image) starts from PHP's `php.ini-production` and also sets `expose_php=Off` and `zend.exception_ignore_args=On`. `docker-smoke` read both in the running container on its one run, on 2026-12-08 at `b13de79` (run 48036380290); Sam removed the job the same day, so CI never builds the image, and a change to these settings is checked by hand with `docker compose up --build`. Its `.env` comes from `.env.example` on the first start, so it runs in `local`, like `composer dev`.

Outside `local`, `APP_URL` must be the address the app is served at, because `trustHosts()` trusts only its host and its subdomains (SD-27). `.env.example` should say so in its production comments; AI tools may not read `.env*` files, so that comment is Sam's to add.

## Privacy and Data Minimization

The app collects only name, email and role (SD-30). Everything else here is a by-product of running it.

| Data | Stored In | Notes |
|---|---|---|
| Name, email (lowercased), role | `users` | Never hard-deleted |
| Password hash | `users.password` | Argon2id; removed under SSO |
| Title, description | `service_requests` | Free text that may hold personal details; never deleted |
| Notes, actor, actor role | `history_entries` | Append-only; every note is visible to the requester |
| IP address, user agent | `sessions` | Until the session expires; encrypted payload |
| Token digest, device name | `personal_access_tokens` | SHA-256 digest; expired tokens pruned daily |
| Rate-limiter keys | `cache` | HMAC-SHA-256 digests, no plain email or IP (A-20) |
| User id, IP, correlation ID | Daily logs | Ids and codes only; kept 14 days |

- The `users` table has no UTORid, student or employee number, or phone number. Requesters see agents' names but not their email addresses; agents see requesters' names and email addresses (A-16).
- The description hint says "Do not include passwords." ([S3](../wireframes/S3-new-request.md)), and agent-facing note fields say the requester can see the note ([S6](../wireframes/S6-request-detail-agent.md)). The SQLite file stays outside `public/` (`chmod 600` on servers).
- **Demo data:** obviously fictional names with the role in the name, emails at `example.com`, and no phone numbers, room numbers, asset tags, UTORids, student or employee numbers, SINs or other identifiers; factories avoid Faker name, email and identifier providers. The one demo password (`DemoSeeder::PASSWORD`) appears only in the README Demo Accounts table, the local-only Demo Accounts panel, the README Curl Walkthrough and tests ([Domain and Data Design](03-domain-and-data-design.md)).

## Production Path

SD-31 (LATER) builds seams only: `SessionController` and `TokenController` alone touch passwords, nothing is keyed on email or name, and `'mode' => env('AUTH_MODE', 'password')` comes later. The options are UTORid via Shibboleth (SAML 2.0, UTORMFA, Grouper `isMemberOf` role mapping; Sam's `uoft-shibboleth-sso` playbook) or Microsoft Entra ID (OIDC via Socialite).

| Area | In Production |
|---|---|
| Web sign-in | UTORid via Shibboleth creates the same web session |
| API tokens | Entra ID (OIDC) tokens, or tokens issued only after SSO sign-in; the password-for-token endpoint is turned off |
| Passwords and roles | No local passwords (logged break-glass mode); roles from SSO group membership |
| Keys | SAML SP signing and encryption keys RSA-3072 or larger, RSA-SHA256 signatures (never RSA-SHA1), assertion encryption AES-256-GCM (never AES-CBC) |
| Exceptions | Entra's 2048-bit signing keys and any other IdP-imposed exception go into the information risk assessment |
| TLS proxy | Behind a proxy or load balancer that terminates TLS, the deployment trusts that proxy (`$middleware->trustProxies(at: ...)` in `bootstrap/app.php`), so `$request->isSecure()` sees HTTPS; otherwise HSTS is never sent |

Already wired: secure cookies outside `local` and `testing` (SD-26), HSTS in production over HTTPS (SD-15), debug forced off (SD-23) and destructive commands refused (SD-27). Managed PostgreSQL with least-privilege grants, a `__Host-` cookie, PHP 8.4 or later, central logging, a retention schedule and the information risk assessment are future improvements ([Project Plan](02-project-plan.md)).

## Verification

Test descriptions, tiers and CI gates are in [Test Strategy](06-test-strategy.md).

| Decision | Tests |
|---|---|
| SD-01 | T-170 |
| SD-02 | T-171 |
| SD-03 | T-130 to T-134 |
| SD-04 | T-055, T-072, T-132, T-133 |
| SD-05 | T-071, T-132 |
| SD-06 | T-070, T-073, T-074, T-078 |
| SD-07 | T-003, T-006, T-024, T-173 |
| SD-08 | T-085, T-089 |
| SD-09 | T-077, T-173 |
| SD-10 | T-013, T-020, T-033 |
| SD-11 | T-052, T-178 |
| SD-12 | T-119 |
| SD-13 | T-053 to T-064 |
| SD-14 | T-140, T-150, T-175 |
| SD-15 | T-179; CI `readme-smoke` (no `X-Powered-By` over real HTTP, which the test client cannot show); the image's `expose_php` was read once, by `docker-smoke` on 2026-12-08, before the job was removed |
| SD-16 | T-172, T-176 |
| SD-17 | T-173 (controllers do not use `DB`) |
| SD-18 | T-123, T-134, T-154 |
| SD-19 | T-121 |
| SD-20 | T-117, T-152 |
| SD-21 | T-117; the image's `zend.exception_ignore_args` was read once, by `docker-smoke` on 2026-12-08, before the job was removed |
| SD-22 | T-177 |
| SD-23 | Code review (config is read at boot) |
| SD-24 | T-162 |
| SD-25 | T-105 to T-107 |
| SD-26 | T-134, T-183 |
| SD-27 | T-178 (trusted hosts, destructive commands and immutable dates, beside strict models); T-114 and T-152 (maintenance mode) |
| SD-28 | CI `quality` |
| SD-29 | T-174 |
| SD-30 | T-163 |
| SD-31 | n/a |

The correlation ID also has T-115, T-116, T-118 and T-034 (RC.5). TLS verification (RC.8) relies on the CI guard grep (`.github/guards/tls-off.txt`) and `Http::preventStrayRequests()` in `TestCase`. The probes in [Milestones](07-milestones.md) repeat the key checks by hand.
