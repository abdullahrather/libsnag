# <img src="assets/logo.svg" width="40" alt=""> libsnag

[![CI](https://github.com/abdullahrather/libsnag/actions/workflows/ci.yml/badge.svg)](https://github.com/abdullahrather/libsnag/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/abdullahrather/libsnag)](https://github.com/abdullahrather/libsnag/releases/latest)
[![Packagist](https://img.shields.io/packagist/v/abdullahrather/libsnag)](https://packagist.org/packages/abdullahrather/libsnag)
[![License: MIT](https://img.shields.io/github/license/abdullahrather/libsnag)](./LICENSE)
[![Last commit](https://img.shields.io/github/last-commit/abdullahrather/libsnag)](https://github.com/abdullahrather/libsnag/commits/main)

![PHP 8.3+](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)

Finds PHP libraries that were copied into a project by hand and have known security holes. `composer audit` and GitHub's alerts only know what is in a lock file, so an old PHPMailer in `lib/` goes unnoticed.

```text
$ libsnag shop

PHPMailer 5.2.24  4 known holes
  lib/mail/class.phpmailer.php  (same code as the release)
    high      CVE-2021-3603        PHPMailer untrusted code may be run from an overridden addr…  fixed in 6.5.0
    high      CVE-2021-34551       Remote Code Execution vulnerability in PHPMailer 6.4.1 runn…  fixed in 6.5.0
    high      CVE-2020-13625       Insufficient output escaping of attachment names in PHPMail…  fixed in 6.1.6
    high      CVE-2018-19296       Phar object injection in PHPMailer                            fixed in 5.2.27
  Update to 6.5.0 or newer

1 copied library with 4 known holes in 212 PHP files.
```

## Use

You need PHP 8.3 or newer. The project you check can be much older: its files are only read, never run.

```bash
curl -LO https://github.com/abdullahrather/libsnag/releases/latest/download/libsnag.phar
php libsnag.phar path/to/project
```

Or with Composer:

```bash
composer global require abdullahrather/libsnag
libsnag path/to/project
```

The exit code is 0 when nothing was found, 1 for known holes, and 2 when something could not be checked.

For other programs there is `--format=json`. `--format=sarif` writes what GitHub shows in its Security tab, next to Dependabot's alerts.

**What leaves your computer:** the names and versions of the libraries found, sent to the public [OSV database](https://osv.dev). No code, no file names.

## In GitHub Actions

```yaml
name: Copied libraries
on:
  pull_request:
  schedule:
    - cron: '0 6 * * 1' # new holes become known without a change in your code

permissions:
  contents: read
  security-events: write # for the Security tab
  pull-requests: write # for the comment

jobs:
  libsnag:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7
      - uses: abdullahrather/libsnag@v0
        with:
          security-tab: true
          comment: true
```

The job fails when there are known holes. `folder` checks only a part of the repository. The Security tab is free for public repositories; private ones need a paid GitHub plan for it, so leave out `security-tab` there and use the comment.

## Libraries it knows

PHPMailer, dompdf, TCPDF, mPDF, PHPExcel, PhpSpreadsheet, Smarty, FPDI, HTML Purifier, SimplePie, Swift Mailer, CodeIgniter, Twig, Guzzle and phpseclib.

It recognises them by what is in the file, so a renamed file doesn't matter.

## How sure it is of the version

libsnag compares the code of a copy with all releases of the library. Comments, spacing and namespaces don't count, so copies that went through an editor or a tool like PHP-Scoper are recognised too. Each file it lists says how the version was found:

| | |
|---|---|
| same code as the release | The files are those of the release. If several releases fit, all are named and the oldest one is looked up. |
| 3 of 41 files differ from the release | The version is written in the copy, but someone changed files, or it is a mix of releases. |
| taken between two releases | The code is in the library's history but was never released. The written version is looked up, or else the release before. |
| version as written there | There is no such release to compare with. |
| version unknown | Nothing fits, and libsnag doesn't guess. |

### How often it is right

Measured on 2026-12-31 with version 0.2.1, on copies that were not used to improve it:

- **96 planted copies**, random releases with other line endings, without comments, with prefixed namespaces, changed by hand, or only the main file: 93 found, and 91 of the 92 versions it named were right. For 7 it named several releases, the right one among them.
- **120 public projects:** 6 of its 200 finds were false alarms (fixed since), and at least 4 of 191 versions were wrong. Some copies carry no version at all, so there the comparison is the only evidence.

It can't tell whether someone closed a hole by hand in the copy.

## Holes you have dealt with

Put a `libsnag.json` into the folder you check. Every entry needs a reason; `file` is a file or a folder, and without it the entry counts everywhere.

```json
{
    "ignore": [
        {"hole": "CVE-2021-3603", "file": "lib/mail", "reason": "Fixed by hand, see commit 4f2a9c1"}
    ]
}
```

The report still shows them, but they no longer change the exit code. When an entry is no longer needed, libsnag says so.

For copied JavaScript libraries there is [Retire.js](https://github.com/RetireJS/retire.js).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). libsnag is free under the [MIT license](LICENSE).
