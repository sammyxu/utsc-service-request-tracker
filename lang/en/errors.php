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

    /*
    | The API's error envelope (App\Http\Responses\ApiErrorResponse): the top-level
    | message of each code that has no rule-specific copy (04 API Design, Error
    | Envelope and Authorization, Authentication and Other Messages).
    */
    'api' => [
        // 400 malformed_json (RejectMalformedJson)
        'malformed_json' => 'The request body is not valid JSON.',
        'not_an_object' => 'The request body must be a JSON object.',
        'json_without_content_type' => 'The request body looks like JSON, but the Content-Type header is not application/json. Send it with Content-Type: application/json.',

        // 400 invalid_query_parameter (App\Queries\ServiceRequestFilters)
        'invalid_query' => '{1} 1 query parameter is invalid: :list.|[2,*] :count query parameters are invalid: :list.',
        'query' => [
            'state' => 'Choose a valid state: :codes.',
            'assigned' => 'Choose a valid assignment filter: :codes.',
            'page' => 'Page must be a whole number of 1 or more.',
            'per_page' => 'Per page must be a whole number from 1 to :max.',
        ],

        // 401
        'unauthenticated' => 'Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.',
        'invalid_credentials' => 'Your email address or password is incorrect.',

        // 404
        'request_not_found' => 'Request not found.',
        'not_found' => 'No API endpoint exists at this URL.',

        // 405
        'method_not_allowed' => 'The :method method is not allowed here. Allowed methods: :allowed.',
        'method_not_allowed_request_hint' => 'To change a request\'s state, send POST /api/v1/requests/:id/transitions.',

        // 413
        'payload_too_large' => 'The request body is too large.',

        // 422 validation_failed
        'validation_failed' => '{1} 1 field is invalid: :list.|[2,*] :count fields are invalid: :list.',

        // 429 rate_limited: token issuance, then every other endpoint.
        'rate_limited_sign_in' => '{1} Too many sign-in attempts. Try again in :seconds second.|[0,*] Too many sign-in attempts. Try again in :seconds seconds.',
        'rate_limited' => '{1} Too many requests. Try again in :seconds second.|[0,*] Too many requests. Try again in :seconds seconds.',

        // 500 and 503
        'server_error' => 'Something went wrong on our side. Try again in a few minutes. If it keeps happening, contact IT support and quote reference :reference.',
        'service_unavailable' => 'The tracker is down for maintenance. Try again in a few minutes.',

        // Any other 4xx (http_error); :status is the code and :reason its standard name.
        'http_error' => 'The request could not be completed (:status :reason).',
    ],

];
