<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use Symfony\Component\DomCrawler\Crawler;

/**
 * T-151's checks of the shell every page shares (RC.11, RG.10, R1.4): the
 * language, the title pattern, one H1, the skip link, the header (the viewer's
 * name and role, the role's navigation and Sign Out, or the product name alone
 * for a guest), labelled controls, named buttons, th scope, unique ids, the
 * CSRF field on every form, the <x-meta> separators and the footer. Each
 * screen's own test file calls it for its pages under a T-151 test, so each
 * screen's shell checks sit with its other tests.
 */
final class PageShell
{
    /** The header's navigation for each role, in order. */
    private const NAV = [
        'requester' => ['My Requests', 'New Request'],
        'agent' => ['Request Queue'],
    ];

    /**
     * @param  string  $title  the {Page} part of "{Page} | Campus IT Service Request Tracker"
     * @param  array{name: string, role: string, role_label: string}|null  $viewer  who the header names (as LayoutPages::AGENT gives it), or null when signed out
     */
    public static function assert(TestResponse $response, int $status, string $title, ?array $viewer): void
    {
        $response->assertStatus($status);

        $page = new Crawler((string) $response->getContent());

        // Language, title pattern and one H1.
        expect($page->filter('html')->attr('lang'))->toBe('en-CA')
            ->and($page->filter('title')->text())->toBe($title.' | Campus IT Service Request Tracker')
            ->and($page->filter('h1'))->toHaveCount(1);

        // The skip link is the first element in <body> and targets <main>.
        $first = $page->filter('body > *')->first();

        expect($first->nodeName())->toBe('a')
            ->and($first->attr('href'))->toBe('#main')
            ->and($first->text())->toBe('Skip to Main Content')
            ->and($page->filter('main'))->toHaveCount(1)
            ->and($page->filter('main')->attr('id'))->toBe('main')
            ->and($page->filter('main')->attr('tabindex'))->toBe('-1');

        // The header names the signed-in viewer and their role (R1.4), with the role's
        // navigation and Sign Out; a guest gets the product name alone.
        $header = $page->filter('body > header');

        expect($header)->toHaveCount(1);

        if ($viewer === null) {
            expect($header->filter('a')->each(fn (Crawler $link): string => $link->text()))->toBe(['Campus IT Service Request Tracker'])
                ->and($header->filter('nav, form, .site-header__who'))->toHaveCount(0);
        } else {
            $who = $header->filter('.site-header__who');
            $signOut = $header->filter('form');

            expect($who)->toHaveCount(1, 'The header names no signed-in viewer')
                ->and(visibleText($who))->toBe($viewer['name'].' | '.$viewer['role_label'])
                ->and($header->filter('nav[aria-label="Main"] a')->each(fn (Crawler $link): string => $link->text()))->toBe(self::NAV[$viewer['role']])
                ->and($signOut)->toHaveCount(1)
                ->and(strtoupper((string) $signOut->attr('method')))->toBe('POST')
                ->and($signOut->attr('action'))->toBe(route('logout'))
                ->and($signOut->filter('button')->text())->toBe('Sign Out');
        }

        // Every POST form carries the session's CSRF token once (<x-csrf />). GET forms
        // (the queue filters, the confirm-step triggers) and the dialog's method="dialog"
        // form carry none, so the token never lands in a URL.
        $page->filter('form')->each(function (Crawler $form): void {
            $tokens = $form->filter('input[name="_token"]');

            if (strtoupper((string) $form->attr('method')) === 'POST') {
                expect($tokens)->toHaveCount(1, 'A POST form to '.$form->attr('action').' has no single CSRF field')
                    ->and($tokens->attr('type'))->toBe('hidden')
                    ->and($tokens->attr('value'))->toBe(session()->token());
            } else {
                expect($tokens)->toHaveCount(0, 'A '.$form->attr('method').' form carries the CSRF token');
            }
        });

        // Every control is labelled, and every button names itself.
        $page->filter('input:not([type="hidden"]), select, textarea')->each(function (Crawler $control) use ($page): void {
            $id = (string) $control->attr('id');

            expect($id)->not->toBe('')
                ->and($page->filter('label[for="'.$id.'"]')->count())->toBe(1, "No label for #{$id}");
        });

        $page->filter('button')->each(fn (Crawler $button) => expect(trim($button->text()))->not->toBe(''));

        // Table headers carry their scope.
        $page->filter('th')->each(fn (Crawler $th) => expect($th->attr('scope'))->toBeIn(['col', 'row']));

        // Ids are unique, so labels, hints and summary links point at one element.
        $ids = $page->filter('[id]')->each(fn (Crawler $element): string => (string) $element->attr('id'));

        expect($ids)->toBe(array_values(array_unique($ids)));

        // Inline items render through <x-meta>: a visible " | " hidden from screen
        // readers, and a visually hidden comma they read as a pause.
        $separators = $page->filter('.sep');

        expect($separators->count())->toBeGreaterThan(0);

        $separators->each(function (Crawler $separator): void {
            expect($separator->filter('[aria-hidden="true"]')->html())->toBe(' | ')
                ->and($separator->filter('.visually-hidden')->html())->toBe(', ');
        });

        expect($page->filter('footer')->text())->toBe('Campus IT Service Request Tracker | , All times are Eastern Time (Toronto)');
    }
}
