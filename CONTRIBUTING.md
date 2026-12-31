# Contributing

Thanks for looking at libsnag. Reports, ideas and pull requests are welcome.

## Issues

The most useful report is a copy where libsnag is wrong: it missed a library, named the wrong version, or reports something that is none. Use the matching form and add the first lines of the file. Please don't name someone else's project that has an open security hole.

Security problems in libsnag itself don't belong in an issue. Follow [SECURITY.md](SECURITY.md).

## Running it

You need PHP 8.3 or newer and Composer.

```bash
composer install
composer check
bin/libsnag path/to/project
```

## Pull requests

1. Open an issue first for anything bigger than a small fix, so we can agree on the approach.
2. Branch from `main`, named `feat/…`, `fix/…` or `docs/…`, and keep the change to one thing.
3. A new library goes into `src/Libraries.php`. It needs two kinds of tests in `tests/LibrariesTest.php`: an example it must find, with its version, and a similar class it must leave alone. A fix comes with a test that fails without it.
4. The new library also needs its fingerprints: add it to `SOURCES` in `tools/fingerprints.php` and run `php tools/fingerprints.php <folder for the downloads> vendor/package`. The files in `data/` are never edited by hand.
5. Write the examples yourself, as short as possible. Don't add files of the real library.
6. When the version isn't certain, libsnag says so. It never guesses.

Titles follow [Conventional Commits](https://www.conventionalcommits.org/), such as `fix: read the version of dompdf 0.5`. Pull requests are squash-merged, so the title becomes the commit on `main`.

## Releases

Every merged pull request becomes a release by itself. The maintainer adds the label `release:minor`, `release:major` or `skip-release` where needed.

## Code of conduct

Taking part means following the [code of conduct](CODE_OF_CONDUCT.md).
