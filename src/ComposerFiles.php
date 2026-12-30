<?php

declare(strict_types=1);

namespace Libsnag;

/** Knows which libraries Composer installed. Those are checked by "composer audit" and GitHub already. */
final class ComposerFiles
{
    /** @var array<string, list<string>> */
    private array $packages = [];

    public function __construct(private readonly string $root) {}

    /**
     * Only a library in its place in the vendor folder counts. A second, copied one elsewhere is not
     * covered by the lock file, even if the lock file names the same library.
     */
    public function installed(string $package, string $file): bool
    {
        $place = strpos(strtolower("/$file"), "/$package/");
        if ($place === false) {
            return false;
        }
        $vendor = $this->root.substr("/$file", 0, $place);

        return in_array($package, $this->packages("$vendor/composer/installed.json"), true)
            || ($place > 0 && basename($vendor) === 'vendor'
                && in_array($package, $this->packages(dirname($vendor).'/composer.lock'), true));
    }

    /** @return list<string> */
    private function packages(string $file): array
    {
        return $this->packages[$file] ??= self::read($file);
    }

    /** @return list<string> */
    private static function read(string $file): array
    {
        $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
        if (! is_array($data)) {
            return [];
        }
        $names = [];
        // Composer 1 wrote installed.json as a plain list.
        foreach (array_is_list($data) ? [$data] : [$data['packages'] ?? [], $data['packages-dev'] ?? []] as $list) {
            foreach (is_array($list) ? $list : [] as $package) {
                if (is_array($package) && is_string($package['name'] ?? null)) {
                    $names[] = strtolower($package['name']);
                }
            }
        }

        return $names;
    }
}
