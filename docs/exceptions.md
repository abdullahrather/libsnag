# Holes you have dealt with

Sometimes a hole is closed by hand in the copy, or the code with the hole is never used. Put a `libsnag.json` into the folder you check. Every entry needs a reason; `file` is a file or a folder, and without it the entry counts everywhere.

```json
{
    "ignore": [
        {"hole": "CVE-2021-3603", "file": "lib/mail", "reason": "Fixed by hand, see commit 4f2a9c1"}
    ]
}
```

The report still shows them, but they no longer change the exit code. When an entry is no longer needed, libsnag says so.

## What it looks like

```text
PHPMailer 5.2.24  3 known holes
  lib/mail/class.phpmailer.php  (same code as the release)
    high      CVE-2021-34551       Remote Code Execution vulnerability in PHPMailer 6.4.1 runn…  fixed in 6.5.0
    …
    ignored   CVE-2021-3603        Fixed by hand, see commit 4f2a9c1
```

## Rules

- `hole` is the number as the report shows it, and `reason` can't be left out.
- A mistake in the file, such as a misspelled word, is an error with exit code 2. It is never skipped silently.
- Ignored holes are left out of GitHub's Security tab.
