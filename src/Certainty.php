<?php

declare(strict_types=1);

namespace Libsnag;

/** How sure the version of a copy is. */
enum Certainty
{
    /** The files are those of the release. */
    case Confirmed;

    /** The main file was never released like this, but is in the history of the library: taken between two releases. */
    case Between;

    /** Files differ from the release: the copy was changed by hand, or it is a mix of releases. */
    case Different;

    /** The version is written in the copy, but there is no such release to compare with. */
    case Read;

    case Unknown;
}
