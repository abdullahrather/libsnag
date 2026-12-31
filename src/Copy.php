<?php

declare(strict_types=1);

namespace Libsnag;

/** A library found in the project. */
final readonly class Copy
{
    /** @param string $file its main file, seen from the project folder */
    public function __construct(
        public Library $library,
        public string $file,
        public Identity $identity,
    ) {}
}
