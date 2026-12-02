# CMS article library

The article list merges the existing SQLite library with the editorial calendar by slug. It defaults to all records, with published/scheduled filters, topic, date range, ordering and bounded pagination. The local search supports Romanian accents, topic aliases, small typing errors and phrases such as “programate despre AI”. It uses no external AI service.

The editorial calendar remains the source of truth for its articles. `editorial-admin.php` reads the original compiled article into the existing editor and saves the page, search record, RSS, sitemap and AI discovery metadata together. Future dates retain their publication gate. Deleting a calendar article removes it from the schedule and public page; private previous revisions are kept under `.cms-history`. A revision check under a writer lock prevents stale editors from overwriting newer changes. The schedule and compiled article directory must be writable by PHP.

Do not rerun the initial December editorial builder over an edited calendar: its Markdown files are the initial import, not the current CMS source. Publishing code must preserve the live schedule, compiled editorial pages, history and SQLite databases.

Scheduled previews require administrator authentication and return private/no-store and noindex headers. Existing content editing UI is retained; the redesigned article editor is a separate future task.

Validation: `php scripts/validate-cms-articles.php` checks merging, publication boundaries, filtering, local topic search, ordering and pagination. `php scripts/validate-editorial-admin.php` uses an isolated temporary calendar to exercise edit, public discovery updates, exact scheduled publication, stale-write rejection and deletion. It does not modify real articles.
