# How sure it is of the version

libsnag compares the code of a copy with all releases of the library. Comments, spacing and namespaces don't count, so copies that went through an editor or a tool like PHP-Scoper are recognised too. Each file it lists says how the version was found:

| What it says | What it means |
|---|---|
| same code as the release | The files are those of the release. If several releases fit, all are named and the oldest one is looked up. |
| 3 of 41 files differ from the release | The version is written in the copy, but someone changed files, or it is a mix of releases. |
| taken between two releases | The code is in the library's history but was never released. The written version is looked up, or else the release before. |
| version as written there | There is no such release to compare with. |
| version unknown | Nothing fits, and libsnag doesn't guess. |

## Where a version comes from

libsnag knows short fingerprints of all releases: of the library's main file and the 40 files that change most often. They come from the original repositories, and a weekly job looks for new releases.

If a copy has no version written down, as with most copies of dompdf, the fingerprints alone find it. If the written version is wrong, the files count more.

## What it can't tell

Whether someone closed a hole by hand in the copy. It then says that files differ from the release, and you can [note down that the hole is closed](exceptions.md).
