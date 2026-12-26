## Changelog module

`modules/changelog` (namespace `Modules\Changelog`) is the public list of what shipped, at `/changelog`. Entries are written in Filament or imported from GitHub releases.

- An import only creates drafts, and never changes or brings back an entry that is already here.
- The repository and tag are for the admin only: they may be private. Never add them to `EntryData` or a page.

Activate the `saucebase-changelog-development` skill before changing this module.
