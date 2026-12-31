<?php

declare(strict_types=1);

namespace Libsnag;

use RuntimeException;

/** Holes that somebody has dealt with, from libsnag.json in the project. Each one needs a reason. */
final class Exceptions
{
    public const string FILE = 'libsnag.json';

    /** @var array<int, true> numbers of the entries that were needed */
    private array $used = [];

    /** @param list<array{hole: string, reason: string, file: string|null}> $entries */
    private function __construct(private readonly array $entries) {}

    public static function in(string $folder): self
    {
        $path = "$folder/".self::FILE;
        if (! is_file($path)) {
            return new self([]);
        }
        $data = json_decode((string) @file_get_contents($path), true);
        if (! is_array($data) || array_keys($data) !== ['ignore'] || ! is_array($data['ignore']) || ! array_is_list($data['ignore'])) {
            throw new RuntimeException(self::FILE.' must look like {"ignore": [{"hole": "CVE-…", "reason": "…"}]}.');
        }
        $entries = [];
        foreach ($data['ignore'] as $number => $entry) {
            $texts = is_array($entry) ? array_filter($entry, fn (mixed $value): bool => is_string($value) && trim($value) !== '') : [];
            if (! isset($texts['hole'], $texts['reason']) || $texts !== $entry || array_diff_key($entry, ['hole' => 1, 'reason' => 1, 'file' => 1]) !== []) {
                throw new RuntimeException(self::FILE.': entry '.($number + 1).' needs "hole" and "reason", and can have "file", all as text.');
            }
            $file = isset($texts['file']) ? trim((string) preg_replace('~^(\./)+~', '', str_replace('\\', '/', $texts['file'])), '/') : null;
            $entries[] = ['hole' => $texts['hole'], 'reason' => $texts['reason'], 'file' => $file];
        }

        return new self($entries);
    }

    /** Why this hole doesn't matter in this file, null if nobody said so. */
    public function reason(string $hole, string $file): ?string
    {
        foreach ($this->entries as $number => $entry) {
            if (strcasecmp($entry['hole'], $hole) === 0 && ($entry['file'] === null || $entry['file'] === $file || str_starts_with($file, "$entry[file]/"))) {
                $this->used[$number] = true;

                return $entry['reason'];
            }
        }

        return null;
    }

    /** @return list<string> entries that match no hole any more */
    public function unused(): array
    {
        return array_values(array_map(
            fn (array $entry): string => $entry['hole'].($entry['file'] === null ? '' : " in $entry[file]"),
            array_diff_key($this->entries, $this->used),
        ));
    }
}
