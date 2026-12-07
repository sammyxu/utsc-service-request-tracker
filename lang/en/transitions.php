<?php

declare(strict_types=1);

/*
| State-change copy (S4, S6, S7, S9), keyed by the rule's action key from
| app/Lifecycle/Lifecycle.php, with a generic fallback for any key this file
| does not know, so a lifecycle change needs no code change here (03 Domain and
| Data Design, Changing the Lifecycle). The required-note messages live with
| their rules in Lifecycle.php; the rejections live in lang/en/errors.php.
| Sentence case for messages and hints, Title Case for labels and buttons,
| Canadian English, no contractions.
*/

return [

    // Flashed by Web\TransitionController@store (S9), keyed by the rule's role and
    // action key. "{action}_and_assign" is the message when the change also assigned
    // the request to the agent (rule 1, Start Work on an unassigned request).
    'success' => [
        'agent' => [
            'start' => ':number moved from :from to :to.',
            'start_and_assign' => ':number is now assigned to you and in progress.',
            'hold' => ':number is now on hold.',
            'resume' => ':number moved from :from to :to.',
            'resolve' => ':number is now resolved. The requester can confirm the fix or reopen it.',
            'close' => ':number is now closed.',
        ],
        'requester' => [
            'close' => 'Thanks for confirming. :number is now closed.',
            'reopen' => ':number has been reopened and is back in progress.',
        ],
        'fallback' => ':number moved from :from to :to.',
    ],

    // Flashed when a confirm step no longer applies (S7, S9): the change into a final
    // state is not on offer now, or the request has reached a final state.
    'unavailable' => ':number is now :state, so that change is no longer available.',

    /*
    | Note labels and hints (the S6 shared note with its "Required for"
    | list, the S4 reopen form) and the S7 confirm-step copy for Close Request
    | and Confirm Resolution (page titles, headings, bodies, fields, hints and
    | confirm buttons), keyed by action key with a generic fallback.
    */

    // The S6 shared note (form_id "change", field id "note"). :labels lists the
    // note-required changes the form offers, in rule order, joined with " | ".
    'note' => [
        'label' => 'Note',
        'hint' => 'The requester can see this note. Up to 2,000 characters.',
        'hint_required' => 'The requester can see this note. Required for: :labels. Up to 2,000 characters.',
    ],

    // The S4 requester forms: one form for each change a requester makes on the
    // detail page, keyed by action key (its form_id is the action key and its field
    // id ":action-note", so the reopen form is "reopen" and "reopen-note").
    'form' => [
        'reopen' => [
            'label' => 'What Is Still Not Working?',
            'hint' => 'Required to reopen. The agent can see this note. Up to 2,000 characters.',
        ],
        'fallback' => [
            'label' => 'Note',
            'hint' => 'The agent can see this note. Up to 2,000 characters.',
            'hint_required' => 'Required. The agent can see this note. Up to 2,000 characters.',
        ],
    ],

    'hints' => [
        // Under a change that also assigns the request to the agent (rule 1 on an
        // unassigned request), keyed by action key.
        'assigns' => [
            'start' => 'Starting work assigns this request to you.',
            'fallback' => ':label also assigns this request to you.',
        ],
        // Beside a change that opens a confirm step, keyed by role and action key.
        'confirm' => [
            'requester' => [
                'close' => 'Choose this if the problem is fixed. It closes the request.',
            ],
            'fallback' => ':label opens a confirm step with its own note field.',
        ],
    ],

    // The S7 confirm step for a change into a final state, keyed by the rule's role
    // and action key, one key per element. An element without its own copy takes the
    // fallback (the hint by role, since every agent-facing note field says the
    // requester can see it). :label is the rule's button label and :state the
    // label of the state it moves to.
    'confirm' => [
        'agent' => [
            'close' => [
                'title' => 'Close :number?',
                'heading' => 'Close This Request?',
                'body' => ':number will be closed. Closed requests cannot be reopened.',
                'field' => 'Closing Note (Optional)',
                'hint' => 'The requester can see this note. Up to 2,000 characters.',
                'button' => 'Yes, Close Request',
            ],
        ],
        'requester' => [
            'close' => [
                'title' => 'Confirm Resolution of :number?',
                'heading' => 'Confirm the Resolution?',
                'body' => 'Confirming the resolution closes :number. If the problem comes back, you will need to submit a new request.',
                'field' => 'Anything to Add? (Optional)',
                'hint' => 'The agent can see this note. Up to 2,000 characters.',
                'button' => 'Yes, Confirm Resolution',
            ],
        ],
        'fallback' => [
            'title' => ':label :number?',
            'heading' => ':label?',
            'body' => ':number will move to :state. No further changes can be made after that.',
            'field' => 'Note (Optional)',
            'hint' => [
                'agent' => 'The requester can see this note. Up to 2,000 characters.',
                'requester' => 'The agent can see this note. Up to 2,000 characters.',
            ],
            'button' => 'Yes, :label',
        ],
    ],

];
