<?php

declare(strict_types=1);

namespace Libsnag;

/** Which release a copy is. */
final readonly class Identity
{
    /**
     * @param  string|null  $version  the oldest one that fits, so that no hole is missed
     * @param  string|null  $newest  the newest one that fits, if there are several
     * @param  int  $changed  number of files that differ from the release
     * @param  int  $compared  number of files that were compared
     */
    public function __construct(
        public Certainty $certainty,
        public ?string $version = null,
        public ?string $newest = null,
        public int $changed = 0,
        public int $compared = 0,
    ) {}

    public function label(): string
    {
        return match (true) {
            $this->version === null => '(version unknown)',
            $this->newest !== null => "$this->version to $this->newest",
            default => $this->version,
        };
    }

    public function explanation(): string
    {
        return match ($this->certainty) {
            Certainty::Confirmed => 'same code as the release',
            Certainty::Between => 'taken between two releases, not a release itself',
            Certainty::Different => "$this->changed of $this->compared files differ from the release",
            Certainty::Read => 'version as written there, release not known',
            Certainty::Unknown => '',
        };
    }
}
