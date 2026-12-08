<?php

declare(strict_types=1);

/*
| Request copy: the lists (S2, S5), New Request (S3) and the detail pages (S4,
| S6), status lines included. Sentence case for messages and body copy, Title
| Case for headings, labels, buttons and column headers, Canadian English, no
| contractions, " | " between inline items (docs/wireframes/README.md, Copy
| Conventions).
*/

return [

    // Flashed by Web\ServiceRequestController@store (S9).
    'submitted' => 'Request :number has been submitted. You can follow its progress on this page.',

    /*
    | The lists: S2 My Requests, S5 Request Queue (filters, summary line, empty
    | states, pagination) and S3 New Request (labels, hints, options).
    */

    // S2 and S5: one view by role (service-requests/index), <x-request-table>,
    // <x-queue-filters> and <x-pagination>.
    'list' => [
        'my_requests' => 'My Requests',
        'queue' => 'Request Queue',
        'new_request' => 'New Request',
        'caption_mine' => 'Requests Submitted by :name',
        'caption_queue' => 'Requests',
        // The summary line's first item; the singular form is for a list of one.
        'showing' => '{1} Showing :first to :last of :total request|[2,*] Showing :first to :last of :total requests',
        'state_applied' => 'State: :state',
        'assigned_applied' => 'Assigned To: :assigned',
        'sort' => 'Newest activity first',
        'columns' => [
            'number' => 'Number',
            'title' => 'Title',
            'state' => 'State',
            'priority' => 'Priority',
            'requester' => 'Requester',
            'assigned_agent' => 'Assigned Agent',
            'submitted' => 'Submitted',
            'updated' => 'Last Updated',
        ],
        // A Requester or Assigned Agent cell naming the signed-in user.
        'you' => ':name (you)',
        'unassigned' => 'Unassigned',
        'scroll_hint' => 'Scroll sideways to see more columns.',
        // The page title's last part from page 2, and the pagination's current page.
        'page' => 'Page :current of :last',
        'pagination' => 'Pagination',
        'previous' => 'Previous',
        'next' => 'Next',
        'filters' => [
            'heading' => 'Filter Requests',
            'state' => 'State',
            'assigned' => 'Assigned To',
            'all_states' => 'All States',
            'anyone' => 'Anyone',
            'me' => 'Me',
            'unassigned' => 'Unassigned',
            'apply' => 'Apply Filters',
            'clear' => 'Clear Filters',
            // The page title's part for each Assigned To value ("Request Queue | Assigned to Me").
            'title_me' => 'Assigned to Me',
            'title_unassigned' => 'Unassigned',
        ],
        'empty' => [
            'mine_heading' => 'No Requests Yet',
            'mine_text' => 'When you submit a request, it will appear here so you can follow its progress.',
            'queue_heading' => 'No Requests Yet',
            'queue_text' => 'New requests from campus users will appear here.',
            'no_match_heading' => 'No Matching Requests',
            'no_match_text' => 'No requests match these filters.',
            // A page number past the end of a list that has requests (?page=9 of 2).
            'past_end_heading' => 'No Requests on This Page',
            'past_end_text' => 'This list ends on page :last.',
            'past_end_link' => 'Go to Page :last',
        ],
    ],

    // S3 New Request (service-requests/create). The validation messages live in
    // the Form Request's messages() (04 API Design, Submit a Request).
    'create' => [
        'heading' => 'New Request',
        'back' => 'Back to My Requests',
        'intro' => 'Tell us what is wrong and an IT agent will pick it up. All fields are required.',
        'title_label' => 'Title',
        'title_hint' => 'A short summary, for example: Laptop will not connect to the Wi-Fi. 5 to 120 characters.',
        'description_label' => 'Description',
        'description_hint' => 'Include what happened, when it started, what you have tried and any error messages. Do not include passwords. 10 to 5,000 characters.',
        'category_legend' => 'Category',
        'category_hint' => 'Choose the closest match.',
        // Keyed by the Category code; the labels come from Category::label().
        'category_hints' => [
            'hardware' => 'Laptops, desktops, printers, monitors and other equipment',
            'software' => 'Installing, updating or using an application',
            'account_access' => 'Sign-in problems, passwords, shared drives and permissions',
            'network' => 'Wi-Fi, wired connections and VPN',
            'other' => 'Anything that does not fit the categories above',
        ],
        'priority_legend' => 'Priority',
        'priority_hint' => 'Choose how much this affects your work.',
        // Keyed by the Priority code; the labels come from Priority::label().
        'priority_hints' => [
            'low' => 'A minor issue or a question. Your work is not affected.',
            'medium' => 'Your work is affected, but you have a workaround.',
            'high' => 'You cannot work, or many people are affected.',
        ],
        'submit' => 'Submit Request',
    ],

    /*
    | The detail pages: S4 and S6 (back links, eyebrow, section headings,
    | Details labels, Latest Note, unsaved note) and the status lines, with
    | their generic fallback "This request is :state."
    */

    // S4, S6 and the S7 confirm steps (service-requests/show and confirm, and the
    // confirm-step components).
    'detail' => [
        // The back link to the list, keyed by the viewer's role code.
        'back' => [
            'requester' => 'Back to My Requests',
            'agent' => 'Back to Request Queue',
        ],
        // The confirm pages' back link to the detail page.
        'back_to_request' => 'Back to :number',
        // The eyebrow's last item (":number | :category | :priority Priority").
        'priority' => ':priority Priority',
        'sections' => [
            'details' => 'Details',
            'description' => 'Description',
            'actions' => 'Actions',
            'history' => 'History',
        ],
        // The Details labels, in the order the page shows them; Assigned, Resolved
        // and Closed appear when set, and Requester Email for agents only (A-16).
        'labels' => [
            'number' => 'Number',
            'state' => 'State',
            'priority' => 'Priority',
            'category' => 'Category',
            'requester' => 'Requester',
            'assigned_agent' => 'Assigned Agent',
            'requester_email' => 'Requester Email',
            'submitted' => 'Submitted',
            'updated' => 'Last Updated',
            'assigned' => 'Assigned',
            'resolved' => 'Resolved',
            'closed' => 'Closed',
        ],
        // A Requester or Assigned Agent value naming the signed-in user.
        'you' => ':name (you)',
        'unassigned' => 'Unassigned',
        'latest_note' => 'Latest Note',
        // Above a typed note whose form is no longer on the page.
        'unsaved_note' => 'Your note was not saved. Copy it if you still need it:',
        // The confirm steps' dismiss link (S7), which says what happens.
        'go_back' => 'Go Back',
    ],

    // The plain-language status line under the state badge (S4, S6), keyed by the
    // viewer's role code and the state code. Where the line depends on who holds the
    // request, the state's entry lists variants: "unassigned", "mine" (the viewer is
    // the assigned agent), "other" (another agent is) and "assigned" (any agent is);
    // the first that applies wins. A state, role or variant without a line gets the
    // fallback. :agent is the assigned agent's name, :requester the requester's and
    // :state the state's label. :link in a line becomes a link to New Request, its
    // text from "link".
    'status' => [
        'requester' => [
            'new' => [
                'unassigned' => 'An agent has not picked up this request yet.',
                'assigned' => ':agent has picked up this request.',
            ],
            'in_progress' => ':agent is working on this request.',
            'on_hold' => 'This request is on hold. The latest note below explains why.',
            'resolved' => ':agent marked this request as resolved. Is the problem fixed?',
            'closed' => 'This request is closed. If you still need help, :link.',
        ],
        'agent' => [
            'new' => [
                'unassigned' => 'This request is not assigned to anyone yet.',
                'mine' => 'Assigned to you. Start work when you are ready.',
                'other' => 'Assigned to :agent.',
            ],
            'in_progress' => [
                'mine' => 'You are working on this request.',
                'other' => 'Assigned to :agent.',
            ],
            'on_hold' => [
                'mine' => 'This request is on hold. Resume work when you can continue.',
                'other' => 'On hold. Assigned to :agent.',
            ],
            'resolved' => [
                'mine' => 'Resolved. Waiting for :requester to confirm the fix.',
                'other' => 'Resolved. Assigned to :agent.',
            ],
            'closed' => 'This request is closed. No further changes can be made.',
        ],
        'link' => 'submit a new request',
        'fallback' => 'This request is :state.',
    ],

];
