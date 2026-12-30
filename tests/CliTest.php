<?php

declare(strict_types=1);

namespace Libsnag\Tests;

use Libsnag\Cli;

final class CliTest extends ProjectTestCase
{
    /** @return array{int, string, string} exit code, output, errors */
    private function run_cli(string ...$arguments): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        self::assertIsResource($out);
        self::assertIsResource($err);
        $code = (new Cli($out, $err))->run(array_values($arguments));

        return [$code, (string) stream_get_contents($out, offset: 0), (string) stream_get_contents($err, offset: 0)];
    }

    public function test_lists_the_copies(): void
    {
        $this->write('lib/m.php', "<?php\nclass PHPMailer {\n  public \$Version = '5.2.7';\n  public function addAddress(\$a) {}\n}");

        [$code, $out, $err] = $this->run_cli($this->project);

        self::assertSame(0, $code);
        self::assertStringContainsString('PHPMailer 5.2.7  lib/m.php', $out);
        self::assertSame('', $err);
    }

    public function test_file_names_cannot_control_the_terminal(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Windows does not allow such file names.');
        }
        $this->write("a\e[2Jb.php", "<?php\nclass PHPMailer {\n  public \$Version = '5.2.7';\n  public function addAddress(\$a) {}\n}");

        self::assertStringContainsString('a?[2Jb.php', $this->run_cli($this->project)[1]);
    }

    public function test_says_what_is_wrong_with_the_command(): void
    {
        self::assertSame(2, $this->run_cli("$this->project/missing")[0]);
        self::assertStringContainsString('There is no folder', $this->run_cli("$this->project/missing")[2]);
        self::assertStringContainsString('--what', $this->run_cli('--what')[2]);
        self::assertSame(2, $this->run_cli($this->project, $this->project)[0]);
    }

    public function test_help_and_version(): void
    {
        self::assertStringContainsString('Usage: libsnag', $this->run_cli('--help')[1]);
        self::assertStringStartsWith('libsnag ', $this->run_cli('--version')[1]);
    }
}
