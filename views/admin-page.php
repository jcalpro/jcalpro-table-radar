<?php
/**
 * Escaped administrator view; no database access occurs in this file.
 *
 * @package JcalPro\TableRadar
 */

namespace JcalPro\TableRadar;

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap jcalpro-radar">
	<div class="jcalpro-radar-shell">
		<header class="jcalpro-radar-header">
			<div class="jcalpro-radar-brand">
				<div class="jcalpro-radar-mark" aria-hidden="true">J.</div>
				<div>
					<span class="jcalpro-radar-kicker">JCALPRO</span>
					<h1><?php esc_html_e( 'Table Radar', 'jcalpro-table-radar' ); ?></h1>
					<p><?php esc_html_e( 'See where your WordPress database space is going.', 'jcalpro-table-radar' ); ?></p>
				</div>
			</div>
			<span class="jcalpro-radar-version"><?php echo esc_html( 'v' . Plugin::VERSION ); ?></span>
		</header>

		<section class="jcalpro-radar-panel jcalpro-radar-scan" aria-labelledby="jcalpro-radar-scan-title">
			<div>
				<h2 id="jcalpro-radar-scan-title"><?php esc_html_e( 'Database inventory', 'jcalpro-table-radar' ); ?></h2>
				<p><?php esc_html_e( 'Inspect the size, storage engine and estimated record count of tables matching this site’s WordPress prefix.', 'jcalpro-table-radar' ); ?></p>
			</div>
			<?php if ( $jcalpro_supported ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=' . Plugin::SLUG ) ); ?>">
					<?php wp_nonce_field( Plugin::SCAN_ACTION, Plugin::NONCE ); ?>
					<button type="submit" class="jcalpro-radar-button" name="<?php echo esc_attr( Plugin::SCAN_ACTION ); ?>" value="1">
						<?php echo esc_html( null === $jcalpro_inventory ? __( 'Inspect tables', 'jcalpro-table-radar' ) : __( 'Refresh inventory', 'jcalpro-table-radar' ) ); ?>
					</button>
				</form>
			<?php endif; ?>
		</section>

		<?php if ( ! $jcalpro_supported ) : ?>
			<div class="jcalpro-radar-notice" role="status"><?php esc_html_e( 'This release supports single-site WordPress installations only. Multisite inventories are disabled to avoid exposing other sites’ table metadata.', 'jcalpro-table-radar' ); ?></div>
		<?php elseif ( null !== $jcalpro_error ) : ?>
			<div class="jcalpro-radar-notice" role="alert"><?php echo esc_html( $jcalpro_error ); ?></div>
		<?php elseif ( null === $jcalpro_inventory ) : ?>
			<div class="jcalpro-radar-empty">
				<h2><?php esc_html_e( 'Ready to inspect', 'jcalpro-table-radar' ); ?></h2>
				<p><?php esc_html_e( 'Run a manual inventory to see the largest matching tables. No application rows are read or changed by Table Radar.', 'jcalpro-table-radar' ); ?></p>
			</div>
		<?php else : ?>
			<?php
			$jcalpro_rows = $jcalpro_inventory['rows'];
			$jcalpro_top  = $jcalpro_inventory['largest'];
			$jcalpro_max  = count( $jcalpro_top ) ? $jcalpro_top[0]['total'] : 0;
			?>
			<div class="jcalpro-radar-summary">
				<article class="jcalpro-radar-stat">
					<span><?php esc_html_e( 'Tables shown', 'jcalpro-table-radar' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( count( $jcalpro_rows ) ) ); ?></strong>
					<p><?php esc_html_e( 'Current database and site prefix', 'jcalpro-table-radar' ); ?></p>
				</article>
				<article class="jcalpro-radar-stat">
					<span><?php esc_html_e( 'Reported size', 'jcalpro-table-radar' ); ?></span>
					<strong><?php echo esc_html( Inventory::size( $jcalpro_inventory['total'] ) ); ?></strong>
					<p><?php esc_html_e( 'Known data + index estimates shown', 'jcalpro-table-radar' ); ?></p>
				</article>
				<article class="jcalpro-radar-stat">
					<span><?php esc_html_e( 'Largest table', 'jcalpro-table-radar' ); ?></span>
					<strong><?php echo esc_html( count( $jcalpro_top ) ? Inventory::size( $jcalpro_max ) : '—' ); ?></strong>
					<p class="jcalpro-radar-break"><?php echo esc_html( count( $jcalpro_top ) ? $jcalpro_top[0]['name'] : __( 'No positive size reported', 'jcalpro-table-radar' ) ); ?></p>
				</article>
				<article class="jcalpro-radar-stat">
					<span><?php esc_html_e( 'Large tables (≥ 1 GiB)', 'jcalpro-table-radar' ); ?></span>
					<strong class="jcalpro-radar-accent"><?php echo esc_html( number_format_i18n( $jcalpro_inventory['large'] ) ); ?></strong>
					<p><?php esc_html_e( 'Size flag, not a health rating', 'jcalpro-table-radar' ); ?></p>
				</article>
			</div>

			<?php if ( $jcalpro_inventory['truncated'] || $jcalpro_inventory['unknown'] > 0 ) : ?>
				<div class="jcalpro-radar-notice" role="status">
					<?php if ( $jcalpro_inventory['truncated'] ) : ?>
						<p><?php esc_html_e( 'The inventory is capped at 1,000 matching entries. Totals are partial.', 'jcalpro-table-radar' ); ?></p>
					<?php endif; ?>
					<?php if ( $jcalpro_inventory['unknown'] > 0 ) : ?>
						<p><?php echo esc_html( sprintf( __( '%s displayed table(s) have unavailable size metadata; these are excluded from the total.', 'jcalpro-table-radar' ), number_format_i18n( $jcalpro_inventory['unknown'] ) ) ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( count( $jcalpro_top ) ) : ?>
				<section class="jcalpro-radar-panel" aria-labelledby="jcalpro-radar-largest">
					<h2 id="jcalpro-radar-largest"><?php esc_html_e( 'Largest tables', 'jcalpro-table-radar' ); ?></h2>
					<p class="jcalpro-radar-muted"><?php esc_html_e( 'Data and index sizes combined. Bars are relative to the largest reported table.', 'jcalpro-table-radar' ); ?></p>
					<div class="jcalpro-radar-chart">
						<?php foreach ( $jcalpro_top as $jcalpro_entry ) : ?>
							<?php $jcalpro_percent = max( 0, min( 100, 100 * $jcalpro_entry['total'] / $jcalpro_max ) ); ?>
							<div class="jcalpro-radar-chart-row">
								<div class="jcalpro-radar-chart-label">
									<span class="jcalpro-radar-break"><?php echo esc_html( $jcalpro_entry['name'] ); ?></span>
									<strong><?php echo esc_html( Inventory::size( $jcalpro_entry['total'] ) ); ?></strong>
								</div>
								<div class="jcalpro-radar-track" aria-hidden="true">
									<div class="jcalpro-radar-bar" style="<?php echo esc_attr( '--jcalpro-radar-bar-width:' . number_format( $jcalpro_percent, 3, '.', '' ) . '%;' ); ?>"></div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<section class="jcalpro-radar-panel" aria-labelledby="jcalpro-radar-list">
				<div class="jcalpro-radar-table-head">
					<div>
						<h2 id="jcalpro-radar-list"><?php esc_html_e( 'Table details', 'jcalpro-table-radar' ); ?></h2>
						<p class="jcalpro-radar-muted"><?php esc_html_e( 'Sorted by reported size, largest first. Storage volume alone does not establish a performance issue.', 'jcalpro-table-radar' ); ?></p>
					</div>
					<div class="jcalpro-radar-controls" id="jcalpro-radar-controls" hidden>
						<label for="jcalpro-radar-filter"><?php esc_html_e( 'Filter by table name', 'jcalpro-table-radar' ); ?></label>
						<input id="jcalpro-radar-filter" type="search" autocomplete="off" maxlength="100" placeholder="<?php esc_attr_e( 'e.g. actionscheduler', 'jcalpro-table-radar' ); ?>">
						<label class="jcalpro-radar-check"><input id="jcalpro-radar-large-only" type="checkbox"> <?php esc_html_e( 'Large tables only', 'jcalpro-table-radar' ); ?></label>
					</div>
				</div>

				<div class="jcalpro-radar-scroll" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Database table size details', 'jcalpro-table-radar' ); ?>">
					<table class="jcalpro-radar-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Table', 'jcalpro-table-radar' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Engine', 'jcalpro-table-radar' ); ?></th>
								<th scope="col" class="jcalpro-radar-numeric"><?php esc_html_e( 'Est. records', 'jcalpro-table-radar' ); ?></th>
								<th scope="col" class="jcalpro-radar-numeric"><?php esc_html_e( 'Data', 'jcalpro-table-radar' ); ?></th>
								<th scope="col" class="jcalpro-radar-numeric"><?php esc_html_e( 'Indexes', 'jcalpro-table-radar' ); ?></th>
								<th scope="col" class="jcalpro-radar-numeric"><?php esc_html_e( 'Total', 'jcalpro-table-radar' ); ?></th>
							</tr>
						</thead>
						<tbody id="jcalpro-radar-rows">
							<?php foreach ( $jcalpro_rows as $jcalpro_entry ) : ?>
								<tr data-jcalpro-radar-name="<?php echo esc_attr( $jcalpro_entry['name'] ); ?>" data-jcalpro-radar-large="<?php echo esc_attr( $jcalpro_entry['large'] ? '1' : '0' ); ?>">
									<th scope="row" class="jcalpro-radar-break">
										<?php echo esc_html( $jcalpro_entry['name'] ); ?>
										<?php if ( $jcalpro_entry['large'] ) : ?><span class="jcalpro-radar-tag"><?php esc_html_e( 'Large', 'jcalpro-table-radar' ); ?></span><?php endif; ?>
									</th>
									<td><?php echo esc_html( '' !== $jcalpro_entry['engine'] ? $jcalpro_entry['engine'] : '—' ); ?></td>
									<td class="jcalpro-radar-numeric"><?php echo esc_html( null === $jcalpro_entry['rows'] ? '—' : number_format_i18n( $jcalpro_entry['rows'] ) ); ?></td>
									<td class="jcalpro-radar-numeric"><?php echo esc_html( Inventory::size( $jcalpro_entry['data'] ) ); ?></td>
									<td class="jcalpro-radar-numeric"><?php echo esc_html( Inventory::size( $jcalpro_entry['index'] ) ); ?></td>
									<td class="jcalpro-radar-numeric jcalpro-radar-total"><?php echo esc_html( Inventory::size( $jcalpro_entry['total'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p id="jcalpro-radar-filter-status" class="jcalpro-radar-muted" aria-live="polite" data-jcalpro-radar-format="<?php esc_attr_e( '%1$d of %2$d tables shown', 'jcalpro-table-radar' ); ?>"><?php echo esc_html( sprintf( __( '%s matching table(s) shown.', 'jcalpro-table-radar' ), number_format_i18n( count( $jcalpro_rows ) ) ) ); ?></p>
				<?php if ( ! count( $jcalpro_rows ) ) : ?>
					<p><?php esc_html_e( 'No matching base tables were returned. Metadata visibility may be restricted by your database account.', 'jcalpro-table-radar' ); ?></p>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<p class="jcalpro-radar-footnote"><?php esc_html_e( 'Sizes and record counts come from database-engine metadata and may be approximate or cached. They are not filesystem usage, exact row counts or reclaimable space. The inventory does not read table contents, but metadata queries may still require database work.', 'jcalpro-table-radar' ); ?></p>
		<footer class="jcalpro-radar-footer">
			<span><?php esc_html_e( 'No telemetry. No scheduled tasks. No custom database writes.', 'jcalpro-table-radar' ); ?></span>
			<a href="https://jcal.pro/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Built by Joseph (Joe) Calcagno · JCALPRO', 'jcalpro-table-radar' ); ?></a>
		</footer>
	</div>
</div>
