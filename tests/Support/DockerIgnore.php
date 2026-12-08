<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Reads .dockerignore as Docker reads it (T-177). Docker cannot read .gitignore,
 * so .dockerignore carries git's patterns between its gitignore markers;
 * expectedBlock() builds that block from the .gitignore files RepositoryFiles
 * reads, so a test can keep the two equal. IgnorePatterns::excludes() applies the
 * patterns() as Docker's build context does.
 */
final class DockerIgnore
{
    public const START = '# gitignore:start';

    public const END = '# gitignore:end';

    /**
     * Every .gitignore git reads, in the order RepositoryFiles::gitignores() gives
     * (a folder's own file before its subfolders', since git lets the deeper file
     * decide and Docker the later line), each under a comment naming it.
     */
    public static function expectedBlock(): string
    {
        $lines = [];

        foreach (RepositoryFiles::gitignores() as $file => $patterns) {
            $lines = [...$lines, '# From '.$file, ...$patterns];
        }

        return implode("\n", $lines);
    }

    /**
     * The lines of .dockerignore between its gitignore markers.
     */
    public static function block(): string
    {
        $lines = IgnorePatterns::lines(RepositoryFiles::read('.dockerignore'));
        $start = array_keys($lines, self::START, true);
        $end = array_keys($lines, self::END, true);

        if (count($start) !== 1 || count($end) !== 1 || $start[0] > $end[0]) {
            throw new RuntimeException('.dockerignore must contain '.self::START.' and then '.self::END.', once each.');
        }

        return implode("\n", array_slice($lines, $start[0] + 1, $end[0] - $start[0] - 1));
    }

    /**
     * The patterns of .dockerignore, or of its lines outside the gitignore block, as
     * Docker reads them: comments are lines that start with "#", spaces around a
     * pattern and its "!" go, and so do a leading and a trailing slash.
     *
     * @return list<string>
     */
    public static function patterns(bool $outsideBlockOnly = false): array
    {
        $patterns = [];
        $inBlock = false;

        foreach (IgnorePatterns::lines(RepositoryFiles::read('.dockerignore')) as $line) {
            if ($line === self::START || $line === self::END) {
                $inBlock = $line === self::START;
            }

            if (str_starts_with($line, '#') || trim($line) === '' || ($outsideBlockOnly && $inBlock)) {
                continue;
            }

            $exception = str_starts_with(trim($line), '!');
            $pattern = trim($exception ? substr(trim($line), 1) : trim($line));

            IgnorePatterns::assertSupported('.dockerignore', $pattern);

            $patterns[] = ($exception ? '!' : '').trim($pattern, '/');
        }

        return $patterns;
    }
}
