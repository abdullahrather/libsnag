<?php

declare(strict_types=1);

namespace Libsnag\Tests;

use Libsnag\Osv;
use Libsnag\Vulnerability;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OsvTest extends TestCase
{
    /**
     * @param  list<array<string, mixed>>  $entries
     * @return list<Vulnerability>
     */
    private static function answer(array $entries, string $version = '5.2.7'): array
    {
        $osv = new Osv(fn (): string => json_encode(['vulns' => $entries], JSON_THROW_ON_ERROR));

        return $osv->vulnerabilities('a/b', $version);
    }

    /**
     * @param  list<array<string, string>>  $events
     * @return array<string, mixed>
     */
    private static function entry(string $id, array $events, string $severity = 'HIGH', string $package = 'a/b'): array
    {
        return ['id' => $id, 'summary' => "About $id", 'database_specific' => ['severity' => $severity],
            'affected' => [['package' => ['name' => $package], 'ranges' => [['type' => 'ECOSYSTEM', 'events' => $events]]]]];
    }

    public function test_sends_only_the_name_and_the_version(): void
    {
        $sent = [];
        $osv = new Osv(function (string $body) use (&$sent): string {
            $sent[] = $body;

            return '{}';
        });

        self::assertSame([], $osv->vulnerabilities('a/b', '1.0'));
        $osv->vulnerabilities('a/b', '1.0');

        self::assertSame(['{"version":"1.0","package":{"name":"a\/b","ecosystem":"Packagist"}}'], $sent);
    }

    public function test_names_the_next_version_with_a_fix(): void
    {
        $events = [['introduced' => '5.0.0'], ['fixed' => '5.2.27'], ['introduced' => '6.0.0'], ['fixed' => '6.0.6']];

        self::assertSame('5.2.27', self::answer([self::entry('A', $events)])[0]->fixedIn);
        self::assertSame('6.0.6', self::answer([self::entry('A', $events)], '6.0.1')[0]->fixedIn);
        self::assertNull(self::answer([self::entry('A', [['introduced' => '0']])])[0]->fixedIn);
        self::assertNull(self::answer([self::entry('A', $events, package: 'another/package')])[0]->fixedIn);
    }

    public function test_puts_the_worst_first(): void
    {
        $found = self::answer([self::entry('A', [], 'LOW'), self::entry('B', [], 'CRITICAL'), self::entry('C', [], 'new word'), self::entry('D', [], 'MODERATE')]);

        self::assertSame(['B critical', 'D moderate', 'A low', 'C unknown'], array_map(fn (Vulnerability $v): string => "$v->id $v->severity", $found));
    }

    public function test_reads_all_pages(): void
    {
        $osv = new Osv(fn (string $body): string => str_contains($body, '"page_token":"next"')
            ? '{"vulns":[{"id":"B"}]}'
            : '{"vulns":[{"id":"A"}],"next_page_token":"next"}');

        self::assertCount(2, $osv->vulnerabilities('a/b', '1.0'));
    }

    public function test_an_answer_that_makes_no_sense_is_an_error(): void
    {
        $this->expectException(RuntimeException::class);

        (new Osv(fn (): string => '<html>Bad gateway</html>'))->vulnerabilities('a/b', '1.0');
    }
}
