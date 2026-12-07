<?php

declare(strict_types=1);

/*
| Messages for expected, safe errors: the domain rejections raised by the actions
| and the policy's denials. The copy is final (04 API Design, Validation Rules and
| Messages): sentence case, Canadian English, no contractions, lists joined with
| " | ". The required-note messages live with their rules in
| app/Lifecycle/Lifecycle.php.
*/

return [

    // Lifecycle rejections (TransitionServiceRequest)
    'invalid_transition' => ':number cannot move from :from to :to. Allowed next states: :allowed.',
    'same_state' => ':number is already :state.',
    'final_state' => ':number is :state, a final state, so its state cannot change.',
    'stale_state' => ':number changed while you were viewing it, so your change was not made. It is now :state. Check the latest details, then try again.',
    'transition_forbidden' => 'Only :who can move :number to :to.',
    'not_assignee' => 'Only the assigned agent can change the state of :number. It is assigned to :agent. Take it over if you need to work on it.',
    // Not reachable with the official lifecycle: the only rule leaving New, Start
    // Work, accepts any agent while the request is unassigned. Kept for a later change.
    'not_assignee_unassigned' => 'Assign :number to yourself before changing its state.',

    // The :who phrases in transition_forbidden; two different phrases are joined with " or ".
    'who' => [
        'requester' => 'the requester',
        'assigned_agent' => 'the assigned agent',
        'any_agent' => 'an agent',
    ],

    // Assignment rejections (AssignServiceRequest)
    'already_assigned' => ':number is already assigned to :agent. Take it over if you need to work on it.',
    'stale_take_over' => ':number is now assigned to :agent, so it was not taken over. Check the latest details, then try again.',
    'request_in_final_state' => ':number is :state, a final state, so its assignment cannot change.',

    // Policy denials (ServiceRequestPolicy); the actions repeat the first two.
    'only_requesters_submit' => 'Only requesters can submit requests.',
    'only_agents_assign' => 'Only agents can assign requests.',
    'only_agents_transition' => 'Only agents can change the state of a request.',
    'forbidden' => 'Your account does not have permission to do this.',

];
