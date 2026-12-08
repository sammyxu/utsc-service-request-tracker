<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Lists repository files for the source-scan tests, deciding as git does what a
 * commit would hold: it reads each folder's .gitignore on the way in (through
 * IgnorePatterns, so .gitignore is the one source of what is left out) and never
 * enters a folder those patterns leave out, because git cannot take back a file
 * inside an ignored folder. It does not call git, so the scans also work in a
 * copy of the repository with no .git folder, such as the Docker image. The tree
 * is read once per test process.
 */
final class RepositoryFiles
{
    /** Git's own folder (a file in a git worktree), which no .gitignore names. */
    private const GIT = '.git';

    /** @var array{files: list<string>, gitignores: array<string, list<string>>}|null */
    private static ?array $tree = null;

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
        return self::tree()['files'];
    }

    /**
     * Every .gitignore git reads in this tree, a folder's own before its
     * subfolders', with its patterns anchored at the root.
     *
     * @return array<string, list<string>>
     */
    public static function gitignores(): array
    {
        return self::tree()['gitignores'];
    }

    /**
     * The committable PHP files under the given folders, relative to the root.
     *
     * @return list<string>
     */
    public static function phpFilesIn(string ...$folders): array
    {
        return array_values(array_filter(FolderFiles::in(...$folders), fn (string $path): bool => str_ends_with($path, '.php')));
    }

    /**
     * @return array{files: list<string>, gitignores: array<string, list<string>>}
     */
    private static function tree(): array
    {
        if (self::$tree === null) {
            $files = [];
            $gitignores = [];
            self::visit('', [], $files, $gitignores);
            sort($files);
            self::$tree = ['files' => $files, 'gitignores' => $gitignores];
        }

        return self::$tree;
    }

    /**
     * Lists one folder: its own .gitignore adds patterns for it and everything
     * below it, then each entry the patterns so far leave in is kept, and each
     * such folder is listed in turn. A link is kept as a file, as git keeps it.
     *
     * @param  list<string>  $patterns  the patterns of the .gitignore files above this folder
     * @param  list<string>  $files
     * @param  array<string, list<string>>  $gitignores
     */
    private static function visit(string $folder, array $patterns, array &$files, array &$gitignores): void
    {
        $prefix = $folder === '' ? '' : $folder.'/';
        $gitignore = $prefix.'.gitignore';

        if (is_file(self::root().'/'.$gitignore)) {
            $gitignores[$gitignore] = IgnorePatterns::fromGitignore($gitignore, self::read($gitignore));
            $patterns = [...$patterns, ...$gitignores[$gitignore]];
        }

        foreach (scandir(self::root().'/'.$prefix) ?: [] as $name) {
            $path = $prefix.$name;

            if ($name === '.' || $name === '..' || $path === self::GIT || IgnorePatterns::excludes($patterns, $path)) {
                continue;
            }

            $absolute = self::root().'/'.$path;

            if (is_dir($absolute) && ! is_link($absolute)) {
                self::visit($path, $patterns, $files, $gitignores);
            } else {
                $files[] = $path;
            }
        }
    }
}
