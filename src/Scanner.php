<?php

declare(strict_types=1);

namespace Libsnag;

/** Goes through a project and finds copied libraries. It only reads files and never runs them. */
final class Scanner
{
    private const array SKIPPED_FOLDERS = ['.git', '.hg', '.svn', 'node_modules'];

    private const int MAX_BYTES = 5_000_000;

    /** @var list<Copy> */
    private array $copies = [];

    private int $managed = 0;

    private int $files = 0;

    /** @var list<string> */
    private array $unreadable = [];

    private readonly ComposerFiles $composer;

    /** @param list<Library> $libraries */
    private function __construct(private readonly string $root, private readonly array $libraries)
    {
        $this->composer = new ComposerFiles($root);
    }

    /** @param list<Library>|null $libraries */
    public static function scan(string $root, ?array $libraries = null): ScanResult
    {
        $scanner = new self(rtrim($root, '/\\'), $libraries ?? Libraries::all());
        $scanner->folder('');

        return new ScanResult($scanner->copies, $scanner->managed, $scanner->files, $scanner->unreadable);
    }

    private function folder(string $folder): void
    {
        $entries = @scandir("$this->root/$folder");
        if ($entries === false) {
            $this->unreadable[] = $folder === '' ? '.' : $folder;

            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $folder === '' ? $entry : "$folder/$entry";
            // Links are left out: they lead to a folder that is looked at anyway, or out of the project.
            if (is_link("$this->root/$path")) {
                continue;
            }
            if (is_dir("$this->root/$path")) {
                if (! in_array($entry, self::SKIPPED_FOLDERS, true)) {
                    $this->folder($path);
                }
            } elseif (preg_match('/\.(php\d?|inc)$/i', $entry) === 1) {
                $this->file($path);
            }
        }
    }

    private function file(string $path): void
    {
        $code = @file_get_contents("$this->root/$path", length: self::MAX_BYTES);
        if ($code === false) {
            $this->unreadable[] = $path;

            return;
        }
        $this->files++;
        preg_match_all('/^(?:<\?php)?[ \t]*(?:(?:final|abstract|readonly)\s+)*(?:class|interface)\s+(\w+)/im', $code, $match);
        $classes = array_map(strtolower(...), $match[1]);

        foreach ($this->libraries as $library) {
            $candidate = $library->classes === []
                || array_intersect(array_map(strtolower(...), $library->classes), $classes) !== [];
            if (! $candidate || ! $library->matches($code)) {
                continue;
            }
            if ($this->composer->installed($library->package, $path)) {
                $this->managed++;
            } else {
                $file = "$this->root/$path";
                $this->copies[] = new Copy($library, $path, Releases::identify($library, $file, $code, $library->version($code, $file)));
            }
        }
    }
}
