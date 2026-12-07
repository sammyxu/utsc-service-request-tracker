# Domain and Data Design

**Status:** Draft for Review | **Last Updated:** 2026-12-06 | **Related:** [Project Plan](02-project-plan.md) | [API Design](04-api-design.md) | [Security and Privacy Design](05-security-and-privacy-design.md) | [Test Strategy](06-test-strategy.md)

## In Short

- Two roles, Requester and Agent, one per user. Visibility comes before permission: a request a user cannot see is a 404, identical to a missing one. `ServiceRequestPolicy` decides what a role may do at all; `Lifecycle` decides each state change.
- A provisional lifecycle (six states, 14 rules over 9 edges) stands in for the lifecycle table missing from the pasted brief; the table cannot be obtained (Q-01), so Sam confirmed this lifecycle for the build and the submission. Only two production files name state pairs, so the official table would drop in in about two hours if it ever turned up.
- Assignment is a field, not a state: Assign to Me, or Take Over after a confirm step. Only the assigned agent makes agent changes.
- Every change is one transaction: reload, optional `expected_state` check, compare-and-swap `UPDATE`, then an append-only history entry, all stamped with one `now()`.
- Three application tables with portable string columns and `restrictOnDelete()` foreign keys; nothing is hard-deleted. Numbers such as SR-0042 derive from the id; times are stored in UTC and shown in Toronto time.
- Seeds: four fictional demo accounts sharing `demo-password` (local and testing only) and 20 requests replayed through the real actions.

> **Settled 2026-12-06:** D-01 (Laravel 13 on PHP 8.3+) | D-05 (provisional lifecycle, with Q-04) | D-07 (only the assigned agent makes agent changes, with Q-05) | D-15 (422 for invalid fields, including a missing required note) | D-16 (404 for another requester's request) | D-24 (Demo Accounts panel) | Q-01 (official lifecycle table) | Q-03 (time box, which decides whether the Minimal Fallback applies)

Validation rules, messages and the API contract live in the [API Design](04-api-design.md); screens and on-screen copy in the [wireframes](../wireframes/README.md). D- IDs are in the decisions register of the [Project Plan](02-project-plan.md), SD- IDs in the [Security and Privacy Design](05-security-and-privacy-design.md), T- IDs in the [Test Strategy](06-test-strategy.md), and GAP-, Q- and A- IDs in the [Requirements Review](01-requirements-review.md). Feature specs built on this document: [F01](../features/F01-sign-in-and-roles.md) | [F03](../features/F03-view-requests.md) | [F04](../features/F04-work-a-request.md) | [F05](../features/F05-lifecycle-rules.md) | [F06](../features/F06-history.md) | [F08](../features/F08-database.md).

## Roles and Permissions

### Roles and Actor Archetypes

Two roles (`App\Enums\Role`): `requester` (label "Requester") and `agent` (label "Agent"). One role per user, stored in `users.role`, set only by seeders (SSO group mapping in production). The permission tables use these archetype codes:

| Code | Archetype |
|---|---|
| G | Guest (not signed in) |
| RO | Requester who owns the request |
| RX | Another requester |
| AA | Agent who is the request's assigned agent |
| AO | Agent; the request is assigned to a different agent |
| AU | Agent; the request is unassigned |

### Permissions Matrix

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

The matrix assumes the request is in the rule's source state; otherwise the lifecycle answers first with 409. "n/a" means a combination the invariants make impossible (In Progress, On Hold, Resolved and Closed always have an assigned agent). For a state change, the first failing domain check wins in this order: 409 `stale_state`, 409 `invalid_transition`, 403 `forbidden`, 403 `not_assignee`, 422 on `note`. The full precedence for every endpoint is in the [API Design](04-api-design.md).

| Action | G | RO | RX | AA | AO | AU |
|---|---|---|---|---|---|---|
| Sign in or get a token | Yes | Redirected to `/requests` (web) | Same | Same | Same | Same |
| List requests | 401 or redirect | Own only | Own only | All, with filters | All, with filters | All, with filters |
| View a request and its history | 401 or redirect | Yes | 404 | Yes | Yes | Yes |
| Submit a request | 401 or redirect | Yes, as themselves | Yes, as themselves | 403 `forbidden` | 403 `forbidden` | 403 `forbidden` |
| Edit or delete a request | No route (405) | No route | No route | No route | No route | No route |
| Assign to Me | 401 | 403 `forbidden` | 404 | 200, no change | 409 `already_assigned` (use Take Over) | 200 if not final |
| Take Over (`take_over_from`) | 401 | 403 `forbidden` | 404 | 200, no change | 200 if not final and `take_over_from` matches | 200 (treated as Assign to Me) |
| Start Work (New to In Progress) | 401 | 403 `forbidden` | 404 | 200 | 403 `not_assignee` | 403 `not_assignee` |
| Put on Hold (In Progress to On Hold) | 401 | 403 `forbidden` | 404 | 200, note required | 403 `not_assignee` | n/a |
| Resume Work (On Hold to In Progress) | 401 | 403 `forbidden` | 404 | 200 | 403 `not_assignee` | n/a |
| Resolve Request (In Progress to Resolved) | 401 | 403 `forbidden` | 404 | 200, note required | 403 `not_assignee` | n/a |
| Resolved to Closed | 401 | 200 as "Confirm Resolution" | 404 | 200 as "Close Request" | 403 `not_assignee` | n/a |
| Reopen Request (Resolved to In Progress) | 401 | 200, note required | 404 | 200, note required | 403 `not_assignee` | n/a |
| Cancel Request (New, In Progress, On Hold to Cancelled) | 401 | 200, note optional | 404 | 200, note required | 403 `not_assignee` | 403 `not_assignee` (New only) |
| Any change to a Closed or Cancelled request | 401 | 409 `invalid_transition` | 404 | 409 | 409 | 409 |
| Assign a Closed or Cancelled request | 401 | 403 `forbidden` | 404 | 409 `request_in_final_state` | 409 | 409 |
| Edit or delete history | No route (405) | Never | Never | Never | Never | Never |
| Change a role | No route | Never | Never | Never | Never | Never |
| Revoke own API token | 401 | Yes | Yes | Yes | Yes | Yes |

### Where Each Check Lives

| Check | Mechanism | Result |
|---|---|---|
| Signed in | `auth` (web) or `auth:sanctum` (API) route middleware | Redirect to Sign In or 401 `unauthenticated` |
| Can see the request | `Route::bind('serviceRequest', ...)` resolving through `ServiceRequest::visibleTo($user)`, digits only | 404 `request_not_found` |
| Role may do this kind of action at all | `ServiceRequestPolicy`: `viewAny` (true), `view` (visible), `create` (requester), `assign` (agent), `transition` (agent, or the owning requester when any requester rule exists) via Form Request `authorize()`, which returns `Gate::inspect()` | 403 `forbidden` with the policy's message (the web 403 page shows it) |
| Pair allowed, role on the edge, assigned agent, note | `TransitionServiceRequest` using `Lifecycle` (see [Lifecycle](#lifecycle)) | 409, 403, 422 in the precedence order above |
| Takeover, final state, idempotence | `AssignServiceRequest` (see [Assignment Rules](#assignment-rules)) | 200, 409 |

The policy never decides per-transition rules; the lifecycle never touches HTTP. Views and resources ask `Lifecycle::availableTo()` and the policy instead of computing permissions.

Visibility comes before permission (SD-07, SD-08): `visibleTo` returns every request for agents and only their own for requesters, so another requester's request gets the same 404 as a missing one ([Security and Privacy Design](05-security-and-privacy-design.md)).

## Lifecycle

The brief's lifecycle table was not in the pasted copy (GAP-1), and Sam confirmed on 2026-12-06 that it cannot be obtained (Q-01). The provisional lifecycle below (D-05) is therefore the lifecycle the app is built and submitted on, under the M6 submission gate's genuine-gap case. Only `app/Enums/ServiceRequestState.php` and `app/Lifecycle/Lifecycle.php` name state pairs in production code; seed story paths, copy, tests and docs follow the steps in [Dropping In the Official Table](#dropping-in-the-official-table).

### States

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

| Code | Label | Initial | Final | Requires Assigned Agent | Sets `resolved_at` | Meaning (Requester Help Text) |
|---|---|---|---|---|---|---|
| `new` | New | Yes | No | No | No | "Submitted and waiting for an agent." |
| `in_progress` | In Progress | No | No | Yes | No | "An agent is working on it." |
| `on_hold` | On Hold | No | No | Yes | No | "Paused while the agent waits for something, such as a part, a vendor or an approval. The latest note explains why." |
| `resolved` | Resolved | No | No | Yes | Yes | "The agent believes it is fixed. Confirm the resolution or reopen the request." |
| `closed` | Closed | No | Yes | Yes (kept) | No | "Finished. No further changes can be made." |
| `cancelled` | Cancelled | No | Yes | No | No | "Withdrawn or cancelled. No further changes can be made." |

"Final" is derived: a state is final when no rule leaves it (`Lifecycle::isFinal()`). Spelling: code `cancelled`, label "Cancelled" (keep both even if the official table says "Canceled"; note it in the README).

### Transition Rules

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

One rule per (from, to, role). Agent rules require the actor to be the request's assigned agent (`assignedAgentOnly: true`, D-07). Requester rules require the actor to own the request. Every rule keeps the assigned agent unchanged, sets `updated_at`, and writes one `state_changed` history entry in the same transaction.

| # | From | To | Allowed Actor | Action Key | Button Label | Precondition | Note | Side Effects Beyond the History Entry |
|---|---|---|---|---|---|---|---|---|
| 1 | New | In Progress | Assigned agent | `start` | Start Work | Request assigned to the actor | Optional | None |
| 2 | In Progress | On Hold | Assigned agent | `hold` | Put on Hold | Actor is the assigned agent | **Required** | None |
| 3 | On Hold | In Progress | Assigned agent | `resume` | Resume Work | Actor is the assigned agent | Optional | None |
| 4 | In Progress | Resolved | Assigned agent | `resolve` | Resolve Request | Actor is the assigned agent | **Required** | Sets `resolved_at` |
| 5 | Resolved | Closed | Assigned agent | `close` | Close Request | Actor is the assigned agent; confirm step | Optional | Sets `closed_at` |
| 6 | Resolved | Closed | Requester (owner) | `close` | Confirm Resolution | Actor owns the request; confirm step | Optional | Sets `closed_at` |
| 7 | Resolved | In Progress | Assigned agent | `reopen` | Reopen Request | Actor is the assigned agent | **Required** | Clears `resolved_at` |
| 8 | Resolved | In Progress | Requester (owner) | `reopen` | Reopen Request | Actor owns the request | **Required** | Clears `resolved_at`; agent kept |
| 9 | New | Cancelled | Assigned agent | `cancel` | Cancel Request | Request assigned to the actor; confirm step | **Required** | Sets `closed_at` |
| 10 | In Progress | Cancelled | Assigned agent | `cancel` | Cancel Request | Actor is the assigned agent; confirm step | **Required** | Sets `closed_at` |
| 11 | On Hold | Cancelled | Assigned agent | `cancel` | Cancel Request | Actor is the assigned agent; confirm step | **Required** | Sets `closed_at` |
| 12 | New | Cancelled | Requester (owner) | `cancel` | Cancel Request | Actor owns the request; confirm step | Optional | Sets `closed_at`; agent (possibly none) kept |
| 13 | In Progress | Cancelled | Requester (owner) | `cancel` | Cancel Request | Actor owns the request; confirm step | Optional | Sets `closed_at`; agent kept |
| 14 | On Hold | Cancelled | Requester (owner) | `cancel` | Cancel Request | Actor owns the request; confirm step | Optional | Sets `closed_at`; agent kept |

**Totals:** 9 allowed (from, to) pairs carried by 14 rules; 36 ordered pairs, of which 6 are same-state and 21 other pairs are rejected (409 `invalid_transition`). Notes are at most 2,000 characters on every rule.

**Required-note messages and where each note is typed.** The messages are copy (sentence case), returned as a 422 on `note`. On-screen labels and hints for note fields live only in the [S4](../wireframes/S4-request-detail-requester.md), [S6](../wireframes/S6-request-detail-agent.md) and [S7](../wireframes/S7-confirm-steps.md) wireframes.

| Rules | Where the Note Is Typed | Required-Note Error (422 on `note`) |
|---|---|---|
| 2 | S6 shared note | "Enter a note explaining why the request is on hold." |
| 4 | S6 shared note | "Enter a note explaining what was done to resolve the request." |
| 7 | S6 shared note | "Enter a note explaining why the request is being reopened." |
| 8 | S4 reopen form | "Enter a note explaining what is still not working." |
| 9 to 11 | S7 confirm step, assigned agent | "Enter a reason for cancelling the request." |
| 1, 3 | S6 shared note | n/a |
| 5 | S7 confirm step, assigned agent | n/a |
| 6, 12 to 14 | S7 confirm step, requester | n/a |

Every agent-facing note field (the S6 shared note and the S7 Cancel, Close and Take Over steps) tells the agent that the requester can see it.

### State-by-State Matrix

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

Rows are the current state; columns the requested state. RO = owning requester; AA = assigned agent; "(note)" = note required for that actor; "same" = 409 `invalid_transition` with the same-state message; "x" = 409 `invalid_transition`.

| From / To | New | In Progress | On Hold | Resolved | Closed | Cancelled |
|---|---|---|---|---|---|---|
| **New** | same | AA | x | x | x | RO; AA (note) |
| **In Progress** | x | same | AA (note) | AA (note) | x | RO; AA (note) |
| **On Hold** | x | AA | same | x | x | RO; AA (note) |
| **Resolved** | x | RO (note); AA (note) | x | same | RO; AA | x |
| **Closed** | x | x | x | x | same | x |
| **Cancelled** | x | x | x | x | x | same |

### Available Actions by State and Viewer

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

What `Lifecycle::availableTo()` plus the assignment rules give each viewer (buttons in the UI, `actions` in the API). Verified by running the rule sketch on PHP 8.3.30. In the UI, Cancel Request and the agent's Close Request sit below a divider; Confirm Resolution is the requester's primary action. All three open a confirm step. The [S4](../wireframes/S4-request-detail-requester.md) and [S6](../wireframes/S6-request-detail-agent.md) wireframes set the on-screen order, which differs from rule order (for example, Resolve Request comes before Put on Hold).

| State | Owning Requester | Assigned Agent | Other Agent (Assigned Elsewhere) | Agent, Request Unassigned |
|---|---|---|---|---|
| New | Cancel Request | Start Work, Cancel Request | Take Over | Assign to Me |
| In Progress | Cancel Request | Put on Hold, Resolve Request, Cancel Request | Take Over | n/a |
| On Hold | Cancel Request | Resume Work, Cancel Request | Take Over | n/a |
| Resolved | Confirm Resolution, Reopen Request | Reopen Request, Close Request | Take Over | n/a |
| Closed | None (follow-up hint) | None | None | n/a |
| Cancelled | None (follow-up hint) | None | None | None |

**Why requester rules are included (D-05):** they close the loop without comments, and because the rules already vary by role, an official table with requester rows drops in without code changes. Removing requester rights (Q-04) deletes rules 6, 8 and 12 to 14, the six seeds that use them, Guided Tour step 1, the requester screen actions and their tests.

### Lifecycle Diagram

The provisional lifecycle above, validated with Mermaid 11.16.

```mermaid
stateDiagram-v2
    direction LR
    state "In Progress" as InProgress
    state "On Hold" as OnHold

    [*] --> New : Requester submits
    New --> InProgress : Start Work (assigned agent)
    InProgress --> OnHold : Put on Hold (assigned agent, note required)
    OnHold --> InProgress : Resume Work (assigned agent)
    InProgress --> Resolved : Resolve Request (assigned agent, note required)
    Resolved --> Closed : Close Request (assigned agent) or Confirm Resolution (requester)
    Resolved --> InProgress : Reopen Request (assigned agent or requester, note required)
    New --> Cancelled : Cancel Request
    InProgress --> Cancelled : Cancel Request
    OnHold --> Cancelled : Cancel Request
    Closed --> [*]
    Cancelled --> [*]

    note right of Cancelled
        Requester who owns it: note optional.
        Assigned agent: note required.
    end note
```

### Rules as Code

The lifecycle is typed code with an independent test fixture (D-06). A backed enum names the states, a static, framework-free `Lifecycle` class returns `TransitionRule` value objects, and a hand-written oracle checks both. Typed references let Larastan catch typos, there is one file to read, and a wrong rule cannot pass its own test. The enum cases and the rule list are provisional (see [Dropping In the Official Table](#dropping-in-the-official-table)); the two classes and their queries are not.

`app/Enums/ServiceRequestState.php`: backed enum with cases `New = 'new'`, `InProgress = 'in_progress'`, `OnHold = 'on_hold'`, `Resolved = 'resolved'`, `Closed = 'closed'`, `Cancelled = 'cancelled'`; methods `label(): string`, `requiresAssignedAgent(): bool`, `setsResolvedAt(): bool`, `isFinal(): bool` (delegates to `Lifecycle::isFinal($this)`).

`app/Lifecycle/TransitionRule.php`:

```php
final readonly class TransitionRule
{
    public function __construct(
        public ServiceRequestState $from,
        public ServiceRequestState $to,
        public Role $role,
        public string $action,                      // start | hold | resume | resolve | close | reopen | cancel
        public string $label,                       // Title Case button label
        public bool $noteRequired = false,
        public ?string $noteRequiredMessage = null, // sentence case; set when $noteRequired
        public bool $assignedAgentOnly = true,      // agent rules; requester rules are always owner-only
    ) {}

    public function permits(User $actor, ServiceRequest $serviceRequest): bool
    {
        if ($actor->role !== $this->role) {
            return false;
        }

        return match ($this->role) {
            Role::Requester => $serviceRequest->requester_id === $actor->id,
            Role::Agent => ! $this->assignedAgentOnly || $serviceRequest->assigned_agent_id === $actor->id,
        };
    }
}
```

`app/Lifecycle/Lifecycle.php` is static and framework-free, with a "PROVISIONAL" docblock ("stands in for the brief's missing lifecycle table", pointing to README > Lifecycle > How to Replace the Lifecycle). `initialState()` returns `S::New` (`ServiceRequestState` is imported as `S`). `rules()` returns the 14 rules of the [Transition Rules](#transition-rules) table, with the labels and required-note messages shown there; the six cancel rules are built with `array_map` over `$cancellable = [S::New, S::InProgress, S::OnHold]`. A rule with a required note reads:

```php
new TransitionRule(S::InProgress, S::OnHold, Role::Agent, 'hold', 'Put on Hold',
    noteRequired: true, noteRequiredMessage: 'Enter a note explaining why the request is on hold.'),
```

Its queries:

```php
// Queries (all pure):
// targetsFrom(S $from): list<S>               allowed next states for any role, in enum order (for messages)
// isFinal(S $state): bool                      no rule leaves the state
// rulesBetween(S $from, S $to): list<TransitionRule>
// ruleFor(S $from, S $to, Role $role): ?TransitionRule
// availableTo(User $actor, ServiceRequest $serviceRequest): list<TransitionRule>   rules from the current state that permits() the actor
```

**Derived from these two files:** server enforcement and messages in `TransitionServiceRequest`; buttons, labels and note rules in Blade; API `actions.transitions` and `GET /api/v1/meta`; "Allowed next states" in errors; the State filter options; badge text. **Not derived:** the test oracle `tests/Fixtures/lifecycle.php` (D-06).

**Integrity tests on the definition (T-016):** every rule uses known states and no rule loops to its own state; no duplicate (from, to, role); every state is reachable from the initial state and every non-final state has an exit; a rule entering a state that requires an assigned agent from one that does not is an agent rule with `assignedAgentOnly`; every note-required rule has a message; every label is Title Case; every action key is one of the seven listed.

**Invariants after every command (T-036):**

- State is a known code.
- In Progress, On Hold, Resolved and Closed have an assigned agent.
- `assigned_at` is null exactly when `assigned_agent_id` is null.
- `resolved_at` is set exactly in Resolved and Closed.
- `closed_at` is set exactly in final states.
- The assigned agent has role `agent`, the requester role `requester`.
- Exactly one `created` entry, first, `to_state` = `new`, actor = requester.
- The latest state-bearing entry's `to_state` equals `state`.
- Replaying `assignee_changed` entries gives `assigned_agent_id`.
- `updated_at` equals the latest entry's `created_at`.
- No timestamp precedes `created_at`; `resolved_at` is not after `closed_at`.
- No `state_changed` entry has `from_state` equal to `to_state`, and no `assignee_changed` entry has `from_agent_id` equal to `to_agent_id`.

### Assignment Rules

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

Assignment never changes the state (no assignment state in the default lifecycle). It is a field, `assigned_agent_id` plus `assigned_at` (D-08): the brief separates assigning from moving, and Take Over prevents deadlock when the assigned agent is away.

Endpoint: `PUT /api/v1/requests/{id}/assignee` (web: `PUT /requests/{serviceRequest}/assignee`), body fields optional: `take_over_from` (integer agent id), `note` (up to 2,000 characters). The assignee is always the caller. Outcomes in order (validation of `take_over_from` and `note`, a 422, runs between rows 1 and 2; messages are in the [API Design](04-api-design.md)):

| # | Situation | Result | History |
|---|---|---|---|
| 1 | Caller is not an agent | 403 `forbidden` "Only agents can assign requests." | None |
| 2 | Request is final (Closed, Cancelled) | 409 `request_in_final_state` | None |
| 3 | Caller is already the assigned agent | 200, no change (idempotent) | None |
| 4 | Unassigned (with or without `take_over_from`) | 200; `assigned_agent_id` = caller, `assigned_at` = now | `assignee_changed` from none to caller |
| 5 | Held by another agent, no `take_over_from` | 409 `already_assigned` (use Take Over instead) | None |
| 6 | Held by another agent, `take_over_from` equals that agent | 200; reassigned to the caller, `assigned_at` = now | `assignee_changed` from that agent to the caller, with the optional note |
| 7 | Held by another agent, `take_over_from` names someone else | 409 `already_assigned` (stale take-over message) | None |
| 8 | Compare-and-swap matches no row (a concurrent change) | 409 `already_assigned`, or `request_in_final_state` if the reload shows a final state | None |

Further rules:

- Requesters never assign (and see no assignment controls).
- There is no way to assign another agent or to unassign in v1.
- Transitions keep the assigned agent (including cancel and reopen).
- Take Over is offered in New, In Progress, On Hold and Resolved.
- The UI shows Take Over only through its confirm step, which posts `take_over_from`.

### Concurrency Handling

Every write is checked against the row as it is at the moment of the update, so no change applies to a state it was not evaluated against; conflicts become a 409 (D-10):

1. **Transaction:** every write runs in `DB::transaction(fn () => ..., attempts: 3)`; the closure reloads the row first, so a retry re-evaluates everything.
2. **Expected state:** if the client sent `expected_state` and it differs from the reloaded state, throw `StaleStateException` (409 `stale_state`). The web form always sends it; API clients may omit it.
3. **Compare-and-swap for transitions:** `ServiceRequest::query()->whereKey($id)->where('state', $from)->whereNullSafeEquals('assigned_agent_id', $agentId)->update(['state' => $to, 'updated_at' => $now, ...])`, plus `resolved_at` or `closed_at` (`whereNullSafeEquals` compiles to `is ?` on SQLite, `<=>` on MySQL and `is not distinct from` on PostgreSQL; never `whereRaw`). Zero rows changed: reload and throw `StaleStateException` naming the current state; nothing is written.
4. **Compare-and-swap for assignment:** the same builder guarded by `where('state', $state)` and `whereNull('assigned_agent_id')` (Assign to Me) or `where('assigned_agent_id', $takeOverFrom)` (Take Over). Zero rows: 409 as in row 8 of [Assignment Rules](#assignment-rules).
5. **One clock per command:** `$now = now()` once; it is written to the request's timestamps and the history entry's `created_at`.
6. **SQLite settings:** `journal_mode` `wal`, `busy_timeout` 5000, `foreign_key_constraints` true, `transaction_mode` `IMMEDIATE` (honoured on PHP 8.4+ only; harmless on 8.3; verified, M0 task 10 in the [Milestones](07-milestones.md)). Laravel retries "database is locked" for the outermost transaction.
7. **No `lockForUpdate()`:** it compiles to nothing on SQLite and the compare-and-swap is portable.
8. **UI:** Post/Redirect/Get; `submit-once.js` blocks double submission; a stale page gets the specific stale message and keeps the typed note.
9. **Tests:** the conflict path is tested deterministically, not with simulated parallel races: T-033 arms a one-shot `DB::beforeExecuting()` hook that changes the row just before the compare-and-swap `UPDATE` runs (details in the [Test Strategy](06-test-strategy.md)). On SQLite the zero-row branch is a safety net for MySQL and PostgreSQL: PHP 8.4+ serializes writers with IMMEDIATE transactions, and on PHP 8.3 a concurrent writer surfaces as "database is locked", which Laravel retries with a fresh reload. Only the hook test reaches that branch.

### Dropping In the Official Table

The official table cannot be obtained (Q-01, answered 2026-12-06), so this procedure is a contingency: it applies only if the table ever turns up. Applying it then means editing two rule files and one hand-written test fixture, then the seeds, copy and docs below (about two hours):

1. Transcribe the official table **by hand** into `tests/Fixtures/lifecycle.php` (states in the brief's order, final states, and `[from, to, actor, noteRequired]` rows, where actor is `requester`, `assigned_agent` or `any_agent`), citing the brief section in its header.
2. Run `composer test -- --group=f5`: failures show every place production differs.
3. Edit `app/Enums/ServiceRequestState.php` (cases, labels, `requiresAssignedAgent()`, `setsResolvedAt()`) and the rule list in `app/Lifecycle/Lifecycle.php` (expand "any state to X" into rows; "assigned agent" means `assignedAgentOnly: true`; "any agent" means `false`; "any note" means optional).
4. Update `DemoSeeder` story paths (SR-0001, SR-0002, SR-0004, SR-0006, SR-0007 and SR-0009 use requester rules), then `composer demo:reset`.
5. Update:
   - the README Lifecycle table and diagram (T-166 compares the table with the fixture)
   - the OpenAPI `State` schema
   - status lines in `lang/en/requests.php` (a generic fallback covers new states)
   - `lang/en/transitions.php` (note labels, hints, confirm-step copy and success messages keyed by action key, with a generic fallback for unknown keys)
   - the badge tone mapping in `public/css/components.css` and each new state's badge icon (each state maps to a tone pair from `public/css/tokens.css`, as in the wireframes' [Badge Colours](../wireframes/README.md#badge-colours) table, and no token is added; a grey fallback shows a new state until it is mapped)
   - assumptions A-07 to A-13 (in the [Requirements Review](01-requirements-review.md))
   - T-016's action-key list
   - the [F04](../features/F04-work-a-request.md) to [F06](../features/F06-history.md) specs and the [wireframes](../wireframes/README.md) in `docs/`
6. Re-pick the example pairs and expected copy in T-001, T-002, T-023 and T-029, and the seed numbers and expected output in the README Guided Tour (in [F10 README](../features/F10-readme.md#guided-tour-fixed-seed-numbers)) and the Curl Walkthrough (in the [API Design](04-api-design.md)), if their states disappear.
7. Delete A-01, the README callout, the OpenAPI "PROVISIONAL codes" description, the PROVISIONAL docblocks and the PROVISIONAL markers in the planning documents (including the callouts in this document).

No controller, policy, route, view logic or migration changes (`state` is `string(32)`).

**Special cases:**

| If the Official Table Has | Then |
|---|---|
| An "Assigned" state | Add the case, a New to Assigned rule labelled "Assign to Me", and a six-line branch in `AssignServiceRequest` that applies that rule (one `state_changed` entry with the agent columns filled) |
| "Open" | It renames `new` |
| "Completed" or "Done" | It renames `resolved` (decide which state sets `resolved_at`) |
| No Resolved and Closed split | It means the minimal shape (see [Minimal Fallback](#minimal-fallback)) |
| Reopening Closed | Add a row and clear `closed_at` |
| "Canceled" | Keep code `cancelled` and label "Cancelled"; note it in the README |

> **Note for Sam:** in the "Assigned" case the `state_changed` entry carries agent columns, which [Event Types](#event-types) (agent columns null on `state_changed`) and the T-036 replay invariant (built from `assignee_changed` entries) do not yet allow; adjust both together.

### Minimal Fallback

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

Does not apply: Sam has about 30 hours or more (Q-03, answered 2026-12-06). It stays for reference; the trigger and everything else that would be dropped are in the cut line in the [Milestones](07-milestones.md).

- **States:** `new`, `in_progress`, `resolved` (final), `cancelled` (final).
- **Rules:** agents only, with D-07 flipped to any agent (`assignedAgentOnly: false`, so no deadlock and no Take Over):
  - New to In Progress ("Start Work")
  - In Progress to Resolved (note required, sets `resolved_at` and `closed_at`, "Resolve Request")
  - New to Cancelled (note required, "Cancel Request")
- **Shape:** its edges are a strict subset of the default's; 16-pair matrix.

> **Note for Sam:** this plan does not yet say how In Progress keeps an assigned agent in this shape: with `assignedAgentOnly: false`, an agent could Start Work on an unassigned request, which the T-036 invariant and the T-016 entry-rule check reject. Settle this before switching.

## History

History is the append-only record of a request's submission, assignment changes and state changes (D-09), written in the same transaction as the change it records, so it is complete and replayable.

### Event Types

| Event (`event`) | Written When | `from_state` | `to_state` | `from_agent_id` | `to_agent_id` | `note` | Actor |
|---|---|---|---|---|---|---|---|
| `created` | A request is submitted | null | `new` | null | null | null | The requester |
| `assignee_changed` | Assign to Me or Take Over changes the assigned agent | null | null | Previous agent or null | The caller | Optional | The agent |
| `state_changed` | Any successful transition | Previous state | New state | null | null | As submitted (required by some rules) | The requester or agent who acted |

No entry is written for a no-op (assigning yourself again) or for any rejected attempt. The `new` in the `created` row is the provisional initial state (`Lifecycle::initialState()`); the event types themselves do not depend on the lifecycle.

### Entry Fields

Column types are in [History Entries](#history-entries). Beyond the types:

- `actor_id` is never null; a future automation would use a seeded non-login "IITS Automation" user. `actor_role` is a snapshot of the role at the time.
- `from_state` and `to_state` hold state codes as strings; labels are resolved with `ServiceRequestState::tryFrom($code)?->label() ?? $code` so retired codes still render.
- `note` is plain text as typed, trimmed, up to 2,000 characters, line breaks kept.
- `created_at` is UTC, the command's single `now()`, equal to the request's `updated_at` for that change. No `updated_at` (`const UPDATED_AT = null`).

### Immutability

Model guards alone are bypassed by the query builder, so immutability is enforced in layers:

- Only `SubmitServiceRequest`, `AssignServiceRequest` and `TransitionServiceRequest` create entries, inside the same transaction as the change they record (the seeder replays these actions too).
- `HistoryEntry::booted()` registers `updating` and `deleting` listeners that throw `LogicException('History entries are append-only.')`.
- No route updates or deletes history; API `PUT`, `PATCH` and `DELETE` on history URLs return 405.
- SQLite triggers (migration runs them only when `DB::getDriverName() === 'sqlite'`):

```sql
CREATE TRIGGER history_entries_block_update BEFORE UPDATE ON history_entries
BEGIN SELECT RAISE(ABORT, 'history_entries is append-only'); END;
CREATE TRIGGER history_entries_block_delete BEFORE DELETE ON history_entries
BEGIN SELECT RAISE(ABORT, 'history_entries is append-only'); END;
```

- Foreign keys use `restrictOnDelete()`: a request with history cannot be deleted, and users referenced by history are never hard-deleted. Requests are never deleted (cancel instead).
- Tests use `RefreshDatabase`, never `DatabaseTruncation` (Laravel truncates SQLite with `DELETE FROM`, which the trigger blocks). Inside tests, never call `migrate:fresh` or `db:wipe` (on in-memory SQLite, `db:wipe` runs `VACUUM` inside the test transaction and fails): T-161 seeds twice with `$this->seed(DatabaseSeeder::class)`, and T-168 runs `migrate:rollback` then `migrate` (SQLite DDL is transactional). The repeatability of `migrate:fresh --seed` on a file database is checked by `readme-smoke` and probe 17.
- Production note (README): on MySQL or PostgreSQL the application's database user gets only `SELECT` and `INSERT` on `history_entries`; equivalent triggers are a Stretch item.

### Visibility

Anyone who can view the request sees every entry, including every note (no internal notes; every agent-facing note field, the S6 shared note and the S7 Cancel, Close and Take Over steps, tells the agent that the requester can see it). Requesters see agent names, never agent emails; agents also see the requester's email on the detail page. Rejected attempts (403, 409, 422) are logged at info level as `domain.rejected` with the correlation ID, never written to history. Logging and the correlation ID are covered in the [Security and Privacy Design](05-security-and-privacy-design.md).

### Ordering

`ORDER BY created_at, id` everywhere (UI and API): oldest first, and same-second entries keep insertion order. The UI renders an ordered list (`<ol>`).

### Display Copy (Web)

The History section appears on the request detail pages ([S4](../wireframes/S4-request-detail-requester.md) and [S6](../wireframes/S6-request-detail-agent.md)).

- Section heading "History"; count line (sentence case) "1 entry, oldest first" or ":count entries, oldest first".
- Meta line per entry (rendered with `<x-meta>`, visually " | "): ":name | :role | :time", for example "Avery Agent | Agent | 6 Dec 2026, 2:30 p.m." (`:role` is the snapshot `actor_role` label).
- Sentences (sentence case):
  - `created`: "Submitted the request in the :state state." (`:state` is the `to_state` label: "Submitted the request in the New state.")
  - `state_changed`: "Changed the state from :from to :to." (screen readers get the words; no arrow glyphs)
  - `assignee_changed`, from none: "Assigned the request to themselves."
  - `assignee_changed`, from another agent: "Took over the request from :previous."
- Note paragraph: label "Note" then the note, escaped, `white-space: pre-wrap`.

### API Shape

Embedded as `history` in single-request responses (view, create, assign, transition) and returned alone by `GET /api/v1/requests/{id}/history` (unpaginated). Entry fields: `id`, `event`, `actor` (`{id, name, role}`), `actor_role`, `from_state`, `from_state_label`, `to_state`, `to_state_label`, `from_agent`, `to_agent` (each `{id, name, role}` or null), `note`, `created_at`. Example: [API Design](04-api-design.md).

## Identifiers and Dates

### Identifiers

- **Primary keys:** `bigint` auto-increment (`$table->id()`, which is `integer primary key autoincrement` on SQLite, so ids are never reused). Gaps are fine.
- **Request number:** accessor `ServiceRequest::number` returns `sprintf('SR-%04d', $this->id)`: "SR-0042"; "SR-12345" past 9,999. Never stored, never accepted in URLs or filters, never parsed in v1. Shown in lists, headings, page titles, messages and the API `number` field. Deriving it is race-free, readable over the phone and needs no sequence table (D-12).
- **URLs:** the integer id (`/requests/42`, `/api/v1/requests/42`); the `{serviceRequest}` parameter is digits only (global `Route::pattern('serviceRequest', '[0-9]+')`, SD-07), so `/requests/abc` and `/requests/SR-0042` return 404.
- **Users:** integer ids, exposed in the API (`requester.id`, `assigned_agent.id`, `take_over_from`).
- **Correlation ID:** a ULID per HTTP request (`Str::ulid()`, 26 Crockford base32 characters, for example `01KC2Z8Q4N6V3J5T7W9X1Y2Z3A`), see D-19 and the [Security and Privacy Design](05-security-and-privacy-design.md).

### Timestamps

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

| Column | UI Label | Set When | Cleared When |
|---|---|---|---|
| `created_at` | Submitted | Submission | Never |
| `updated_at` | Last Updated | Every successful command (equals the latest history entry's `created_at`) | Never |
| `assigned_at` | Assigned | Assign to Me or Take Over | Never in v1 (Return to Queue would clear it) |
| `resolved_at` | Resolved | Entering a state whose `setsResolvedAt()` is true (Resolved) | Leaving it for a non-final state (reopen) |
| `closed_at` | Closed or Cancelled (by state) | Entering a final state | Never (final states have no exits) |

Lists show Submitted and Last Updated; the detail page shows every non-null date. All timestamps come from the application clock (one `now()` per command), never database defaults.

### Time Zone Policy

Store UTC, display Toronto time (D-13), which is safe across daylight saving changes.

- Store UTC: `config('app.timezone')` stays `'UTC'`; `Date::use(CarbonImmutable::class)` in `AppServiceProvider`.
- Display in `config('app.display_timezone')` (new key; env `APP_DISPLAY_TIMEZONE`, default `America/Toronto`).
- Sort by stored UTC values, never by formatted strings.
- Footer (sentence case, `<x-meta>`): "Campus IT Service Request Tracker | All times are Eastern Time (Toronto)".

### Display Format

`App\Support\DisplayTime::format(DateTimeInterface $at): string` converts to the display zone, formats with PHP's `'j M Y, g:i'` and appends " a.m." or " p.m." (from `'A'`). No ICU, so output is identical on every PHP build. Rendered by `<x-time :at="$date" />` as `<time datetime="2026-12-06T19:30:00Z">6 Dec 2026, 2:30 p.m.</time>` (`datetime` is the UTC Zulu string). One format everywhere: lists, details, history and error-page references.

Fixtures (verified on PHP 8.3.30 on 2026-12-06):

| Stored (UTC) | Displayed (Toronto) | Zone | Case |
|---|---|---|---|
| 2026-12-06T19:30:00Z | 6 Dec 2026, 2:30 p.m. | EST | Standard time |
| 2026-07-01T18:30:00Z | 1 Jul 2026, 2:30 p.m. | EDT | Daylight time |
| 2026-12-06T17:00:00Z | 6 Dec 2026, 12:00 p.m. | EST | Noon |
| 2026-05-02T04:00:00Z | 2 May 2026, 12:00 a.m. | EDT | Midnight |
| 2026-11-01T05:30:00Z | 1 Nov 2026, 1:30 a.m. | EDT | Before clocks fall back |
| 2026-11-01T06:30:00Z | 1 Nov 2026, 1:30 a.m. | EST | Repeated hour after falling back |
| 2026-03-08T06:59:00Z | 8 Mar 2026, 1:59 a.m. | EST | Before clocks spring forward |
| 2026-03-08T07:00:00Z | 8 Mar 2026, 3:00 a.m. | EDT | After clocks spring forward |
| 2026-12-07T03:15:00Z | 6 Dec 2026, 10:15 p.m. | EST | UTC date differs from local date |

### API Date Format

Every timestamp is UTC ISO 8601 with seconds and `Z`, via `toIso8601ZuluString()`: `"2026-12-06T19:30:00Z"` (Laravel's default JSON serialization adds microseconds, so resources format explicitly). Null dates are `null`; keys are always present.

## Data Model

### Tables

Types are Laravel schema types. "Null" = nullable. All foreign keys are `foreignId(...)->constrained(...)` with explicit delete behaviour. `service_requests` declares `$table->timestamp('created_at'); $table->timestamp('updated_at');` and `history_entries` declares `$table->timestamp('created_at');`, never `timestamps()` (which creates nullable columns); the values always come from the command's single `$now`.

#### Users

`users` (skeleton migration `0001_01_01_000000_create_users_table.php`, edited: `role` added, `password_reset_tokens` removed)

| Column | Type | Null | Default | Constraints and Notes |
|---|---|---|---|---|
| `id` | `id()` bigint | No | auto-increment | Primary key |
| `name` | string(255) | No | | Fictional in seeds |
| `email` | string(255) | No | | Unique (`users_email_unique`); stored lowercased |
| `email_verified_at` | timestamp | Yes | null | Skeleton column, unused |
| `password` | string(255) | No | | Argon2id hash (`$argon2id$...`) |
| `role` | string(16) | No | `'requester'` | `Role` enum cast; index `users_role_index`; not mass-assignable; least privilege by default |
| `remember_token` | string(100) | Yes | null | Kept because the session guard reads it at sign-out under strict mode; Remember Me is never offered |
| `created_at`, `updated_at` | timestamp | Yes | null | Laravel timestamps |

#### Service Requests

`service_requests` (`*_create_service_requests_table.php`)

| Column | Type | Null | Default | Constraints and Notes |
|---|---|---|---|---|
| `id` | `id()` bigint | No | auto-increment | Primary key; `number` "SR-0042" derived from it |
| `requester_id` | foreignId | No | | FK `users.id`, `restrictOnDelete()` |
| `assigned_agent_id` | foreignId | Yes | null | FK `users.id`, `restrictOnDelete()`; null means "Unassigned" |
| `title` | string(120) | No | | 5 to 120 characters after trimming |
| `description` | text | No | | 10 to 5,000 characters; plain text; line breaks kept |
| `category` | string(32) | No | | `Category` enum cast: `hardware`, `software`, `account_access`, `network`, `other` |
| `priority` | string(16) | No | | `Priority` enum cast: `low`, `medium`, `high` |
| `state` | string(32) | No | none | `ServiceRequestState` enum cast; no database default, `ENUM` or `CHECK` (the lifecycle owns valid values, so the official table needs no migration) |
| `assigned_at` | timestamp | Yes | null | Set by Assign to Me and Take Over |
| `resolved_at` | timestamp | Yes | null | Set entering Resolved; cleared on reopen |
| `closed_at` | timestamp | Yes | null | Set entering a final state (Closed or Cancelled) |
| `created_at` | timestamp | No | | "Submitted" |
| `updated_at` | timestamp | No | | "Last Updated"; equals the latest history entry's `created_at` |

Indexes:

- `service_requests_state_index` (`state`)
- `service_requests_requester_id_updated_at_index` (`requester_id`, `updated_at`)
- `service_requests_assigned_agent_id_state_index` (`assigned_agent_id`, `state`)
- `service_requests_updated_at_id_index` (`updated_at`, `id`) for the default sort

Category and priority labels are the brief's: Hardware, Software, Account & Access, Network, Other; Low, Medium, High. The notes on `resolved_at` and `closed_at` name provisional states, but the columns themselves would stay even if the official table turned up.

#### History Entries

`history_entries` (`*_create_history_entries_table.php`)

| Column | Type | Null | Default | Constraints and Notes |
|---|---|---|---|---|
| `id` | `id()` bigint | No | auto-increment | Primary key; ordering tie-break |
| `service_request_id` | foreignId | No | | FK `service_requests.id`, `restrictOnDelete()` |
| `event` | string(32) | No | | `HistoryEvent` enum cast: `created`, `assignee_changed`, `state_changed` |
| `actor_id` | foreignId | No | | FK `users.id`, `restrictOnDelete()` |
| `actor_role` | string(16) | No | | `Role` enum cast; snapshot of the actor's role at the time |
| `from_state` | string(32) | Yes | null | State code; null for `created` and `assignee_changed` |
| `to_state` | string(32) | Yes | null | State code; null for `assignee_changed` |
| `from_agent_id` | foreignId | Yes | null | FK `users.id`, `restrictOnDelete()`; previous assigned agent |
| `to_agent_id` | foreignId | Yes | null | FK `users.id`, `restrictOnDelete()`; new assigned agent |
| `note` | text | Yes | null | Up to 2,000 characters (application rule) |
| `created_at` | timestamp | No | | UTC; no `updated_at` column |

Index: `history_entries_service_request_id_created_at_id_index` (`service_request_id`, `created_at`, `id`). Triggers: `history_entries_block_update`, `history_entries_block_delete` (SQLite only, migration `*_add_history_entries_append_only_triggers.php`; `down()` drops them). The SQL is under [Immutability](#immutability).

#### Framework Tables

| Table | Source | Use |
|---|---|---|
| `personal_access_tokens` | `php artisan install:api` (Sanctum 4.5) | `id`, `tokenable_type` + `tokenable_id` (morph, indexed), `name` (text), `token` string(64) unique (SHA-256 digest), `abilities` text null, `last_used_at` null, `expires_at` null (indexed), timestamps |
| `sessions` | Skeleton | Web sessions (`SESSION_DRIVER=database`, encrypted payload) |
| `cache`, `cache_locks` | Skeleton | Rate limiter store (`CACHE_STORE=database`) |
| `jobs`, `job_batches`, `failed_jobs` | Skeleton | Kept, unused (nothing is queued) |

Removed from the skeleton: `password_reset_tokens` (no password reset feature).

### Foreign Key Behaviour and Integrity

- Every foreign key restricts deletion. Users and requests are never hard-deleted; a future "deactivate" flag replaces deletion (Future Improvements in the [Project Plan](02-project-plan.md)).
- SQLite foreign keys are on (`foreign_key_constraints` true, the skeleton default).
- Enum-like columns are strings validated by PHP enums at the boundary (Form Requests) and cast on the models; the database stays portable (D-04).
- Migration order: users, cache, jobs, personal access tokens, service requests, history entries, history triggers. All migrations roll back cleanly (T-168).

### Entity Relationship Diagram

Validated with Mermaid 11.16.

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
        timestamp closed_at "nullable, Closed or Cancelled"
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

### Seed Data

Four fictional accounts and 20 requests replayed through the actions with backdated clocks (D-23). Two agents make assignment, Take Over and the assigned-agent rule visible; replaying proves every seeded path is legal.

#### Demo Accounts

Seeded in this order (ids 1 to 4). The README Demo Accounts table is exactly this table, between the markers `<!-- demo-accounts:start -->` and `<!-- demo-accounts:end -->`.

| Name | Role | Email | Password |
|---|---|---|---|
| Riley Requester | Requester | riley.requester@example.com | demo-password |
| Robin Requester | Requester | robin.requester@example.com | demo-password |
| Avery Agent | Agent | avery.agent@example.com | demo-password |
| Alex Agent | Agent | alex.agent@example.com | demo-password |

README notice under the table (sentence case): "These accounts exist only for local review. The demo seeder runs only when `APP_ENV` is `local` or `testing`, and the Docker setup listens on 127.0.0.1 only, so these published passwords never reach a deployment that sets `APP_ENV=production`."

#### Demo Password Policy

- One shared demo password, `demo-password`, defined once as `Database\Seeders\DemoSeeder::PASSWORD`, with the accounts in `DemoSeeder::ACCOUNTS`. It appears only in the README Demo Accounts table (the brief requires it; T-165 checks the table against the seeder), in the local-only Demo Accounts panel (D-24, rendered from `DemoSeeder::ACCOUNTS`), in the README Curl Walkthrough and in tests. It never appears in config, env files, JavaScript or CI secrets.
- Hashed with Argon2id at seed time (`Hash::make()`); no hash literals anywhere in the repository.
- **The guard:** `DatabaseSeeder` calls `DemoSeeder` only when `app()->environment(['local', 'testing'])`; `DemoSeeder::run()` checks again and otherwise throws `RuntimeException('DemoSeeder creates accounts with published passwords and runs only in the local or testing environment.')`, so `db:seed --class=DemoSeeder --force` cannot bypass it.
- The skeleton's `test@example.com` / `password` user is removed.
- Accounts use `updateOrCreate` by email; sample requests are created only when `service_requests` is empty, so `db:seed` twice changes nothing and `migrate:fresh --seed` always rebuilds the same set.
- Names are obviously fictional with the role in the name; emails use `example.com`; no phone numbers, room numbers, asset tags, UTORids, student or employee numbers, SINs or other identifiers.

#### Sample Requests

> **Provisional.** Sam's copy of the brief lacks the lifecycle table, and it cannot be obtained (Q-01). This section uses the provisional lifecycle (D-05), which Sam confirmed for the build and the submission; the README states it as assumption A-01. If the table ever turns up, see [Dropping In the Official Table](#dropping-in-the-official-table).

Created oldest first, so numbers rise with submission time. Every step runs through `SubmitServiceRequest`, `AssignServiceRequest` or `TransitionServiceRequest` with the clock set by `Date::setTestNow($at)` (reset afterwards), so an illegal path fails loudly. Each request's whole path is replayed before the next request is submitted, so history ids follow the table order.

Times are relative to the seeding date: "D-21 09:15" means 21 days before the seeding date at 09:15 Toronto time (a day offset, not decision D-21); "now -2 h" means two hours before seeding.

| Number | Requester | Title | Category | Priority | Final State | Assigned Agent |
|---|---|---|---|---|---|---|
| SR-0001 | Riley | Cannot sign in to the learning portal | Account & Access | High | Closed (Riley confirmed) | Alex |
| SR-0002 | Robin | Printer on the third floor keeps jamming | Hardware | Low | Cancelled (by Robin, from In Progress) | Avery |
| SR-0003 | Riley | Book a laptop loan for a three-day workshop | Other | Low | Closed (agent closed) | Avery |
| SR-0004 | Robin | Request a second monitor for my workstation | Hardware | Low | Cancelled (by Robin, from New) | Unassigned |
| SR-0005 | Riley | Wi-Fi keeps dropping in the library | Network | Medium | On Hold | Alex |
| SR-0006 | Robin | Email client crashes when opening attachments | Software | Medium | In Progress (reopened by Robin) | Avery |
| SR-0007 | Riley | Install statistics software on my office computer | Software | Low | Closed (Riley confirmed) | Avery |
| SR-0008 | Robin | Shared calendar does not sync on my phone | Software | Medium | Resolved | Alex |
| SR-0009 | Riley | Need access to the department budget spreadsheet | Account & Access | Medium | Cancelled (by Riley, from On Hold) | Alex |
| SR-0010 | Robin | Classroom computer will not start before my lecture | Hardware | High | Resolved | Avery |
| SR-0011 | Riley | Wi-Fi drops in the library study area | Network | Low | Cancelled (by Alex, duplicate) | Alex |
| SR-0012 | Robin | VPN disconnects every few minutes | Network | High | In Progress (taken over) | Avery |
| SR-0013 | Riley | Question about recycling an old desktop computer | Other | Low | Resolved | Alex |
| SR-0014 | Robin | Set up a laptop for a visiting researcher | Hardware | Medium | On Hold | Avery |
| SR-0015 | Riley | Cannot print to the colour printer on the second floor | Hardware | Medium | In Progress | Alex |
| SR-0016 | Robin | Need a licence for a data analysis tool | Software | Medium | In Progress | Avery |
| SR-0017 | Riley | Sign-in code never arrives on my phone | Account & Access | High | New (assigned, not started) | Avery |
| SR-0018 | Robin | Conference room display shows no signal from my laptop, even though the same cable works with other laptops in the room | Hardware | Low | New (assigned, not started) | Alex |
| SR-0019 | Robin | I need access to a shared drive | Account & Access | Medium | New | Unassigned |
| SR-0020 | Riley | My laptop will not connect to the Wi-Fi | Network | High | New | Unassigned |

**Coverage check:**

| Dimension | Coverage |
|---|---|
| States | New 4 (2 unassigned), In Progress 4, On Hold 2, Resolved 3, Closed 3, Cancelled 4 |
| Categories | Hardware 6, Software 4, Account & Access 4, Network 4, Other 2 |
| Priorities | High 5, Medium 8, Low 7 |
| Requesters | Riley 10, Robin 10 |
| Agents | Avery 9, Alex 8, unassigned 3 |
| Paths | Requester confirmation (0001, 0007), agent close (0003), requester cancel from New, In Progress and On Hold (0004, 0002, 0009), agent cancel (0011), requester reopen (0006), Take Over (0012), On Hold with a note (0005, 0014), Start Work with a note (0015, 0016) |
| Brief examples | Both brief examples word for word (0019, 0020) |
| Edge cases | A 119-character title and a multi-line description (0018) |
| Lists | The queue has two pages at 15 per page; a resolved request for each requester (0013 Riley; 0008 and 0010 Robin) |

**Descriptions and histories:**

| Number | Description (Seeded Text) | History Path (Actor: Action, Time, Note) |
|---|---|---|
| SR-0001 | I get an "invalid session" message every time I sign in to the learning portal, in any browser. | Riley: submitted D-21 09:15 → Alex: Assign to Me D-21 09:40 → Alex: Start Work D-21 09:45 → Alex: Resolve Request D-20 14:30, "Reset the portal account link. Please try signing in again." → Riley: Confirm Resolution D-19 10:05, "Works now, thank you." |
| SR-0002 | The printer on the third floor jams on almost every print job, usually on the second page. | Robin: submitted D-20 11:00 → Avery: Assign to Me D-20 13:10 → Avery: Start Work D-20 13:15 → Robin: Cancel Request D-18 09:30, "It works again after a restart." |
| SR-0003 | I am running a three-day workshop next month and need to borrow one laptop for a guest speaker. | Riley: submitted D-19 10:20 → Avery: Assign to Me D-19 11:00 → Avery: Start Work D-19 11:05 → Avery: Resolve Request D-18 15:45, "A loan laptop is reserved for you. Pick it up at the IT service counter." → Avery: Close Request D-10 09:00, "Closing after the loan period ended with no further issues." |
| SR-0004 | I would like a second monitor so I can compare documents side by side. | Robin: submitted D-17 14:00 → Robin: Cancel Request D-16 08:50 (no note) |
| SR-0005 | My laptop loses the Wi-Fi connection every few minutes when I work in the library. | Riley: submitted D-16 09:30 → Alex: Assign to Me D-16 10:00 → Alex: Start Work D-16 10:10 → Alex: Put on Hold D-12 16:20, "Waiting for the network team to replace the library access point." |
| SR-0006 | The email client closes without warning whenever I open an attachment. | Robin: submitted D-15 08:45 → Avery: Assign to Me D-15 09:30 → Avery: Start Work D-15 09:35 → Avery: Resolve Request D-13 11:00, "Reinstalled the mail client and cleared its cache." → Robin: Reopen Request D-12 09:15, "It still crashes when I open PDF attachments." |
| SR-0007 | Please install the statistics software our department licenses on my office computer. | Riley: submitted D-14 13:30 → Avery: Assign to Me D-14 14:00 → Avery: Start Work D-14 14:05 → Avery: Resolve Request D-13 10:00, "Installed. Restart your computer before first use." → Riley: Confirm Resolution D-12 08:30 (no note) |
| SR-0008 | My shared team calendar stopped syncing to my phone last week. | Robin: submitted D-13 10:10 → Alex: Assign to Me D-13 11:30 → Alex: Start Work D-13 11:35 → Alex: Resolve Request D-2 15:00, "Removed and re-added the calendar account on your phone. It syncs now." |
| SR-0009 | I need read access to the department budget spreadsheet for the planning meeting. | Riley: submitted D-12 09:00 → Alex: Assign to Me D-12 09:20 → Alex: Start Work D-12 09:25 → Alex: Put on Hold D-11 10:00, "Waiting for approval from your department manager." → Riley: Cancel Request D-9 14:40, "My manager shared the file with me directly." |
| SR-0010 | The classroom computer does not turn on, and my lecture starts in an hour. | Robin: submitted D-11 08:05 → Avery: Assign to Me D-11 08:10 → Avery: Start Work D-11 08:12 → Avery: Resolve Request D-11 09:40, "Replaced the power supply. The computer starts normally now." |
| SR-0011 | The Wi-Fi in the library study area keeps dropping during the afternoon. | Riley: submitted D-10 15:00 → Alex: Assign to Me D-10 15:30 → Alex: Cancel Request D-10 15:40, "Duplicate of SR-0005. We will track it there." |
| SR-0012 | The VPN disconnects every few minutes when I work from home. | Robin: submitted D-9 09:10 → Alex: Assign to Me D-9 09:30 → Alex: Start Work D-9 09:40 → Avery: Take Over D-3 08:30, "Taking over while Alex is away this week." |
| SR-0013 | I have an old desktop computer to recycle. What is the right way to do it? | Riley: submitted D-7 11:20 → Alex: Assign to Me D-7 13:00 → Alex: Start Work D-7 13:05 → Alex: Resolve Request D-1 10:45, "Bring it to the IT service counter. We will erase the drive before it is recycled." |
| SR-0014 | A visiting researcher starts next month and needs a laptop with the standard software. | Robin: submitted D-6 10:00 → Avery: Assign to Me D-6 10:30 → Avery: Start Work D-6 10:35 → Avery: Put on Hold D-5 14:00, "Waiting for the laptop to arrive from the vendor." |
| SR-0015 | Print jobs to the colour printer on the second floor stay in the queue and never print. | Riley: submitted D-5 09:45 → Alex: Assign to Me D-5 10:15 → Alex: Start Work D-5 10:20, "Checking the print queue on the server." |
| SR-0016 | I need a licence for a data analysis tool for a research project. | Robin: submitted D-4 13:15 → Avery: Assign to Me D-4 14:00 → Avery: Start Work D-4 14:05, "Checking which licences your department already has." |
| SR-0017 | When I sign in, the sign-in code is never sent to my phone. | Riley: submitted D-3 08:30 → Avery: Assign to Me D-3 09:00 |
| SR-0018 | Multi-line text below. | Robin: submitted D-2 10:00 → Alex: Assign to Me D-2 11:00 |
| SR-0019 | I need access to the shared drive my team uses for project files. | Robin: submitted now -5 h |
| SR-0020 | Since this morning my laptop says it cannot connect to the campus Wi-Fi. My phone connects fine from the same spot. | Riley: submitted now -2 h |

SR-0018 description (three lines; the seeder writes explicit `\n` escapes in a double-quoted string, never a multi-line literal, so a CRLF checkout cannot add `\r`):

```text
The display in the conference room on the fourth floor shows "No signal" when I connect my laptop.
The same HDMI cable works with other laptops in the room.
I have restarted the laptop and tried both HDMI ports.
```

#### Factories (Tests Only)

`UserFactory` with states `requester()` and `agent()` (names from a sequence, "Test Requester 1" or "Test Agent 1", with emails `test.requester1@example.com` or `test.agent1@example.com`; no Faker name or email providers, because `safeEmail()` also yields `example.org` and `example.net`; default password hashed once per run); `ServiceRequestFactory` with states `inState(ServiceRequestState $state)` and `assignedTo(User $agent)` that also set the matching timestamps; `HistoryEntryFactory` for unit tests only. Feature tests that check history or invariants build data through the actions, never through factories alone. No Faker identifier providers (no SIN, phone or student-number generators).

## Canonical Names

Use these names verbatim in code, copy and docs.

| Thing | Canonical Name |
|---|---|
| Model, table, route parameter | `ServiceRequest`, `service_requests`, `{serviceRequest}` |
| History model and table | `HistoryEntry`, `history_entries` |
| Enums | `Role`, `ServiceRequestState`, `Category`, `Priority`, `HistoryEvent`, `ErrorCode` |
| Lifecycle classes | `App\Lifecycle\Lifecycle`, `App\Lifecycle\TransitionRule` |
| Actions | `SubmitServiceRequest`, `AssignServiceRequest`, `TransitionServiceRequest` |
| Policy | `ServiceRequestPolicy` (`viewAny`, `view`, `create`, `assign`, `transition`) |
| Exceptions | `DomainRuleException`, `InvalidTransitionException`, `StaleStateException`, `TransitionNotPermittedException`, `NotAssignedAgentException`, `NoteRequiredException`, `AlreadyAssignedException`, `RequestInFinalStateException` |
| Seeders | `DatabaseSeeder`, `DemoSeeder` |
| Lifecycle fixture | `tests/Fixtures/lifecycle.php` |

Vocabulary: say request (not ticket), State (not Status), Requester and Agent (the brief's role names), Assigned Agent (not owner, and not "assignee" in UI copy), History (not audit log), Note (not comment), Unassigned (not None) and Cancelled (Canadian spelling). UI copy says change or move, never transition.

## Glossary

| Term | Meaning | Code \| API \| UI |
|---|---|---|
| Request (service request) | An IT service request submitted by a requester | `ServiceRequest`, `service_requests` \| resource `requests` \| "Request" |
| Requester | Any campus user who submits requests and follows their progress | role `requester` \| `role: "requester"` \| "Requester" |
| Agent | An IT staff member who works on requests | role `agent` \| `role: "agent"` \| "Agent" |
| Assigned agent | The agent currently responsible for a request | `assigned_agent_id`, `assignedAgent()` \| `assigned_agent` \| "Assigned Agent", "Unassigned" when empty |
| State | A request's position in the lifecycle | `state`, `ServiceRequestState` \| `state`, `state_label` \| "State" (never "Status") |
| Final state | A state no rule leaves (Closed, Cancelled) | `Lifecycle::isFinal()` \| `meta.states[].final` \| "a final state" in messages |
| Lifecycle | The states and the rules between them; PROVISIONAL, because the brief's table cannot be obtained (A-01) | `Lifecycle`, `ServiceRequestState` \| `GET /api/v1/meta` \| README "Lifecycle" |
| Rule (transition rule) | One permitted (from, to, role) move with its label, action key and note requirement | `TransitionRule` \| `actions.transitions[]`, `meta.transitions[]` \| a button |
| Transition | Code and API word for a state change | `TransitionServiceRequest`, `/transitions` \| `to_state` \| UI copy says "change" |
| Action key | Stable key of a rule | `start`, `hold`, `resume`, `resolve`, `close`, `reopen`, `cancel` \| `action` \| (none) |
| Assign to Me | An agent makes themselves the assigned agent of an unassigned request | `AssignServiceRequest` \| `PUT .../assignee` \| "Assign to Me" |
| Take Over | An agent reassigns another agent's request to themselves, after a confirm step | `take_over_from` \| `PUT .../assignee` \| "Take Over" |
| Confirm Resolution | The requester closes their own resolved request | rule 6 \| `to_state: "closed"` \| "Confirm Resolution" |
| History | The append-only record of a request's submission, assignment changes and state changes | `HistoryEntry`, `history_entries` \| `history` \| "History" |
| History event | The kind of history entry | `created`, `assignee_changed`, `state_changed` \| `event` \| sentence per event |
| Note | Free text attached to a change; always visible to the requester | `note` \| `note` \| "Note" (never "Comment") |
| Number | The display identifier derived from the id | `ServiceRequest::number` \| `number` \| "Number", for example "SR-0042" |
| Correlation ID | One identifier per HTTP request, shared by the response, the error body and the logs | `correlation_id` in `Context` \| header `X-Correlation-ID`, key `correlation_id` \| "Reference" |
| Expected state | The state the client last saw; a guard against stale pages and races | `$expectedState` \| `expected_state` \| hidden form field |
| Compare-and-swap | An `UPDATE` that succeeds only if the row still has the expected state and assigned agent | `TransitionServiceRequest`, `AssignServiceRequest` \| 409 on failure \| stale message |
| Visible request | A request the caller may see: any request for agents, own requests for requesters | `ServiceRequest::scopeVisibleTo()` \| 404 otherwise \| 404 page otherwise |
| Domain rule exception | A rule violation raised by an action and rendered as 403, 409 or 422 | `DomainRuleException` subclasses \| `code` \| error summary |
| Error code | The stable machine-readable error identifier | `ErrorCode` \| `code` \| (not shown) |
| Test oracle | The hand-written lifecycle fixture the tests compare against | `tests/Fixtures/lifecycle.php` \| n/a \| n/a |
| Provisional | A stand-in for the brief's missing lifecycle table | `PROVISIONAL` docblocks \| OpenAPI `State` description \| README callout and the word "provisional" |
| My Requests | The requester's list of their own requests | `requests.index` for requesters \| `GET /api/v1/requests` \| "My Requests" |
| Request Queue | The agent's list of all requests with filters | `requests.index` for agents \| `GET /api/v1/requests` \| "Request Queue" |
| Error summary | The box at the top of a page listing validation or rejection messages | `<x-error-summary>` \| `errors` \| "There Is a Problem" |
| Session time-out warning | The dialog shown five minutes before the 60-minute idle limit, with Stay Signed In (WCAG 2.2.1) | `session-timeout.js`, `session.keep-alive` \| n/a \| "Your Session Is About to End" |
| Post-Must queue | The larger Should deliverables, built in a fixed order after M5's Must exit and cut from the end | [Post-Must Queue](07-milestones.md#post-must-queue) \| n/a \| n/a |
| Confirm step | The page or dialog that confirms a change into a final state or a Take Over | `requests.transitions.confirm`, `requests.assignee.confirm` \| n/a \| "Cancel This Request?" and others |
| Demo accounts | The four seeded fictional users | `DemoSeeder` \| `POST /api/v1/tokens` \| "Demo Accounts" |
| SSO | UTORid via Shibboleth (SAML) or Microsoft Entra ID (OIDC); named for production, not built | `AUTH_MODE` (future) \| n/a \| README |
| PRG | Post/Redirect/Get: every successful or rejected form post redirects to a page | web controllers \| n/a \| n/a |
