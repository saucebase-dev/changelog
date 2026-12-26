---
name: saucebase-changelog-development
description: Work on the Changelog module (modules/changelog) — the public changelog, its Filament admin, and the import of GitHub releases as drafts. Use when changing its routes, models, pages, import, or tests.
---

# Changelog Module

Paths are relative to `modules/changelog/` unless they say otherwise. Commands run from the application root.

## Non-obvious design

- **A person publishes, always.** `Actions\ImportReleases` creates drafts, for the daily import and the webhook alike; nothing else in the module sets `Published` but the admin.
- **Known by the release's id.** `github_release_id` is unique and entries are soft-deleted, so an import finds releases the admin edited or deleted and skips them. Query with `withTrashed()` there.
- **No slug while a draft.** `Entry::sluggable()` returns nothing until the status is Published, because an imported title is often only a version. The slug then stays when the title changes.
- **Visible means Published and dated in the past.** `Entry::scopePublished()` is the only rule; a future date schedules.
- **`ReleaseNotes` cleans for privacy as well as style.** It removes authors, commit prefixes, and links to the release's own repository. Text that names the repository in words stays, for the admin to see and edit.
- **`version` is filled only while one repository is followed.** With several, a bare number doesn't say which product it is.
- **A failing repository doesn't stop the others.** It is reported, named in the admin's notification, and makes `changelog:import` exit with an error.
- **The webhook fails closed.** `GitHubWebhookController` checks the signature over the raw body, and an empty secret refuses everything. It listens for `released`, not `published`, so a promoted pre-release arrives too.
- **The date sticks beside its entry.** `ChangelogEntry`'s offset clears the header, and the announcement banner when there is one. An ancestor with `overflow` breaks it.

`manage changelog` opens the whole admin area, settings included. The token is `CHANGELOG_GITHUB_TOKEN` and the webhook's secret `CHANGELOG_GITHUB_WEBHOOK_SECRET`; the repositories are a setting.

## Testing

```bash
php -d memory_limit=2048M artisan test --compact modules/changelog/tests
npx playwright test --project="@changelog*"
```
