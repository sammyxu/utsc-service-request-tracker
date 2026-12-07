<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

/**
 * Test-only pages on the shared layouts, so the layout and component tests run
 * before the screens exist. Each page is rendered from a Blade string inside
 * the web middleware group (session, CSRF token, shared $errors), as a screen
 * would be. Stand-in routes for the navigation and Sign Out are added only
 * while the real ones do not exist, so these tests keep working once they do.
 */
final class LayoutPages
{
    public const REQUESTER = ['name' => 'Riley Requester', 'role' => 'requester', 'role_label' => 'Requester'];

    public const AGENT = ['name' => 'Avery Agent', 'role' => 'agent', 'role_label' => 'Agent'];

    /** A page on the shared layout with a labelled control of every kind and a table. */
    public const FORM_PAGE = <<<'BLADE'
        @extends('layouts.app', ['title' => 'Example Page'])

        @section('messages')
            <x-messages :anchors="['category' => 'category-hardware']" :order="['title', 'description', 'category', 'state']" />
        @endsection

        @section('content')
            <x-page-header heading="Example Page" />
            <form method="POST" action="/test-only/nowhere" novalidate>
                <x-csrf />
                <x-field.text name="title" label="Title" hint="A short summary. 5 to 120 characters." required />
                <x-field.textarea name="description" label="Description" hint="10 to 5,000 characters." />
                <x-field.radios name="category" legend="Category" hint="Choose the closest match." :options="['hardware' => 'Hardware', 'account_access' => 'Account & Access']" />
                <x-field.select name="state" label="State" :options="['' => 'All States', 'new' => 'New']" />
                <div class="button-group"><x-button>Submit Request</x-button></div>
            </form>
            <x-table caption="Requests" :columns="['Number', 'Title', 'State']" sorted-by="Number">
                <x-slot:summary><x-meta :items="['Showing 1 to 1 of 1 requests', 'Newest activity first']" /></x-slot:summary>
                <tr>
                    <td>SR-0001</td>
                    <th scope="row"><a href="/test-only/nowhere">Printer on the third floor jams</a></th>
                    <td><x-badge.state state="new" label="New" :prefix="false" /></td>
                </tr>
            </x-table>
        @endsection
        BLADE;

    /** The smallest page on a layout: the variables are passed to @extends. */
    public const BARE_PAGE = <<<'BLADE'
        @extends($layout, $layoutData)

        @section('content')
            <h1>Example Page</h1>
            <p>Example content.</p>
        @endsection
        BLADE;

    /**
     * Registers GET /test-only/page/{name} for each page, plus the stand-ins.
     *
     * @param  array<string, array{0: string, 1: array<string, mixed>}>  $pages  name => [Blade source, data]
     */
    public static function register(array $pages): void
    {
        Route::middleware('web')->group(function () use ($pages): void {
            if (! Route::has('requests.index')) {
                Route::get('/test-only/requests', fn () => 'stand-in')->name('requests.index');
            }

            if (! Route::has('requests.create')) {
                Route::get('/test-only/requests/new', fn () => 'stand-in')->name('requests.create');
            }

            if (! Route::has('login')) {
                Route::get('/test-only/sign-in', fn () => 'stand-in')->name('login');
            }

            if (! Route::has('logout')) {
                Route::post('/test-only/sign-out', fn () => 'stand-in')->name('logout');
            }

            foreach ($pages as $name => [$source, $data]) {
                Route::get('/test-only/page/'.$name, fn () => Blade::render($source, $data));
            }
        });

        app('router')->getRoutes()->refreshNameLookups();
    }

    /**
     * A bare page on the given layout.
     *
     * @param  array<string, mixed>  $layoutData
     * @return array{0: string, 1: array<string, mixed>}
     */
    public static function bare(string $layout, array $layoutData = []): array
    {
        return [self::BARE_PAGE, ['layout' => $layout, 'layoutData' => ['title' => 'Example Page'] + $layoutData]];
    }
}
