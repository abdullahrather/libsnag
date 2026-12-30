<?php

declare(strict_types=1);

namespace Libsnag;

final readonly class ScanResult
{
    /**
     * @param  list<Copy>  $copies
     * @param  int  $managed  libraries left out because Composer installed them
     * @param  int  $files  number of PHP files looked at
     * @param  list<string>  $unreadable  folders and files that could not be read
     */
    public function __construct(
        public array $copies,
        public int $managed,
        public int $files,
        public array $unreadable,
    ) {}
}
