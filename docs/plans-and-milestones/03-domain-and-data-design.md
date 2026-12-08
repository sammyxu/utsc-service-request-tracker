# Domain and Data Design

**Status:** Draft for Review | **Last Updated:** 2026-12-07 | **Related:** [Project Plan](02-project-plan.md) | [API Design](04-api-design.md) | [Security and Privacy Design](05-security-and-privacy-design.md) | [Test Strategy](06-test-strategy.md)

## In Short

- Two roles, Requester and Agent, one per user. Visibility comes before permission: a request a user cannot see is a 404, identical to a missing one. `ServiceRequestPolicy` decides what a role may do at all; `Lifecycle` decides each state change.
- The lifecycle is the brief's table (five states, seven rules over six edges), supplied by Sam on 2026-12-07: agents start, hold, resume, resolve and close; requesters confirm or reopen their own resolved requests; Closed is final, and there is no cancellation. Only two production files name state pairs.
- Assignment is a field, not a state: Assign to Me, Take Over after a confirm step, or Start Work on an unassigned request, which assigns it to the agent who starts it. Otherwise only the assigned agent makes agent changes.
- Every change is one transaction: reload, optional `expected_state` check, compare-and-swap `UPDATE`, then append-only history entries (one per change), all stamped with one `now()`.
- Three application tables with portable string columns and `restrictOnDelete()` foreign keys; nothing is hard-deleted. Numbers such as SR-0042 derive from the id; times are stored in UTC and shown in Toronto time.
- Seeds: four fictional demo accounts sharing `demo-password` (local and testing only) and 20 requests replayed through the real actions.

> **Settled 2026-12-06:** D-01 (Laravel 13 on PHP 8.3+) | D-15 (422 for invalid fields, including a missing required note) | D-16 (404 for another requester's request) | D-24 (Demo Accounts panel) | Q-03 (time box)

> **Settled 2026-12-07:** Q-01 (Sam supplied the official lifecycle table) | D-05 (the official lifecycle, with Q-04) | D-07 (only the assigned agent makes agent changes, plus row 1, with Q-05)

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
| Start Work (New to In Progress) | 401 | 403 `forbidden` | 404 | 200 | 403 `not_assignee` | 200; becomes the assigned agent |
| Put on Hold (In Progress to On Hold) | 401 | 403 `forbidden` | 404 | 200, note required | 403 `not_assignee` | n/a |
| Resume Work (On Hold to In Progress) | 401 | 403 `forbidden` | 404 | 200 | 403 `not_assignee` | n/a |
| Resolve Request (In Progress to Resolved) | 401 | 403 `forbidden` | 404 | 200, note required | 403 `not_assignee` | n/a |
| Resolved to Closed | 401 | 200 as "Confirm Resolution" | 404 | 200 as "Close Request" | 403 `not_assignee` | n/a |
| Reopen Request (Resolved to In Progress) | 401 | 200, note required | 404 | 403 `forbidden` (only the requester reopens) | 403 `forbidden` | n/a |
| Any change to a Closed request | 401 | 409 `invalid_transition` | 404 | 409 | 409 | n/a |
| Assign a Closed request | 401 | 403 `forbidden` | 404 | 409 `request_in_final_state` | 409 | n/a |
| Edit or delete history | No route (405) | Never | Never | Never | Never | Never |
| Change a role | No route | Never | Never | Never | Never | Never |
| Revoke own API token | 401 | Yes | Yes | Yes | Yes | Yes |

### Where Each Check Lives

| Check | Mechanism | Result |
|---|---|---|
| Signed in | `auth` (web) or `auth:sanctum` (API) route middleware | Redirect to Sign In or 401 `unauthenticated` |
| Can see the request | `Route::bind('serviceRequest', ...)` resolving through `ServiceRequest::visibleTo($user)`, digits only | 404 `request_not_found` |
| Role may do this kind of action at all | `ServiceRequestPolicy`: `viewAny` (true), `view` (visible), `create` (requester), `assign` (agent), `transition` (agent, or the owning requester when any requester rule exists) via Form Request `authorize()`, which returns `Gate::inspect()` | 403 `forbidden` with the policy's message (the web 403 page shows it) |
| Pair allowed, role on the edge, assigned agent (or an unassigned request for Start Work), note | `TransitionServiceRequest` using `Lifecycle` (see [Lifecycle](#lifecycle)) | 409, 403, 422 in the precedence order above |
| Takeover, final state, idempotence | `AssignServiceRequest` (see [Assignment Rules](#assignment-rules)) | 200, 409 |

The policy never decides per-transition rules; the lifecycle never touches HTTP. Views and resources ask `Lifecycle::availableTo()` and the policy instead of computing permissions.

Visibility comes before permission (SD-07, SD-08): `visibleTo` returns every request for agents and only their own for requesters, so another requester's request gets the same 404 as a missing one ([Security and Privacy Design](05-security-and-privacy-design.md)).

## Lifecycle

The brief's lifecycle table was missing from the pasted copy (GAP-1). Sam supplied it on 2026-12-07, before M1, and it is quoted verbatim in [The Brief](01-requirements-review.md#the-brief); the lifecycle below implements it (D-05), read with Sam's decisions of that day ("Agent" is the request's assigned agent, D-07, and row 1 assigns the agent who starts work on an unassigned request). Only `app/Enums/ServiceRequestState.php` and `app/Lifecycle/Lifecycle.php` name state pairs in production code; if the lifecycle ever changes, seed story paths, copy, tests and docs follow [Changing the Lifecycle](#changing-the-lifecycle).

### States

| Code | Label | Initial | Final | Requires Assigned Agent | Sets `resolved_at` | Meaning (Requester Help Text) |
|---|---|---|---|---|---|---|
| `new` | New | Yes | No | No | No | "Submitted and waiting for an agent." |
| `in_progress` | In Progress | No | No | Yes | No | "An agent is working on it." |
| `on_hold` | On Hold | No | No | Yes | No | "Paused while the agent waits for something, such as a part, a vendor or an approval. The latest note explains why." |
| `resolved` | Resolved | No | No | Yes | Yes | "The agent believes it is fixed. Confirm the resolution or reopen the request." |
| `closed` | Closed | No | Yes | Yes (kept) | No | "Finished. No further changes can be made." |

"Final" is derived: a state is final when no rule leaves it (`Lifecycle::isFinal()`), so Closed is the only final state.

### Transition Rules

One rule per (from, to, role), transcribed from the brief's table: brief rows 1 to 4 are rules 1 to 4, row 5 is rule 5 (agent) and rule 6 (requester), row 6 is rule 7, and row 7 ("Closed is final") is the absence of any rule leaving Closed. Agent rules require the actor to be the request's assigned agent (`assignedAgentOnly: true`, D-07). Rule 1 also accepts any agent while the request is unassigned, and assigns the request to that agent (`assignsIfUnassigned: true`), as the brief's "Request becomes assigned to that agent if unassigned" says. Requester rules require the actor to own the request. Every rule sets `updated_at` and writes one `state_changed` history entry in the same transaction; every rule keeps the assigned agent, except rule 1 on an unassigned request.

| # | From | To | Allowed Actor | Action Key | Button Label | Precondition | Note | Side Effects Beyond the History Entry |
|---|---|---|---|---|---|---|---|---|
| 1 | New | In Progress | Assigned agent, or any agent while the request is unassigned | `start` | Start Work | Request unassigned, or assigned to the actor | Optional | If unassigned: sets `assigned_agent_id` to the actor and `assigned_at`, and writes an `assignee_changed` entry before the `state_changed` entry |
| 2 | In Progress | On Hold | Assigned agent | `hold` | Put on Hold | Actor is the assigned agent | **Required** (the hold reason) | None |
| 3 | On Hold | In Progress | Assigned agent | `resume` | Resume Work | Actor is the assigned agent | Optional | None |
| 4 | In Progress | Resolved | Assigned agent | `resolve` | Resolve Request | Actor is the assigned agent | **Required** (the resolution notes) | Sets `resolved_at` |
| 5 | Resolved | Closed | Assigned agent | `close` | Close Request | Actor is the assigned agent; confirm step | Optional | Sets `closed_at` |
| 6 | Resolved | Closed | Requester (owner) | `close` | Confirm Resolution | Actor owns the request; confirm step | Optional | Sets `closed_at` |
| 7 | Resolved | In Progress | Requester (owner) | `reopen` | Reopen Request | Actor owns the request | **Required** (the reason) | Clears `resolved_at`; agent kept |

**Totals:** 6 allowed (from, to) pairs carried by 7 rules; 25 ordered pairs, of which 5 are same-state and 14 other pairs are rejected (409 `invalid_transition`; 4 of those leave Closed). Notes are at most 2,000 characters on every rule.

**Required-note messages and where each note is typed.** The messages are copy (sentence case), returned as a 422 on `note`. On-screen labels and hints for note fields live only in the [S4](../wireframes/S4-request-detail-requester.md), [S6](../wireframes/S6-request-detail-agent.md) and [S7](../wireframes/S7-confirm-steps.md) wireframes.

| Rules | Where the Note Is Typed | Required-Note Error (422 on `note`) |
|---|---|---|
| 2 | S6 shared note | "Enter a note explaining why the request is on hold." |
| 4 | S6 shared note | "Enter a note explaining what was done to resolve the request." |
| 7 | S4 reopen form | "Enter a note explaining what is still not working." |
| 1, 3 | S6 shared note | n/a |
| 5 | S7 confirm step, assigned agent | n/a |
| 6 | S7 confirm step, requester | n/a |

Every agent-facing note field (the S6 shared note and the S7 Close and Take Over steps) tells the agent that the requester can see it. No confirm step has a required note.

### State-by-State Matrix

Rows are the current state; columns the requested state. RO = owning requester; AA = assigned agent; AU = any agent while the request is unassigned, who becomes its assigned agent; "(note)" = note required; "same" = 409 `invalid_transition` with the same-state message; "final" = 409 `invalid_transition` with the final-state message; "x" = 409 `invalid_transition` naming the allowed next states. In an allowed cell, a caller who is not listed gets 403: `forbidden` when no rule for the pair has their role, `not_assignee` when the pair has an agent rule and the request is assigned to another agent. Guests get 401 and other requesters 404 on every pair. Each caller's answer for each pair is in [Every Ordered Pair by Caller](#every-ordered-pair-by-caller).

| From / To | New | In Progress | On Hold | Resolved | Closed |
|---|---|---|---|---|---|
| **New** | same | AA; AU | x | x | x |
| **In Progress** | x | same | AA (note) | AA (note) | x |
| **On Hold** | x | AA | same | x | x |
| **Resolved** | x | RO (note) | x | same | RO; AA |
| **Closed** | final | final | final | final | same |

#### Every Ordered Pair by Caller

What each caller gets for each of the 25 ordered pairs, following the precedence in the [API Design](04-api-design.md#precedence-first-failure-wins) (409 `invalid_transition`, then 403 `forbidden`, then 403 `not_assignee`, then 422 on `note`). AO = an agent, with the request assigned to another agent; AU = an agent, with the request unassigned (only New can be unassigned, so AU is "n/a" elsewhere). Guests get 401 and other requesters 404 on every pair. Messages, with `:number` the request number: same-state ":number is already :state."; final ":number is Closed, a final state, so its state cannot change."; others ":number cannot move from :from to :to. Allowed next states: :allowed."

| # | From | To | Owning Requester (RO) | Assigned Agent (AA) | Other Agent (AO) | Agent, Unassigned (AU) |
|---|---|---|---|---|---|---|
| 1 | New | New | 409 same | 409 same | 409 same | 409 same |
| 2 | New | In Progress | 403 `forbidden`: "Only the assigned agent can move :number to In Progress." (assigned) or "Only an agent can move :number to In Progress." (unassigned) | 200 (rule 1) | 403 `not_assignee` (take-over message) | 200 (rule 1); becomes the assigned agent; two entries |
| 3 | New | On Hold | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) |
| 4 | New | Resolved | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) |
| 5 | New | Closed | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) |
| 6 | In Progress | New | 409 (allowed: On Hold \| Resolved) | 409 (allowed: On Hold \| Resolved) | 409 (allowed: On Hold \| Resolved) | n/a |
| 7 | In Progress | In Progress | 409 same | 409 same | 409 same | n/a |
| 8 | In Progress | On Hold | 403 `forbidden`: "Only the assigned agent can move :number to On Hold." | 200 (rule 2); 422 without a note | 403 `not_assignee` | n/a |
| 9 | In Progress | Resolved | 403 `forbidden`: "Only the assigned agent can move :number to Resolved." | 200 (rule 4); 422 without a note | 403 `not_assignee` | n/a |
| 10 | In Progress | Closed | 409 (allowed: On Hold \| Resolved) | 409 (allowed: On Hold \| Resolved) | 409 (allowed: On Hold \| Resolved) | n/a |
| 11 | On Hold | New | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) | n/a |
| 12 | On Hold | In Progress | 403 `forbidden`: "Only the assigned agent can move :number to In Progress." | 200 (rule 3) | 403 `not_assignee` | n/a |
| 13 | On Hold | On Hold | 409 same | 409 same | 409 same | n/a |
| 14 | On Hold | Resolved | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) | n/a |
| 15 | On Hold | Closed | 409 (allowed: In Progress) | 409 (allowed: In Progress) | 409 (allowed: In Progress) | n/a |
| 16 | Resolved | New | 409 (allowed: In Progress \| Closed) | 409 (allowed: In Progress \| Closed) | 409 (allowed: In Progress \| Closed) | n/a |
| 17 | Resolved | In Progress | 200 (rule 7); 422 without a note | 403 `forbidden`: "Only the requester can move :number to In Progress." | 403 `forbidden` (same message) | n/a |
| 18 | Resolved | On Hold | 409 (allowed: In Progress \| Closed) | 409 (allowed: In Progress \| Closed) | 409 (allowed: In Progress \| Closed) | n/a |
| 19 | Resolved | Resolved | 409 same | 409 same | 409 same | n/a |
| 20 | Resolved | Closed | 200 (rule 6, Confirm Resolution) | 200 (rule 5, Close Request) | 403 `not_assignee` | n/a |
| 21 | Closed | New | 409 final | 409 final | 409 final | n/a |
| 22 | Closed | In Progress | 409 final | 409 final | 409 final | n/a |
| 23 | Closed | On Hold | 409 final | 409 final | 409 final | n/a |
| 24 | Closed | Resolved | 409 final | 409 final | 409 final | n/a |
| 25 | Closed | Closed | 409 same | 409 same | 409 same | n/a |

The take-over message is "Only the assigned agent can change the state of :number. It is assigned to :agent. Take it over if you need to work on it." The same-state check runs before the final-state check, so Closed to Closed is "is already Closed."

### Available Actions by State and Viewer

What `Lifecycle::availableTo()` plus the assignment rules give each viewer (buttons in the UI, `actions` in the API). Verified by running the rule sketch on PHP 8.3.30. In the UI, Confirm Resolution (the requester's primary action) and the agent's Close Request (never primary) open a confirm step; on an unassigned request, Start Work is primary and Assign to Me secondary. The [S4](../wireframes/S4-request-detail-requester.md) and [S6](../wireframes/S6-request-detail-agent.md) wireframes set the on-screen order, which differs from rule order (for example, Resolve Request comes before Put on Hold).

| State | Owning Requester | Assigned Agent | Other Agent (Assigned Elsewhere) | Agent, Request Unassigned |
|---|---|---|---|---|
| New | None | Start Work | Take Over | Start Work, Assign to Me |
| In Progress | None | Put on Hold, Resolve Request | Take Over | n/a |
| On Hold | None | Resume Work | Take Over | n/a |
| Resolved | Confirm Resolution, Reopen Request | Close Request | Take Over | n/a |
| Closed | None (follow-up hint) | None | None | n/a |

**Where the rules come from (D-05):** the brief's table as Sam supplied it on 2026-12-07, read with Sam's decisions of that day: "Agent" is the request's assigned agent (D-07), and row 1 lets the first agent to start work on an unassigned request become its assigned agent. Requesters act only on their own resolved requests, there is no cancellation (A-24), and agents do not reopen (A-25). Because the rules still vary by role, the requester rows need no special code.

### Lifecycle Diagram

The lifecycle above, validated with Mermaid 11.16.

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

### Rules as Code

The lifecycle is typed code with an independent test fixture (D-06). A backed enum names the states, a static, framework-free `Lifecycle` class returns `TransitionRule` value objects, and an independently transcribed oracle checks both. Typed references let Larastan catch typos, there is one file to read, and a wrong rule cannot pass its own test. The enum cases and the rule list follow the brief's table; [Changing the Lifecycle](#changing-the-lifecycle) says how they would change, and the two classes and their queries would not.

`app/Enums/ServiceRequestState.php`: backed enum with cases `New = 'new'`, `InProgress = 'in_progress'`, `OnHold = 'on_hold'`, `Resolved = 'resolved'`, `Closed = 'closed'`; methods `label(): string`, `requiresAssignedAgent(): bool`, `setsResolvedAt(): bool`, `isFinal(): bool` (delegates to `Lifecycle::isFinal($this)`).

`app/Lifecycle/TransitionRule.php`:

```php
final readonly class TransitionRule
{
    public function __construct(
        public ServiceRequestState $from,
        public ServiceRequestState $to,
        public Role $role,
        public string $action,                      // start | hold | resume | resolve | close | reopen
        public string $label,                       // Title Case button label
        public bool $noteRequired = false,
        public ?string $noteRequiredMessage = null, // sentence case; set when $noteRequired
        public bool $assignedAgentOnly = true,      // agent rules; requester rules are always owner-only
        public bool $assignsIfUnassigned = false,   // rule 1: any agent may act while unassigned, and becomes the assigned agent
    ) {}

    public function permits(User $actor, ServiceRequest $serviceRequest): bool
    {
        if ($actor->role !== $this->role) {
            return false;
        }

        return match ($this->role) {
            Role::Requester => $serviceRequest->requester_id === $actor->id,
            Role::Agent => ! $this->assignedAgentOnly
                || $serviceRequest->assigned_agent_id === $actor->id
                || ($this->assignsIfUnassigned && $serviceRequest->assigned_agent_id === null),
        };
    }

    public function assignsActor(ServiceRequest $serviceRequest): bool
    {
        return $this->assignsIfUnassigned && $serviceRequest->assigned_agent_id === null;
    }
}
```

`app/Lifecycle/Lifecycle.php` is static and framework-free, with a docblock naming its source ("Transcribed from the brief's table 'Lifecycle: allowed state transitions', supplied on 2026-12-07"; to change it, README > Lifecycle > Changing the Lifecycle). `initialState()` returns `S::New` (`ServiceRequestState` is imported as `S`). `rules()` returns the seven rules of the [Transition Rules](#transition-rules) table, with the labels and required-note messages shown there. Rule 1 and a rule with a required note read:

```php
new TransitionRule(S::New, S::InProgress, Role::Agent, 'start', 'Start Work',
    assignsIfUnassigned: true),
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

**Rule 1 in `TransitionServiceRequest`.** When `$rule->assignsActor($serviceRequest)` is true, the compare-and-swap also requires `assigned_agent_id` to be null and sets it to the actor with `assigned_at`, in the same `UPDATE` (see [Concurrency Handling](#concurrency-handling)); the action then writes an `assignee_changed` entry (from none to the actor, note null) followed by the `state_changed` entry, both stamped with the command's `$now`. After commit it logs `service_request.assigned`, then `service_request.transitioned`. On an assigned request, rule 1 behaves like every other agent rule.

**The test oracle (D-06).** `tests/Fixtures/lifecycle.php` is transcribed independently from the brief's table as quoted in [The Brief](01-requirements-review.md#lifecycle-table-supplied-2026-12-07), read with Sam's decisions printed under it, and never from the [Transition Rules](#transition-rules) above, which the rule files follow; a misreading of the brief in this document therefore fails T-013 instead of agreeing with itself. It returns `states`, `initial`, `final` and `allowed` rows `[from, to, actor, note_required]`, with actor `requester`, `assigned_agent`, `assigned_agent_or_any_if_unassigned` or `any_agent`. Its shape, header, transcription rules and the way tests read the actor column are in the [Test Strategy](06-test-strategy.md#test-oracle).

**Integrity tests on the definition (T-016):** every rule uses known states and no rule loops to its own state; no duplicate (from, to, role); every state is reachable from the initial state and every non-final state has an exit; a rule entering a state that requires an assigned agent from one that does not is an agent rule with `assignedAgentOnly`; `assignsIfUnassigned` appears only on such an agent rule (rule 1); every note-required rule has a message; every label is Title Case; every action key is one of the six listed.

**Invariants after every command (T-036):**

- State is a known code.
- In Progress, On Hold, Resolved and Closed have an assigned agent.
- `assigned_at` is null exactly when `assigned_agent_id` is null.
- `resolved_at` is set exactly in Resolved and Closed.
- `closed_at` is set exactly in Closed.
- The assigned agent has role `agent`, the requester role `requester`.
- Exactly one `created` entry, first, `to_state` = `new`, actor = requester.
- The latest state-bearing entry's `to_state` equals `state`.
- Replaying `assignee_changed` entries gives `assigned_agent_id`.
- `updated_at` equals the latest entry's `created_at`.
- No timestamp precedes `created_at`; `resolved_at` is not after `closed_at`.
- No `state_changed` entry has `from_state` equal to `to_state`, and no `assignee_changed` entry has `from_agent_id` equal to `to_agent_id`.

### Assignment Rules

Assign to Me and Take Over never change the state; the one state change that also assigns is rule 1, Start Work on an unassigned New request. Assignment is a field, `assigned_agent_id` plus `assigned_at` (D-08): the brief separates assigning from moving, and Take Over prevents deadlock when the assigned agent is away.

Endpoint: `PUT /api/v1/requests/{id}/assignee` (web: `PUT /requests/{serviceRequest}/assignee`), body fields optional: `take_over_from` (integer agent id), `note` (up to 2,000 characters). The assignee is always the caller. Outcomes in order (validation of `take_over_from` and `note`, a 422, runs between rows 1 and 2; messages are in the [API Design](04-api-design.md)):

| # | Situation | Result | History |
|---|---|---|---|
| 1 | Caller is not an agent | 403 `forbidden` "Only agents can assign requests." Over HTTP the policy refuses first; `AssignServiceRequest` checks the role again and throws Laravel's `AuthorizationException` with the policy's message, so a seeder or test cannot make a requester an assigned agent | None |
| 2 | Request is Closed (final) | 409 `request_in_final_state` | None |
| 3 | Caller is already the assigned agent | 200, no change (idempotent) | None |
| 4 | Unassigned (with or without `take_over_from`) | 200; `assigned_agent_id` = caller, `assigned_at` = now | `assignee_changed` from none to caller |
| 5 | Held by another agent, no `take_over_from` | 409 `already_assigned` (use Take Over instead) | None |
| 6 | Held by another agent, `take_over_from` equals that agent | 200; reassigned to the caller, `assigned_at` = now | `assignee_changed` from that agent to the caller, with the optional note |
| 7 | Held by another agent, `take_over_from` names someone else | 409 `already_assigned` (stale take-over message) | None |
| 8 | Compare-and-swap matches no row (a concurrent change) | 409 `already_assigned`, or `request_in_final_state` if the reload shows a final state | None |

Further rules:

- Requesters never assign (and see no assignment controls).
- There is no way to assign another agent or to unassign in v1.
- Transitions keep the assigned agent (reopen included), except rule 1 on an unassigned request, which assigns the acting agent.
- Start Work on an unassigned request needs no Assign to Me first; Assign to Me stays for an agent who wants to hold a request before starting it (brief feature 4).
- Take Over is offered in New, In Progress, On Hold and Resolved.
- The UI shows Take Over only through its confirm step, which posts `take_over_from`.

#### Start Work and Assignment (Rule 1)

Every case of rule 1, the brief's "Request becomes assigned to that agent if unassigned" (D-07 with row 1, confirmed by Sam on 2026-12-07):

| Situation | Result | History |
|---|---|---|
| New and unassigned; an agent sends `in_progress` | 200; In Progress; `assigned_agent_id` = the caller; `assigned_at` = `updated_at` = the command's time | `assignee_changed` (none to the caller, note null), then `state_changed` (New to In Progress, the submitted note), same `created_at` |
| New and assigned to the caller | 200; In Progress; assignment unchanged | `state_changed` only |
| New and assigned to another agent | 403 `not_assignee`: "Only the assigned agent can change the state of :number. It is assigned to :agent. Take it over if you need to work on it." | None |
| Two agents start work on the same unassigned request at once | The first compare-and-swap wins (200, as in the first row). The other gets 409: `stale_state` naming In Progress when it sent `expected_state` (the web form always does) or its `UPDATE` matched no row, otherwise `invalid_transition` ":number is already In Progress." | The winner's two entries only |
| One agent chooses Assign to Me while another starts work | Whichever commits first wins. If Assign to Me wins, the other agent's Start Work gets 403 `not_assignee` (the take-over message), or 409 `stale_state` naming New if its `UPDATE` matched no row (step 3 of [Concurrency Handling](#concurrency-handling); not re-evaluated). If Start Work wins, the other agent's Assign to Me gets 409 `already_assigned`, also when its `UPDATE` matched no row (row 8) | The winner's entries only |
| A requester sends `in_progress` on their New request | 403 `forbidden`: "Only an agent can move :number to In Progress." (unassigned) or "Only the assigned agent can move :number to In Progress." (assigned) | None |
| Closed; any agent sends `in_progress` | 409 `invalid_transition`: ":number is Closed, a final state, so its state cannot change." | None |

### Concurrency Handling

Every write is checked against the row as it is at the moment of the update, so no change applies to a state it was not evaluated against; conflicts become a 409 (D-10):

1. **Transaction:** every write runs in `DB::transaction(fn () => ..., attempts: 3)`; the closure reloads the row first, so a retry re-evaluates everything.
2. **Expected state:** if the client sent `expected_state` and it differs from the reloaded state, throw `StaleStateException` (409 `stale_state`). The web form always sends it; API clients may omit it.
3. **Compare-and-swap for transitions:** `ServiceRequest::query()->whereKey($id)->where('state', $from)->whereNullSafeEquals('assigned_agent_id', $agentId)->update(['state' => $to, 'updated_at' => $now, ...])`, where `$agentId` is the assigned agent the reload saw, plus `resolved_at` (set by rule 4, cleared by rule 7) or `closed_at` (set by rules 5 and 6) (`whereNullSafeEquals` compiles to `is ?` on SQLite, `<=>` on MySQL and `is not distinct from` on PostgreSQL; never `whereRaw`). When rule 1 assigns an unassigned request, the same `UPDATE` is guarded by `where('state', 'new')->whereNull('assigned_agent_id')` and also sets `assigned_agent_id` (the actor) and `assigned_at` (`$now`), so two agents can never both take it. Zero rows changed: reload and throw `StaleStateException` naming the current state; nothing is written.
4. **Compare-and-swap for assignment:** the same builder guarded by `where('state', $state)` and `whereNullSafeEquals('assigned_agent_id', $previousAgentId)`, where `$previousAgentId` is the assigned agent the reload saw: null for Assign to Me on an unassigned request, the holder for Take Over (row 7 has already refused a `take_over_from` naming anyone else), so one condition covers both. The transition compare-and-swap keeps its explicit `whereNull('assigned_agent_id')` for rule 1's claim (step 3). Zero rows: reload, then 409 as in row 8 of [Assignment Rules](#assignment-rules).
5. **One clock per command:** `$now = now()` is read inside the transaction closure on every attempt, right after the reload (first thing in `SubmitServiceRequest`, which has no row to reload), never once before `DB::transaction()`. It is written to the request's timestamps and each history entry's `created_at`, so a command that waited for the row, or was retried, is never stamped earlier than a change that committed ahead of it.
6. **SQLite settings:** `journal_mode` `wal`, `busy_timeout` 5000, `foreign_key_constraints` true, `transaction_mode` `IMMEDIATE`, so every transaction takes the write lock when it begins and a second writer waits up to `busy_timeout` instead of reading data that is about to change. Laravel applies it on PHP 8.4 or later only (M0 task 10 in the [Milestones](07-milestones.md)). On PHP 8.3 it starts a deferred transaction, and in WAL mode a transaction that has already read cannot wait for the lock: once another writer commits, SQLite refuses it at once with "database is locked", whatever `busy_timeout` says. The M6 probe harness found this on 2026-12-07 (with four PHP workers, 2 of 40 racing Start Work posts got a 500 instead of a 409), so `App\Database\SQLiteConnection`, registered in `AppServiceProvider::register()`, starts each PHP 8.3 transaction on a database file with a write that changes nothing, which takes the lock as `BEGIN IMMEDIATE` would; with it, the same race gave one 200 and seven 409s in every round, and no lock errors. Laravel still retries "database is locked" for the outermost transaction.
7. **No `lockForUpdate()`:** it compiles to nothing on SQLite and the compare-and-swap is portable.
8. **UI:** Post/Redirect/Get; `submit-once.js` blocks double submission; a stale page gets the specific stale message and keeps the typed note.
9. **Tests:** the conflict path is tested deterministically, not with simulated parallel races: T-033 arms a one-shot `DB::beforeExecuting()` hook that changes the row just before the compare-and-swap `UPDATE` runs (details in the [Test Strategy](06-test-strategy.md)), its two claim twins do the same for a Start Work on an unassigned request, and its two reload cases arm the hook just before the reload to check step 5's clock. On SQLite the zero-row branch is a safety net for MySQL and PostgreSQL: PHP 8.4+ serializes writers with IMMEDIATE transactions, and on PHP 8.3 a concurrent writer surfaces as "database is locked", which Laravel retries with a fresh reload. Only the hook tests reach that branch. On MySQL and MariaDB the connections run at READ COMMITTED (`isolation_level` in `config/database.php`), so the reload after a zero-row compare-and-swap sees the current row, not the transaction's first snapshot (InnoDB's default, REPEATABLE READ, would name a stale state); PostgreSQL defaults to READ COMMITTED and needs no setting.

### Official Table Applied Before M1

Sam supplied the brief's lifecycle table on 2026-12-07, while M0 was being built and before M1 started, so the plan's "Before M1" case applied: M1 transcribes the table into the fixture and implements it directly, and the provisional six-state lifecycle that Sam had confirmed on 2026-12-06 is never built. The table is quoted verbatim in [The Brief](01-requirements-review.md#lifecycle-table-supplied-2026-12-07); Sam's decisions of the same day read "Agent" as the request's assigned agent (D-07) and keep row 1's assignment. The planning documents were updated that day: the provisional callouts, the Cancelled state and the genuine-gap wording were removed.

### Changing the Lifecycle

If the lifecycle ever changes (a clarified brief or a reviewer's request), the change is two rule files and one independently transcribed fixture, then the seeds, copy and docs (about two hours):

1. Transcribe the new table **independently** from its source (the brief, or the reviewer's request), not from this document: by hand, or by an agent that sees only that source and the transcription rules, then reviewed line by line by Sam; into `tests/Fixtures/lifecycle.php`, following the shape and transcription rules in the [Test Strategy](06-test-strategy.md#test-oracle) (states in the table's order, final states, and `[from, to, actor, note_required]` rows, where actor is `requester`, `assigned_agent`, `assigned_agent_or_any_if_unassigned` or `any_agent`), and cite that source in the header.
2. Run `composer test -- --group=f5`: failures show every place production differs.
3. Edit `app/Enums/ServiceRequestState.php` (cases, labels, `requiresAssignedAgent()`, `setsResolvedAt()`) and the rule list in `app/Lifecycle/Lifecycle.php` (expand "any state to X" into rows; "assigned agent" means `assignedAgentOnly: true`; "any agent" means `false`; "the assigned agent, or any agent while unassigned" adds `assignsIfUnassigned: true`; "any note" means optional).
4. Update the `DemoSeeder` story paths so every path stays legal and every state stays covered, then `composer demo:reset`.
5. Update:
   - the README Lifecycle table and diagram (T-166 compares the table with the fixture)
   - `docs/api/openapi.yaml`: the `State` and `TransitionAction` schemas, the `GET /meta` example, the `actions.transitions` examples, the Start Work example, and every 403 and 409 example whose message names a state or a rule (for example SR-0010, SR-0017, SR-0019 and SR-0004)
   - status lines in `lang/en/requests.php` (a generic fallback covers new states)
   - `lang/en/transitions.php`, where each group has a generic `fallback` for keys it does not know: success messages keyed by the rule's role, then its action key (`success.{role}.{action}`, plus `{action}_and_assign` for a change that also assigns, as rule 1 does on an unassigned request); confirm-step copy keyed by role, then action key (`confirm.{role}.{action}`); requester form labels and hints, and the hint under a change that also assigns, keyed by action key; confirm-trigger hints keyed by role, then action key. The fallback copy is in the wireframes ([S4](../wireframes/S4-request-detail-requester.md#copy), [S6](../wireframes/S6-request-detail-agent.md#copy) and [S7](../wireframes/S7-confirm-steps.md#copy))
   - the badge tone mapping in `public/css/components.css` and each new state's badge icon (each state maps to a tone pair from `public/css/tokens.css`, as in the wireframes' [Badge Colours](../wireframes/README.md#badge-colours) table, and no token is added; a grey fallback shows a new state until it is mapped)
   - assumptions A-07 to A-13 and A-24 to A-26 (in the [Requirements Review](01-requirements-review.md))
   - T-016's action-key list and the rows in [Lifecycle-Dependent Rows](06-test-strategy.md#lifecycle-dependent-rows)
   - the [F04](../features/F04-work-a-request.md) to [F06](../features/F06-history.md) specs and the [wireframes](../wireframes/README.md) in `docs/`
6. Re-pick the example pairs and expected copy in T-001, T-002, T-023 and T-029, and the seed numbers and expected output in the README Guided Tour (in [F10 README](../features/F10-readme.md#guided-tour-fixed-seed-numbers)) and the Curl Walkthrough (in the [API Design](04-api-design.md)), if their states disappear.

No controller, policy, route, view logic or migration changes (`state` is `string(32)`). A new state that agents enter by assigning themselves would follow rule 1's pattern: two entries in one transaction, `assignee_changed` then `state_changed`.

### Minimal Fallback

Withdrawn 2026-12-07 (a reduced lifecycle would break brief feature 5 now that the official table is known, and Sam has about 30 hours or more; the [Under 10 Hours](07-milestones.md#under-10-hours) tier keeps the official lifecycle).

## History

History is the append-only record of a request's submission, assignment changes and state changes (D-09), written in the same transaction as the change it records, so it is complete and replayable.

### Event Types

| Event (`event`) | Written When | `from_state` | `to_state` | `from_agent_id` | `to_agent_id` | `note` | Actor |
|---|---|---|---|---|---|---|---|
| `created` | A request is submitted | null | `new` | null | null | null | The requester |
| `assignee_changed` | Assign to Me, Take Over, or Start Work on an unassigned request (rule 1) changes the assigned agent | null | null | Previous agent or null | The caller | Optional (null when rule 1 writes it; the note goes on the `state_changed` entry) | The agent |
| `state_changed` | Any successful transition | Previous state | New state | null | null | As submitted (required by some rules) | The requester or agent who acted |

No entry is written for a no-op (assigning yourself again) or for any rejected attempt. Rule 1 on an unassigned request writes two entries in one transaction, `assignee_changed` then `state_changed`, with the same `created_at` and actor, so History reads "Assigned the request to themselves." and then "Changed the state from New to In Progress." The `new` in the `created` row is the initial state (`Lifecycle::initialState()`); the event types themselves do not depend on the lifecycle.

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

- Foreign keys use `restrictOnDelete()`: a request with history cannot be deleted, and users referenced by history are never hard-deleted. Requests are never deleted (a request that is no longer needed is resolved, then closed; A-24).
- Tests use `RefreshDatabase`, never `DatabaseTruncation` (Laravel truncates SQLite with `DELETE FROM`, which the trigger blocks). Inside tests, never call `migrate:fresh` or `db:wipe` (on in-memory SQLite, `db:wipe` runs `VACUUM` inside the test transaction and fails): T-161 seeds twice with `$this->seed(DatabaseSeeder::class)`, and T-168 runs `migrate:rollback` then `migrate` (SQLite DDL is transactional). The repeatability of `migrate:fresh --seed` on a file database is checked by `readme-smoke` and probe 17.
- Production note (README): on MySQL or PostgreSQL the application's database user gets only `SELECT` and `INSERT` on `history_entries`; equivalent triggers are a Stretch item.

### Visibility

Anyone who can view the request sees every entry, including every note (no internal notes; every agent-facing note field, the S6 shared note and the S7 Close and Take Over steps, tells the agent that the requester can see it). Requesters see agent names, never agent emails; agents also see the requester's email on the detail page. Rejected attempts (403, 409, 422) are logged at info level as `domain.rejected` with the correlation ID, never written to history. Logging and the correlation ID are covered in the [Security and Privacy Design](05-security-and-privacy-design.md).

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

| Column | UI Label | Set When | Cleared When |
|---|---|---|---|
| `created_at` | Submitted | Submission | Never |
| `updated_at` | Last Updated | Every successful command (equals the latest history entry's `created_at`) | Never |
| `assigned_at` | Assigned | Assign to Me, Take Over, or Start Work on an unassigned request | Never in v1 (Return to Queue would clear it) |
| `resolved_at` | Resolved | Entering a state whose `setsResolvedAt()` is true (Resolved) | Reopen Request (Resolved to In Progress) |
| `closed_at` | Closed | Entering Closed | Never (Closed is final) |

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
| `state` | string(32) | No | none | `ServiceRequestState` enum cast; no database default, `ENUM` or `CHECK` (the lifecycle owns valid values, so a lifecycle change needs no migration) |
| `assigned_at` | timestamp | Yes | null | Set by Assign to Me, Take Over and Start Work on an unassigned request |
| `resolved_at` | timestamp | Yes | null | Set entering Resolved; cleared on reopen |
| `closed_at` | timestamp | Yes | null | Set entering Closed |
| `created_at` | timestamp | No | | "Submitted" |
| `updated_at` | timestamp | No | | "Last Updated"; equals the latest history entry's `created_at` |

Indexes:

- `service_requests_state_index` (`state`)
- `service_requests_requester_id_updated_at_index` (`requester_id`, `updated_at`)
- `service_requests_assigned_agent_id_state_index` (`assigned_agent_id`, `state`)
- `service_requests_updated_at_id_index` (`updated_at`, `id`) for the default sort

Category and priority labels are the brief's: Hardware, Software, Account & Access, Network, Other; Low, Medium, High.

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
- Each account is found by email or created (`firstOrNew`), and its name and role are set again; `DemoSeeder::PASSWORD` is hashed again only when the account is new or its stored hash no longer verifies the demo password. Sample requests are created only when `service_requests` is empty. So `db:seed` twice changes nothing (a literal `updateOrCreate` with `Hash::make()` would write a new hash and `updated_at` on every run), and `migrate:fresh --seed` always rebuilds the same set.
- Names are obviously fictional with the role in the name; emails use `example.com`; no phone numbers, room numbers, asset tags, UTORids, student or employee numbers, SINs or other identifiers.

#### Sample Requests

Created oldest first, so numbers rise with submission time. Every step runs through `SubmitServiceRequest`, `AssignServiceRequest` or `TransitionServiceRequest` with the clock set by `Date::setTestNow($at)` (reset afterwards), so an illegal path fails loudly. Each request's whole path is replayed before the next request is submitted, so history ids follow the table order.

Times are relative to the seeding date: "D-21 09:15" means 21 days before the seeding date at 09:15 Toronto time (a day offset, not decision D-21); "now -2 h" means two hours before seeding.

| Number | Requester | Title | Category | Priority | Final State | Assigned Agent |
|---|---|---|---|---|---|---|
| SR-0001 | Riley | Cannot sign in to the learning portal | Account & Access | High | Closed (Riley confirmed) | Alex |
| SR-0002 | Robin | Printer on the third floor keeps jamming | Hardware | Low | Resolved (no longer needed) | Avery |
| SR-0003 | Riley | Book a laptop loan for a three-day workshop | Other | Low | Closed (agent closed) | Avery |
| SR-0004 | Robin | Request a second monitor for my workstation | Hardware | Low | Closed (Robin confirmed) | Alex |
| SR-0005 | Riley | Wi-Fi keeps dropping in the library | Network | Medium | On Hold | Alex |
| SR-0006 | Robin | Email client crashes when opening attachments | Software | Medium | In Progress (reopened by Robin) | Avery |
| SR-0007 | Riley | Install statistics software on my office computer | Software | Low | Closed (Riley confirmed) | Avery |
| SR-0008 | Robin | Shared calendar does not sync on my phone | Software | Medium | Resolved | Alex |
| SR-0009 | Riley | Need access to the department budget spreadsheet | Account & Access | Medium | On Hold | Alex |
| SR-0010 | Robin | Classroom computer will not start before my lecture | Hardware | High | Resolved | Avery |
| SR-0011 | Riley | Wi-Fi drops in the library study area | Network | Low | Closed (agent closed, duplicate) | Alex |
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
| States | New 4 (2 unassigned; 2 assigned through Assign to Me and not started), In Progress 4, On Hold 3, Resolved 4, Closed 5 |
| Categories | Hardware 6, Software 4, Account & Access 4, Network 4, Other 2 |
| Priorities | High 5, Medium 8, Low 7 |
| Requesters | Riley 10, Robin 10 |
| Agents | Avery 9, Alex 9, unassigned 2 |
| Paths | Requester confirmation (0001, 0004, 0007) \| agent close (0003; 0011, a duplicate) \| Start Work that assigns an unassigned request (0002, 0004, 0009, 0011) \| Assign to Me, then Start Work (0001, 0003, 0005 to 0008, 0010, 0012 to 0016) \| Assign to Me, not started (0017, 0018) \| requester reopen (0006) \| Take Over (0012) \| On Hold with a reason (0005, 0009, 0014) \| Start Work with a note (0015, 0016) \| resolved because it is no longer needed (0002) |
| Brief examples | Both brief examples word for word (0019, 0020) |
| Edge cases | A 119-character title and a multi-line description (0018) |
| Lists | The queue has two pages at 15 per page; a resolved request for each requester (0013 Riley; 0002, 0008 and 0010 Robin) |
| History | 74 entries; SR-0001 to SR-0011 write 50, so SR-0012's entries are ids 51 to 54 |

**Descriptions and histories:**

| Number | Description (Seeded Text) | History Path (Actor: Action, Time, Note) |
|---|---|---|
| SR-0001 | I get an "invalid session" message every time I sign in to the learning portal, in any browser. | Riley: submitted D-21 09:15 → Alex: Assign to Me D-21 09:40 → Alex: Start Work D-21 09:45 → Alex: Resolve Request D-20 14:30, "Reset the portal account link. Please try signing in again." → Riley: Confirm Resolution D-19 10:05, "Works now, thank you." |
| SR-0002 | The printer on the third floor jams on almost every print job, usually on the second page. | Robin: submitted D-20 11:00 → Avery: Start Work D-20 13:15 (unassigned, so it is assigned to Avery) → Avery: Resolve Request D-18 09:30, "You let us know the printer works again after a restart, so no repair is needed." |
| SR-0003 | I am running a three-day workshop next month and need to borrow one laptop for a guest speaker. | Riley: submitted D-19 10:20 → Avery: Assign to Me D-19 11:00 → Avery: Start Work D-19 11:05 → Avery: Resolve Request D-18 15:45, "A loan laptop is reserved for you. Pick it up at the IT service counter." → Avery: Close Request D-10 09:00, "Riley returned the laptop after the workshop and confirmed it worked, so this request is closed." |
| SR-0004 | I would like a second monitor so I can compare documents side by side. | Robin: submitted D-17 14:00 → Alex: Start Work D-17 14:20 (unassigned, so it is assigned to Alex) → Alex: Resolve Request D-17 16:30, "Connected a spare monitor from the IT store to your workstation." → Robin: Confirm Resolution D-16 08:50 (no note) |
| SR-0005 | My laptop loses the Wi-Fi connection every few minutes when I work in the library. | Riley: submitted D-16 09:30 → Alex: Assign to Me D-16 10:00 → Alex: Start Work D-16 10:10 → Alex: Put on Hold D-12 16:20, "Waiting for the network team to replace the library access point." |
| SR-0006 | The email client closes without warning whenever I open an attachment. | Robin: submitted D-15 08:45 → Avery: Assign to Me D-15 09:30 → Avery: Start Work D-15 09:35 → Avery: Resolve Request D-13 11:00, "Reinstalled the mail client and cleared its cache." → Robin: Reopen Request D-12 09:15, "It still crashes when I open PDF attachments." |
| SR-0007 | Please install the statistics software our department licenses on my office computer. | Riley: submitted D-14 13:30 → Avery: Assign to Me D-14 14:00 → Avery: Start Work D-14 14:05 → Avery: Resolve Request D-13 10:00, "Installed. Restart your computer before first use." → Riley: Confirm Resolution D-12 08:30 (no note) |
| SR-0008 | My shared team calendar stopped syncing to my phone last week. | Robin: submitted D-13 10:10 → Alex: Assign to Me D-13 11:30 → Alex: Start Work D-13 11:35 → Alex: Resolve Request D-2 15:00, "Removed and re-added the calendar account on your phone. It syncs now." |
| SR-0009 | I need read access to the department budget spreadsheet for the planning meeting. | Riley: submitted D-12 09:00 → Alex: Start Work D-12 09:25 (unassigned, so it is assigned to Alex) → Alex: Put on Hold D-9 14:40, "Waiting for approval from your department manager." |
| SR-0010 | The classroom computer does not turn on, and my lecture starts in an hour. | Robin: submitted D-11 08:05 → Avery: Assign to Me D-11 08:10 → Avery: Start Work D-11 08:12 → Avery: Resolve Request D-11 09:40, "Replaced the power supply. The computer starts normally now." |
| SR-0011 | The Wi-Fi in the library study area keeps dropping during the afternoon. | Riley: submitted D-10 15:00 → Alex: Start Work D-10 15:30 (unassigned, so it is assigned to Alex) → Alex: Resolve Request D-10 15:35, "This is the same problem as SR-0005, which tracks the library Wi-Fi. Follow SR-0005 for updates." → Alex: Close Request D-10 15:40, "Riley agreed to follow SR-0005 instead, so this duplicate is closed." |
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

`UserFactory` with states `requester()` and `agent()` (names from a sequence, "Test Requester 1" or "Test Agent 1", with emails `test.requester1@example.com` or `test.agent1@example.com`; no Faker name or email providers, because `safeEmail()` also yields `example.org` and `example.net`; default password hashed once per run; `remember_token` null, as on a user read from the database, because Sign Out reads it under strict models); `ServiceRequestFactory` with states `inState(ServiceRequestState $state)` and `assignedTo(User $agent)` that also set the matching timestamps; `HistoryEntryFactory` for unit tests only. Feature tests that check history or invariants build data through the actions, never through factories alone. No Faker identifier providers (no SIN, phone or student-number generators).

## Canonical Names

Use these names verbatim in code, copy and docs.

| Thing | Canonical Name |
|---|---|
| Model, table, route parameter | `ServiceRequest`, `service_requests`, `{serviceRequest}` |
| History model and table | `HistoryEntry`, `history_entries` |
| Enums | `Role`, `ServiceRequestState`, `Category`, `Priority`, `HistoryEvent`, `ErrorCode`, `AssignedFilter` (the list's Assigned To filter: `me`, `unassigned`) |
| Lifecycle classes | `App\Lifecycle\Lifecycle`, `App\Lifecycle\TransitionRule` |
| Actions | `SubmitServiceRequest`, `AssignServiceRequest`, `TransitionServiceRequest` (the first two check the caller's role again and throw Laravel's `AuthorizationException` with the policy's message, rendered as 403 `forbidden`, so a seeder or test cannot make an agent a requester or a requester an assigned agent) |
| Policy | `ServiceRequestPolicy` (`viewAny`, `view`, `create`, `assign`, `transition`) |
| API resources | `ServiceRequestResource`, `ServiceRequestCollection`, `HistoryEntryResource`, `UserSummaryResource`, `CurrentUserResource`, `TokenResource`, `MetaResource` |
| Exceptions | `DomainRuleException`, `InvalidTransitionException`, `StaleStateException`, `TransitionNotPermittedException`, `NotAssignedAgentException`, `NoteRequiredException`, `AlreadyAssignedException`, `RequestInFinalStateException`; outside the domain, the API's `MalformedJsonException`, `InvalidQueryParameterException` (400) and `InvalidCredentialsException` (401) |
| Correlation ID | `App\Support\CorrelationId` (header `X-Correlation-ID`, key `correlation_id`) |
| Seeders | `DatabaseSeeder`, `DemoSeeder` |
| Lifecycle fixture | `tests/Fixtures/lifecycle.php` |

Vocabulary: say request (not ticket), State (not Status), Requester and Agent (the brief's role names), Assigned Agent (not owner, and not "assignee" in UI copy), History (not audit log), Note (not comment) and Unassigned (not None). UI copy says change or move, never transition.

## Glossary

| Term | Meaning | Code \| API \| UI |
|---|---|---|
| Request (service request) | An IT service request submitted by a requester | `ServiceRequest`, `service_requests` \| resource `requests` \| "Request" |
| Requester | Any campus user who submits requests and follows their progress | role `requester` \| `role: "requester"` \| "Requester" |
| Agent | An IT staff member who works on requests | role `agent` \| `role: "agent"` \| "Agent" |
| Assigned agent | The agent currently responsible for a request | `assigned_agent_id`, `assignedAgent()` \| `assigned_agent` \| "Assigned Agent", "Unassigned" when empty |
| State | A request's position in the lifecycle | `state`, `ServiceRequestState` \| `state`, `state_label` \| "State" (never "Status") |
| Final state | A state no rule leaves (Closed) | `Lifecycle::isFinal()` \| `meta.states[].final` \| "a final state" in messages |
| Lifecycle | The states and the rules between them, from the brief's table | `Lifecycle`, `ServiceRequestState` \| `GET /api/v1/meta` \| README "Lifecycle" |
| Rule (transition rule) | One permitted (from, to, role) move with its label, action key and note requirement | `TransitionRule` \| `actions.transitions[]`, `meta.transitions[]` \| a button |
| Transition | Code and API word for a state change | `TransitionServiceRequest`, `/transitions` \| `to_state` \| UI copy says "change" |
| Action key | Stable key of a rule | `start`, `hold`, `resume`, `resolve`, `close`, `reopen` \| `action` \| (none) |
| Assign to Me | An agent makes themselves the assigned agent of an unassigned request | `AssignServiceRequest` \| `PUT .../assignee` \| "Assign to Me" |
| Take Over | An agent reassigns another agent's request to themselves, after a confirm step | `take_over_from` \| `PUT .../assignee` \| "Take Over" |
| Start Work | The assigned agent, or any agent while the request is unassigned, moves a New request to In Progress; on an unassigned request it also makes that agent the assigned agent | rule 1, `start`, `assignsIfUnassigned` \| `to_state: "in_progress"` \| "Start Work" |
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
| Test oracle | The independently transcribed lifecycle fixture the tests compare against | `tests/Fixtures/lifecycle.php` \| n/a \| n/a |
| My Requests | The requester's list of their own requests | `requests.index` for requesters \| `GET /api/v1/requests` \| "My Requests" |
| Request Queue | The agent's list of all requests with filters | `requests.index` for agents \| `GET /api/v1/requests` \| "Request Queue" |
| Error summary | The box at the top of a page listing validation or rejection messages | `<x-error-summary>` \| `errors` \| "There Is a Problem" |
| Session time-out warning | The dialog shown five minutes before the 60-minute idle limit, with Stay Signed In (WCAG 2.2.1) | `session-timeout.js`, `session.keep-alive` \| n/a \| "Your Session Is About to End" |
| Post-Must queue | The larger Should deliverables, built in a fixed order after M5's Must exit and cut from the end | [Post-Must Queue](07-milestones.md#post-must-queue) \| n/a \| n/a |
| Confirm step | The page or dialog that confirms a change into Closed or a Take Over | `requests.transitions.confirm`, `requests.assignee.confirm` \| n/a \| "Close This Request?" and others |
| Demo accounts | The four seeded fictional users | `DemoSeeder` \| `POST /api/v1/tokens` \| "Demo Accounts" |
| SSO | UTORid via Shibboleth (SAML) or Microsoft Entra ID (OIDC); named for production, not built | `AUTH_MODE` (future) \| n/a \| README |
| PRG | Post/Redirect/Get: every successful or rejected form post redirects to a page | web controllers \| n/a \| n/a |
