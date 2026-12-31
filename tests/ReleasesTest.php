<?php

declare(strict_types=1);

namespace Libsnag\Tests;

use Libsnag\Certainty;
use Libsnag\Fingerprint;
use Libsnag\Identity;
use Libsnag\Libraries;
use Libsnag\Library;
use Libsnag\Releases;

/** The library here is made up: releases 1.0, 1.1, 1.2 and 1.3. In 1.1 only the helper changed, in 1.2 nothing did. */
final class ReleasesTest extends ProjectTestCase
{
    private const string MAIN = "<?php class Mail { function send() { return 'old'; } }";

    private const string NEW_MAIN = "<?php class Mail { function send() { return 'new'; } }";

    private const string BETWEEN = "<?php class Mail { function send() { return 'almost new'; } }";

    private const string HELPER = '<?php class Helper { public $a = 1; }';

    private const string NEW_HELPER = '<?php class Helper { public $a = 2; }';

    private function identify(string $main, ?string $helper, ?string $written = null): Identity
    {
        $this->write('lib/renamed.php', $main);
        if ($helper !== null) {
            $this->write('inc/helper.php', $helper);
        } elseif (is_file("$this->project/inc/helper.php")) {
            unlink("$this->project/inc/helper.php");
        }
        $releases = ['versions' => ['1.0', '1.1', '1.2', '1.3'], 'files' => [
            'mail.php' => [Fingerprint::of(self::MAIN) => '0-2', Fingerprint::of(self::NEW_MAIN) => '3'],
            '../inc/helper.php' => [Fingerprint::of(self::HELPER) => '0', Fingerprint::of(self::NEW_HELPER) => '1-3'],
        ], 'between' => [Fingerprint::of(self::BETWEEN) => 2]];

        return Releases::identify(new Library('a/mail', 'Mail', ['Mail'], ['mail.php']), "$this->project/lib/renamed.php", $main, $written, $releases);
    }

    public function test_the_files_tell_the_version(): void
    {
        self::assertEquals(new Identity(Certainty::Confirmed, '1.0', null, 0, 2), $this->identify(self::MAIN, self::HELPER));
        self::assertEquals(new Identity(Certainty::Confirmed, '1.3', null, 0, 2), $this->identify(self::NEW_MAIN, self::NEW_HELPER));
    }

    public function test_names_all_releases_that_fit(): void
    {
        self::assertSame('1.1 to 1.2', $this->identify(self::MAIN, self::NEW_HELPER)->label());
        self::assertSame('1.0 to 1.2', $this->identify(self::MAIN, null)->label());
    }

    public function test_the_written_version_decides_between_releases_that_fit(): void
    {
        self::assertSame('1.2', $this->identify(self::MAIN, self::NEW_HELPER, '1.2')->label());
    }

    public function test_a_number_in_code_that_did_not_change_decides_nothing(): void
    {
        $library = new Library('a/mail', 'Mail', ['Mail'], ['mail.php'], versions: ["VERSION = '{v}"]);
        $code = "<?php class Mail { const VERSION = '1.0'; }";
        $releases = ['versions' => ['1.0', '1.1'], 'files' => ['mail.php' => [Fingerprint::of($code) => '0-1']], 'between' => []];

        self::assertSame('1.0 to 1.1', Releases::identify($library, 'mail.php', $code, '1.0', $releases)->label());
    }

    public function test_the_files_count_more_than_a_wrong_written_version(): void
    {
        self::assertSame('1.3', $this->identify(self::NEW_MAIN, self::NEW_HELPER, '1.0')->label());
    }

    public function test_says_when_files_differ(): void
    {
        $identity = $this->identify("<?php class Mail { function send() { return 'mine'; } }", self::HELPER, '1.0');

        self::assertSame(Certainty::Different, $identity->certainty);
        self::assertSame('1.0', $identity->version);
        self::assertSame('1 of 2 files differ from the release', $identity->explanation());
    }

    public function test_a_copy_taken_between_two_releases(): void
    {
        self::assertEquals(new Identity(Certainty::Between, '1.2'), $this->identify(self::BETWEEN, self::NEW_HELPER));
        self::assertEquals(new Identity(Certainty::Between, '1.3'), $this->identify(self::BETWEEN, self::NEW_HELPER, '1.3'));
    }

    public function test_a_zero_at_the_end_makes_no_difference(): void
    {
        self::assertSame('1.2', $this->identify(self::MAIN, self::NEW_HELPER, '1.2.0')->label());
        self::assertSame(Certainty::Confirmed, $this->identify(self::MAIN, self::NEW_HELPER, '1.2.0')->certainty);
    }

    public function test_a_release_it_does_not_know(): void
    {
        self::assertSame(Certainty::Read, $this->identify('<?php class Mail { }', null, '2.0')->certainty);
        self::assertSame(Certainty::Unknown, $this->identify('<?php class Mail { }', null)->certainty);
    }

    public function test_there_are_releases_for_every_library(): void
    {
        foreach (Libraries::all() as $library) {
            $releases = Releases::load($library->package);
            self::assertGreaterThan(10, count($releases['versions']), $library->package);
            self::assertNotSame([], array_intersect($library->mainFiles, array_keys($releases['files'])), $library->package);
        }
    }
}
