<?php

declare(strict_types=1);

/*
 * Builds data/*.json: the fingerprints of all releases of the libraries, from their original repositories.
 *
 *   php tools/fingerprints.php <folder for the repositories> [package]
 *
 * Only the files that are needed are downloaded. A second run fetches only what is new.
 */

use Libsnag\Fingerprint;

require __DIR__.'/../vendor/autoload.php';

// Besides the main file, this many files that change most often between releases.
const FILES = 40;

// package => [repository, places of the main file in old and new releases]
const SOURCES = [
    'phpmailer/phpmailer' => ['PHPMailer/PHPMailer', ['src/PHPMailer.php', 'class.phpmailer.php']],
    'dompdf/dompdf' => ['dompdf/dompdf', ['src/Dompdf.php', 'include/dompdf.cls.php']],
    'tecnickcom/tcpdf' => ['tecnickcom/TCPDF', ['tcpdf.php']],
    'mpdf/mpdf' => ['mpdf/mpdf', ['src/Mpdf.php', 'mpdf.php']],
    'phpoffice/phpexcel' => ['PHPOffice/PHPExcel', ['Classes/PHPExcel.php']],
    'phpoffice/phpspreadsheet' => ['PHPOffice/PhpSpreadsheet', ['src/PhpSpreadsheet/Spreadsheet.php']],
    'smarty/smarty' => ['smarty-php/smarty', ['src/Smarty.php', 'libs/Smarty.class.php', 'distribution/libs/Smarty.class.php']],
    'setasign/fpdi' => ['Setasign/FPDI', ['src/Fpdi.php', 'fpdi.php']],
    'ezyang/htmlpurifier' => ['ezyang/htmlpurifier', ['library/HTMLPurifier.php']],
    'simplepie/simplepie' => ['simplepie/simplepie', ['src/SimplePie.php', 'library/SimplePie.php', 'simplepie.inc']],
    'swiftmailer/swiftmailer' => ['swiftmailer/swiftmailer', ['lib/classes/Swift.php']],
    'codeigniter/framework' => ['bcit-ci/CodeIgniter', ['system/core/CodeIgniter.php', 'system/codeigniter/CodeIgniter.php']],
    'codeigniter4/framework' => ['codeigniter4/framework', ['system/CodeIgniter.php']],
    'twig/twig' => ['twigphp/Twig', ['src/Environment.php', 'lib/Twig/Environment.php']],
    'guzzlehttp/guzzle' => ['guzzle/guzzle', ['src/ClientInterface.php']],
    'phpseclib/phpseclib' => ['phpseclib/phpseclib', ['phpseclib/Crypt/RSA.php']],
];

/** @param list<string> $command */
function git(string $repository, array $command, string $input = ''): string
{
    $process = proc_open(['git', '-C', $repository, ...$command], [['file', $in = tempnam(sys_get_temp_dir(), 'git'), 'r'], ['pipe', 'w']], $pipes);
    file_put_contents($in, $input);
    $out = stream_get_contents($pipes[1]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException('git '.implode(' ', $command).' failed');
    }
    unlink($in);

    return $out;
}

/** The version in the name of a tag, such as "v1.2.3" or "release_1_2_3". */
function version(string $tag): ?string
{
    return preg_match('/^\D*(\d+(?:[._]\d+)+(?:[-_.]?(?:alpha|beta|rc|pl|b|a)[-_.]?\d*)?)$/i', $tag, $match) === 1 ? str_replace('_', '.', $match[1]) : null;
}

/**
 * All states of the main file in the history, with the release before each of them.
 *
 * @param  list<string>  $places
 * @param  list<string>  $versions  all releases, the oldest first
 * @return array<string, string> object => version
 */
function states(string $repository, array $places, array $versions): array
{
    $states = [];
    $commit = '';
    foreach (explode("\n", git($repository, ['log', '--all', '--reverse', '--format=commit %H', '--raw', '--no-abbrev', '--no-renames', '--', ...$places])) as $line) {
        if (str_starts_with($line, 'commit ')) {
            $commit = substr($line, 7);
        } elseif (preg_match('/^:\d+ \d+ \w+ (\w+) [AM]\t/', $line, $match) === 1 && ! isset($states[$match[1]])) {
            $tag = trim((string) shell_exec('git -C '.escapeshellarg($repository)." describe --tags --abbrev=0 $commit 2>/dev/null"));
            $version = version($tag);
            if ($version === null) {
                // Older than the first tag: the release before the one it became part of.
                $later = array_map(version(...), explode("\n", trim(git($repository, ['tag', '--contains', $commit]))));
                $first = array_key_first(array_intersect($versions, $later));
                $version = $first === null ? null : $versions[$first - 1] ?? null;
            }
            if ($version !== null) {
                $states[$match[1]] = $version;
            }
        }
    }

    return $states;
}

/** The way from one folder to a file, such as "../lib/Cpdf.php". */
function way(string $folder, string $file): string
{
    $from = $folder === '.' ? [] : explode('/', $folder);
    $to = explode('/', $file);
    while ($from !== [] && count($to) > 1 && $from[0] === $to[0]) {
        array_shift($from);
        array_shift($to);
    }

    return str_repeat('../', count($from)).implode('/', $to);
}

function build(string $folder, string $package): void
{
    [$source, $places] = SOURCES[$package];
    $repository = $folder.'/'.str_replace('/', '__', $package);
    if (is_file($repository.'/HEAD')) {
        git($repository, ['fetch', '-q', '--tags', '--filter=blob:none', 'origin']);
    } else {
        is_dir($repository) || mkdir($repository, recursive: true);
        git($repository, ['clone', '-q', '--bare', '--filter=blob:none', "https://github.com/$source.git", '.']);
    }

    // version => [way from the main file => object]
    $releases = [];
    foreach (explode("\n", trim(git($repository, ['tag']))) as $tag) {
        $version = version($tag);
        if ($version === null) {
            continue;
        }
        $objects = [];
        foreach (explode("\0", trim(git($repository, ['ls-tree', '-r', '-z', $tag]), "\0")) as $line) {
            if (preg_match('/^100\d+ blob (\w+)\t(.+\.(?:php|inc))$/', $line, $entry) === 1) {
                $objects[$entry[2]] = $entry[1];
            }
        }
        foreach ($places as $place) {
            if (isset($objects[$place])) {
                foreach ($objects as $file => $object) {
                    if (preg_match('~(^|/)(tests?|docs?|examples?|demos?|samples?|fonts|build|vendor|benchmarks?|maintenance|\.[^/]+)/~i', $file) === 0) {
                        $releases[$version][way(dirname($place), $file)] = $object;
                    }
                }
                break;
            }
        }
    }
    uksort($releases, version_compare(...));
    $versions = array_map(strval(...), array_keys($releases));

    $changes = [];
    foreach ($releases as $files) {
        foreach ($files as $file => $object) {
            $changes[$file][$object] = true;
        }
    }
    $main = array_map(basename(...), $places);
    uksort($changes, fn (string $a, string $b): int => [in_array($b, $main, true), count($changes[$b]), $a] <=> [in_array($a, $main, true), count($changes[$a]), $b]);
    $changes = array_slice($changes, 0, FILES + count($places), true);

    $states = states($repository, $places, $versions);
    $wanted = array_keys(array_merge($states, ...array_values($changes)));
    git($repository, ['-c', 'fetch.negotiationAlgorithm=noop', 'fetch', '-q', 'origin', '--no-tags', '--no-write-fetch-head', '--filter=blob:none', '--stdin'], implode("\n", $wanted)."\n");

    $signs = [];
    $answer = git($repository, ['cat-file', '--batch'], implode("\n", $wanted)."\n");
    for ($at = 0; $at < strlen($answer);) {
        $end = strpos($answer, "\n", $at);
        [$object, , $size] = explode(' ', substr($answer, $at, $end - $at));
        $signs[$object] = Fingerprint::of(substr($answer, $end + 1, (int) $size));
        $at = $end + 1 + (int) $size + 1;
    }

    // States of the main file that are in no release.
    $between = [];
    foreach ($states as $object => $version) {
        $number = array_search($version, $versions, true);
        if ($number !== false) {
            $between[$signs[$object]] = min($number, $between[$signs[$object]] ?? $number);
        }
    }
    foreach ($releases as $files) {
        foreach (array_intersect_key($files, array_flip($main)) as $object) {
            unset($between[$signs[$object]]);
        }
    }
    ksort($between, SORT_STRING);

    $files = [];
    foreach (array_keys($changes) as $file) {
        $places = [];
        foreach ($versions as $number => $version) {
            if (isset($releases[$version][$file])) {
                $places[$signs[$releases[$version][$file]]][] = $number;
            }
        }
        // 3,4,5,9 becomes "3-5,9"
        $files[$file] = array_map(function (array $numbers): string {
            $ranges = [];
            foreach ($numbers as $number) {
                $last = array_key_last($ranges);
                if ($last !== null && $ranges[$last][1] === $number - 1) {
                    $ranges[$last][1] = $number;
                } else {
                    $ranges[] = [$number, $number];
                }
            }

            return implode(',', array_map(fn (array $range): string => $range[0] === $range[1] ? (string) $range[0] : "$range[0]-$range[1]", $ranges));
        }, $places);
    }
    ksort($files);
    $json = json_encode(['versions' => $versions, 'files' => $files, 'between' => (object) $between], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    file_put_contents(__DIR__.'/../data/'.str_replace('/', '-', $package).'.json', preg_replace('/^( +)/m', '', $json)."\n");
    printf("%s: %d releases, %s to %s, %d files, %d states between releases, %d KB\n", $package, count($versions), $versions[0] ?? '-', end($versions), count($files), count($between), strlen($json) / 1024);
}

foreach (isset($argv[2]) ? [$argv[2]] : array_keys(SOURCES) as $package) {
    build($argv[1], $package);
}
