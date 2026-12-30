# libsnag

[![CI](https://github.com/abdullahrather/libsnag/actions/workflows/ci.yml/badge.svg)](https://github.com/abdullahrather/libsnag/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/github/license/abdullahrather/libsnag)](./LICENSE)
[![Last commit](https://img.shields.io/github/last-commit/abdullahrather/libsnag)](https://github.com/abdullahrather/libsnag/commits/main)

![PHP 8.3+](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)

Finds PHP libraries that were copied into a project by hand. `composer audit` and GitHub's alerts only know what is in a lock file, so an old PHPMailer in `lib/` goes unnoticed.

> **Early days.** It finds the copies and their versions. Looking up the known security holes comes next, then the first release.

## Try it

You need PHP 8.3 or newer and Composer. The project you check can be much older: its files are only read, never run.

```bash
git clone https://github.com/abdullahrather/libsnag.git
cd libsnag && composer install
bin/libsnag path/to/project
```

## Libraries it knows

PHPMailer, dompdf, TCPDF, mPDF, PHPExcel, PhpSpreadsheet, Smarty, FPDI, HTML Purifier, SimplePie, Swift Mailer, CodeIgniter, Twig, Guzzle and phpseclib.

It recognises them by what is in the file, so a renamed file doesn't matter. When no version is written down, it says so and doesn't guess. For copied JavaScript libraries there is [Retire.js](https://github.com/RetireJS/retire.js).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). libsnag is free under the [MIT license](LICENSE).
