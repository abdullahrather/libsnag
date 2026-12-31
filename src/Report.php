<?php

declare(strict_types=1);

namespace Libsnag;

use RuntimeException;

/** What was found, together with the known holes, put into words. */
final readonly class Report
{
    private const array COLOURS = ['critical' => '1;31', 'high' => '31', 'moderate' => '33', 'low' => '36', 'unknown' => '0'];

    /**
     * @param  list<Finding>  $findings  the worst first
     * @param  list<string>  $errors  what could not be checked
     * @param  list<string>  $unused  exceptions that match nothing
     */
    private function __construct(public ScanResult $scan, public array $findings, public array $errors, public array $unused) {}

    public static function of(ScanResult $scan, Osv $osv, Exceptions $exceptions): self
    {
        $errors = array_map(fn (string $path): string => "Could not read: $path", $scan->unreadable);
        $groups = [];
        foreach ($scan->copies as $copy) {
            $groups[$copy->library->package.' '.$copy->identity->label()][] = $copy;
        }
        $findings = [];
        foreach ($groups as $copies) {
            $library = $copies[0]->library;
            $version = $copies[0]->identity->version;
            $holes = null;
            if ($version !== null) {
                try {
                    $holes = $osv->vulnerabilities($library->package, $version);
                } catch (RuntimeException $e) {
                    $errors[] = "Could not look up $library->name $version. ".$e->getMessage();
                }
            }
            // Copies of the same release stay together, unless a hole is settled in only some of them.
            $parts = [];
            foreach ($copies as $copy) {
                $ignored = [];
                foreach ($holes ?? [] as $hole) {
                    if (($reason = $exceptions->reason($hole->id, $copy->file)) !== null) {
                        $ignored[$hole->id] = $reason;
                    }
                }
                $parts[serialize($ignored)][] = $copy;
            }
            foreach ($parts as $key => $part) {
                /** @var array<string, string> $ignored */
                $ignored = unserialize($key, ['allowed_classes' => false]);
                $open = $holes === null ? null : array_values(array_filter($holes, fn (Vulnerability $hole): bool => ! isset($ignored[$hole->id])));
                $findings[] = new Finding($part, $open, $ignored);
            }
        }
        usort($findings, fn (Finding $a, Finding $b): int => $b->order() <=> $a->order());

        return new self($scan, $findings, $errors, $errors === [] ? $exceptions->unused() : []);
    }

    /** A library that is there several times in the same version counts once. */
    public function holes(): int
    {
        return array_sum(array_map(fn (Finding $finding): int => count($finding->holes ?? []), $this->findings));
    }

    public function text(bool $colours = false): string
    {
        $text = '';
        foreach ($this->findings as $finding) {
            $text .= $this->finding($finding, $colours)."\n";
        }

        return $text.$this->summary()."\n";
    }

    private function finding(Finding $finding, bool $colours): string
    {
        $paint = fn (string $code, string $text): string => $colours ? "\e[{$code}m$text\e[0m" : $text;
        $text = $paint('1', $finding->name()).'  '.match (true) {
            $finding->copies[0]->identity->version === null => 'no version found, so its holes could not be looked up',
            $finding->holes === null => 'not looked up',
            $finding->holes === [] => $finding->ignored === [] ? 'no known holes' : 'no open holes',
            default => self::count(count($finding->holes), 'known hole'),
        }."\n";
        foreach ($finding->copies as $copy) {
            $explanation = $copy->identity->explanation();
            $text .= '  '.self::plain($copy->file).($explanation === '' ? '' : $paint('2', "  ($explanation)"))."\n";
        }
        foreach ($finding->holes ?? [] as $hole) {
            $text .= sprintf(
                "    %s  %-19s  %s  %s\n",
                $paint(self::COLOURS[$hole->severity], sprintf('%-8s', $hole->severity)),
                self::plain($hole->id),
                mb_strimwidth(str_pad(self::plain($hole->summary), 60), 0, 60, '…'),
                $hole->fixedIn === null ? 'no fix known' : 'fixed in '.self::plain($hole->fixedIn),
            );
        }
        foreach ($finding->ignored as $hole => $reason) {
            $text .= $paint('2', '    ignored   '.sprintf('%-19s', self::plain($hole)).'  '.self::plain($reason))."\n";
        }
        if (($update = $finding->update()) !== null) {
            $text .= '  '.$paint('1', 'Update to '.self::plain($update).' or newer')."\n";
        }

        return $text;
    }

    private function summary(): string
    {
        $copies = count($this->scan->copies);
        $text = $copies === 0
            ? 'No copied libraries that libsnag knows'
            : self::count($copies, 'copied library', 'copied libraries').' with '.self::count($this->holes(), 'known hole');
        $text .= ' in '.self::count($this->scan->files, 'PHP file').'.';
        $open = count(array_filter($this->findings, fn (Finding $finding): bool => $finding->holes === null));
        if ($open > 0) {
            $text .= ' '.self::count($open, 'could', 'could').' not be looked up.';
        }
        $ignored = array_sum(array_map(fn (Finding $finding): int => count($finding->ignored), $this->findings));
        if ($ignored > 0) {
            $text .= ' '.self::count($ignored, 'hole is', 'holes are').' ignored.';
        }
        if ($this->scan->managed > 0) {
            $text .= ' '.self::count($this->scan->managed, 'more is', 'more are').' managed by Composer: check with "composer audit".';
        }

        foreach ($this->unused as $entry) {
            $text .= "\n".Exceptions::FILE.' ignores '.self::plain($entry).', which was not found. The entry can go.';
        }

        return $text;
    }

    private static function count(int $number, string $one, ?string $many = null): string
    {
        return number_format($number).' '.($number === 1 ? $one : $many ?? $one.'s');
    }

    /** File names and texts from outside must not be able to control the terminal. */
    public static function plain(string $text): string
    {
        return (string) preg_replace('/\p{C}/u', '?', mb_scrub($text));
    }
}
