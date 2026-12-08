<?php

declare(strict_types=1);

use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Support\LayoutPages;
use Tests\Support\PageShell;
use Tests\Support\RequestLists;

/*
| S3 New Request in the browser (F02): GET /requests/new and POST /requests.
| Feature tests skip the CSRF check; T-154 covers it.
|
| A test that renders the form after a rejected post reads the errors from the
| page, never with assertSessionHasErrors(): the session is stored as JSON,
| and a session assertion between two requests makes the next request lose
| the error bag (a test-only effect).
*/

/**
 * The error summary's links, as [href, text] pairs in order.
 *
 * @return list<array{0: string|null, 1: string}>
 */
function newRequestSummaryLinks(Crawler $page): array
{
    return array_values($page->filter('main > .error-summary a')->each(fn (Crawler $link): array => [$link->attr('href'), $link->text()]));
}

/**
 * Each radio in a group, as [value, label, hint] in order.
 *
 * @return list<array{0: string|null, 1: string, 2: string}>
 */
function newRequestRadios(Crawler $page, string $name): array
{
    return array_values($page->filter('input[type="radio"][name="'.$name.'"]')->each(fn (Crawler $radio): array => [
        $radio->attr('value'),
        $page->filter('label[for="'.$radio->attr('id').'"]')->text(),
        $page->filter('#'.$radio->attr('id').'-hint')->text(),
    ]));
}

// T-138 | Must | M4 | R2.2, R2.3, R2.4, R2.9
test('T-138 the new request form has its four labelled fields, the exact options and nothing preselected', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);

    $page = html($this->actingAs($riley)->get('/requests/new')->assertOk());
    $form = $page->filter('main form');

    expect($page->filter('h1')->text())->toBe('New Request')
        ->and($page->filter('main .back-link')->text())->toBe('Back to My Requests')
        ->and($page->filter('main .back-link')->attr('href'))->toBe(route('requests.index'))
        ->and($page->filter('main > p')->first()->text())->toBe('Tell us what is wrong and an IT agent will pick it up. All fields are required.')
        ->and($page->filter('header nav a[aria-current="page"]')->text())->toBe('New Request');

    // The server is the only validator: novalidate, required kept, no maxlength.
    expect($form)->toHaveCount(1)
        ->and($form->attr('method'))->toBe('POST')
        ->and($form->attr('action'))->toBe(route('requests.store'))
        ->and($form->attr('novalidate'))->not->toBeNull()
        ->and($form->filter('input[type="hidden"]')->each(fn (Crawler $input): ?string => $input->attr('name')))->toBe(['_token'])
        ->and(array_values(array_unique($form->filter('input:not([type="hidden"]), textarea, select')->each(fn (Crawler $control): ?string => $control->attr('name')))))->toBe(['title', 'description', 'category', 'priority'])
        ->and($form->filter('[maxlength]'))->toHaveCount(0)
        ->and($form->filter('input:not([type="hidden"]), textarea')->each(fn (Crawler $control): ?string => $control->attr('required')))->each->not->toBeNull()
        ->and($form->filter('button')->each(fn (Crawler $button): array => [$button->text(), $button->attr('type')]))->toBe([['Submit Request', 'submit']]);

    // Title and Description: a visible label, then the hint the control describes itself with.
    expect($page->filter('label[for="title"]')->text())->toBe('Title')
        ->and($page->filter('#title')->attr('type'))->toBe('text')
        ->and($page->filter('#title')->attr('value'))->toBe('')
        ->and($page->filter('#title')->attr('aria-describedby'))->toBe('title-hint')
        ->and($page->filter('#title-hint')->text())->toBe('A short summary, for example: Laptop will not connect to the Wi-Fi. 5 to 120 characters.')
        ->and($page->filter('label[for="description"]')->text())->toBe('Description')
        ->and($page->filter('#description')->nodeName())->toBe('textarea')
        ->and($page->filter('#description')->attr('rows'))->toBe('8')
        ->and($page->filter('#description')->text())->toBe('')
        ->and($page->filter('#description')->attr('aria-describedby'))->toBe('description-hint')
        ->and($page->filter('#description-hint')->text())->toBe('Include what happened, when it started, what you have tried and any error messages. Do not include passwords. 10 to 5,000 characters.');

    // Category and Priority: a fieldset each, with the brief's options in order and their hints.
    expect($form->filter('fieldset legend')->each(fn (Crawler $legend): string => $legend->text()))->toBe(['Category', 'Priority'])
        ->and($page->filter('#category-hint')->text())->toBe('Choose the closest match.')
        ->and($page->filter('#priority-hint')->text())->toBe('Choose how much this affects your work.')
        ->and(newRequestRadios($page, 'category'))->toBe([
            ['hardware', 'Hardware', 'Laptops, desktops, printers, monitors and other equipment'],
            ['software', 'Software', 'Installing, updating or using an application'],
            ['account_access', 'Account & Access', 'Sign-in problems, passwords, shared drives and permissions'],
            ['network', 'Network', 'Wi-Fi, wired connections and VPN'],
            ['other', 'Other', 'Anything that does not fit the categories above'],
        ])
        ->and(newRequestRadios($page, 'priority'))->toBe([
            ['low', 'Low', 'A minor issue or a question. Your work is not affected.'],
            ['medium', 'Medium', 'Your work is affected, but you have a workaround.'],
            ['high', 'High', 'You cannot work, or many people are affected.'],
        ])
        ->and($page->filter('#category-hardware')->closest('fieldset')?->attr('aria-describedby'))->toBe('category-hint')
        ->and($page->filter('#priority-low')->closest('fieldset')?->attr('aria-describedby'))->toBe('priority-hint');

    // Nothing is preselected, and every radio is required.
    expect($form->filter('input[checked]'))->toHaveCount(0)
        ->and($form->filter('input[type="radio"]:not([required])'))->toHaveCount(0);
})->group('f2');

// T-138 | Must | M4 | R2.2, R2.3, R2.4, R2.9
test('T-138 an agent gets the 403 page showing only requesters can submit requests, and no new request link', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $avery = User::factory()->agent()->create(['name' => 'Avery Agent']);
    $valid = ['title' => 'The printer jams', 'description' => 'It jams on every second page.', 'category' => 'hardware', 'priority' => 'low'];

    // Positive control: the requester gets the form and can submit it.
    $this->actingAs($riley)->get('/requests/new')->assertOk();
    $this->actingAs($riley)->post('/requests', $valid)->assertRedirect();

    expect(ServiceRequest::query()->count())->toBe(1);

    $page = html($this->actingAs($avery)->get('/requests/new')->assertForbidden());

    expect($page->filter('h1')->text())->toBe('You Do Not Have Access to This Page')
        ->and($page->filter('main > p')->eq(1)->text())->toBe('Only requesters can submit requests. If you think this is a mistake, contact IT support and quote the reference below.')
        ->and($page->filter('main form'))->toHaveCount(0);

    // Posting directly is refused the same way and writes nothing.
    $refused = $this->actingAs($avery)->post('/requests', $valid)->assertForbidden();

    expect(html($refused)->filter('main > p')->eq(1)->text())->toBe('Only requesters can submit requests. If you think this is a mistake, contact IT support and quote the reference below.')
        ->and(ServiceRequest::query()->count())->toBe(1);

    // Agents have no New Request link: the nav holds Request Queue only.
    $queue = html($this->actingAs($avery)->get('/requests')->assertOk());

    expect($queue->filter('header nav a')->each(fn (Crawler $link): string => $link->text()))->toBe(['Request Queue'])
        ->and($queue->filter('a[href="'.route('requests.create').'"]'))->toHaveCount(0);
})->group('f2');

// T-139 | Must | M4 | R2.1, RG.4, RG.5
test('T-139 a valid submission redirects to the new request with the success message', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);
    $this->travelTo('2026-12-01 14:00:00');
    $older = submitRequest($riley, 'An older request about the printer');
    $this->travel(5)->minutes();

    $response = $this->actingAs($riley)->post('/requests', [
        'title' => '  My monitor flickers after lunch  ',
        'description' => "It flickers every few seconds.\r\nI have tried another cable.",
        'category' => 'hardware',
        'priority' => 'medium',
    ]);

    $new = ServiceRequest::query()->whereKeyNot($older->id)->sole();

    $response->assertRedirect(route('requests.show', $new))
        ->assertSessionHas('success', "Request {$new->number} has been submitted. You can follow its progress on this page.");

    // Saved as typed (trimmed, line breaks as LF), New, unassigned, with its created entry.
    expect($new->number)->toBe('SR-0002')
        ->and($new->title)->toBe('My monitor flickers after lunch')
        ->and($new->description)->toBe("It flickers every few seconds.\nI have tried another cable.")
        ->and($new->category)->toBe(Category::Hardware)
        ->and($new->priority)->toBe(Priority::Medium)
        ->and($new->state)->toBe(ServiceRequestState::New)
        ->and($new->requester_id)->toBe($riley->id)
        ->and($new->assigned_agent_id)->toBeNull()
        ->and($new->history()->count())->toBe(1);

    // The detail page opens with the success message.
    $detail = html($this->get(route('requests.show', $new))->assertOk());

    expect(visibleText($detail->filter('main .message--success')))->toBe('Request SR-0002 has been submitted. You can follow its progress on this page.');

    // It heads My Requests.
    expect(RequestLists::numbers(html($this->get('/requests')->assertOk())))->toBe(['SR-0002', 'SR-0001']);
})->group('f2');

// T-140 | Must | M4 | R2.6, RC.11
// The wireframe's rejected submission: a four-character title, Hardware chosen
// and Priority skipped.
test('T-140 a rejected submission shows each message beside its field and in a linked summary, keeps the input and prefixes the title', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);

    $this->actingAs($riley)->post('/requests', [
        'title' => 'Help',
        'description' => "My laptop shows a black screen after the latest update.\r\nI have restarted it twice.",
        'category' => 'hardware',
    ])->assertRedirect(route('requests.create'));

    expect(ServiceRequest::query()->count())->toBe(0);

    $page = html($this->get(route('requests.create'))->assertOk());
    $summary = $page->filter('main > .error-summary');

    expect($page->filter('title')->text())->toBe('Error: New Request | Campus IT Service Request Tracker')
        ->and($page->filter('main > *')->first()->attr('class'))->toBe('error-summary')
        ->and($summary->attr('role'))->toBe('alert')
        ->and($summary->attr('tabindex'))->toBe('-1')
        ->and($summary->filter('h2')->text())->toBe('There Is a Problem')
        ->and(newRequestSummaryLinks($page))->toBe([
            ['#title', 'Title must be at least 5 characters.'],
            ['#priority-low', 'Select a priority.'],
        ]);

    // Title: the message sits between the hint and the input, which keeps the typed value.
    expect($page->filter('#title')->attr('value'))->toBe('Help')
        ->and($page->filter('#title')->attr('aria-invalid'))->toBe('true')
        ->and($page->filter('#title')->attr('aria-describedby'))->toBe('title-hint title-error')
        ->and($page->filter('#title-error')->text())->toBe('Error: Title must be at least 5 characters.')
        ->and($page->filter('#title-error .visually-hidden')->text())->toBe('Error:')
        ->and($page->filter('label[for="title"] ~ *')->each(fn (Crawler $next): string => (string) $next->attr('id')))->toBe(['title-hint', 'title-error', 'title']);

    // Description and Category are kept and not marked.
    expect($page->filter('#description')->text('', false))->toBe("My laptop shows a black screen after the latest update.\nI have restarted it twice.")
        ->and($page->filter('#description')->attr('aria-invalid'))->toBeNull()
        ->and($page->filter('#description')->attr('aria-describedby'))->toBe('description-hint')
        ->and($page->filter('input[type="radio"][checked]')->each(fn (Crawler $radio): ?string => $radio->attr('id')))->toBe(['category-hardware'])
        ->and($page->filter('#category-hardware')->closest('fieldset')?->attr('aria-describedby'))->toBe('category-hint')
        ->and($page->filter('#category-error'))->toHaveCount(0);

    // Priority: the error belongs to its fieldset, never to the radios.
    $priority = $page->filter('#priority-low')->closest('fieldset');

    expect($priority?->attr('aria-describedby'))->toBe('priority-hint priority-error')
        ->and($priority?->filter('#priority-error')->text())->toBe('Error: Select a priority.')
        ->and($priority?->filter('input[aria-invalid]'))->toHaveCount(0);
})->group('f2', 'f3');

// T-140 | Must | M4 | R2.6, RC.11
// Guided Tour step 2: whitespace-only text counts as empty, and the four
// messages come in field order.
test('T-140 an empty submission lists its four messages in field order, each beside its field', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);

    $this->actingAs($riley)->post('/requests', ['title' => '   ', 'description' => " \r\n  "])
        ->assertRedirect(route('requests.create'));

    expect(ServiceRequest::query()->count())->toBe(0);

    $page = html($this->get(route('requests.create'))->assertOk());

    expect(newRequestSummaryLinks($page))->toBe([
        ['#title', 'Enter a title.'],
        ['#description', 'Enter a description.'],
        ['#category-hardware', 'Select a category.'],
        ['#priority-low', 'Select a priority.'],
    ])
        ->and($page->filter('#title-error')->text())->toBe('Error: Enter a title.')
        ->and($page->filter('#title')->attr('aria-invalid'))->toBe('true')
        ->and($page->filter('#description-error')->text())->toBe('Error: Enter a description.')
        ->and($page->filter('#description')->attr('aria-invalid'))->toBe('true')
        ->and($page->filter('#description')->attr('aria-describedby'))->toBe('description-hint description-error')
        ->and($page->filter('#category-error')->text())->toBe('Error: Select a category.')
        ->and($page->filter('#category-hardware')->closest('fieldset')?->attr('aria-describedby'))->toBe('category-hint category-error')
        ->and($page->filter('#priority-error')->text())->toBe('Error: Select a priority.');
})->group('f2', 'f3');

// T-140 | Must | M4 | R2.6, RC.11
// A tampered post (title[]=x, values off the lists) gets its messages, never a
// 500; an array is not refilled.
test('T-140 a tampered post shows title must be text in the error summary, never a 500', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);

    $this->actingAs($riley)->post('/requests', [
        'title' => ['x'],
        'description' => 'A description that is long enough.',
        'category' => 'printer',
        'priority' => 'urgent',
    ])->assertStatus(302)->assertRedirect(route('requests.create'));

    expect(ServiceRequest::query()->count())->toBe(0);

    $page = html($this->get(route('requests.create'))->assertOk());

    expect(newRequestSummaryLinks($page))->toBe([
        ['#title', 'Title must be text.'],
        ['#category-hardware', 'Select a valid category: hardware | software | account_access | network | other.'],
        ['#priority-low', 'Select a valid priority: low | medium | high.'],
    ])
        ->and($page->filter('#title-error')->text())->toBe('Error: Title must be text.')
        ->and($page->filter('#title')->attr('value'))->toBe('')
        ->and($page->filter('#description')->text())->toBe('A description that is long enough.')
        ->and($page->filter('input[type="radio"][checked]'))->toHaveCount(0);
})->group('f2', 'f3');

// T-151 | Should | M4 | RC.11, RG.10, R1.4
test('T-151 the page shell is in place on new request', function () {
    $riley = User::factory()->requester()->create(['name' => 'Riley Requester']);

    PageShell::assert($this->actingAs($riley)->get('/requests/new'), 200, 'New Request', LayoutPages::REQUESTER);

    // With the error summary showing, the title starts with "Error: ".
    $this->actingAs($riley)->post('/requests', ['title' => 'Help'])->assertRedirect(route('requests.create'));

    PageShell::assert($this->get('/requests/new'), 200, 'Error: New Request', LayoutPages::REQUESTER);
})->group('f1', 'f3', 'f10');
