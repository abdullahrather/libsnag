# <img src="assets/logo.svg" width="40" alt=""> libsnag

[![CI](https://github.com/abdullahrather/libsnag/actions/workflows/ci.yml/badge.svg)](https://github.com/abdullahrather/libsnag/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/abdullahrather/libsnag)](https://github.com/abdullahrather/libsnag/releases/latest)
[![Packagist](https://img.shields.io/packagist/v/abdullahrather/libsnag)](https://packagist.org/packages/abdullahrather/libsnag)
[![License: MIT](https://img.shields.io/github/license/abdullahrather/libsnag)](./LICENSE)
[![Last commit](https://img.shields.io/github/last-commit/abdullahrather/libsnag)](https://github.com/abdullahrather/libsnag/commits/main)

![PHP 8.3+](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)

**[Documentation](https://libsnag.abdullahrather.com)**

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

**What leaves your computer:** the names and versions of the libraries found, sent to the public [OSV database](https://osv.dev). No code, no file names.

## Libraries it knows

PHPMailer, dompdf, TCPDF, mPDF, PHPExcel, PhpSpreadsheet, Smarty, FPDI, HTML Purifier, SimplePie, Swift Mailer, CodeIgniter, Twig, Guzzle and phpseclib.

It recognises them by what is in the file, so a renamed file doesn't matter, and works out the version by comparing the code with all releases. On test copies that were not used to improve it, it found 97 % and named 98 to 99 % of the versions right: [how this was measured](docs/accuracy.md).

It can't tell whether someone closed a hole by hand in the copy.

## More

- [In GitHub Actions](docs/github-actions.md), with a comment on the pull request and results in the Security tab
- [All options, exit codes and formats](docs/use.md)
- [How sure it is of a version](docs/versions.md)
- [Holes you have dealt with](docs/exceptions.md)

For copied JavaScript libraries there is [Retire.js](https://github.com/RetireJS/retire.js).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). libsnag is free under the [MIT license](LICENSE).
