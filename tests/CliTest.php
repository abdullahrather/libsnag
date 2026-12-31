<?php

declare(strict_types=1);

namespace Libsnag\Tests;

use Libsnag\Cli;
use Libsnag\Osv;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class CliTest extends ProjectTestCase
{
    private const string HOLE = '{"vulns":[{"id":"GHSA-1","aliases":["CVE-2016-1"],"summary":"Remote code execution","database_specific":{"severity":"CRITICAL"},"affected":[{"package":{"name":"phpmailer/phpmailer"},"ranges":[{"events":[{"introduced":"0"},{"fixed":"5.2.18"}]}]}]}]}';

    private string $answer = '{}';

    /** @return array{int, string, string} exit code, output, errors */
    private function run_cli(string ...$arguments): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        self::assertIsResource($out);
        self::assertIsResource($err);
        $code = (new Cli($out, $err, new Osv(fn (): string => $this->answer !== '' ? $this->answer : throw new RuntimeException('No network.'))))->run(array_values($arguments));

        return [$code, (string) stream_get_contents($out, offset: 0), (string) stream_get_contents($err, offset: 0)];
    }

    private function add_mailer(string $file, string $version = '5.2.7'): void
    {
        $this->write($file, "<?php\nclass PHPMailer {\n  public \$Version = '$version';\n  public function addAddress(\$a) {}\n}");
    }

    public function test_known_holes_lead_to_exit_code_1(): void
    {
        $this->add_mailer('lib/m.php');
        $this->add_mailer('old/m.php');
        $this->answer = self::HOLE;

        [$code, $out, $err] = $this->run_cli($this->project);

        self::assertSame(1, $code);
        self::assertSame(<<<'TEXT'
            PHPMailer 5.2.7  1 known hole
              lib/m.php  (1 of 1 files differ from the release)
              old/m.php  (1 of 1 files differ from the release)
                critical  CVE-2016-1           Remote code execution                                         fixed in 5.2.18
              Update to 5.2.18 or newer

            2 copied libraries with 1 known hole in 2 PHP files.

            TEXT, $out);
        self::assertSame('', $err);
    }

    public function test_a_library_without_known_holes_is_fine(): void
    {
        $this->add_mailer('lib/m.php', '7.0.0');

        [$code, $out] = $this->run_cli($this->project);

        self::assertSame(0, $code);
        self::assertStringContainsString('PHPMailer 7.0.0  no known holes', $out);
    }

    public function test_an_unknown_version_is_said_openly(): void
    {
        $this->add_mailer('lib/m.php', 'x');
        $this->answer = self::HOLE;

        [$code, $out] = $this->run_cli($this->project);

        self::assertSame(0, $code);
        self::assertStringContainsString('PHPMailer (version unknown)  no version found', $out);
    }

    public function test_without_the_database_it_never_says_all_is_well(): void
    {
        $this->add_mailer('lib/m.php');
        $this->answer = '';

        [$code, $out, $err] = $this->run_cli($this->project);

        self::assertSame(2, $code);
        self::assertStringContainsString('PHPMailer 5.2.7  not looked up', $out);
        self::assertStringContainsString('1 could not be looked up.', $out);
        self::assertStringContainsString('No network.', $err);
    }

    public function test_json(): void
    {
        $this->add_mailer('lib/m.php');
        $this->answer = self::HOLE;

        [$code, $out] = $this->run_cli('--format=json', $this->project);

        self::assertSame(1, $code);
        self::assertSame([
            'libraries' => [[
                'package' => 'phpmailer/phpmailer',
                'name' => 'PHPMailer',
                'version' => '5.2.7',
                'newestVersion' => null,
                'copies' => [['file' => 'lib/m.php', 'certainty' => 'different', 'explanation' => '1 of 1 files differ from the release']],
                'holes' => [['id' => 'CVE-2016-1', 'severity' => 'critical', 'summary' => 'Remote code execution', 'fixedIn' => '5.2.18']],
                'updateTo' => '5.2.18',
            ]],
            'phpFiles' => 1,
            'managedByComposer' => 0,
            'errors' => [],
        ], json_decode($out, true));
    }

    #[DataProvider('folders')]
    public function test_sarif_names_files_from_the_current_folder(string $here, string $folder, string $expected): void
    {
        $this->add_mailer('repo/lib/m.php');
        $this->write('repo/docs/x.txt', '');
        $this->answer = self::HOLE;
        $before = (string) getcwd();
        chdir("$this->project/$here");

        try {
            $out = $this->run_cli('--format=sarif', str_replace('PROJECT', $this->project, $folder))[1];
        } finally {
            chdir($before);
        }

        self::assertStringContainsString('"uri": "'.$expected.'"', $out);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function folders(): iterable
    {
        yield 'the current folder' => ['repo', '.', 'lib/m.php'];
        yield 'a folder in it' => ['repo', './lib/', 'lib/m.php'];
        yield 'an absolute path' => ['repo', 'PROJECT/repo', 'lib/m.php'];
        yield 'an absolute path to a folder in it' => ['repo', 'PROJECT/repo/lib', 'lib/m.php'];
        yield 'a way over the parent folder' => ['repo/docs', '../../repo', 'lib/m.php'];
        yield 'a folder outside' => ['repo/docs', '../lib', 'm.php'];
    }

    public function test_sarif_for_github(): void
    {
        $this->add_mailer('lib/m 1.php');
        $this->add_mailer('old/m.php');
        $this->answer = self::HOLE;
        $before = (string) getcwd();
        chdir(dirname($this->project));

        try {
            [$code, $out] = $this->run_cli('--format=sarif', './'.basename($this->project).'/');
        } finally {
            chdir($before);
        }

        self::assertSame(1, $code);
        /** @var array{runs: list<array{tool: array{driver: array{rules: list<array<string, mixed>>}}, results: list<array{ruleId: string, level: string, message: array{text: string}, locations: list<array<string, array<string, array<string, mixed>>>>}>}>} $sarif */
        $sarif = json_decode($out, true);
        [$run] = $sarif['runs'];
        self::assertSame(['CVE-2016-1'], array_column($run['tool']['driver']['rules'], 'id'));
        self::assertSame(['tags' => ['security'], 'security-severity' => '9.5'], $run['tool']['driver']['rules'][0]['properties'] ?? null);
        self::assertCount(2, $run['results']);
        self::assertSame('error', $run['results'][0]['level']);
        self::assertSame('This is a copy of PHPMailer 5.2.7 (1 of 1 files differ from the release) with a known hole: Remote code execution. It is fixed in 5.2.18.', $run['results'][0]['message']['text']);
        self::assertSame(basename($this->project).'/lib/m%201.php', $run['results'][0]['locations'][0]['physicalLocation']['artifactLocation']['uri']);
    }

    public function test_sarif_says_what_could_not_be_checked(): void
    {
        $this->add_mailer('lib/m.php');
        $this->answer = '';

        [$code, $out] = $this->run_cli('--format=sarif', $this->project);

        self::assertSame(2, $code);
        self::assertStringContainsString('"executionSuccessful": false', $out);
        self::assertStringContainsString('No network.', $out);
    }

    public function test_an_empty_project(): void
    {
        self::assertSame([0, "No copied libraries that libsnag knows in 0 PHP files.\n", ''], $this->run_cli($this->project));
    }

    public function test_file_names_cannot_control_the_terminal(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Windows does not allow such file names.');
        }
        $this->add_mailer("a\e[2Jb.php");

        self::assertStringContainsString('a?[2Jb.php', $this->run_cli($this->project)[1]);
    }

    public function test_says_what_is_wrong_with_the_command(): void
    {
        self::assertSame(2, $this->run_cli("$this->project/missing")[0]);
        self::assertStringContainsString('There is no folder', $this->run_cli("$this->project/missing")[2]);
        self::assertStringContainsString('--format=xml', $this->run_cli('--format=xml')[2]);
        self::assertStringContainsString('--what', $this->run_cli('--what')[2]);
        self::assertSame(2, $this->run_cli($this->project, $this->project)[0]);
    }

    public function test_help_and_version(): void
    {
        self::assertStringContainsString('Usage: libsnag', $this->run_cli('--help')[1]);
        self::assertStringStartsWith('libsnag ', $this->run_cli('--version')[1]);
    }
}
