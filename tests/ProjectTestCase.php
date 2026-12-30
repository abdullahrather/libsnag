<?php

declare(strict_types=1);

namespace Libsnag\Tests;

use Libsnag\Copy;
use Libsnag\Scanner;
use Libsnag\ScanResult;
use PHPUnit\Framework\TestCase;

/** Gives each test an empty project folder. */
abstract class ProjectTestCase extends TestCase
{
    protected string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir().'/libsnag-'.bin2hex(random_bytes(6));
        mkdir($this->project);
    }

    protected function tearDown(): void
    {
        self::delete($this->project);
    }

    protected function write(string $file, string $text): void
    {
        $path = "$this->project/$file";
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), recursive: true);
        }
        file_put_contents($path, $text);
    }

    protected function scan(): ScanResult
    {
        return Scanner::scan($this->project);
    }

    /** @return list<string> such as "phpmailer/phpmailer 5.2.7" */
    protected function found(): array
    {
        return array_map(fn (Copy $copy): string => $copy->library->package.' '.($copy->version ?? '?'), $this->scan()->copies);
    }

    private static function delete(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            // Windows removes a link to a folder like a folder.
            PHP_OS_FAMILY === 'Windows' && is_dir($path) ? rmdir($path) : unlink($path);

            return;
        }
        foreach (array_diff((array) scandir($path), ['.', '..']) as $entry) {
            self::delete("$path/$entry");
        }
        rmdir($path);
    }
}
