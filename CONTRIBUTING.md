# Contributing

## Requirements

- PHP 8.5 and Composer 2
- Node 22 and npm (for the front-end assets)
- SQLite is enough to run the test suite; no database server is required.

## Local setup

```bash
cd employee-dashboard
composer install
cp .env.example .env
php artisan key:generate
npm ci
npm run build
php artisan migrate --seed
```

## Before you push

CI runs two blocking checks on every pull request:

| Check | Command |
|---|---|
| `Check formatting` | `vendor/bin/pint --test` |
| `Run tests` | `php artisan test` |

Both must pass. Formatting runs **before** the tests, so a single unformatted
file stops the pipeline and hides the test results. Run both locally:

```bash
cd employee-dashboard
composer lint:check
composer test
```

Fix formatting automatically with:

```bash
composer lint
```

## Install the pre-commit hook (recommended)

```bash
git config core.hooksPath .githooks
```

The hook runs Pint on staged PHP files and re-stages the formatted result, so
formatting failures rarely reach CI.

## Pull requests

- Branch from an up-to-date `main`.
- Keep each PR focused; the CI result is on the PR's **Checks** tab.
- Do not merge a red PR. If `main` itself is red, rebase your branch once it is
  green instead of chasing a failure that is not yours.
- Never commit `.env`, credentials, or uploaded files.
