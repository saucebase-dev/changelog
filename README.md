# Saucebase Changelog

<div align="center">

[![Tests](https://github.com/saucebase-dev/changelog/actions/workflows/test.yml/badge.svg)](https://github.com/saucebase-dev/changelog/actions/workflows/test.yml)
[![Release](https://img.shields.io/github/v/release/saucebase-dev/changelog)](https://github.com/saucebase-dev/changelog/releases)
[![Saucebase Core](https://img.shields.io/packagist/dependency-v/saucebase/changelog/saucebase%2Fcore?label=Saucebase%20Core&color=FF6B35)](https://github.com/saucebase-dev/core)
[![License](https://img.shields.io/github/license/saucebase-dev/changelog)](LICENSE)

</div>

> [!TIP]
> **Full documentation:** [docs.saucebase.dev/modules/changelog](https://docs.saucebase.dev/modules/changelog/)

A public changelog for Saucebase: show your users what shipped, starting from your GitHub releases, on Vue or React.

A module for [Saucebase](https://github.com/saucebase-dev/saucebase), the AI-ready Laravel SaaS kit. Modules are Composer packages you add to a Saucebase app; once installed, the code is yours to change.

## Features

- **A timeline** of new features, improvements and fixes, with the date in view while you scroll
- **Cover images**, optional for each entry
- **Filters** by kind of change
- **GitHub releases as drafts**: once a day, or within seconds with a webhook
- **Cleaned release notes**: no authors, commit prefixes or repository links
- **You publish**: nothing imported is public until you say so
- **Scheduling**: pick a future date and the entry appears by itself
- **Built for search**: every entry is a real page, in your sitemap, with structured data
- **Admin panel** to write, edit and publish
- **Vue and React**

## Install

**New to Saucebase?** Start a new app and pick **changelog** when it asks for modules:

```bash
curl -fsSL https://install.saucebase.dev | bash
```

It installs PHP and Composer if they're missing. With the CLI already installed, run `saucebase new my-app` instead.

**Already have a Saucebase app?** Add it with:

```bash
php artisan saucebase:module-install changelog
npm install && npm run build
```

## Configuration

In the admin panel, under **Settings → Changelog**, add the GitHub repositories to import from. Both variables are optional:

| Variable | For |
| --- | --- |
| `CHANGELOG_GITHUB_TOKEN` | Private repositories: a GitHub token that can read their contents |
| `CHANGELOG_GITHUB_WEBHOOK_SECRET` | The webhook. The settings page shows its address and the steps |

The daily import needs Laravel's scheduler. To import now, run `php artisan changelog:import`.

## Demo data

```bash
php artisan modules:seed --module=changelog --state=showcase
```

Adds sample entries, and a staff account (`changelog@saucebase.dev`) that only sees the changelog in the admin. The staff account uses the `DEMO_PASSWORD` from `.env`.

## License

MIT. See [LICENSE](LICENSE).
