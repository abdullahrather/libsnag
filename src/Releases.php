<?php

declare(strict_types=1);

namespace Libsnag;

/** Compares a copy with the fingerprints of all releases of a library. They are built by tools/fingerprints.php. */
final class Releases
{
    /** @var array<string, array{versions: list<string>, files: array<string, array<string, string>>, between: array<string, int>}> */
    private static array $loaded = [];

    /**
     * @param  string  $file  the main file of the copy
     * @param  string|null  $written  the version that is written in the copy
     * @param  array{versions: list<string>, files: array<string, array<string, string>>, between: array<string, int>}|null  $releases
     */
    public static function identify(Library $library, string $file, string $code, ?string $written, ?array $releases = null): Identity
    {
        $releases ??= self::load($library->package);
        $versions = $releases['versions'];
        [$same, $compared] = self::compare($library, $file, $code, $releases);

        $number = self::number($versions, $written);
        $written = $number === null ? $written : $versions[$number];

        // The written version is right as long as the files don't clearly belong to another release.
        $best = $same === [] ? [] : array_keys($same, max($same), true);
        $complete = array_values(array_filter($best, fn (int $i): bool => $same[$i] === $compared[$i]));
        if ($complete !== []) {
            // Some releases still carry the number of the one before. The code is the same then, so the number in it says nothing.
            $inCode = $library->version($code, '') !== null;
            if ($number !== null && in_array($number, $complete, true) && (! $inCode || count($complete) === 1)) {
                return new Identity(Certainty::Confirmed, $written, null, 0, $compared[$number]);
            }
            $newest = $versions[$complete[count($complete) - 1]];

            return new Identity(Certainty::Confirmed, $versions[$complete[0]], count($complete) > 1 ? $newest : null, 0, $compared[$complete[0]]);
        }
        $before = $releases['between'][Fingerprint::of($code)] ?? null;
        if ($before !== null) {
            return new Identity(Certainty::Between, $written ?? $versions[$before]);
        }
        if ($written !== null) {
            return $number === null || ! isset($compared[$number])
                ? new Identity(Certainty::Read, $written)
                : new Identity(Certainty::Different, $written, null, $compared[$number] - ($same[$number] ?? 0), $compared[$number]);
        }
        // Without a written version, at least half of the files must be known.
        $near = array_values(array_filter($best, fn (int $i): bool => $compared[$i] <= $same[$i] * 2));
        if ($near === []) {
            return new Identity(Certainty::Unknown);
        }
        $newest = $versions[$near[count($near) - 1]];

        return new Identity(Certainty::Different, $versions[$near[0]], count($near) > 1 ? $newest : null, $compared[$near[0]] - $same[$near[0]], $compared[$near[0]]);
    }

    /**
     * @param  array{versions: list<string>, files: array<string, array<string, string>>, between: array<string, int>}  $releases
     * @return array{array<int, int>, array<int, int>} for each release how many files are the same and how many could be compared
     */
    private static function compare(Library $library, string $file, string $code, array $releases): array
    {
        $same = [];
        $compared = [];
        $main = Fingerprint::of($code);
        foreach ($releases['files'] as $way => $signs) {
            $sign = null;
            if (in_array($way, $library->mainFiles, true)) {
                $sign = $main;
            } elseif (is_file($path = dirname($file)."/$way")) {
                $sign = Fingerprint::of((string) @file_get_contents($path));
            }
            if ($sign === null) {
                continue;
            }
            foreach ($signs as $known => $numbers) {
                foreach (self::numbers($numbers) as $number) {
                    $compared[$number] = ($compared[$number] ?? 0) + 1;
                    if ((string) $known === $sign) {
                        $same[$number] = ($same[$number] ?? 0) + 1;
                    }
                }
            }
        }

        return [$same, $compared];
    }

    /**
     * The place of a version in the list. A zero at the end makes no difference: 6.1 is 6.1.0.
     *
     * @param  list<string>  $versions
     */
    private static function number(array $versions, ?string $version): ?int
    {
        if ($version === null) {
            return null;
        }
        $number = array_search($version, $versions, true);
        if ($number === false) {
            $short = fn (string $version): ?string => preg_replace('/(\.0)+$/', '', $version);
            $number = array_search($short($version), array_map($short, $versions), true);
        }

        return $number === false ? null : $number;
    }

    /**
     * Reads "3-5,9" as 3, 4, 5 and 9.
     *
     * @return list<int>
     */
    private static function numbers(string $ranges): array
    {
        $numbers = [];
        foreach (explode(',', $ranges) as $range) {
            $ends = explode('-', $range);
            array_push($numbers, ...range((int) $ends[0], (int) ($ends[1] ?? $ends[0])));
        }

        return $numbers;
    }

    /** @return array{versions: list<string>, files: array<string, array<string, string>>, between: array<string, int>} */
    public static function load(string $package): array
    {
        if (! isset(self::$loaded[$package])) {
            $json = (string) file_get_contents(__DIR__.'/../data/'.str_replace('/', '-', $package).'.json');
            /** @var array{versions: list<string>, files: array<string, array<string, string>>, between: array<string, int>} $data */
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            self::$loaded[$package] = $data;
        }

        return self::$loaded[$package];
    }
}
