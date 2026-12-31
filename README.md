# JCALPRO Table Radar

A read-only database table inventory for WordPress administrators, built by Joseph (Joe) Calcagno · [JCALPRO](https://jcal.pro/).

Table Radar makes it easy to spot unusually large database tables before investigating their cause. It complements [JCALPRO Pulse Deck](https://github.com/jcalpro/jcalpro-pulse-deck), which measures authenticated REST response times.

## Features

- Manual inventory of base tables in the current WordPress database matching the configured table prefix.
- Largest tables first, with separate data and index sizes, storage engine and estimated record counts.
- Total known reported size, largest table, and a count of tables at least 1 GiB.
- Five-table visual ranking, search by table name, and a large-table filter.
- Shared JCALPRO administration menu. Additional compatible JCALPRO tools can register their own submenu without a required core plugin.

## Installation

1. Download the latest installable ZIP from the [Releases page](https://github.com/jcalpro/jcalpro-table-radar/releases/latest).
2. In WordPress, open Plugins → Add New Plugin → Upload Plugin.
3. Select the ZIP, install, and activate.
4. Open JCALPRO → Table Radar and click **Inspect tables**.

Requires WordPress 6.2 or later and PHP 7.4 or later. Single-site installations only. The WordPress database user must be able to see its own tables in `information_schema.TABLES`. Administrator capability (`manage_options`) is required. Pulse Deck is not required.

## Scope and interpretation

Table Radar uses the existing WordPress connection and a prepared, prefix-scoped metadata query. It does not read application records, run exact row counts, delete, optimize, alter, or repair tables. There are no custom database writes, external requests, scheduled jobs, stored inventory history, or telemetry. The inventory runs on explicit administrator request only; filtering happens locally in the browser.

Database-engine metadata can be approximate or cached, especially for InnoDB. Reported size means DATA_LENGTH + INDEX_LENGTH, not filesystem usage, disk free space, removable data, or the amount of disk space that can be recovered. A size flag marks tables of at least 1 GiB; it is not a health warning. Always investigate the purpose of a table before making changes. Metadata reads still involve database work and may be slower on some hosts. The display is capped at 1,000 matching tables; unknown sizes are excluded from totals.

Multisite is intentionally unsupported in this version to avoid exposing metadata belonging to another site. This utility is not a complete server-wide database or security audit. A table's prefix does not establish ownership or whether it is safe to remove.

## Development

Browser filter tests:

```sh
node --test tests/table-radar.test.cjs
```

PHP metadata fixture tests (no database connection required):

```sh
php tests/table-radar-test.php
```

## License

GPL-2.0-or-later. See LICENSE.

**Author:** Joseph (Joe) Calcagno · [jcal.pro](https://jcal.pro/)
