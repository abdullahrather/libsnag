<?php

declare(strict_types=1);

namespace Libsnag;

/** The report as data for other programs. */
final class Export
{
    // GitHub sorts by these numbers: above 9.0 is critical, from 7.0 high, from 4.0 medium.
    private const array SCORES = ['critical' => '9.5', 'high' => '8.0', 'moderate' => '5.5', 'low' => '2.0'];

    private const array LEVELS = ['critical' => 'error', 'high' => 'error', 'low' => 'note'];

    public static function json(Report $report): string
    {
        return self::encode([
            'libraries' => array_map(fn (Finding $finding): array => [
                'package' => $finding->copies[0]->library->package,
                'name' => $finding->copies[0]->library->name,
                'version' => $finding->copies[0]->identity->version,
                'newestVersion' => $finding->copies[0]->identity->newest,
                'copies' => array_map(fn (Copy $copy): array => [
                    'file' => $copy->file,
                    'certainty' => strtolower($copy->identity->certainty->name),
                    'explanation' => $copy->identity->explanation(),
                ], $finding->copies),
                'holes' => $finding->holes,
                'ignored' => (object) $finding->ignored,
                'updateTo' => $finding->update(),
            ], $report->findings),
            'phpFiles' => $report->scan->files,
            'managedByComposer' => $report->scan->managed,
            'unusedExceptions' => $report->unused,
            'errors' => $report->errors,
        ]);
    }

    /**
     * SARIF is what GitHub reads for its Security tab.
     *
     * @param  string  $folder  the folder that was looked at, as it was given
     */
    public static function sarif(Report $report, string $folder, string $version): string
    {
        // GitHub needs the way from the top of the repository, where the tool is started.
        $folder = self::fromHere($folder);
        $rules = [];
        $results = [];
        foreach ($report->findings as $finding) {
            foreach ($finding->holes ?? [] as $hole) {
                $rules[$hole->id] ??= [
                    'id' => $hole->id,
                    'shortDescription' => ['text' => $hole->summary],
                    'helpUri' => 'https://osv.dev/vulnerability/'.rawurlencode($hole->id),
                    'properties' => ['tags' => ['security']] + (isset(self::SCORES[$hole->severity]) ? ['security-severity' => self::SCORES[$hole->severity]] : []),
                ];
                foreach ($finding->copies as $copy) {
                    $explanation = $copy->identity->explanation();
                    $results[] = [
                        'ruleId' => $hole->id,
                        'level' => self::LEVELS[$hole->severity] ?? 'warning',
                        'message' => ['text' => 'This is a copy of '.$finding->name()." ($explanation) with a known hole: ".rtrim($hole->summary, '. ').'. '
                            .($hole->fixedIn === null ? 'No release without it is known.' : "It is fixed in $hole->fixedIn.")],
                        'locations' => [['physicalLocation' => [
                            'artifactLocation' => ['uri' => implode('/', array_map(rawurlencode(...), explode('/', ltrim("$folder/$copy->file", '/'))))],
                            'region' => ['startLine' => 1],
                        ]]],
                    ];
                }
            }
        }

        return self::encode([
            '$schema' => 'https://json.schemastore.org/sarif-2.1.0.json',
            'version' => '2.1.0',
            'runs' => [[
                'tool' => ['driver' => [
                    'name' => 'libsnag',
                    'version' => $version,
                    'informationUri' => 'https://github.com/abdullahrather/libsnag',
                    'rules' => array_values($rules),
                ]],
                'invocations' => [[
                    'executionSuccessful' => $report->errors === [],
                    'toolExecutionNotifications' => array_map(fn (string $error): array => ['level' => 'error', 'message' => ['text' => $error]], $report->errors),
                ]],
                'results' => $results,
            ]],
        ]);
    }

    /** The way from the current folder, "" if the folder lies outside of it: then the paths start in the folder itself. */
    private static function fromHere(string $folder): string
    {
        $here = rtrim(str_replace('\\', '/', (string) realpath('.')), '/').'/';
        $folder = rtrim(str_replace('\\', '/', (string) realpath($folder)), '/').'/';

        return str_starts_with($folder, $here) ? substr($folder, strlen($here), -1) : '';
    }

    /** @param array<string, mixed> $data */
    private static function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
    }
}
