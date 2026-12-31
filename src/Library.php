<?php

declare(strict_types=1);

namespace Libsnag;

/** How to recognise one library and where its version is written down. */
final readonly class Library
{
    private const string VERSION = 'v?(\d+(?:\.\d+){1,3}(?:-?(?:alpha|beta|rc|pl)\.?\d*| (?:beta|rc) ?\d*)?)';

    /**
     * @param  list<string>  $classes  names of its main class; empty if it has none and the signs are enough
     * @param  list<string>  $mainFiles  names of its main file in the releases
     * @param  list<string>  $signs  patterns the file must contain as well, so that a project's own class with the same name is left alone
     * @param  list<string>  $versions  patterns for the version in that file; "{v}" stands for the number
     * @param  array<string, string>  $versionFiles  where the main file lies in the library => file with the version, seen from there
     */
    public function __construct(
        public string $package,
        public string $name,
        public array $classes,
        public array $mainFiles,
        public array $signs = [],
        public array $versions = [],
        public array $versionFiles = [],
    ) {}

    /** A quick look, so that not every file has to be taken apart. */
    public function mayBeIn(string $code): bool
    {
        return $this->classes === []
            ? $this->hasSigns($code)
            : preg_match('/\b(?:class|interface)\s+(?:'.implode('|', $this->classes).')\b/i', $code) === 1;
    }

    /** @param  string  $code  one statement per line, without comments */
    public function matches(string $code): bool
    {
        $class = '/^(?:(?:final|abstract|readonly) +)*(?:class|interface) +(?:'.implode('|', $this->classes).')\b/im';

        return ($this->classes === [] || preg_match($class, $code) === 1) && $this->hasSigns($code);
    }

    private function hasSigns(string $code): bool
    {
        foreach ($this->signs as $sign) {
            if (preg_match("~$sign~im", $code) !== 1) {
                return false;
            }
        }

        return true;
    }

    public function version(string $code, string $file): ?string
    {
        foreach ($this->versions as $pattern) {
            if (($version = self::find($pattern, $code)) !== null) {
                return $version;
            }
        }
        foreach ($this->versionFiles as $place => $versionFile) {
            // Anywhere else, the changelog next to it could be the one of the project around it.
            if (! str_ends_with(strtolower($file), strtolower("/$place"))) {
                continue;
            }
            $path = dirname($file)."/$versionFile";
            $text = is_file($path) ? (string) file_get_contents($path, length: 5000) : '';
            $pattern = match (pathinfo($versionFile, PATHINFO_EXTENSION)) {
                'md' => '^#+ *\[?{v}',
                'txt' => '^[\d-]+ \({v}\)',
                default => '^[^\n]{0,40}?\b{v}',
            };
            if (($version = self::find($pattern, $text)) !== null) {
                return $version;
            }
        }

        return null;
    }

    private static function find(string $pattern, string $text): ?string
    {
        $found = preg_match('~'.str_replace('{v}', self::VERSION, $pattern).'~im', $text, $match);

        return $found === 1 && isset($match[1]) ? str_replace(' ', '', $match[1]) : null;
    }
}
