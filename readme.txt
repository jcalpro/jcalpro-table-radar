=== JCALPRO Table Radar ===
Contributors: jcalpro
Tags: database, diagnostics, tables, administration, performance
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Read-only WordPress database metadata inventory with sizes, estimated rows and a visual ranking of large tables.

== Description ==
Inspect the data and index sizes of tables in the current database matching the single-site WordPress table prefix. Search the inventory or filter tables at least 1 GiB. Table Radar uses metadata only and never edits application records. Metadata sizes and counts can be approximate or cached; displayed sizes are not filesystem usage or reclaimable space.

No telemetry, scheduled jobs, custom database writes, or external requests.

== Installation ==
1. Upload the installable plugin ZIP in Plugins > Add New Plugin > Upload Plugin.
2. Activate and open JCALPRO > Table Radar.
3. Click Inspect tables.

== Changelog ==
= 1.0.0 =
* Initial release with manual table inventory, ranking, filtering and shared JCALPRO navigation.
