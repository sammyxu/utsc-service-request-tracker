<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Reads the pattern files in .github/guards/, which the CI quality job also
 * uses with grep -iE: one extended regular expression per line, matched
 * case-insensitively, one line of source at a time.
 */
final class GuardPatterns
{
    /**
     * @return list<string> the patterns as PCRE expressions
     */
    public static function load(string $file): array
    {
        $patterns = [];

        foreach (explode("\n", RepositoryFiles::read('.github/guards/'.$file)) as $line) {
            $line = rtrim($line, "\r");

            if ($line !== '') {
                $patterns[] = '~'.str_replace('~', '\~', $line).'~i';
            }
        }

        return $patterns;
    }

    /**
     * @param  list<string>  $patterns
     */
    public static function matchesAny(array $patterns, string $text): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Each line that matches, as "path:line number".
     *
     * @param  list<string>  $patterns
     * @param  list<string>  $paths
     * @return list<string>
     */
    public static function findIn(array $patterns, array $paths): array
    {
        $findings = [];

        foreach ($paths as $path) {
            foreach (explode("\n", RepositoryFiles::read($path)) as $index => $line) {
                if (self::matchesAny($patterns, $line)) {
                    $findings[] = $path.':'.($index + 1);
                }
            }
        }

        return $findings;
    }
}
