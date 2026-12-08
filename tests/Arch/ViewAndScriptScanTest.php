<?php

declare(strict_types=1);

use Tests\Support\FolderFiles;
use Tests\Support\GuardPatterns;
use Tests\Support\RepositoryFiles;

// T-175 | Should | M4 | RC.7, SD-14
// The same checks as the view guards in the CI quality job: no unescaped Blade
// output and no HtmlString, plus the CSP's rules for views (no inline script,
// event-handler attribute or style attribute), so composer test catches them
// before CI does.
test('T-175 Blade views contain no unescaped output, HtmlString, inline script, event handler or style attribute', function () {
    $unescaped = '~\{!!~';
    $htmlString = '~HtmlString~';
    $inlineScript = '~<script(?![^>]*\bsrc=)[^>]*>~';
    $eventHandler = '~<[^>]*\son[a-z]+\s*=~';
    $styleAttribute = '~<[^>]*\sstyle\s*=~';
    $viewPatterns = [$unescaped, $htmlString, $inlineScript, $eventHandler, $styleAttribute];

    // The patterns must catch what they guard against and let the project's own
    // markup through, or a clean scan would prove nothing.
    $caught = [
        '{!! $serviceRequest->title !!}',
        'new HtmlString($svg)',
        '<script>alert(1)</script>',
        '<script type="module">import "./x.js";</script>',
        '<button type="submit" onclick="go()">',
        '<p style="color: red">',
    ];
    $allowed = [
        '{{ $serviceRequest->title }}',
        '<script type="module" src="{{ asset(\'js/submit-once.js\') }}"></script>',
        '<button type="submit" class="button button--primary" data-session-timeout-stay>',
        '<option value="new" @selected($selected === \'new\')>New</option>',
        '<p class="note-text">{{ $note }}</p>',
    ];

    foreach ($caught as $sample) {
        expect(GuardPatterns::matchesAny($viewPatterns, $sample))->toBeTrue("The view patterns miss {$sample}");
    }

    foreach ($allowed as $sample) {
        expect(GuardPatterns::matchesAny($viewPatterns, $sample))->toBeFalse("The view patterns flag {$sample}");
    }

    $views = FolderFiles::in('resources/views');

    expect($views)->toContain('resources/views/layouts/app.blade.php', 'resources/views/layouts/minimal.blade.php', 'resources/views/errors/500.blade.php')
        ->and(GuardPatterns::findIn($viewPatterns, $views))->toBe([])
        ->and(GuardPatterns::findIn([$htmlString], RepositoryFiles::phpFilesIn('app')))->toBe([]);
})->group('f3');

// T-176 | Should | M4 | RC.7, SD-16
// The same patterns as the CI guard for unsafe DOM and eval-style JavaScript
// (document.write included), over public/js and resources. The pages load
// their scripts as external ES modules from public/js only (the wireframes'
// JavaScript inventory), which keeps the CSP's script-src 'self' enforceable.
test('T-176 public/js and resources contain no innerHTML, outerHTML, insertAdjacentHTML, document.write, eval or new Function', function () {
    $unsafe = ['~innerHTML|outerHTML|insertAdjacentHTML|document\.write|new Function|eval\(~'];

    foreach (['el.innerHTML = html;', 'el.outerHTML = html;', "el.insertAdjacentHTML('beforeend', html);", 'document.write(html);', "eval('2 + 2');", "new Function('return 1');"] as $sample) {
        expect(GuardPatterns::matchesAny($unsafe, $sample))->toBeTrue("The pattern misses {$sample}");
    }

    foreach (['failure.textContent = text;', "button.setAttribute('aria-disabled', 'true');"] as $sample) {
        expect(GuardPatterns::matchesAny($unsafe, $sample))->toBeFalse("The pattern flags {$sample}");
    }

    $scripts = FolderFiles::in('public/js');
    $scanned = array_merge($scripts, FolderFiles::in('resources'));

    expect($scripts)->toContain('public/js/submit-once.js', 'public/js/session-timeout.js')
        ->and(GuardPatterns::findIn($unsafe, $scanned))->toBe([]);

    // Every script tag in a view is an external module from public/js.
    $tags = [];

    foreach (FolderFiles::in('resources/views') as $view) {
        preg_match_all('~<script\b[^>]*>~', RepositoryFiles::read($view), $matches);
        array_push($tags, ...$matches[0]);
    }

    expect($tags)->not->toBeEmpty();

    foreach ($tags as $tag) {
        expect($tag)->toMatch('~^<script type="module" src="\{\{ asset\(\'js/[a-z-]+\.js\'\) \}\}">$~');

        preg_match('~js/([a-z-]+\\.js)~', $tag, $file);

        expect($scripts)->toContain('public/js/'.$file[1]);
    }
})->group('f3');

// T-198 | Should | M4 | R5.2, R5.5, A-24
// There is no cancellation anywhere: no Cancelled state, cancel action, button
// or message, and dismiss controls say Go Back. Migrations are not scanned,
// because the framework's job_batches.cancelled_at column is not the project's.
test('T-198 no cancel appears in app, lang, resources, routes, seeders or factories', function () {
    $cancel = ['~cancel~i'];

    expect(GuardPatterns::matchesAny($cancel, 'Cancelled'))->toBeTrue()
        ->and(GuardPatterns::matchesAny($cancel, '<button type="button">Go Back</button>'))->toBeFalse();

    $scanned = FolderFiles::in('app', 'lang', 'resources', 'routes', 'database/seeders', 'database/factories');

    expect($scanned)->toContain('routes/web.php', 'resources/views/components/confirm-step.blade.php', 'database/factories/UserFactory.php')
        ->and(GuardPatterns::findIn($cancel, $scanned))->toBe([]);
})->group('f5');
