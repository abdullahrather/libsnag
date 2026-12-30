<?php

declare(strict_types=1);

namespace Libsnag;

use Composer\InstalledVersions;

final readonly class Cli
{
    private const string HELP = <<<'TEXT'
        Finds PHP libraries that were copied into a project by hand.

        Usage: libsnag [folder]

          folder         the project to look at (default: the current folder)
          -h, --help     show this help
          -V, --version  show the version

        TEXT;

    /**
     * @param  resource  $out
     * @param  resource  $err
     */
    public function __construct(private mixed $out, private mixed $err) {}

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

        $result = Scanner::scan($folder);
        foreach ($result->copies as $copy) {
            fwrite($this->out, self::plain(sprintf("%s %s  %s\n", $copy->library->name, $copy->version ?? '(version unknown)', $copy->file)));
        }
        fwrite($this->out, sprintf("%d copied libraries in %d PHP files, %d more managed by Composer.\n", count($result->copies), $result->files, $result->managed));
        if ($result->unreadable !== []) {
            return $this->fail('Could not read: '.implode(', ', $result->unreadable));
        }

        return 0;
    }

    private function fail(string $message): int
    {
        fwrite($this->err, self::plain("$message\n"));

        return 2;
    }

    /** File names come from the project, so they must not be able to control the terminal. */
    private static function plain(string $text): string
    {
        return (string) preg_replace('/[^\P{C}\n]/u', '?', mb_scrub($text));
    }
}
