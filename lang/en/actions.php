<?php

declare(strict_types=1);

/*
| Assignment copy: Assign to Me and Take Over (S6, S7). Sentence case for
| messages, hints and notices, Title Case for labels and buttons, Canadian
| English, no contractions.
*/

return [

    // Flashed by Web\AssigneeController (S9): success after Assign to Me and Take Over,
    // and the information message when a Take Over step no longer applies.
    'assigned' => ':number is now assigned to you.',
    'taken_over' => ':number is now assigned to you instead of :agent.',
    'nothing_to_take_over' => ':number is no longer assigned to another agent, so there is nothing to take over.',

    /*
    | The S6 Actions section (Assign to Me, Take Over, their hints and the
    | other-agent notice) and the S7 Take Over step copy. A request in a final
    | state has no Actions section: its status line (lang/en/requests.php,
    | status) says that no further changes can be made (DP-09).
    */

    'assign_to_me' => 'Assign to Me',
    'assign_to_me_hint' => 'Assigns this request to you without starting work.',
    'take_over' => 'Take Over',
    // Beside Take Over, when another agent holds the request.
    'other_agent_notice' => 'Only the assigned agent can change the state of this request.',

    // The Take Over confirm step (S7, App\Support\ConfirmStep::takeOver(), for its
    // page and its dialog).
    'take_over_step' => [
        'title' => 'Take Over :number?',
        'heading' => 'Take Over This Request?',
        'body' => ':number is assigned to :agent. Taking over assigns it to you and is recorded in the history.',
        'field' => 'Note (Optional)',
        'hint' => 'The requester can see this note. Up to 2,000 characters.',
        'button' => 'Yes, Take Over',
    ],

];
