<?php

declare(strict_types=1);

namespace Tests\Support;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Lists repository files for the source-scan tests. It does not call git,
 * so the scans also work in a copy of the repository with no .git folder.
 * The skip lists below mirror .gitignore: keep them in step with it.
 */
final class RepositoryFiles
{
    /** Folders that git ignores, or that only ever hold generated files. */
    private const SKIPPED_FOLDERS = [
        '.git', '.idea', '.vscode', '.zed', '.nova', '.cursor', '.codex', '.phpunit.cache',
        'node_modules', 'vendor', 'storage', 'bootstrap/cache', 'public/build', 'public/storage',
    ];

    /** Single files that git ignores. */
    private const SKIPPED_FILES = [
        '.claude/settings.local.json', 'auth.json', 'public/hot', 'public/fonts-manifest.dev.json',
    ];

    public static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function read(string $path): string
    {
        $contents = file_get_contents(self::root().'/'.$path);

        return $contents === false ? '' : $contents;
    }

    /**
     * Every file a commit of this tree would contain, relative to the root.
     *
     * @return list<string>
     */
    public static function committable(): array
    {
        return array_values(array_filter(self::walk(''), fn (string $path): bool => ! self::isIgnored($path)));
    }

    /**
     * The PHP files under the given folders, relative to the root.
     *
     * @return list<string>
     */
    public static function phpFilesIn(string ...$folders): array
    {
        $files = [];

        foreach ($folders as $folder) {
            foreach (self::walk($folder) as $path) {
                if (str_ends_with($path, '.php')) {
                    $files[] = $path;
                }
            }
        }

        return $files;
    }

    /**
     * @return list<string>
     */
    private static function walk(string $folder): array
    {
        $start = rtrim(self::root().'/'.$folder, '/');

        if (! is_dir($start)) {
            return [];
        }

        $folders = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($start, FilesystemIterator::SKIP_DOTS),
            fn (SplFileInfo $item): bool => ! ($item->isDir() && in_array(self::relative($item), self::SKIPPED_FOLDERS, true)),
        );

        $paths = [];

        foreach (new RecursiveIteratorIterator($folders) as $item) {
            if ($item instanceof SplFileInfo && $item->isFile()) {
                $paths[] = self::relative($item);
            }
        }

        sort($paths);

        return $paths;
    }

    private static function relative(SplFileInfo $item): string
    {
        $path = str_replace(DIRECTORY_SEPARATOR, '/', $item->getPathname());

        return ltrim(substr($path, strlen(str_replace(DIRECTORY_SEPARATOR, '/', self::root()))), '/');
    }

    private static function isIgnored(string $path): bool
    {
        $name = basename($path);

        return in_array($path, self::SKIPPED_FILES, true)
            || (str_starts_with($name, '.env') && $name !== '.env.example')
            || str_contains($name, '.sqlite')
            || str_ends_with($name, '.log')
            || in_array($name, ['.DS_Store', 'Thumbs.db', '.phpunit.result.cache', '.phpactor.json', '_ide_helper.php', 'Homestead.json', 'Homestead.yaml'], true);
    }
}
