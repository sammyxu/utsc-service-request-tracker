# Agent Guide | Campus IT Service Request Tracker

How AI coding assistants (and people) work in this repository. `CLAUDE.md` points here.

## The Docs Are the Spec

- The planning documents in `docs/` are the approved specification. Start at `docs/plans-and-milestones/README.md`: its table "How the Documents Fit Together" says which document owns each fact. Where documents disagree, follow the owner and report the conflict.
- Build milestone by milestone, as `docs/plans-and-milestones/07-milestones.md` describes: Must before Should, domain before delivery, and a green `composer ci` at the end of every milestone.
- Before writing code for a milestone, read the sections the milestone names, the feature specs in `docs/features/` whose Milestones column includes it, and the wireframes it links.
- Do not edit `docs/`, `.claude/skills/` or `public/css/tokens.css` unless the task names the file. Report doc changes that are needed instead.
- The lifecycle is the brief's official table (D-05), which Sam supplied on 2026-12-07; it is quoted in `docs/plans-and-milestones/01-requirements-review.md` (The Brief). Only `app/Enums/ServiceRequestState.php` and `app/Lifecycle/Lifecycle.php` name state pairs, and tests check them against `tests/Fixtures/lifecycle.php`, which is transcribed separately from that table (never from 03's Transition Rules or from application code) and reviewed line by line by Sam.
- Never edit `tests/Fixtures/lifecycle.php` (drafted on 2026-12-07 by an isolated agent that saw only the brief's table) and never write the three brief tests, T-001 to T-003: Sam writes those by hand. If a test disagrees with the fixture, report it; never change either side to match.

## Commands

Prefix PHP and Composer commands with `XDEBUG_MODE=off` unless you are measuring coverage.

| Command | What It Does |
|---|---|
| `composer setup` | Full reset: installs, creates `.env` from `.env.example` if it is missing, generates a new key, rebuilds and seeds the SQLite database |
| `composer dev` | Serves the app at `http://localhost:8000` (`php artisan serve`; never `php artisan dev`, which needs Node) |
| `composer test` | The whole suite; works straight after `composer install`, with no `.env` |
| `composer test -- --group=f5` | One feature's tests (`f1` to `f10`), or `--group=brief` |
| `composer test:coverage` | The suite with the 85% minimum on `app/` (sets `XDEBUG_MODE=coverage` itself) |
| `composer lint` / `composer format` | Pint check / Pint fix |
| `composer analyse` | Larastan level 8, no baseline |
| `composer ci` | `composer validate --strict`, lint, analyse, test, `composer audit` |
| `composer demo:reset` | Rebuilds and reseeds the database |

No Node: never add `package.json`, Vite, Tailwind, Alpine, Livewire, Filament or Inertia.

## Security

- **Approved cryptography only:** Argon2id for passwords (the hashing driver is the literal `'argon2id'`) and AES-256-GCM for encryption (the `app.cipher` setting). HMAC-SHA-256 or SHA-256 lookup digests appear only where the docs say so (rate-limiter keys, Sanctum token digests; A-20). Never MD5, SHA-1, DES, 3DES, RC4, ECB or AES-CBC in project code: T-174 and the CI guard (`.github/guards/weak-crypto.txt`) enforce this.
- **No secrets in tracked files:** `.env` is git-ignored and never committed; `.env.example` holds no secrets (empty `APP_KEY`, `APP_DEBUG=false`); tests use a throwaway key. Never paste real credentials or real personal data anywhere.
- **TLS verification stays on** (`.github/guards/tls-off.txt`). The app makes no outbound HTTP calls, and tests call `Http::preventStrayRequests()`.
- **No eval-style code or unescaped output:** no `eval`, `new Function`, `innerHTML`, `outerHTML`, `insertAdjacentHTML` or `document.write`. Blade uses `{{ }}`, never `{!! !!}` or `HtmlString`. No inline scripts, event-handler attributes or `style` attributes: the Content Security Policy blocks them.
- **Generic errors:** an unexpected failure shows a generic message and the correlation ID (shown as "Reference"); details go only to the logs, which hold ids and codes, never passwords, tokens, titles, descriptions, notes or email addresses.
- **No custom authentication or session code:** Laravel's session guard for the web, Sanctum bearer tokens for the API. Production sign-in (UTORid via Shibboleth, or Microsoft Entra ID) is named, not built.
- **Visibility before permission:** a request the caller cannot see is a 404, through the `{serviceRequest}` route binding and `visibleTo`.
- **Fictional data only:** demo people are obviously fictional, at `example.com`, with no Canadian identifiers. `DemoSeeder` runs only in the `local` and `testing` environments.

## Architecture Rules

- Routes hold no logic. Controllers never query or write the database (no `DB` facade) and never decide rules.
- Form Requests write nothing; `authorize()` delegates to the policy through `Gate::inspect()`.
- The policy never decides per-transition rules; `App\Lifecycle` never touches the database or HTTP.
- Actions are `final`, have one public `handle()`, and never read `Request`, the session or `auth()`.
- Models hold no workflow rules. Views and resources ask `Lifecycle::availableTo()` and the policy instead of computing permissions.
- No `env()` outside `config/`.

## Naming

- The code noun is `ServiceRequest` (`service_requests`, `{serviceRequest}`, `$serviceRequest`); `$request` always means `Illuminate\Http\Request`. Copy and API paths say "request".
- "State", never "status". "Assigned agent" (`assigned_agent_id`, label "Assigned Agent").
- "Correlation ID", never "request ID": header `X-Correlation-ID`, key `correlation_id`, UI label "Reference".
- Enums are string-backed with snake_case values and a Title Case `label()`. Error codes are snake_case; log events are dot-separated (`service_request.transitioned`).

## Writing

- Canadian English: colour, behaviour, centre, catalogue, licence (noun).
- Title Case for headings, page titles, labels, buttons, table headers, nav items and tab names.
- Sentence case for body copy, help text, hints, messages, errors and Pest test descriptions.
- Separate inline items with " | ", never a middle dot.
- The README is written in Sam's voice (first person).

## Testing

- Pest 4 on in-memory SQLite. Feature tests get `RefreshDatabase` from `tests/Pest.php`. Never use `DatabaseTruncation`, `migrate:fresh` or `db:wipe` inside a test.
- Every test implements a row of the catalogue in `docs/plans-and-milestones/06-test-strategy.md`. Put its ID, tier, milestone and requirements in a comment above it (`// T-170 | Must | M0 | RC.1`), start its description with the ID (`'T-170 the hash driver is argon2id ...'`) and give it its feature group (`->group('f1')`). The six brief tests (T-001 to T-006) are the exception, though the comment above each still carries its ID. The three API tests are named in the brief's exact words and carry `brief`, `f9` and their feature groups. The web twins carry `brief` and their feature groups, and their names are the same words followed by " in the web UI".
- Every denial has a positive control; a rejection writes nothing; test data comes through the actions; errors are asserted exactly.
- Tests never read `.env`: `Tests\TestCase` loads the empty `tests/Fixtures/empty.env`, and test settings live in `phpunit.xml`.
- Never commit `->only()`: CI runs Pest with `--ci`, which ignores it.
- Keep the items the plan marks for hand-writing plain and readable, so Sam can review them line by line: the lifecycle fixture, the three brief tests, `Lifecycle.php`, the actions, the policy, and the sign-in and token controllers.

## Styling

- Any change to CSS in `public/css`, or to the markup, classes, icons or visible copy of a Blade layout, view or component, goes through the uoft-brand skill: `.claude/skills/uoft-brand/SKILL.md`.
- Colour values live only in `public/css/tokens.css`; components use its roles and tone pairs, never a literal colour.
- After any token change, run `php .claude/skills/uoft-brand/scripts/contrast.php` until it exits 0. Never delete, narrow or lower an annotation to make it pass.

## Commits and AI Usage

- Small Conventional Commits: `chore:`, `feat:`, `test:` and `docs:`. AI-assisted commits end with a `Co-Authored-By:` trailer naming the assistant.
- Record each significant AI-assisted step in `docs/ai-usage-log.md`.
- Never commit `.env`, database files, `vendor/` or secrets.
