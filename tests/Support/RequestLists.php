<?php

declare(strict_types=1);

namespace Tests\Support;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Reads the request lists (S2 My Requests, S5 Request Queue) the way a sighted
 * user reads them: each cell's visible text, without the visually hidden parts
 * and with whitespace collapsed. The category under a queue title is read on
 * its own (categories()), so a row's Title cell is the title as typed.
 */
final class RequestLists
{
    /**
     * The column headers, in order.
     *
     * @return list<string>
     */
    public static function headers(Crawler $page): array
    {
        return array_values($page->filter('main table thead th')->each(fn (Crawler $th): string => self::visible($th)));
    }

    /**
     * Every row's cells, in order: Number, Title, State, Priority, Requester,
     * Assigned Agent, Submitted, Last Updated.
     *
     * @return list<list<string>>
     */
    public static function rows(Crawler $page): array
    {
        return array_values($page->filter('main table tbody tr')->each(
            fn (Crawler $row): array => array_values($row->children()->each(fn (Crawler $cell): string => self::visible($cell, withoutCategory: true))),
        ));
    }

    /**
     * The Number column, in order.
     *
     * @return list<string>
     */
    public static function numbers(Crawler $page): array
    {
        return array_column(self::rows($page), 0);
    }

    /**
     * The category under each title (the queue only).
     *
     * @return list<string>
     */
    public static function categories(Crawler $page): array
    {
        return array_values($page->filter('main table tbody th[scope="row"] .table__meta')->each(fn (Crawler $meta): string => self::visible($meta)));
    }

    /**
     * The summary line above the table, as read: "Showing 1 to 2 of 2 requests | Newest activity first".
     */
    public static function summary(Crawler $page): string
    {
        return self::visible($page->filter('#requests-summary'));
    }

    /**
     * A select's options as [value, label] pairs, in order.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function options(Crawler $page, string $selector): array
    {
        return array_values($page->filter($selector.' option')->each(
            fn (Crawler $option): array => [(string) $option->attr('value'), $option->text()],
        ));
    }

    /**
     * The values of a select's selected options.
     *
     * @return list<string>
     */
    public static function selected(Crawler $page, string $selector): array
    {
        return array_values($page->filter($selector.' option[selected]')->each(fn (Crawler $option): string => (string) $option->attr('value')));
    }

    /**
     * The hrefs of the links in main whose visible text is exactly $text, in order.
     *
     * @return list<string>
     */
    public static function linkTargets(Crawler $page, string $text): array
    {
        return array_values(array_filter(
            $page->filter('main a')->each(fn (Crawler $link): ?string => self::visible($link) === $text ? (string) $link->attr('href') : null),
            fn (?string $href): bool => $href !== null,
        ));
    }

    private static function visible(Crawler $nodes, bool $withoutCategory = false): string
    {
        if ($nodes->count() === 0) {
            return '';
        }

        $copy = new Crawler('<!DOCTYPE html><html><body><div>'.$nodes->outerHtml().'</div></body></html>');
        $hidden = $withoutCategory ? '.visually-hidden, .table__meta' : '.visually-hidden';

        foreach ($copy->filter($hidden) as $element) {
            $element->parentNode?->removeChild($element);
        }

        return $copy->filter('body > div')->text();
    }
}
