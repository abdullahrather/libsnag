<?php

declare(strict_types=1);

namespace Libsnag;

/** One library in one version, with all places where it lies. */
final readonly class Finding
{
    /**
     * @param  non-empty-list<Copy>  $copies
     * @param  list<Vulnerability>|null  $holes  the worst first; null if they could not be looked up
     * @param  array<string, string>  $ignored  hole => why it doesn't matter in these copies
     */
    public function __construct(
        public array $copies,
        public ?array $holes,
        public array $ignored = [],
    ) {}

    public function name(): string
    {
        return $this->copies[0]->library->name.' '.$this->copies[0]->identity->label();
    }

    /** The first version in which all holes are closed, null if there is nothing to close or not all have a fix. */
    public function update(): ?string
    {
        $update = null;
        foreach ($this->holes ?? [] as $hole) {
            if ($hole->fixedIn === null) {
                return null;
            }
            if ($update === null || version_compare($hole->fixedIn, $update, '>')) {
                $update = $hole->fixedIn;
            }
        }

        return $update;
    }

    /** @return array{int, int, int} the worst hole, the number of holes, and unknown versions before clean ones */
    public function order(): array
    {
        return [($this->holes[0] ?? null)?->rank() ?? -1, count($this->holes ?? []), $this->holes === null ? 1 : 0];
    }
}
