<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Committable files of any type under given folders, for the source scans
 * that read more than PHP (views, scripts, stylesheets).
 */
final class FolderFiles
{
    /**
     * @return list<string> paths relative to the repository root
     */
    public static function in(string ...$folders): array
    {
        $prefixes = array_map(fn (string $folder): string => rtrim($folder, '/').'/', $folders);

        return array_values(array_filter(
            RepositoryFiles::committable(),
            function (string $path) use ($prefixes): bool {
                foreach ($prefixes as $prefix) {
                    if (str_starts_with($path, $prefix)) {
                        return true;
                    }
                }

                return false;
            },
        ));
    }
}
