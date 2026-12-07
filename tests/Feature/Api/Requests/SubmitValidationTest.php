<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Feature\Api\Requests\Support\Arrange;
use Tests\Feature\Api\Requests\Support\Submission;

/*
| POST /api/v1/requests validation (04 API Design, Submit a Request). T-054 to
| T-060 and T-064 extend T-053's dataset: each sends one body and expects either
| 201 or a 422 whose errors member is exactly the given messages. The copy is
| final, so every message is asserted exactly, and a refusal writes nothing.
*/

// T-053 | Must | M3 | R2.5, R2.6, RC.6
test('T-053 each required field missing gets 422 with its message, and nothing is written', function (string $field, mixed $value, string $message) {
    $body = $value === 'absent' ? Arrange::bodyWithout($field) : Arrange::body([$field => $value]);

    Submission::expectRefused(Submission::asRequester($body), [$field => [$message]]);
})->with([
    'title absent' => ['title', 'absent', 'Enter a title.'],
    'title empty' => ['title', '', 'Enter a title.'],
    'title null' => ['title', null, 'Enter a title.'],
    'description absent' => ['description', 'absent', 'Enter a description.'],
    'description empty' => ['description', '', 'Enter a description.'],
    'description null' => ['description', null, 'Enter a description.'],
    'category absent' => ['category', 'absent', 'Select a category.'],
    'category empty' => ['category', '', 'Select a category.'],
    'category null' => ['category', null, 'Select a category.'],
    'priority absent' => ['priority', 'absent', 'Select a priority.'],
    'priority empty' => ['priority', '', 'Select a priority.'],
    'priority null' => ['priority', null, 'Select a priority.'],
])->group('f2');

// T-054 | Must | M3 | R2.5
test('T-054 a whitespace-only title or description gets the required message', function (string $field, string $value, string $message) {
    Submission::expectRefused(Submission::asRequester(Arrange::body([$field => $value])), [$field => [$message]]);
})->with([
    'title of spaces' => ['title', '        ', 'Enter a title.'],
    'title of tabs and line breaks' => ['title', "\t \n \r\n \t", 'Enter a title.'],
    'description of spaces' => ['description', '              ', 'Enter a description.'],
    'description of line breaks and tabs' => ['description', "\n\n\t  \r\n  \n", 'Enter a description.'],
])->group('f2');

// T-055 | Should | M3 | R2.5, R1.2
test('T-055 a field of the wrong type gets 422 with its message, never 500', function (string $field, mixed $value, string $message) {
    Submission::expectRefused(Submission::asRequester(Arrange::body([$field => $value])), [$field => [$message]]);
})->with([
    // bail stops at the first failure (DP-03), so a title that is not text has one message.
    'title as an array' => ['title', ['Printer jams'], 'Title must be text.'],
    'title as an object' => ['title', ['text' => 'Printer jams'], 'Title must be text.'],
    'title as a number' => ['title', 1234567, 'Title must be text.'],
    'title as true' => ['title', true, 'Title must be text.'],
    'title as false' => ['title', false, 'Title must be text.'],
    'description as an array' => ['description', ['The printer jams.'], 'Description must be text.'],
    'description as a number' => ['description', 12345678901, 'Description must be text.'],
    'description as true' => ['description', true, 'Description must be text.'],
    'category as an array' => ['category', ['hardware'], Submission::CATEGORY_CODES],
    'category as a number' => ['category', 1, Submission::CATEGORY_CODES],
    'category as true' => ['category', true, Submission::CATEGORY_CODES],
    'priority as an array' => ['priority', ['high'], Submission::PRIORITY_CODES],
    'priority as a number' => ['priority', 3, Submission::PRIORITY_CODES],
    'priority as true' => ['priority', true, Submission::PRIORITY_CODES],
])->group('f1', 'f2');

// T-055 | Should | M3 | R2.5, R1.2
test('T-055 an email sent as email[] to POST /api/v1/tokens gets 422 with its message, never 500', function (string $as) {
    $riley = User::factory()->requester()->create();
    $credentials = ['email' => [$riley->email], 'password' => 'password'];

    $response = $as === 'JSON'
        ? $this->postJson('/api/v1/tokens', $credentials)
        : $this->post('/api/v1/tokens', $credentials);

    expect($response)->toBeApiError(422, 'validation_failed', '1 field is invalid: email.')
        ->and($response->json('errors'))->toBe(['email' => ['Enter an email address in the correct format, like name@example.com.']])
        ->and(PersonalAccessToken::query()->count())->toBe(0);

    // Positive control: the same email as text gets a token.
    $this->postJson('/api/v1/tokens', ['email' => $riley->email, 'password' => 'password'])->assertCreated();

    expect(PersonalAccessToken::query()->count())->toBe(1);
})->with([
    'a JSON array' => ['JSON'],
    'a form field email[]' => ['form'],
])->group('f1', 'f2');

// T-056 | Must | M3 | R2.3, R2.4
test('T-056 a category or priority that is not a code gets 422 listing the codes', function (string $field, string $value, string $message) {
    Submission::expectRefused(Submission::asRequester(Arrange::body([$field => $value])), [$field => [$message]]);
})->with([
    'category printer' => ['category', 'printer', Submission::CATEGORY_CODES],
    'category HARDWARE' => ['category', 'HARDWARE', Submission::CATEGORY_CODES],
    'category label Account & Access' => ['category', 'Account & Access', Submission::CATEGORY_CODES],
    'priority urgent' => ['priority', 'urgent', Submission::PRIORITY_CODES],
    'priority label Low' => ['priority', 'Low', Submission::PRIORITY_CODES],
])->group('f2');

// T-057 | Must | M3 | R2.11
test('T-057 a title of 5 or 120 characters and a description of 10 or 5,000 characters are accepted', function (string $field, int $length) {
    $value = str_repeat('a', $length);

    Submission::expectAccepted(Submission::asRequester(Arrange::body([$field => $value])), [$field => $value]);
})->with([
    'title of 5' => ['title', 5],
    'title of 120' => ['title', 120],
    'description of 10' => ['description', 10],
    'description of 5,000' => ['description', 5000],
])->group('f2');

// T-057 | Must | M3 | R2.11
test('T-057 a title of 4 or 121 characters and a description of 9 or 5,001 characters are refused', function (string $field, string $value, string $message) {
    Submission::expectRefused(Submission::asRequester(Arrange::body([$field => $value])), [$field => [$message]]);
})->with([
    'title of 4' => ['title', str_repeat('a', 4), 'Title must be at least 5 characters.'],
    // Counted after trimming, so padding cannot reach the minimum.
    'title of 4 padded with spaces' => ['title', '   Wifi   ', 'Title must be at least 5 characters.'],
    'title of 121' => ['title', str_repeat('a', 121), 'Title must be 120 characters or fewer.'],
    'description of 9' => ['description', str_repeat('a', 9), 'Description must be at least 10 characters.'],
    'description of 5,001' => ['description', str_repeat('a', 5001), 'Description must be 5,000 characters or fewer.'],
])->group('f2');

// T-058 | Should | M3 | R2.11
test('T-058 lengths count characters, not bytes', function (string $field, int $length, ?string $message) {
    $value = str_repeat("\u{00E9}", $length);
    $response = Submission::asRequester(Arrange::body([$field => $value]));

    $message === null
        ? Submission::expectAccepted($response, [$field => $value])
        : Submission::expectRefused($response, [$field => [$message]]);
})->with([
    // 240 bytes, 120 characters.
    'title of 120 é' => ['title', 120, null],
    'title of 121 é' => ['title', 121, 'Title must be 120 characters or fewer.'],
    // 8 bytes, 4 characters.
    'title of 4 é' => ['title', 4, 'Title must be at least 5 characters.'],
    'description of 5,000 é' => ['description', 5000, null],
    'description of 5,001 é' => ['description', 5001, 'Description must be 5,000 characters or fewer.'],
])->group('f2');

// T-059 | Should | M3 | R2.11
test('T-059 surrounding whitespace is trimmed, and accents and emoji round-trip', function () {
    $riley = User::factory()->requester()->create();
    $title = 'Café Wi-Fi drops every hour 📶';
    $description = "Zoë's laptop shows « Réseau indisponible » 🙁\nSince Monday, in the Ångström room.";

    $response = apiAs($riley)->postJson('/api/v1/requests', Arrange::body([
        'title' => "   {$title} \t ",
        'description' => "\n  {$description}  \n\n",
    ]));

    Submission::expectAccepted($response, ['title' => $title, 'description' => $description]);

    // The body carries the characters themselves, not \u escapes (04 Conventions, JSON encoding).
    expect($response->getContent())->toContain('Café Wi-Fi drops every hour 📶')
        ->toContain('Zoë');

    // Reading it back gives the same text.
    $read = apiAs($riley)->getJson((string) $response->headers->get('Location'))->assertOk();

    expect($read->json('data.title'))->toBe($title)
        ->and($read->json('data.description'))->toBe($description);
})->group('f2');

// T-060 | Should | M3 | R2.6
test('T-060 several invalid fields are all reported at once', function () {
    Submission::expectRefused(Submission::asRequester([
        'title' => 'Wifi',
        'description' => '',
        'category' => 'printer',
        'priority' => 'urgent',
    ]), [
        'title' => ['Title must be at least 5 characters.'],
        'description' => ['Enter a description.'],
        'category' => [Submission::CATEGORY_CODES],
        'priority' => [Submission::PRIORITY_CODES],
    ]);
})->group('f2');

// T-064 | Should | M3 | R2.5
test('T-064 control characters in the title get "Remove unsupported characters from the title."', function (string $title) {
    Submission::expectRefused(Submission::asRequester(Arrange::body(['title' => $title])), [
        'title' => ['Remove unsupported characters from the title.'],
    ]);
})->with([
    'a tab' => ["Printer\tjams on page two"],
    'a line feed' => ["Printer\njams on page two"],
    'a Windows line break' => ["Printer\r\njams on page two"],
    'a carriage return' => ["Printer\rjams on page two"],
    'a null byte' => ["Printer\x00jams on page two"],
    'an escape' => ["Printer\x1Bjams on page two"],
    'a delete' => ["Printer\x7Fjams on page two"],
])->group('f2');

// T-064 | Should | M3 | R2.5
test('T-064 the description accepts a tab and line breaks, storing a Windows line break as LF', function () {
    Submission::expectAccepted(Submission::asRequester(Arrange::body([
        'description' => "Steps I tried:\r\n1.\tRestarted the printer\n2.\tCleared the tray",
    ])), [
        'title' => 'Printer on the third floor jams',
        'description' => "Steps I tried:\n1.\tRestarted the printer\n2.\tCleared the tray",
    ]);
})->group('f2');
