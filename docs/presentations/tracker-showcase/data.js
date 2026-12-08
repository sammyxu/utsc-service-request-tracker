/* Generated 2026-12-08T12:38:16Z from build/v1 at c2655e3 by the deck asset capture. Do not edit by hand; re-run the capture. Messages added from lang/en/errors.php at ccf3327. */
window.TRACKER_DECK_DATA = {
  "generatedAt": "2026-12-08T12:38:16Z",
  "commit": "c2655e3",
  "screenshots": [
    {
      "id": "sign-in",
      "file": "images/sign-in.png",
      "alt": "The Sign In page with Email Address and Password fields and a Sign In button, above the Demo Accounts panel, which lists Riley Requester with the published demo password and a Sign In as Riley Requester button.",
      "caption": "Sign In with the Demo Accounts Panel",
      "width": 1280,
      "height": 800
    },
    {
      "id": "my-requests",
      "file": "images/my-requests.png",
      "alt": "My Requests for Riley Requester: the first rows of a table of 10 requests, newest activity first, each with its number, title, state and priority badges, requester, assigned agent, and submitted and last updated dates.",
      "caption": "My Requests | Riley Requester",
      "width": 1280,
      "height": 800
    },
    {
      "id": "new-request-errors",
      "file": "images/new-request-errors.png",
      "alt": "The New Request form after it was submitted empty: a There Is a Problem summary at the top lists Enter a title, Enter a description, Select a category and Select a priority, and the matching messages appear above the Title and Description fields.",
      "caption": "New Request | Server-Side Validation",
      "width": 1280,
      "height": 800
    },
    {
      "id": "request-submitted",
      "file": "images/request-submitted.png",
      "alt": "The page for SR-0021, Request a docking station for my laptop, with a success message saying the request has been submitted, the New state, and its details: Low priority, Hardware, Riley Requester, unassigned.",
      "caption": "Request Submitted | SR-0021",
      "width": 1280,
      "height": 800
    },
    {
      "id": "queue-filtered",
      "file": "images/queue-filtered.png",
      "alt": "The Request Queue for Avery Agent with State set to New and Assigned To set to Unassigned: three requests, SR-0021, SR-0020 and SR-0019, all New and unassigned.",
      "caption": "Request Queue | New and Unassigned",
      "width": 1280,
      "height": 800
    },
    {
      "id": "detail-unassigned",
      "file": "images/detail-unassigned.png",
      "alt": "SR-0019, I need access to a shared drive, as Avery Agent: the details show it New and unassigned, and the Actions section offers an optional note, Start Work as the primary button and Assign to Me as a secondary button.",
      "caption": "Unassigned Request | Start Work or Assign to Me",
      "width": 1280,
      "height": 800
    },
    {
      "id": "detail-in-progress",
      "file": "images/detail-in-progress.png",
      "alt": "SR-0016, Need a licence for a data analysis tool, In Progress and assigned to Avery Agent: the Actions section has a note field, a Resolve Request primary button and a Put on Hold secondary button.",
      "caption": "In Progress | The Assigned Agent's Actions",
      "width": 1280,
      "height": 800
    },
    {
      "id": "note-required-error",
      "file": "images/note-required-error.png",
      "alt": "SR-0016 after Resolve Request was chosen without a note: a There Is a Problem summary at the top and, beside the Note field in Actions, the message Enter a note explaining what was done to resolve the request.",
      "caption": "Resolve Request Needs a Note",
      "width": 1280,
      "height": 1884
    },
    {
      "id": "confirm-dialog",
      "file": "images/confirm-dialog.png",
      "alt": "A Close This Request? dialog over the page for SR-0010, warning that closed requests cannot be reopened, with an optional Closing Note field and the buttons Yes, Close Request and Go Back.",
      "caption": "Close Request | Confirm Dialog",
      "width": 1280,
      "height": 800
    },
    {
      "id": "requester-resolved",
      "file": "images/requester-resolved.png",
      "alt": "SR-0013, Resolved, as its requester Riley Requester: the Actions section offers Confirm Resolution as the primary button, or a What Is Still Not Working? field with a Reopen Request button.",
      "caption": "Resolved | Confirm or Reopen",
      "width": 1280,
      "height": 800
    },
    {
      "id": "take-over",
      "file": "images/take-over.png",
      "alt": "A Take Over This Request? dialog over the page for SR-0015, In Progress and assigned to Alex Agent, explaining that taking over assigns the request to you and is recorded in the history, with an optional note and the buttons Yes, Take Over and Go Back.",
      "caption": "Take Over | SR-0015 from Alex Agent",
      "width": 1280,
      "height": 800
    },
    {
      "id": "history-closed",
      "file": "images/history-closed.png",
      "alt": "SR-0001, Cannot sign in to the learning portal, Closed: the status line says no further changes can be made, there is no Actions section, and the History lists every step oldest first, from submission to Riley Requester confirming the resolution.",
      "caption": "Closed Request | The Full History",
      "width": 1280,
      "height": 1635
    },
    {
      "id": "not-found",
      "file": "images/not-found.png",
      "alt": "The Page Not Found page that Robin Requester sees at /requests/20, a request that belongs to Riley Requester: Error 404, a short explanation, a Reference with the correlation ID and time, and a Go to My Requests link.",
      "caption": "Another Requester's Request | 404",
      "width": 1280,
      "height": 800
    },
    {
      "id": "session-warning",
      "file": "images/session-warning.png",
      "alt": "The Your Session Is About to End dialog over a partly filled New Request form, warning that the session ends in about 5 minutes for lack of activity and that unsubmitted typing will be lost, with Stay Signed In and Sign Out buttons.",
      "caption": "Session Time-Out Warning",
      "width": 1280,
      "height": 800
    },
    {
      "id": "queue-mobile",
      "file": "images/queue-mobile.png",
      "alt": "The Request Queue at a phone width of 375 pixels: the header stacks the title, the navigation and the account details, the State and Assigned To filters stack above a full-width Apply Filters button, and the requests table starts below.",
      "caption": "Request Queue at 375 px",
      "width": 750,
      "height": 1600
    }
  ],
  "api": [
    {
      "id": "token",
      "title": "Get a Token as Avery Agent",
      "method": "POST",
      "path": "/api/v1/tokens",
      "actor": "Avery Agent",
      "requestBody": "{\"email\":\"avery.agent@example.com\",\"password\":\"demo-password\"}",
      "status": 201,
      "statusText": "Created",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2Z18RXC0NGKNVMEGMA9B",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"data\": {\n    \"token\": \"1|srt_••••••••\",\n    \"token_type\": \"Bearer\",\n    \"expires_at\": \"2026-12-08T20:29:36Z\",\n    \"user\": {\n      \"id\": 3,\n      \"name\": \"Avery Agent\",\n      \"email\": \"avery.agent@example.com\",\n      \"role\": \"agent\",\n      \"role_label\": \"Agent\"\n    }\n  }\n}",
      "note": "Avery exchanges the published demo email and password for a Sanctum bearer token that lasts 8 hours; the plaintext token appears only in this response, sent with Cache-Control: no-store (redacted here)."
    },
    {
      "id": "list-new",
      "title": "List New Requests",
      "method": "GET",
      "path": "/api/v1/requests?state=new",
      "actor": "Avery Agent",
      "requestBody": null,
      "status": 200,
      "statusText": "OK",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2Z7EHN6YJJ60BBAFPMRM",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"data\": [\n    {\n      \"id\": 20,\n      \"number\": \"SR-0020\",\n      \"title\": \"My laptop will not connect to the Wi-Fi\",\n      \"description\": \"Since this morning my laptop says it cannot connect to the campus Wi-Fi. My phone connects fine from the same spot.\",\n      \"category\": \"network\",\n      \"category_label\": \"Network\",\n      \"priority\": \"high\",\n      \"priority_label\": \"High\",\n      \"state\": \"new\",\n      \"state_label\": \"New\",\n      \"requester\": {\n        \"id\": 1,\n        \"name\": \"Riley Requester\",\n        \"role\": \"requester\",\n        \"email\": \"riley.requester@example.com\"\n      },\n      \"assigned_agent\": null,\n      \"created_at\": \"2026-12-08T10:29:36Z\",\n      \"updated_at\": \"2026-12-08T10:29:36Z\",\n      \"assigned_at\": null,\n      \"resolved_at\": null,\n      \"closed_at\": null,\n      \"actions\": {\n        \"assign_to_me\": true,\n        \"take_over\": false,\n        \"transitions\": [\n          {\n            \"to_state\": \"in_progress\",\n            \"to_state_label\": \"In Progress\",\n            \"action\": \"start\",\n            \"label\": \"Start Work\",\n            \"note_required\": false\n          }\n        ]\n      },\n      \"links\": {\n        \"self\": \"http://127.0.0.1:8165/api/v1/requests/20\",\n        \"history\": \"http://127.0.0.1:8165/api/v1/requests/20/history\"\n      }\n    },\n    {\n      \"id\": 19,\n      \"number\": \"SR-0019\",\n      \"title\": \"I need access to a shared drive\",\n      \"description\": \"I need access to the shared drive my team uses for project files.\",\n      \"category\": \"account_access\",\n      \"category_label\": \"Account & Access\",\n      \"priority\": \"medium\",\n      \"priority_label\": \"Medium\",\n      \"state\": \"new\",\n      \"state_label\": \"New\",\n      \"requester\": {\n        \"id\": 2,\n        \"name\": \"Robin Requester\",\n        \"role\": \"requester\",\n        \"email\": \"robin.requester@example.com\"\n      },\n      \"assigned_agent\": null,\n      \"created_at\": \"2026-12-08T07:29:36Z\",\n      \"updated_at\": \"2026-12-08T07:29:36Z\",\n      \"assigned_at\": null,\n      \"resolved_at\": null,\n      \"closed_at\": null,\n      \"actions\": {\n        \"assign_to_me\": true,\n        \"take_over\": false,\n        \"transitions\": [\n          {\n            \"to_state\": \"in_progress\",\n            \"to_state_label\": \"In Progress\",\n            \"action\": \"start\",\n            \"label\": \"Start Work\",\n            \"note_required\": false\n          }\n        ]\n      },\n      \"links\": {\n        \"self\": \"http://127.0.0.1:8165/api/v1/requests/19\",\n        \"history\": \"http://127.0.0.1:8165/api/v1/requests/19/history\"\n      }\n    }\n  ],\n  \"links\": {\n    \"first\": \"http://127.0.0.1:8165/api/v1/requests?state=new&page=1\",\n    \"last\": \"http://127.0.0.1:8165/api/v1/requests?state=new&page=1\",\n    \"prev\": null,\n    \"next\": null\n  },\n  \"meta\": {\n    \"current_page\": 1,\n    \"per_page\": 15,\n    \"from\": 1,\n    \"to\": 4,\n    \"total\": 4,\n    \"last_page\": 1,\n    \"filters\": {\n      \"state\": \"new\",\n      \"assigned\": null\n    }\n  }\n}",
      "note": "Agents see every request: here the 4 New ones, newest activity first, with pagination links and meta that echo the applied filter; data is cut here to its first 2 of 4 items."
    },
    {
      "id": "show-19",
      "title": "View SR-0019",
      "method": "GET",
      "path": "/api/v1/requests/19",
      "actor": "Avery Agent",
      "requestBody": null,
      "status": 200,
      "statusText": "OK",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2Z8BFXHYK9BB0RVFK6BQ",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"data\": {\n    \"id\": 19,\n    \"number\": \"SR-0019\",\n    \"title\": \"I need access to a shared drive\",\n    \"description\": \"I need access to the shared drive my team uses for project files.\",\n    \"category\": \"account_access\",\n    \"category_label\": \"Account & Access\",\n    \"priority\": \"medium\",\n    \"priority_label\": \"Medium\",\n    \"state\": \"new\",\n    \"state_label\": \"New\",\n    \"requester\": {\n      \"id\": 2,\n      \"name\": \"Robin Requester\",\n      \"role\": \"requester\",\n      \"email\": \"robin.requester@example.com\"\n    },\n    \"assigned_agent\": null,\n    \"created_at\": \"2026-12-08T07:29:36Z\",\n    \"updated_at\": \"2026-12-08T07:29:36Z\",\n    \"assigned_at\": null,\n    \"resolved_at\": null,\n    \"closed_at\": null,\n    \"actions\": {\n      \"assign_to_me\": true,\n      \"take_over\": false,\n      \"transitions\": [\n        {\n          \"to_state\": \"in_progress\",\n          \"to_state_label\": \"In Progress\",\n          \"action\": \"start\",\n          \"label\": \"Start Work\",\n          \"note_required\": false\n        }\n      ]\n    },\n    \"links\": {\n      \"self\": \"http://127.0.0.1:8165/api/v1/requests/19\",\n      \"history\": \"http://127.0.0.1:8165/api/v1/requests/19/history\"\n    },\n    \"history\": [\n      {\n        \"id\": 73,\n        \"event\": \"created\",\n        \"actor\": {\n          \"id\": 2,\n          \"name\": \"Robin Requester\",\n          \"role\": \"requester\"\n        },\n        \"actor_role\": \"requester\",\n        \"from_state\": null,\n        \"from_state_label\": null,\n        \"to_state\": \"new\",\n        \"to_state_label\": \"New\",\n        \"from_agent\": null,\n        \"to_agent\": null,\n        \"note\": null,\n        \"created_at\": \"2026-12-08T07:29:36Z\"\n      }\n    ]\n  }\n}",
      "note": "SR-0019 is New and unassigned, so actions offers Assign to Me and Start Work only, and history holds its one created entry."
    },
    {
      "id": "start-work",
      "title": "Start Work on SR-0019",
      "method": "POST",
      "path": "/api/v1/requests/19/transitions",
      "actor": "Avery Agent",
      "requestBody": "{\"to_state\":\"in_progress\"}",
      "status": 200,
      "statusText": "OK",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2Z93Y51RZDSHGD8QYJX0",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"data\": {\n    \"id\": 19,\n    \"number\": \"SR-0019\",\n    \"title\": \"I need access to a shared drive\",\n    \"description\": \"I need access to the shared drive my team uses for project files.\",\n    \"category\": \"account_access\",\n    \"category_label\": \"Account & Access\",\n    \"priority\": \"medium\",\n    \"priority_label\": \"Medium\",\n    \"state\": \"in_progress\",\n    \"state_label\": \"In Progress\",\n    \"requester\": {\n      \"id\": 2,\n      \"name\": \"Robin Requester\",\n      \"role\": \"requester\",\n      \"email\": \"robin.requester@example.com\"\n    },\n    \"assigned_agent\": {\n      \"id\": 3,\n      \"name\": \"Avery Agent\",\n      \"role\": \"agent\",\n      \"email\": \"avery.agent@example.com\"\n    },\n    \"created_at\": \"2026-12-08T07:29:36Z\",\n    \"updated_at\": \"2026-12-08T12:29:36Z\",\n    \"assigned_at\": \"2026-12-08T12:29:36Z\",\n    \"resolved_at\": null,\n    \"closed_at\": null,\n    \"actions\": {\n      \"assign_to_me\": false,\n      \"take_over\": false,\n      \"transitions\": [\n        {\n          \"to_state\": \"on_hold\",\n          \"to_state_label\": \"On Hold\",\n          \"action\": \"hold\",\n          \"label\": \"Put on Hold\",\n          \"note_required\": true\n        },\n        {\n          \"to_state\": \"resolved\",\n          \"to_state_label\": \"Resolved\",\n          \"action\": \"resolve\",\n          \"label\": \"Resolve Request\",\n          \"note_required\": true\n        }\n      ]\n    },\n    \"links\": {\n      \"self\": \"http://127.0.0.1:8165/api/v1/requests/19\",\n      \"history\": \"http://127.0.0.1:8165/api/v1/requests/19/history\"\n    },\n    \"history\": [\n      {\n        \"id\": 73,\n        \"event\": \"created\",\n        \"actor\": {\n          \"id\": 2,\n          \"name\": \"Robin Requester\",\n          \"role\": \"requester\"\n        },\n        \"actor_role\": \"requester\",\n        \"from_state\": null,\n        \"from_state_label\": null,\n        \"to_state\": \"new\",\n        \"to_state_label\": \"New\",\n        \"from_agent\": null,\n        \"to_agent\": null,\n        \"note\": null,\n        \"created_at\": \"2026-12-08T07:29:36Z\"\n      },\n      {\n        \"id\": 75,\n        \"event\": \"assignee_changed\",\n        \"actor\": {\n          \"id\": 3,\n          \"name\": \"Avery Agent\",\n          \"role\": \"agent\"\n        },\n        \"actor_role\": \"agent\",\n        \"from_state\": null,\n        \"from_state_label\": null,\n        \"to_state\": null,\n        \"to_state_label\": null,\n        \"from_agent\": null,\n        \"to_agent\": {\n          \"id\": 3,\n          \"name\": \"Avery Agent\",\n          \"role\": \"agent\"\n        },\n        \"note\": null,\n        \"created_at\": \"2026-12-08T12:29:36Z\"\n      },\n      {\n        \"id\": 76,\n        \"event\": \"state_changed\",\n        \"actor\": {\n          \"id\": 3,\n          \"name\": \"Avery Agent\",\n          \"role\": \"agent\"\n        },\n        \"actor_role\": \"agent\",\n        \"from_state\": \"new\",\n        \"from_state_label\": \"New\",\n        \"to_state\": \"in_progress\",\n        \"to_state_label\": \"In Progress\",\n        \"from_agent\": null,\n        \"to_agent\": null,\n        \"note\": null,\n        \"created_at\": \"2026-12-08T12:29:36Z\"\n      }\n    ]\n  }\n}",
      "note": "Starting work on an unassigned request assigns it to the caller in the same step, so history gains assignee_changed and then state_changed with the same timestamp."
    },
    {
      "id": "invalid-transition",
      "title": "Close SR-0017 Straight from New",
      "method": "POST",
      "path": "/api/v1/requests/17/transitions",
      "actor": "Avery Agent",
      "requestBody": "{\"to_state\":\"closed\"}",
      "status": 409,
      "statusText": "Conflict",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2ZA0Y45HKXYSF6071FW2",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"message\": \"SR-0017 cannot move from New to Closed. Allowed next states: In Progress.\",\n  \"code\": \"invalid_transition\",\n  \"current_state\": \"new\",\n  \"requested_state\": \"closed\",\n  \"allowed_next_states\": [\n    \"in_progress\"\n  ],\n  \"correlation_id\": \"01M9AT2ZA0Y45HKXYSF6071FW2\"\n}",
      "note": "The body is valid but the lifecycle forbids New to Closed, so the answer is 409 invalid_transition naming the current state and the only allowed next state, and nothing changes."
    },
    {
      "id": "not-assignee",
      "title": "Resolve Another Agent's Request",
      "method": "POST",
      "path": "/api/v1/requests/15/transitions",
      "actor": "Avery Agent",
      "requestBody": "{\"to_state\":\"resolved\",\"note\":\"Cleared the stuck jobs from the print queue.\"}",
      "status": 403,
      "statusText": "Forbidden",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2ZAQVF02HDHMEYKGYZ1R",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"message\": \"Only the assigned agent can change the state of SR-0015. It is assigned to Alex Agent. Take it over if you need to work on it.\",\n  \"code\": \"not_assignee\",\n  \"assigned_agent\": {\n    \"id\": 4,\n    \"name\": \"Alex Agent\",\n    \"role\": \"agent\"\n  },\n  \"correlation_id\": \"01M9AT2ZAQVF02HDHMEYKGYZ1R\"\n}",
      "note": "SR-0015 is In Progress and assigned to Alex Agent, so Avery may see it but not change its state: 403 not_assignee names the assigned agent without an email."
    },
    {
      "id": "validation",
      "title": "Send an Unknown State",
      "method": "POST",
      "path": "/api/v1/requests/19/transitions",
      "actor": "Avery Agent",
      "requestBody": "{\"to_state\":\"banana\"}",
      "status": 422,
      "statusText": "Unprocessable Content",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2ZBJHQB21NVBVDE5QDBR",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"message\": \"1 field is invalid: to_state.\",\n  \"code\": \"validation_failed\",\n  \"errors\": {\n    \"to_state\": [\n      \"Choose a valid state: new | in_progress | on_hold | resolved | closed.\"\n    ]\n  },\n  \"correlation_id\": \"01M9AT2ZBJHQB21NVBVDE5QDBR\"\n}",
      "note": "A to_state that is not a state code fails validation with 422 validation_failed, and errors lists the valid state codes for that field."
    },
    {
      "id": "not-found",
      "title": "View Another Requester's Request",
      "method": "GET",
      "path": "/api/v1/requests/20",
      "actor": "Robin Requester",
      "requestBody": null,
      "status": 404,
      "statusText": "Not Found",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2ZJM1DMH3R74MZ316M6T",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"message\": \"Request not found.\",\n  \"code\": \"request_not_found\",\n  \"correlation_id\": \"01M9AT2ZJM1DMH3R74MZ316M6T\"\n}",
      "note": "SR-0020 belongs to Riley, so Robin gets the same 404 request_not_found as for an id that does not exist, which never confirms that the request is there."
    },
    {
      "id": "unauthenticated",
      "title": "List Requests Without a Token",
      "method": "GET",
      "path": "/api/v1/requests",
      "actor": "No Token",
      "requestBody": null,
      "status": 401,
      "statusText": "Unauthorized",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2ZKH3F86GMR5H2TZ23R4",
        "WWW-Authenticate": "Bearer",
        "Cache-Control": "no-cache, private"
      },
      "responseBody": "{\n  \"message\": \"Your API token is missing, invalid or expired. Request a new one from POST /api/v1/tokens.\",\n  \"code\": \"unauthenticated\",\n  \"correlation_id\": \"01M9AT2ZKH3F86GMR5H2TZ23R4\"\n}",
      "note": "Without a bearer token every endpoint but token issuance answers 401 unauthenticated with WWW-Authenticate: Bearer."
    },
    {
      "id": "malformed",
      "title": "Submit a Request with Broken JSON",
      "method": "POST",
      "path": "/api/v1/requests",
      "actor": "Robin Requester",
      "requestBody": "{\"title\":\"Projector will not turn on\",\"category\":\"hardware\",",
      "status": 400,
      "statusText": "Bad Request",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2ZM6PPX8VDCWW1YSCGNW",
        "Cache-Control": "no-cache, private"
      },
      "responseBody": "{\n  \"message\": \"The request body is not valid JSON.\",\n  \"code\": \"malformed_json\",\n  \"correlation_id\": \"01M9AT2ZM6PPX8VDCWW1YSCGNW\"\n}",
      "note": "A body that does not parse is refused with 400 malformed_json before any field is checked."
    },
    {
      "id": "meta",
      "title": "Read the Lifecycle and Codes",
      "method": "GET",
      "path": "/api/v1/meta",
      "actor": "Avery Agent",
      "requestBody": null,
      "status": 200,
      "statusText": "OK",
      "responseHeaders": {
        "Content-Type": "application/json",
        "X-Correlation-ID": "01M9AT2ZMTEJAAT5FB939TB93X",
        "Cache-Control": "no-store, private"
      },
      "responseBody": "{\n  \"data\": {\n    \"states\": [\n      {\n        \"code\": \"new\",\n        \"label\": \"New\",\n        \"final\": false\n      },\n      {\n        \"code\": \"in_progress\",\n        \"label\": \"In Progress\",\n        \"final\": false\n      },\n      {\n        \"code\": \"on_hold\",\n        \"label\": \"On Hold\",\n        \"final\": false\n      },\n      {\n        \"code\": \"resolved\",\n        \"label\": \"Resolved\",\n        \"final\": false\n      },\n      {\n        \"code\": \"closed\",\n        \"label\": \"Closed\",\n        \"final\": true\n      }\n    ],\n    \"transitions\": [\n      {\n        \"from_state\": \"new\",\n        \"to_state\": \"in_progress\",\n        \"role\": \"agent\",\n        \"action\": \"start\",\n        \"label\": \"Start Work\",\n        \"note_required\": false,\n        \"assigned_agent_only\": true,\n        \"assigns_if_unassigned\": true\n      },\n      {\n        \"from_state\": \"in_progress\",\n        \"to_state\": \"on_hold\",\n        \"role\": \"agent\",\n        \"action\": \"hold\",\n        \"label\": \"Put on Hold\",\n        \"note_required\": true,\n        \"assigned_agent_only\": true,\n        \"assigns_if_unassigned\": false\n      },\n      {\n        \"from_state\": \"on_hold\",\n        \"to_state\": \"in_progress\",\n        \"role\": \"agent\",\n        \"action\": \"resume\",\n        \"label\": \"Resume Work\",\n        \"note_required\": false,\n        \"assigned_agent_only\": true,\n        \"assigns_if_unassigned\": false\n      },\n      {\n        \"from_state\": \"in_progress\",\n        \"to_state\": \"resolved\",\n        \"role\": \"agent\",\n        \"action\": \"resolve\",\n        \"label\": \"Resolve Request\",\n        \"note_required\": true,\n        \"assigned_agent_only\": true,\n        \"assigns_if_unassigned\": false\n      },\n      {\n        \"from_state\": \"resolved\",\n        \"to_state\": \"closed\",\n        \"role\": \"agent\",\n        \"action\": \"close\",\n        \"label\": \"Close Request\",\n        \"note_required\": false,\n        \"assigned_agent_only\": true,\n        \"assigns_if_unassigned\": false\n      },\n      {\n        \"from_state\": \"resolved\",\n        \"to_state\": \"closed\",\n        \"role\": \"requester\",\n        \"action\": \"close\",\n        \"label\": \"Confirm Resolution\",\n        \"note_required\": false,\n        \"assigned_agent_only\": true,\n        \"assigns_if_unassigned\": false\n      },\n      {\n        \"from_state\": \"resolved\",\n        \"to_state\": \"in_progress\",\n        \"role\": \"requester\",\n        \"action\": \"reopen\",\n        \"label\": \"Reopen Request\",\n        \"note_required\": true,\n        \"assigned_agent_only\": true,\n        \"assigns_if_unassigned\": false\n      }\n    ],\n    \"categories\": [\n      {\n        \"code\": \"hardware\",\n        \"label\": \"Hardware\"\n      },\n      {\n        \"code\": \"software\",\n        \"label\": \"Software\"\n      },\n      {\n        \"code\": \"account_access\",\n        \"label\": \"Account & Access\"\n      },\n      {\n        \"code\": \"network\",\n        \"label\": \"Network\"\n      },\n      {\n        \"code\": \"other\",\n        \"label\": \"Other\"\n      }\n    ],\n    \"priorities\": [\n      {\n        \"code\": \"low\",\n        \"label\": \"Low\"\n      },\n      {\n        \"code\": \"medium\",\n        \"label\": \"Medium\"\n      },\n      {\n        \"code\": \"high\",\n        \"label\": \"High\"\n      }\n    ],\n    \"roles\": [\n      {\n        \"code\": \"requester\",\n        \"label\": \"Requester\"\n      },\n      {\n        \"code\": \"agent\",\n        \"label\": \"Agent\"\n      }\n    ]\n  }\n}",
      "note": "One read-only endpoint publishes the states, the lifecycle rules, the categories, the priorities and the roles, each code with its label, from the same source the server enforces."
    }
  ],
  "meta": {
    "data": {
      "states": [
        {
          "code": "new",
          "label": "New",
          "final": false
        },
        {
          "code": "in_progress",
          "label": "In Progress",
          "final": false
        },
        {
          "code": "on_hold",
          "label": "On Hold",
          "final": false
        },
        {
          "code": "resolved",
          "label": "Resolved",
          "final": false
        },
        {
          "code": "closed",
          "label": "Closed",
          "final": true
        }
      ],
      "transitions": [
        {
          "from_state": "new",
          "to_state": "in_progress",
          "role": "agent",
          "action": "start",
          "label": "Start Work",
          "note_required": false,
          "assigned_agent_only": true,
          "assigns_if_unassigned": true
        },
        {
          "from_state": "in_progress",
          "to_state": "on_hold",
          "role": "agent",
          "action": "hold",
          "label": "Put on Hold",
          "note_required": true,
          "assigned_agent_only": true,
          "assigns_if_unassigned": false
        },
        {
          "from_state": "on_hold",
          "to_state": "in_progress",
          "role": "agent",
          "action": "resume",
          "label": "Resume Work",
          "note_required": false,
          "assigned_agent_only": true,
          "assigns_if_unassigned": false
        },
        {
          "from_state": "in_progress",
          "to_state": "resolved",
          "role": "agent",
          "action": "resolve",
          "label": "Resolve Request",
          "note_required": true,
          "assigned_agent_only": true,
          "assigns_if_unassigned": false
        },
        {
          "from_state": "resolved",
          "to_state": "closed",
          "role": "agent",
          "action": "close",
          "label": "Close Request",
          "note_required": false,
          "assigned_agent_only": true,
          "assigns_if_unassigned": false
        },
        {
          "from_state": "resolved",
          "to_state": "closed",
          "role": "requester",
          "action": "close",
          "label": "Confirm Resolution",
          "note_required": false,
          "assigned_agent_only": true,
          "assigns_if_unassigned": false
        },
        {
          "from_state": "resolved",
          "to_state": "in_progress",
          "role": "requester",
          "action": "reopen",
          "label": "Reopen Request",
          "note_required": true,
          "assigned_agent_only": true,
          "assigns_if_unassigned": false
        }
      ],
      "categories": [
        {
          "code": "hardware",
          "label": "Hardware"
        },
        {
          "code": "software",
          "label": "Software"
        },
        {
          "code": "account_access",
          "label": "Account & Access"
        },
        {
          "code": "network",
          "label": "Network"
        },
        {
          "code": "other",
          "label": "Other"
        }
      ],
      "priorities": [
        {
          "code": "low",
          "label": "Low"
        },
        {
          "code": "medium",
          "label": "Medium"
        },
        {
          "code": "high",
          "label": "High"
        }
      ],
      "roles": [
        {
          "code": "requester",
          "label": "Requester"
        },
        {
          "code": "agent",
          "label": "Agent"
        }
      ]
    }
  },
  "stats": {
    "tests": {
      "label": "Tests",
      "value": 979,
      "display": "979",
      "source": "XDEBUG_MODE=off php artisan test (all passed)"
    },
    "assertions": {
      "label": "Assertions",
      "value": 18203,
      "display": "18,203",
      "source": "XDEBUG_MODE=off php artisan test"
    },
    "coverage": {
      "label": "Line Coverage of app/",
      "value": 96,
      "display": "96.0%",
      "source": "XDEBUG_MODE=coverage composer test:coverage, the Total line (the gate is --min=85)"
    },
    "webRoutes": {
      "label": "Web Routes",
      "value": 15,
      "display": "15",
      "source": "XDEBUG_MODE=off php artisan route:list --json, URIs without the api/ prefix (counts the / redirect, the /up health check and the 404 fallback)"
    },
    "apiRoutes": {
      "label": "API Routes",
      "value": 10,
      "display": "10",
      "source": "XDEBUG_MODE=off php artisan route:list --json, URIs with the api/ prefix"
    },
    "appPhpFiles": {
      "label": "PHP Files in app/",
      "value": 81,
      "display": "81",
      "source": "find app -name '*.php' | wc -l"
    },
    "appPhpLines": {
      "label": "Lines of PHP in app/",
      "value": 5191,
      "display": "5,191",
      "source": "find app -name '*.php' | xargs wc -l (total, comments and blank lines included)"
    },
    "views": {
      "label": "Blade Views",
      "value": 70,
      "display": "70",
      "source": "find resources/views -name '*.blade.php' | wc -l"
    },
    "testFiles": {
      "label": "Test Files",
      "value": 72,
      "display": "72",
      "source": "find tests -name '*Test.php' | wc -l (tests/ holds 97 files with the support classes and fixtures)"
    },
    "ciJobs": {
      "label": "CI Jobs",
      "value": [
        "quality",
        "tests",
        "readme-smoke"
      ],
      "display": "3",
      "source": ".github/workflows/ci.yml, the jobs (tests runs on PHP 8.3, 8.4 and 8.5)"
    },
    "probes": {
      "label": "M6 Probes Passing",
      "value": 19,
      "display": "19 of 19",
      "source": "docs/plans-and-milestones/07-milestones.md, Pre-Submission Checklist (2026-12-08)"
    },
    "axe": {
      "label": "axe-core Violations",
      "value": 0,
      "display": "0 on 132 page states",
      "source": "docs/ai-usage-log.md, 2026-12-07 | M4 Screens: Integration"
    },
    "logEntries": {
      "label": "AI Usage Log Entries",
      "value": 31,
      "display": "31",
      "source": "docs/ai-usage-log.md, the ### entry headings"
    }
  },
  "testsByMilestone": [
    {
      "label": "M0 Skeleton",
      "commit": "a34e7cd",
      "date": "2026-12-07",
      "tests": 6,
      "verified": true,
      "note": "T-177 fails at this commit because the stock .env.example still sets APP_DEBUG=true; ce56a6f replaces it three commits later, and all 6 tests pass there."
    },
    {
      "label": "M1 Domain Core",
      "commit": "c164708",
      "date": "2026-12-07",
      "tests": 173,
      "verified": true
    },
    {
      "label": "M2 Sign-In",
      "commit": "e7ce34b",
      "date": "2026-12-07",
      "tests": 207,
      "verified": true
    },
    {
      "label": "M4 UI Foundation",
      "commit": "9654ac2",
      "date": "2026-12-07",
      "tests": 261,
      "verified": true
    },
    {
      "label": "M3 JSON API",
      "commit": "b3b8b36",
      "date": "2026-12-07",
      "tests": 703,
      "verified": true
    },
    {
      "label": "M4 Screens",
      "commit": "9b39270",
      "date": "2026-12-07",
      "tests": 892,
      "verified": true
    },
    {
      "label": "M5 Hardening",
      "commit": "b13de79",
      "date": "2026-12-08",
      "tests": 926,
      "verified": true
    },
    {
      "label": "M6a Decisions",
      "commit": "836a539",
      "date": "2026-12-08",
      "tests": 978,
      "verified": true
    },
    {
      "label": "M6 Final",
      "commit": "af125e8",
      "date": "2026-12-08",
      "tests": 979,
      "verified": true
    }
  ],
  "race": {
    "rounds": 5,
    "parallel": 8,
    "workers": 4,
    "before": {
      "ok": 5,
      "conflict": 33,
      "error": 2
    },
    "after": {
      "ok": 5,
      "conflict": 35,
      "error": 0
    },
    "source": "docs/ai-usage-log.md, 2026-12-07 | M6 Probes Run Early, and the PHP 8.3 Write-Lock Fix; docs/plans-and-milestones/03-domain-and-data-design.md, SQLite settings",
    "note": "Totals over all 40 posts. Before the fix, 2 of 40 racing Start Work posts got a 500 instead of a 409, so each round still had its one 200; after it, every round gave one 200 and seven 409s."
  },
  "messages": {
    "invalid_transition": ":number cannot move from :from to :to. Allowed next states: :allowed.",
    "same_state": ":number is already :state.",
    "final_state": ":number is :state, a final state, so its state cannot change.",
    "transition_forbidden": "Only :who can move :number to :to.",
    "not_assignee": "Only the assigned agent can change the state of :number. It is assigned to :agent. Take it over if you need to work on it.",
    "who": {
      "requester": "the requester",
      "assigned_agent": "the assigned agent",
      "any_agent": "an agent"
    },
    "already_assigned": ":number is already assigned to :agent. Take it over if you need to work on it.",
    "request_in_final_state": ":number is :state, a final state, so its assignment cannot change.",
    "stale_state": ":number changed while you were viewing it, so your change was not made. It is now :state. Check the latest details, then try again.",
    "not_assignee_unassigned": "Assign :number to yourself before changing its state."
  },
  "messagesSource": "lang/en/errors.php at ccf3327"
};
