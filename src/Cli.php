<?php

declare(strict_types=1);

namespace Libsnag;

use Composer\InstalledVersions;

final readonly class Cli
{
    private const string HELP = <<<'TEXT'
        Finds PHP libraries that were copied into a project by hand and have known security holes.

        Usage: libsnag [folder]

          folder         the project to look at (default: the current folder)
          -h, --help     show this help
          -V, --version  show the version

        Exit code: 0 nothing found, 1 known holes found, 2 something could not be checked.

        Only the names and versions of libraries are sent to the public database osv.dev.

        TEXT;

    /**
     * @param  resource  $out
     * @param  resource  $err
     */
    public function __construct(private mixed $out, private mixed $err, private Osv $osv = new Osv, private bool $colours = false) {}

    /** @param list<string> $arguments */
    public function run(array $arguments): int
    {
        $folder = null;
        foreach ($arguments as $argument) {
            if ($argument === '-h' || $argument === '--help') {
                fwrite($this->out, self::HELP);

                return 0;
            }
            if ($argument === '-V' || $argument === '--version') {
                fwrite($this->out, 'libsnag '.InstalledVersions::getPrettyVersion('abdullahrather/libsnag')."\n");

                return 0;
            }
            if ($folder !== null || str_starts_with($argument, '-')) {
                return $this->fail("I don't know \"$argument\". See libsnag --help.");
            }
            $folder = $argument;
        }
        $folder ??= '.';
        if (! is_dir($folder)) {
            return $this->fail("There is no folder \"$folder\".");
        }

        $report = Report::of(Scanner::scan($folder), $this->osv);
        fwrite($this->out, $report->text($this->colours));
        foreach ($report->errors as $error) {
            $this->fail($error);
        }

        return $report->errors !== [] ? 2 : ($report->holes() > 0 ? 1 : 0);
    }

    private function fail(string $message): int
    {
        fwrite($this->err, Report::plain($message)."\n");

        return 2;
    }
}
