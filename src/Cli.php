<?php

declare(strict_types=1);

namespace Libsnag;

use Composer\InstalledVersions;
use RuntimeException;

final readonly class Cli
{
    private const string HELP = <<<'TEXT'
        Finds PHP libraries that were copied into a project by hand and have known security holes.

        Usage: libsnag [--format=text|json|sarif] [folder]

          folder         the project to look at (default: the current folder)
          --format       text to read (default), json as data, or sarif for GitHub's Security tab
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
        $format = 'text';
        $onlyFolder = false;
        foreach ($arguments as $argument) {
            if ($argument === '--' && ! $onlyFolder) {
                $onlyFolder = true;

                continue;
            }
            if ($onlyFolder && $folder === null) {
                $folder = $argument;

                continue;
            }
            if ($argument === '-h' || $argument === '--help') {
                fwrite($this->out, self::HELP);

                return 0;
            }
            if ($argument === '-V' || $argument === '--version') {
                fwrite($this->out, 'libsnag '.self::version()."\n");

                return 0;
            }
            if (preg_match('/^--format=(text|json|sarif)$/', $argument, $match) === 1) {
                $format = $match[1];

                continue;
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

        try {
            $exceptions = Exceptions::in($folder);
        } catch (RuntimeException $e) {
            return $this->fail($e->getMessage());
        }
        $report = Report::of(Scanner::scan($folder), $this->osv, $exceptions);
        fwrite($this->out, match ($format) {
            'json' => Export::json($report),
            'sarif' => Export::sarif($report, $folder, self::version()),
            default => $report->text($this->colours),
        });
        foreach ($report->errors as $error) {
            $this->fail($error);
        }

        return $report->errors !== [] ? 2 : ($report->holes() > 0 ? 1 : 0);
    }

    private static function version(): string
    {
        return ltrim((string) InstalledVersions::getPrettyVersion('abdullahrather/libsnag'), 'v');
    }

    private function fail(string $message): int
    {
        fwrite($this->err, Report::plain($message)."\n");

        return 2;
    }
}
