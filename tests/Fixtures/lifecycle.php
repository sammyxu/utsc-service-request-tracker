<?php

declare(strict_types=1);

// TEST ORACLE: transcribed from the brief's table "Lifecycle: allowed state transitions" (supplied by Sam on
// 2026-12-07; quoted in docs/plans-and-milestones/01-requirements-review.md, The Brief), read with Sam's
// decisions printed under it: "Agent" is the request's assigned agent (D-07), and in row 1 any agent may also
// start work on an unassigned request, which assigns it to them. Never generated from application code.
// To change it, see README > Lifecycle > Changing the Lifecycle.
return [
    'states' => ['new', 'in_progress', 'on_hold', 'resolved', 'closed'],
    'initial' => 'new', // the one state no row enters
    'final' => ['closed'],
    // [from, to, actor (requester | assigned_agent | assigned_agent_or_any_if_unassigned | any_agent), note_required]
    'allowed' => [
        ['new', 'in_progress', 'assigned_agent_or_any_if_unassigned', false],
        ['in_progress', 'on_hold', 'assigned_agent', true],
        ['on_hold', 'in_progress', 'assigned_agent', false],
        ['in_progress', 'resolved', 'assigned_agent', true],
        ['resolved', 'closed', 'requester', false],
        ['resolved', 'closed', 'assigned_agent', false],
        ['resolved', 'in_progress', 'requester', true],
    ],
];
