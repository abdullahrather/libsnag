# Use

You need PHP 8.3 or newer. The project you check can be much older: its files are only read, never run.

## Install

```bash
curl -LO https://github.com/abdullahrather/libsnag/releases/latest/download/libsnag.phar
php libsnag.phar path/to/project
```

Or with Composer:

```bash
composer global require abdullahrather/libsnag
libsnag path/to/project
```

## Options

| Option | What it does |
|---|---|
| `--format=text` | A report to read. This is the default. |
| `--format=json` | The same as data, for your own scripts. |
| `--format=sarif` | What GitHub shows in its Security tab. The [Action](github-actions.md) does this for you. |
| `--version` | The version of libsnag. |
| `--help` | A short help. |

## Exit codes

| Code | Meaning |
|---|---|
| 0 | No known holes. |
| 1 | Known holes were found. |
| 2 | Something could not be checked, such as when the database can't be reached. |

A copy whose version stays unknown doesn't change the code, but the report names it.

## What leaves your computer

The names and versions of the libraries found, sent to the public [OSV database](https://osv.dev). No code, no file names.

## Libraries it knows

PHPMailer, dompdf, TCPDF, mPDF, PHPExcel, PhpSpreadsheet, Smarty, FPDI, HTML Purifier, SimplePie, Swift Mailer, CodeIgniter 1 to 4, Twig, Guzzle and phpseclib.

It recognises them by what is in the file, so a renamed file doesn't matter. What Composer installed is left out, because `composer audit` checks that.

For copied JavaScript libraries there is [Retire.js](https://github.com/RetireJS/retire.js).
