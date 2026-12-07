<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Reads a machine-checked table from README.md: the Markdown table between
 * <!-- {name}:start --> and <!-- {name}:end -->. Windows line endings are
 * normalized first, so a CRLF checkout reads the same. T-165 (demo-accounts),
 * T-166 (lifecycle-table) and T-167 (api-endpoints) use it.
 */
final class ReadmeTable
{
    /**
     * The table's body rows, each keyed by the header cells. The separator row is left out.
     *
     * @return list<array<string, string>>
     */
    public static function rows(string $name): array
    {
        $lines = array_values(array_filter(
            explode("\n", self::between("<!-- {$name}:start -->", "<!-- {$name}:end -->")),
            fn (string $line): bool => str_starts_with(trim($line), '|'),
        ));

        if (count($lines) < 2) {
            throw new RuntimeException("The README table {$name} has no header and separator rows.");
        }

        $header = self::cells($lines[0]);
        $rows = [];

        foreach (array_slice($lines, 2) as $line) {
            $cells = self::cells($line);

            if (count($cells) !== count($header)) {
                throw new RuntimeException("A row of the README table {$name} has the wrong number of cells: {$line}");
            }

            $rows[] = array_combine($header, $cells);
        }

        return $rows;
    }

    /**
     * Everything in the README after the table's end marker.
     */
    public static function textAfter(string $name): string
    {
        $readme = self::readme();
        $end = "<!-- {$name}:end -->";

        self::between("<!-- {$name}:start -->", $end);

        return substr($readme, (int) strpos($readme, $end) + strlen($end));
    }

    private static function readme(): string
    {
        return str_replace("\r\n", "\n", RepositoryFiles::read('README.md'));
    }

    /**
     * The text between the two markers, each of which must appear exactly once, start first.
     */
    private static function between(string $start, string $end): string
    {
        $readme = self::readme();

        if (substr_count($readme, $start) !== 1 || substr_count($readme, $end) !== 1) {
            throw new RuntimeException("README.md must contain {$start} and {$end} exactly once each.");
        }

        $from = (int) strpos($readme, $start) + strlen($start);
        $to = (int) strpos($readme, $end);

        if ($to < $from) {
            throw new RuntimeException("README.md has {$end} before {$start}.");
        }

        return substr($readme, $from, $to - $from);
    }

    /**
     * The trimmed cells of one table row. An escaped pipe (\|) inside a cell stays a pipe.
     *
     * @return list<string>
     */
    private static function cells(string $line): array
    {
        $line = trim($line);
        $line = substr($line, 1, str_ends_with($line, '|') ? -1 : null);
        $cells = preg_split('/(?<!\\\\)\|/', $line);

        return array_map(fn (string $cell): string => str_replace('\|', '|', trim($cell)), $cells === false ? [] : $cells);
    }
}
