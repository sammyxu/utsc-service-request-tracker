# F01 | Sign-In and Roles

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Milestones:** M2 (with parts in M0, M1, M3 and M4) | **Requirements:** R1.1 to R1.10 (plus RG.5, RG.6, RG.8, RG.9, RC.1, RC.2 and RC.9)

> **Settled 2026-12-06:** D-24 (Demo Accounts panel; Q-10) | D-15 (422 for token-request fields; Q-06) | D-01 and D-02 (Laravel 13, Blade; Q-07) | D-05 (provisional lifecycle) | Q-01 (official lifecycle table) | Q-03 (hosting or stack in the missing brief sections)

## In Short

- Browsers sign in through Laravel's session guard; API clients use Sanctum bearer tokens (8-hour expiry, revocable). Nothing is custom (RC.9).
- Each user has exactly one role, `requester` or `agent`, set only by the seeder. `ServiceRequestPolicy` checks it on every route, so hidden buttons are never the only guard.
- Four fictional demo accounts share `demo-password`; `DemoSeeder` refuses to run outside `local` and `testing`, even with `--force`.
- One generic failure message hides whether an account exists; the sixth attempt in a minute is throttled.
- No registration, password reset or Remember Me. UTORid or Microsoft Entra ID single sign-on is named for production, not built.

## The Brief Says

> | # | Feature | Expectations |
> |---|---|---|
> | 1 | Sign-in and roles | At least two roles (Requester, Agent). Provide seeded demo accounts: at least two requesters and one agent. Document the credentials in your README (demo accounts only). |

## What It Means

- **Sign-in** is email and password against seeded accounts, through vetted framework mechanisms only. Feature 7's "401" implies authenticated endpoints, so token issuance belongs here (R1.9).
- **Roles:** exactly two; staff, faculty and students are all Requesters (RG.9, A-02). The server enforces roles; the UI only hides what a role cannot do.
- **Demo accounts:** two per role, so that assignment, Take Over and the assigned-agent rule are visible (D-23). "Demo accounts only" means the published passwords never work anywhere real (R1.8, SD-24).
- **Not included:** registration, password reset, 2FA, Remember Me, multi-role accounts, CAPTCHA, account lockout and any password-skipping "sign in as" route (custom authentication, rejected in D-24). Scope: [Project Plan](../plans-and-milestones/02-project-plan.md).

## User Stories

- As a requester, I want to sign in with my email address and password, so that I can submit and follow my own requests.
- As a requester or agent on a shared campus computer, I want Sign Out to end my session, so that nobody else can act as me.
- As an API client, I want a bearer token that expires and can be revoked, so that scripts can call the API without a browser session.
- As an agent, I want the server to refuse actions outside each user's role, so that only the right people change requests.

## Requirements and Acceptance Criteria

Types: E explicit | I implicit | A assumption (documented in the README). E and I are Must.

| ID | Source (Verbatim) | Type | Acceptance Criterion |
|---|---|---|---|
| R1.1 | "Sign-in" | E | A seeded account signs in with email and password and lands on `/requests`: My Requests (requester) or Request Queue (agent). |
| R1.2 | "Sign-in" | I | Wrong credentials show "Your email address or password is incorrect." on Email Address; the email is kept, the password cleared; the sixth attempt in a minute is throttled. |
| R1.3 | "Sign-in" | I | Sign Out (POST) ends the session; protected pages then redirect to Sign In. |
| R1.4 | "At least two roles (Requester, Agent)" | E | Every user holds exactly one role, `requester` or `agent`; the header shows "Riley Requester \| Requester". |
| R1.5 | "roles" | I | The server enforces roles: actions belonging to the other role return 403 in the API; in the UI, policy denials show the 403 page with the policy's message, and role rejections on a state change return to the detail page with the 403 message in the error summary; hidden buttons are never the only guard. |
| R1.6 | "Provide seeded demo accounts: at least two requesters and one agent" | E | `composer setup` seeds Riley Requester, Robin Requester, Avery Agent and Alex Agent; all four can sign in. |
| R1.7 | "Document the credentials in your README" | E | The README Demo Accounts table lists name, role, email and password for all four accounts; a test signs in with each row. |
| R1.8 | "(demo accounts only)" | E | No real credentials or secrets in the repository or its history; `.env.example` has an empty `APP_KEY`; `DemoSeeder` refuses to run outside `local` and `testing`. |
| R1.9 | implied by "401" in feature 7 | I | `POST /api/v1/tokens` with demo credentials returns a bearer token; without a valid token every protected endpoint returns 401 JSON. |
| R1.10 | "seeded demo accounts" and "internal tool" | A | No Register or Forgot Password links or routes; the README names UTORid (Shibboleth, SAML) or Microsoft Entra ID (OIDC) single sign-on as the production replacement. |

F01 also owns these general requirements; F02 to F04 build what RG.5 and RG.6 say:

| ID | Source (Verbatim) | Type | Acceptance Criterion |
|---|---|---|---|
| RG.5 | "Requester: any campus user who submits requests and follows their progress" | E | A requester can submit requests and, for each own request, see the state, assigned agent and history. |
| RG.6 | "Agent: an IT staff member who works on requests" | E | An agent can open the Request Queue, assign a request to themselves, change its state and add notes. |
| RG.8 | "a simple internal tool" | I | Guests are redirected to Sign In from every page except Sign In, `/up` and static files; every API endpoint except `POST /api/v1/tokens` returns 401 without a token; there is no registration. |
| RG.9 | "staff, faculty and students" | A | All campus users are Requesters; no affiliation sub-roles (A-02). |

And these project constraints, not required by the brief but binding on the design:

| ID | Source (Verbatim, from the Project Constraints) | Acceptance Criterion |
|---|---|---|
| RC.1 | "hash passwords with Argon2id (the default is bcrypt)" | Published `config/hashing.php` has `'driver' => 'argon2id'`; seeded hashes start with `$argon2id$`. |
| RC.2 | "set the encrypter cipher to AES-256-GCM (the default is AES-256-CBC)" | `config/app.php` `'cipher' => 'AES-256-GCM'`; `APP_KEY` generated at install, after the cipher change. |
| RC.9 | "Use the framework's built-in, vetted mechanisms for the demo accounts" | Laravel session guard (`Auth::attempt`) for the web and Sanctum tokens for the API; no custom authentication or session code. |

**Given, When, Then (R1.8):** given `APP_ENV=production`, when `php artisan db:seed --force` runs, then `DatabaseSeeder` skips `DemoSeeder`; when `php artisan db:seed --class=DemoSeeder --force` runs, then `DemoSeeder::run()` throws and nothing is written.

## Rules and Behaviour

### Sign-In, Sign-Out and Sessions

- `Auth\SessionController` (D-20, SD-03): `Auth::attempt($credentials, false)`, then `session()->regenerate()`; sign-out runs `Auth::logout()`, `session()->invalidate()` and `session()->regenerateToken()`. Routes: `GET /sign-in` (`login`), `POST /sign-in` (`login.store`, `throttle:sign-in`) and `POST /sign-out` (`logout`).
- **Redirects:** sign-in goes to the intended URL, else `/requests` | a signed-in user on `/sign-in` goes to `/requests` | sign-out goes to `/sign-in` with "You have signed out." | a guest on a protected page goes to `/sign-in` with "Sign in to continue." (after a POST from an expired session: "Your session ended, so your last change was not saved. Sign in, then try again."), then back to that page after signing in.
- Credentials are checked only by `Auth::attempt()` or `Auth::guard('web')->validate()`, timeboxed at 400000 µs, so unknown emails and wrong passwords look identical (SD-05).
- **Throttling** (`sign-in` limiter, SD-04): 5 attempts per minute per email and IP, and 20 per minute per IP, on `POST /sign-in` and `POST /api/v1/tokens`; no lockout; keys are HMAC-SHA-256 digests (`LimiterKey`).
- **Sessions:** 60 idle minutes, encrypted, ended when the browser closes, with a warning five minutes ahead (D-32, SD-26).

### Roles and Role Enforcement

- `App\Enums\Role`: `requester` ("Requester") and `agent` ("Agent"), one per user in `users.role` (default `'requester'`), not mass-assignable; no route changes it.
- `auth` or `auth:sanctum` guards every route except `home`, `login`, `login.store`, token issuance and `health` (T-173). An invisible request is a 404 before any role check ([F03 View Requests](F03-view-requests.md), D-16).
- `ServiceRequestPolicy` decides roles through Form Request `authorize()` (returning `Gate::inspect()`, never `can()`, so its message survives) and `can:` middleware; the current role is read on every request, tokens included. Matrix: [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

The `transition` row and the state-change rejection depend on the roles the lifecycle puts on each edge.

| Policy Ability | Allowed For | Denial Message (403 `forbidden`) |
|---|---|---|
| `create` | Requesters | "Only requesters can submit requests." |
| `assign` | Agents | "Only agents can assign requests." |
| `transition` | Agents, or the owning requester when any requester rule exists | "Only agents can change the state of a request." (reachable only if the lifecycle gives requesters no rules) |

Denials: API 403 `forbidden` with the message | web 403 page with the message (fallback "Your account does not have permission to do this.") | a web state change refused for the role returns to the detail page with "Only :who can move :number to :to." in the error summary.

### Demo Accounts, Seeder Guard and Panel

- Riley Requester and Robin Requester (Requester), Avery Agent and Alex Agent (Agent), ids 1 to 4, at `first.last@example.com`, share `demo-password` (`DemoSeeder::PASSWORD`, hashed with Argon2id at seed time). It appears only in the README, the panel and tests. Table: [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).
- **Guard (SD-24):** `DatabaseSeeder` calls `DemoSeeder` only when `app()->environment(['local', 'testing'])`, and `DemoSeeder::run()` checks again and throws otherwise, so `--force` cannot bypass it.
- **Panel (D-24, Should):** "Sign In as Riley Requester" posts email and password to the normal `POST /sign-in`, so there is no second authentication path. It shows only when `config('demo.show_accounts')` is true **and** `app()->environment('local')`. Sam accepted it on 2026-12-06 (Q-10); it is still on the cut line.

### Production Sign-In (Named, Not Built)

UTORid via Shibboleth (SAML) or Microsoft Entra ID (OIDC) would replace local passwords, with a future `AUTH_MODE` turning off the password-for-token endpoint; only `SessionController` and `TokenController` touch passwords today (SD-31, [Security and Privacy Design](../plans-and-milestones/05-security-and-privacy-design.md)).

## Screens and Copy

| Screen | Labels (Title Case) | Messages (Sentence Case) |
|---|---|---|
| [S1 Sign In](../wireframes/S1-sign-in.md) | Title and H1 "Sign In"; Email Address; Password; button "Sign In" | "Sign in to submit and follow IT service requests." \| "This demo uses local accounts. A campus deployment would use UTORid sign-in instead." |
| S1 Demo Accounts panel | H2 "Demo Accounts"; card H3 "Riley Requester \| Requester"; button "Sign In as Riley Requester" | "Shown only in local environments. All accounts and data are fictional." \| "riley.requester@example.com \| Password: demo-password" |
| Header ([Wireframes](../wireframes/README.md)) | ":name \| :role"; "Sign Out"; nav "My Requests" and "New Request", or "Request Queue" | Local banner: "Demo environment \| All people and requests are fictional" |
| [S9 Messages and Session Warning](../wireframes/S9-messages-and-session-warning.md) | "Your Session Is About to End"; "Stay Signed In"; "Sign Out" | Redirect messages above |
| [S8 Error Pages](../wireframes/S8-error-pages.md), 403 | "Access Denied"; "You Do Not Have Access to This Page" | The policy's message |

No Remember Me, Forgot Password or CAPTCHA; field attributes are in S1.

## API

| Method | Path | Purpose | Who | Success | Error Codes (Besides 429, 500, 503) | Tier |
|---|---|---|---|---|---|---|
| POST | `/api/v1/tokens` | Exchange email and password for a token | Anyone | 201 | 400 `malformed_json`, 401 `invalid_credentials`, 422 `validation_failed` | Must |
| DELETE | `/api/v1/tokens/current` | Revoke the token used on this call | Signed In | 204 | 401 | Must |

- The 201 `data` holds `token`, `token_type` (`Bearer`), `expires_at` and `user` (with `role` and `role_label`). Tokens carry the `srt_` prefix, are stored as SHA-256 digests (A-20), expire after 480 minutes and have no refresh.
- Bearer only (`'guard' => []`, no `statefulApi()`). Without a valid token, protected endpoints return 401 `unauthenticated` with `WWW-Authenticate: Bearer`. `POST /tokens` checks in order: 400 → 429 → 422 → 401 `invalid_credentials` → 201. Contract: [API Design](../plans-and-milestones/04-api-design.md) | [F07 REST API](F07-rest-api.md).

## Data

`users`: `email` (unique, stored lowercased), `password` (Argon2id hash), `role` (string(16), default `'requester'`) and `remember_token` (kept because the session guard reads it at sign-out under strict mode). Also `personal_access_tokens`, `sessions` (encrypted) and `cache` (rate limiter); `password_reset_tokens` is removed. Home: [Domain and Data Design](../plans-and-milestones/03-domain-and-data-design.md).

## Validation and Errors

`Auth\SignInRequest` and `Api\IssueTokenRequest` share these rules and messages (home: [API Design](../plans-and-milestones/04-api-design.md)):

| Field | Rules | Messages |
|---|---|---|
| `email` | `required`, `string`, `email`, `max:254` (lowercased before use) | "Enter your email address." \| "Enter an email address in the correct format, like name@example.com." (`string` and `email`) \| "Email address must be 254 characters or fewer." |
| `password` | `required`, `string`, `max:1024` (never trimmed, never logged) | "Enter your password." (`required` and `string`) \| "Password must be 1,024 characters or fewer." |
| `device_name` (token only) | `nullable`, `string`, `max:100` | "Device name must be 100 characters or fewer." |
| Credentials rejected | `Auth::attempt` or `validate` fails | "Your email address or password is incorrect." (web: on `email`; API: 401 `invalid_credentials`) |
| Throttled | `sign-in` limiter | "Too many sign-in attempts. Try again in :seconds seconds." (pluralized with `trans_choice`: "Try again in 1 second."; web: on `email`; API: 429 `rate_limited`) |

`lang/en/auth.php` overrides `failed` and `throttle`. Seeder refusal: `RuntimeException('DemoSeeder creates accounts with published passwords and runs only in the local or testing environment.')`.

## Edge Cases

- Mixed-case or padded emails are trimmed and lowercased, so they sign in; passwords are never trimmed.
- An `email[]` array gets the format message and counts as an empty email for the limiter.
- The sixth attempt in a minute fails even with the right password; a throttled token request gets 429 before validation.
- A post after the session expired lands on Sign In with the session-ended message and saves nothing; only clients sending no `Sec-Fetch-Site` header see the 419 page.
- A session cookie on the API, or a garbage, revoked or expired token, gets 401. Outside `local`, the panel stays hidden even with `DEMO_SHOW_ACCOUNTS=true`.

## Tests

Run: `composer test -- --group=f1`; catalogue: [Test Strategy](../plans-and-milestones/06-test-strategy.md#test-catalogue). None of the brief's three mandatory tests (T-001 to T-003) belongs to F01.

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](../plans-and-milestones/03-domain-and-data-design.md#dropping-in-the-official-table).

T-023 and T-141 depend on the lifecycle.

| ID | Layer | Intent | Tier |
|---|---|---|---|
| T-023 | API | Owner refused on agent-only pairs (403 `forbidden`), allowed on requester rules | Must |
| T-047 | API | Unauthenticated assignment: 401 | Must |
| T-055 | API | `email[]` on token issuance: 422, never 500 | Should |
| T-061 | API | Agent cannot create (403 `forbidden`) | Must |
| T-070 | API | Token issuance: 201, Bearer, `expires_at` about 8 hours ahead, user with role | Must |
| T-071 | API | Wrong password and unknown email: identical 401 bodies | Must |
| T-072 | API | Sixth token attempt in a minute: 429 with `Retry-After` | Should |
| T-073 | API | No token on any protected endpoint: 401 `unauthenticated` | Must |
| T-074 | API | Garbage, revoked and expired tokens: 401 | Must |
| T-077 | INT | Policy matrix for owner, other requester and agent | Should |
| T-123 | API | Signed-in web session on the API: 401 | Should |
| T-130 | WEB | Sign In page labels; no Register or Forgot Password | Must |
| T-131 | WEB | Landing page by role; header shows name and role | Must |
| T-132 | WEB | Failed sign-in: one message, email kept, password cleared; `email[]` never 500 | Must |
| T-133 | WEB | Sixth attempt refused even with the right password; no email, IP or MD5 in limiter keys | Should |
| T-134 | WEB | Sign Out (POST only) ends the session; session id regenerated at sign-in; session config | Should |
| T-135 | WEB | Guests redirected to Sign In with "Sign in to continue." | Must |
| T-141 | WEB | No agent controls for requesters; Take Over confirm page is a 403 for them | Must |
| T-151 | WEB | Page shell, including the header's name and role | Should |
| T-154 | INT | `PreventRequestForgery` is in the `web` group | Should |
| T-157 | WEB | Panel only locally with the flag on; buttons post to `/sign-in` | Should |
| T-160 | CLI | Four accounts seeded with the right roles | Must |
| T-162 | CLI | `DemoSeeder` refuses outside `local` and `testing`, even with `--force` | Must |
| T-165 | DOC | Each README demo account signs in with its role | Must |
| T-170, T-171 | INT | Hash driver `argon2id`; cipher AES-256-GCM | Must |
| T-173, T-174 | STATIC | Route audit; weak-crypto scan | Should |

RG.5 and RG.6 are proven by T-136, T-139, T-142 and T-146, owned by F02 to F04.

## Open Questions and Assumptions

- **Q-10:** is the panel acceptable, given it puts the demo passwords in the Sign In page HTML? Answered 2026-12-06: yes, behind two guards (D-24).
- **Q-03:** sections 1, 3 and 4 might have set hosting or a stack, which would change the panel's risk (GAP-3). Answered 2026-12-06: they cannot be obtained, and the defaults stand (local review, no hosting).
- Answered 2026-12-06: **Q-06** (422, D-15) | **Q-07** (Laravel 13 and Blade, D-01, D-02) | **Q-01** (the provisional lifecycle stands, so the requester's `transition` ability and T-023 stay). Still on its default: **Q-11** (the 403 page says "IT support").
- **Assumptions:** A-02 (one role per user) | A-03 (seeded accounts; SSO in production) | A-18 (local review, no secrets) | A-20 (token digests). Home: [Requirements Review](../plans-and-milestones/01-requirements-review.md).

## Definition of Done

- [ ] Every Must test above is green; each Should test is green or recorded as cut.
- [ ] After `composer setup`, all four accounts sign in and land on the right page.
- [ ] The README Demo Accounts table matches `DemoSeeder::ACCOUNTS` (T-165).
- [ ] Probe list items 14 and 17 pass ([Milestones](../plans-and-milestones/07-milestones.md#probe-list)).
- [ ] No Register, Forgot Password or Remember Me anywhere; the README names the SSO replacement.
- [ ] D-24 confirmed with the panel behind both guards, or the panel dropped.
- [ ] `composer ci` is green; commit `feat: add session sign-in and demo seeders`.
