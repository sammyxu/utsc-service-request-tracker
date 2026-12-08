<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

/**
 * Helpers for the detail-page and confirm-step tests (S4, S6, S7): what the
 * page offers, what the test oracle says it should offer, a request brought to
 * a state through the actions, and a form on the page submitted as a browser
 * would submit it.
 */
final class DetailPage
{
    /**
     * The fixture actors whose rows each viewer may use (06 Test Strategy, Test
     * Oracle): RO the owning requester, AA the assigned agent, AO an agent while
     * another agent holds the request, AU an agent while it is unassigned.
     *
     * @var array<string, list<string>>
     */
    private const ACTORS_BY_VIEWER = [
        'RO' => ['requester'],
        'AA' => ['assigned_agent', 'assigned_agent_or_any_if_unassigned', 'any_agent'],
        'AO' => ['any_agent'],
        'AU' => ['assigned_agent_or_any_if_unassigned', 'any_agent'],
    ];

    /**
     * T-144's cases, from the fixture: every state with the request held by an
     * agent, seen by the owning requester, the assigned agent and another agent,
     * and the initial state unassigned, seen by the owning requester and an agent.
     *
     * @return array<string, array{0: string, 1: bool, 2: string}> [state, assigned, viewer]
     */
    public static function viewerCases(): array
    {
        $cases = [];

        foreach (LifecycleFixture::states() as $state) {
            if ($state === LifecycleFixture::initial()) {
                $cases["{$state}, unassigned, owning requester"] = [$state, false, 'RO'];
                $cases["{$state}, unassigned, an agent"] = [$state, false, 'AU'];
            }

            $cases["{$state}, assigned, owning requester"] = [$state, true, 'RO'];
            $cases["{$state}, assigned, assigned agent"] = [$state, true, 'AA'];
            $cases["{$state}, assigned, another agent"] = [$state, true, 'AO'];
        }

        return $cases;
    }

    /**
     * What the Actions section offers, one token per control, sorted:
     * "change:{state}" for a state change made on the page (a to_state button),
     * "confirm:{state}" for a confirm-step trigger (a GET form to
     * /transitions/{state}), "assign_to_me" (a PUT form to /assignee) and
     * "take_over" (a GET form to /assignee/take-over). Every form in <main>
     * counts, so an extra control anywhere on the page shows up.
     *
     * @return list<string>
     */
    public static function offered(Crawler $page): array
    {
        $tokens = [];

        $page->filter('main form')->each(function (Crawler $form) use (&$tokens): void {
            $action = (string) parse_url((string) $form->attr('action'), PHP_URL_PATH);
            $method = strtoupper((string) $form->attr('method'));
            $override = $form->filter('input[name="_method"]');
            $method = $override->count() === 1 ? strtoupper((string) $override->attr('value')) : $method;

            if ($method === 'POST' && preg_match('~/requests/\d+/transitions$~', $action) === 1) {
                $form->filter('button[name="to_state"]')->each(function (Crawler $button) use (&$tokens): void {
                    $tokens[] = 'change:'.$button->attr('value');
                });
            } elseif ($method === 'GET' && preg_match('~/requests/\d+/transitions/([a-z_]+)$~', $action, $match) === 1) {
                $tokens[] = 'confirm:'.$match[1];
            } elseif ($method === 'PUT' && preg_match('~/requests/\d+/assignee$~', $action) === 1) {
                $tokens[] = 'assign_to_me';
            } elseif ($method === 'GET' && preg_match('~/requests/\d+/assignee/take-over$~', $action) === 1) {
                $tokens[] = 'take_over';
            } else {
                $tokens[] = 'unknown:'.$method.' '.$action;
            }
        });

        sort($tokens);

        return $tokens;
    }

    /**
     * What the test oracle says this viewer may do in this state, as offered()
     * reports it: the fixture's rows from the state for the viewer's actors, a
     * final target as a confirm step (D-31), and the assignment rules of 03 Domain
     * and Data Design (Assign to Me while unassigned, Take Over while another agent
     * holds it, neither once the state is final).
     *
     * @return list<string>
     */
    public static function expected(string $state, string $viewer): array
    {
        $final = LifecycleFixture::final();
        $tokens = [];

        foreach (LifecycleFixture::allowed() as [$from, $to, $actor]) {
            if ($from === $state && in_array($actor, self::ACTORS_BY_VIEWER[$viewer], true)) {
                $tokens[] = (in_array($to, $final, true) ? 'confirm:' : 'change:').$to;
            }
        }

        if (! in_array($state, $final, true)) {
            if ($viewer === 'AU') {
                $tokens[] = 'assign_to_me';
            }

            if ($viewer === 'AO') {
                $tokens[] = 'take_over';
            }
        }

        $tokens = array_values(array_unique($tokens));
        sort($tokens);

        return $tokens;
    }

    /**
     * A request submitted by $requester and brought to $state through the actions,
     * along the shortest path of the fixture's rows (a note wherever a row needs
     * one). Agent rows are taken by $agent, who is assigned first when a row needs
     * the assigned agent. With $assigned, a request still unassigned at the end is
     * assigned to $agent with Assign to Me.
     */
    public static function arrange(string $state, bool $assigned, User $requester, User $agent): ServiceRequest
    {
        $serviceRequest = submitRequest($requester);

        foreach (self::pathTo($state) as [, $to, $actor, $noteRequired]) {
            if ($actor === 'assigned_agent' && $serviceRequest->assigned_agent_id === null) {
                $serviceRequest = assignToMe($serviceRequest, $agent);
            }

            $serviceRequest = transition(
                $serviceRequest,
                $actor === 'requester' ? $requester : $agent,
                ServiceRequestState::from($to),
                $noteRequired ? 'A note the rule requires.' : null,
            );
        }

        if ($assigned && $serviceRequest->assigned_agent_id === null) {
            $serviceRequest = assignToMe($serviceRequest, $agent);
        }

        return $serviceRequest->refresh();
    }

    /**
     * A confirm-step dialog on the detail page as public/js/confirm-dialog.js places
     * it: cloned out of its <template> after the footer into the document, where its
     * form can be filled in and submitted (a form inside a template has no fields).
     */
    public static function dialog(TestResponse $page, string $id): Crawler
    {
        $dialog = html($page)->filter("body > template > dialog#{$id}");

        if ($dialog->count() !== 1) {
            throw new RuntimeException("Expected one dialog#{$id} in a template, found {$dialog->count()}.");
        }

        return (new Crawler('<!DOCTYPE html><html><body>'.$dialog->outerHtml().'</body></html>', 'http://localhost'))->filter('dialog');
    }

    /**
     * Submits the form that holds the button named $button inside <main> (or inside
     * a dialog from dialog()), with $values typed into its fields, the way a browser
     * would: the clicked button's name and value included, and a PUT form posted
     * with its _method field.
     *
     * @param  array<string, string>  $values
     */
    public static function submit(TestCase $test, TestResponse|Crawler $page, string $button, array $values = []): TestResponse
    {
        $buttons = ($page instanceof Crawler ? $page : html($page)->filter('main'))->selectButton($button);

        if ($buttons->count() !== 1) {
            throw new RuntimeException("Expected one \"{$button}\" button, found {$buttons->count()}.");
        }

        $form = $buttons->form($values);

        return $test->call($form->getMethod(), $form->getUri(), $form->getPhpValues());
    }

    /**
     * A form's fields that are not typed, as name => value, without the CSRF token.
     *
     * @return array<string, string>
     */
    public static function hiddenFields(Crawler $form): array
    {
        $fields = [];

        $form->filter('input[type="hidden"]')->each(function (Crawler $input) use (&$fields): void {
            $fields[(string) $input->attr('name')] = (string) $input->attr('value');
        });

        unset($fields['_token']);

        return $fields;
    }

    /**
     * The Details list as label => the value a sighted user reads.
     *
     * @return array<string, string>
     */
    public static function details(Crawler $page): array
    {
        $pairs = [];

        $page->filter('main dl.details > div')->each(function (Crawler $item) use (&$pairs): void {
            $pairs[$item->filter('dt')->text()] = visibleText($item->filter('dd'));
        });

        return $pairs;
    }

    /**
     * The History entries, oldest first, as a sighted user reads them.
     *
     * @return list<array{meta: string, sentence: string, note: string|null}>
     */
    public static function history(Crawler $page): array
    {
        return $page->filter('main ol.history > li')->each(fn (Crawler $item): array => [
            'meta' => visibleText($item->filter('.history__meta')),
            'sentence' => $item->filter('.history__sentence')->text(),
            'note' => $item->filter('.history__note .note-text')->count() === 1
                ? $item->filter('.history__note .note-text')->text(null, false)
                : null,
        ]);
    }

    /**
     * The shortest run of fixture rows from the initial state to $state.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: bool}>
     */
    private static function pathTo(string $state): array
    {
        $paths = [LifecycleFixture::initial() => []];
        $queue = [LifecycleFixture::initial()];

        while ($queue !== []) {
            $from = array_shift($queue);

            foreach (LifecycleFixture::allowed() as $row) {
                if ($row[0] === $from && ! array_key_exists($row[1], $paths)) {
                    $paths[$row[1]] = [...$paths[$from], $row];
                    $queue[] = $row[1];
                }
            }
        }

        return $paths[$state] ?? throw new RuntimeException("The fixture has no path to {$state}.");
    }
}
