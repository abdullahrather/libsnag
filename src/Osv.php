<?php

declare(strict_types=1);

namespace Libsnag;

use Closure;
use Composer\CaBundle\CaBundle;
use RuntimeException;

/** Asks the public OSV database (https://osv.dev). Only the library's name and version are sent. */
final class Osv
{
    private const string URL = 'https://api.osv.dev/v1/query';

    /** @var Closure(string): string */
    private readonly Closure $post;

    /** @var array<string, list<Vulnerability>> */
    private array $known = [];

    /** @param (Closure(string): string)|null $post sends a question and returns the answer */
    public function __construct(?Closure $post = null)
    {
        $this->post = $post ?? self::post(...);
    }

    /**
     * @return list<Vulnerability> the worst first
     *
     * @throws RuntimeException when the database gives no usable answer
     */
    public function vulnerabilities(string $package, string $version): array
    {
        return $this->known["$package $version"] ??= $this->ask($package, $version);
    }

    /** @return list<Vulnerability> */
    private function ask(string $package, string $version): array
    {
        $question = ['version' => $version, 'package' => ['name' => $package, 'ecosystem' => 'Packagist']];
        $found = [];
        do {
            $answer = json_decode(($this->post)(json_encode($question, JSON_THROW_ON_ERROR)), true);
            if (! is_array($answer)) {
                throw new RuntimeException('OSV sent an answer that is not JSON.');
            }
            foreach (is_array($answer['vulns'] ?? null) ? $answer['vulns'] : [] as $entry) {
                if (is_array($entry)) {
                    $found[] = self::vulnerability($entry, $package, $version);
                }
            }
            $question['page_token'] = $answer['next_page_token'] ?? '';
        } while (is_string($question['page_token']) && $question['page_token'] !== '');

        usort($found, fn (Vulnerability $a, Vulnerability $b): int => [$b->rank(), $b->id] <=> [$a->rank(), $a->id]);

        return $found;
    }

    /** @param array<mixed> $entry */
    private static function vulnerability(array $entry, string $package, string $version): Vulnerability
    {
        $id = self::text($entry['id'] ?? null);
        foreach (is_array($entry['aliases'] ?? null) ? $entry['aliases'] : [] as $alias) {
            if (is_string($alias) && str_starts_with($alias, 'CVE-')) {
                $id = $alias;
                break;
            }
        }
        $details = $entry['database_specific'] ?? null;
        $severity = strtolower(self::text(is_array($details) ? $details['severity'] ?? null : null));
        $summary = self::text($entry['summary'] ?? null);
        if ($summary === '') {
            $summary = strtok(self::text($entry['details'] ?? null), "\n") ?: '';
        }

        return new Vulnerability(
            $id,
            in_array($severity, Vulnerability::SEVERITIES, true) ? $severity : 'unknown',
            $summary,
            self::fixedIn($entry, $package, $version),
        );
    }

    /**
     * An entry can name a fix for each line of versions, such as 5.2.28 and 6.0.6. The next one is the smallest update.
     *
     * @param  array<mixed>  $entry
     */
    private static function fixedIn(array $entry, string $package, string $version): ?string
    {
        $next = null;
        foreach (is_array($entry['affected'] ?? null) ? $entry['affected'] : [] as $affected) {
            if (! is_array($affected) || ! is_array($affected['package'] ?? null)
                || strtolower(self::text($affected['package']['name'] ?? null)) !== $package) {
                continue;
            }
            array_walk_recursive($affected, function (mixed $value, int|string $key) use (&$next, $version): void {
                if ($key === 'fixed' && is_string($value) && version_compare($value, $version, '>')
                    && ($next === null || version_compare($value, $next, '<'))) {
                    $next = $value;
                }
            });
        }

        return $next;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private static function post(string $body): string
    {
        $answer = @file_get_contents(self::URL, context: stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => ['Content-Type: application/json', 'User-Agent: libsnag'],
                'content' => $body,
                'timeout' => 20,
            ],
            'ssl' => is_dir($ca = CaBundle::getSystemCaRootBundlePath()) ? ['capath' => $ca] : ['cafile' => $ca],
        ]));
        if ($answer === false) {
            throw new RuntimeException('OSV could not be reached: '.(error_get_last()['message'] ?? 'no reason given'));
        }

        return $answer;
    }
}
