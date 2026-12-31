# In GitHub Actions

The Action checks your repository and fails when there are known holes. The report is in the summary of the run.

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

## Settings

| Setting | What it does |
|---|---|
| `folder` | Checks only this folder. Without it, the whole repository. |
| `security-tab` | `true` shows the results in the repository's Security tab, next to Dependabot's alerts. Needs the permission `security-events: write`. |
| `comment` | `true` writes one comment on the pull request and keeps it up to date. Needs the permission `pull-requests: write`. |

The Security tab is free for public repositories. Private ones need a paid GitHub plan for it, so leave out `security-tab` there and use the comment.

## Good to know

- **PHP 8.3:** the Action uses the PHP of the runner. If your project sets up an older one, give libsnag a job of its own.
- **Why once a week:** new holes become known without a change in your code. A pull request alone would not tell you.
- **Pull requests from forks** may not write comments or results. The check itself still runs.
- **Holes you have dealt with** go into [`libsnag.json`](exceptions.md).
