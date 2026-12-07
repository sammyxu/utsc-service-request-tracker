<?php

declare(strict_types=1);

/*
| History copy (S4, S6; 03 Domain and Data Design, Display Copy (Web)): the
| count line, the sentence for each event and the note label. Sentence case,
| Canadian English, no contractions, words rather than arrow glyphs.
*/

return [

    // Under the H2 "History" (trans_choice: one entry, or any other count).
    'count' => ':count entry, oldest first|:count entries, oldest first',

    // One sentence per entry, by event. :state, :from and :to are state labels
    // (a retired code shows as its code); :previous is the agent taken over from.
    'created' => 'Submitted the request in the :state state.',
    'state_changed' => 'Changed the state from :from to :to.',
    'assigned_self' => 'Assigned the request to themselves.',
    'took_over' => 'Took over the request from :previous.',

    // The label above an entry's note.
    'note' => 'Note',

];
