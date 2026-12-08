<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Ignore patterns in the one form that .gitignore and .dockerignore can share:
 * each pattern anchored at the repository root, "**" for any number of folders
 * and "!" to take a path back. fromGitignore() turns one .gitignore into that
 * form, and excludes() applies a list of patterns as Docker's build context does:
 * the last matching line wins, and a line that matches a folder also covers
 * everything in it. RepositoryFiles reads every .gitignore through it, and
 * DockerIgnore checks .dockerignore against it (T-177), so .gitignore is the one
 * source of what both leave out.
 */
final class IgnorePatterns
{
    /** @var array<string, string> each pattern's regular expression, built once */
    private static array $regexes = [];

    /**
     * One .gitignore's patterns, anchored at the root. Git matches a pattern with
     * no slash, or only a trailing one, at any depth below its file, so it is
     * prefixed with "**" and a slash; any other pattern is anchored to its file's
     * folder. A trailing slash (folders only) goes, because Docker has no such mark.
     *
     * @return list<string>
     */
    public static function fromGitignore(string $file, string $contents): array
    {
        $folder = dirname($file) === '.' ? '' : dirname($file).'/';
        $patterns = [];

        foreach (self::lines($contents) as $line) {
            $pattern = rtrim($line);

            if ($pattern === '' || str_starts_with($pattern, '#')) {
                continue;
            }

            self::assertSupported($file, $pattern);

            $negated = str_starts_with($pattern, '!');
            $pattern = rtrim($negated ? substr($pattern, 1) : $pattern, '/');
            $pattern = str_contains($pattern, '/') ? ltrim($pattern, '/') : '**/'.$pattern;

            $patterns[] = ($negated ? '!' : '').$folder.$pattern;
        }

        return $patterns;
    }

    /**
     * Whether these patterns leave the path out.
     *
     * @param  list<string>  $patterns
     */
    public static function excludes(array $patterns, string $path): bool
    {
        $segments = explode('/', $path);
        $folders = [];

        for ($depth = 1; $depth < count($segments); $depth++) {
            $folders[] = implode('/', array_slice($segments, 0, $depth));
        }

        $excluded = false;

        foreach ($patterns as $pattern) {
            $exception = str_starts_with($pattern, '!');

            // A pattern can only change the answer: an exclusion while the path is
            // still in, an exception ("!") once it is out.
            if ($exception !== $excluded) {
                continue;
            }

            $regex = self::$regexes[$pattern] ??= self::regex($exception ? substr($pattern, 1) : $pattern);
            $matches = preg_match($regex, $path) === 1;

            foreach ($folders as $folder) {
                $matches = $matches || preg_match($regex, $folder) === 1;
            }

            if ($matches) {
                $excluded = ! $exception;
            }
        }

        return $excluded;
    }

    /**
     * Character classes, escapes and "." or ".." segments mean the same in git and
     * Docker only in part, so a pattern that uses them fails loudly here instead.
     */
    public static function assertSupported(string $file, string $pattern): void
    {
        if (preg_match('~[\[\]\\\\]|(^|/)\.{1,2}(/|$)|//~', $pattern) === 1) {
            throw new RuntimeException("{$file} has a pattern this check cannot translate or match: {$pattern}");
        }
    }

    /**
     * @return list<string>
     */
    public static function lines(string $contents): array
    {
        return explode("\n", rtrim(str_replace("\r\n", "\n", $contents), "\n"));
    }

    /**
     * A pattern as a regular expression: "**" (with its slash) matches any number
     * of folders, none included, "*" anything but a slash, "?" one character but a
     * slash.
     */
    private static function regex(string $pattern): string
    {
        $regex = '';
        $length = strlen($pattern);

        for ($index = 0; $index < $length; $index++) {
            $character = $pattern[$index];

            if ($character === '*' && ($pattern[$index + 1] ?? '') === '*') {
                $index += ($pattern[$index + 2] ?? '') === '/' ? 2 : 1;
                $regex .= $index + 1 >= $length ? '.*' : '(.*/)?';
            } elseif ($character === '*') {
                $regex .= '[^/]*';
            } elseif ($character === '?') {
                $regex .= '[^/]';
            } else {
                $regex .= preg_quote($character, '~');
            }
        }

        return '~^'.$regex.'$~';
    }
}
