<?php
/**
 * Read-only, current-site table metadata inventory.
 *
 * @package JcalPro\TableRadar
 */

namespace JcalPro\TableRadar;

defined( 'ABSPATH' ) || exit;

final class Inventory {
	const LIMIT = 1000;
	const LARGE_BYTES = 1073741824; // 1 GiB, an informational size threshold.

	/**
	 * The metadata query runs only after a permitted, nonce-verified request.
	 * I use the existing WordPress database connection; no direct connection,
	 * table contents, COUNT(*), writes or schema changes are needed.
	 *
	 * @return array|\WP_Error
	 */
	public static function inspect() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) || is_multisite() ) {
			return new \WP_Error( 'jcalpro_radar_scope', __( 'This inventory is available to single-site WordPress administrators only.', 'jcalpro-table-radar' ) );
		}

		if ( ! is_string( $wpdb->prefix ) || '' === $wpdb->prefix ) {
			return new \WP_Error( 'jcalpro_radar_prefix', __( 'A WordPress table prefix could not be identified.', 'jcalpro-table-radar' ) );
		}

		// Escape literal prefix characters before adding the one intentional wildcard.
		$jcalpro_like = $wpdb->esc_like( $wpdb->prefix ) . '%';
		$jcalpro_sql  = $wpdb->prepare(
			"SELECT TABLE_NAME, ENGINE, TABLE_ROWS, DATA_LENGTH, INDEX_LENGTH
			 FROM information_schema.TABLES
			 WHERE TABLE_SCHEMA = DATABASE()
			   AND TABLE_TYPE = 'BASE TABLE'
			   AND BINARY TABLE_NAME LIKE BINARY %s
			 ORDER BY COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0) DESC, TABLE_NAME ASC
			 LIMIT %d",
			$jcalpro_like,
			self::LIMIT + 1
		);

		// Restore WordPress's error-handling setting even if the query fails.
		$jcalpro_previous = $wpdb->suppress_errors( true );
		try {
			$jcalpro_result = $wpdb->get_results( $jcalpro_sql, ARRAY_A );
			$jcalpro_failed = ! is_array( $jcalpro_result ) || '' !== $wpdb->last_error;
		} finally {
			$wpdb->suppress_errors( $jcalpro_previous );
		}

		if ( $jcalpro_failed ) {
			return new \WP_Error( 'jcalpro_radar_unavailable', __( 'Table metadata is unavailable. The database account or host may restrict information_schema access.', 'jcalpro-table-radar' ) );
		}

		// Preserve the cap warning even if a defensive scope check removes rows.
		$jcalpro_capped = count( $jcalpro_result ) > self::LIMIT;
		// Recheck the prefix in PHP as a defensive scope check, including case.
		$jcalpro_result = array_values( array_filter( $jcalpro_result, static function ( $row ) use ( $wpdb ) {
			return isset( $row['TABLE_NAME'] ) && is_string( $row['TABLE_NAME'] ) && 0 === strpos( $row['TABLE_NAME'], $wpdb->prefix );
		} ) );

		$jcalpro_summary = self::summarize( $jcalpro_result );
		$jcalpro_summary['truncated'] = $jcalpro_summary['truncated'] || $jcalpro_capped;
		return $jcalpro_summary;
	}

	/** Normalize nullable metadata. Unknown is not zero. */
	private static function number( $value ) {
		if ( ! is_numeric( $value ) ) {
			return null;
		}
		$jcalpro_number = (float) $value;
		return is_finite( $jcalpro_number ) && $jcalpro_number >= 0 ? $jcalpro_number : null;
	}

	/**
	 * Calculate totals in PHP from metadata, not from application records.
	 * Both data and index estimates must be known for a total to be included.
	 *
	 * @param array $source Metadata rows in descending size order.
	 * @return array
	 */
	public static function summarize( array $source ) {
		$jcalpro_rows = array();
		$jcalpro_known = 0.0;
		$jcalpro_unknown = 0;
		$jcalpro_large = 0;
		$jcalpro_truncated = count( $source ) > self::LIMIT;

		foreach ( array_slice( $source, 0, self::LIMIT ) as $row ) {
			$jcalpro_data  = self::number( $row['DATA_LENGTH'] ?? null );
			$jcalpro_index = self::number( $row['INDEX_LENGTH'] ?? null );
			$jcalpro_total = null === $jcalpro_data || null === $jcalpro_index ? null : $jcalpro_data + $jcalpro_index;

			if ( null === $jcalpro_total || ! is_finite( $jcalpro_total ) ) {
				$jcalpro_total = null;
				++$jcalpro_unknown;
			} else {
				$jcalpro_known += $jcalpro_total;
				if ( $jcalpro_total >= self::LARGE_BYTES ) {
					++$jcalpro_large;
				}
			}

			$jcalpro_rows[] = array(
				'name'   => (string) ( $row['TABLE_NAME'] ?? '' ),
				'engine' => (string) ( $row['ENGINE'] ?? '' ),
				'rows'   => self::number( $row['TABLE_ROWS'] ?? null ),
				'data'   => $jcalpro_data,
				'index'  => $jcalpro_index,
				'total'  => $jcalpro_total,
				'large'  => null !== $jcalpro_total && $jcalpro_total >= self::LARGE_BYTES,
			);
		}

		usort( $jcalpro_rows, static function ( $a, $b ) {
			if ( $a['total'] === $b['total'] ) {
				return strcmp( $a['name'], $b['name'] );
			}
			if ( null === $a['total'] ) {
				return 1;
			}
			if ( null === $b['total'] ) {
				return -1;
			}
			return $b['total'] <=> $a['total'];
		} );

		return array(
			'rows'      => $jcalpro_rows,
			'total'     => $jcalpro_known,
			'unknown'   => $jcalpro_unknown,
			'large'     => $jcalpro_large,
			'truncated' => $jcalpro_truncated,
			'largest'   => array_slice( array_values( array_filter( $jcalpro_rows, static function ( $row ) {
				return null !== $row['total'] && $row['total'] > 0;
			} ) ), 0, 5 ),
		);
	}

	/** Format sizes in units of 1024 bytes rather than decimal MB/GB. */
	public static function size( $bytes ) {
		if ( null === $bytes ) {
			return '—';
		}
		$jcalpro_units = array( 'B', 'KiB', 'MiB', 'GiB', 'TiB', 'PiB' );
		$jcalpro_unit = 0;
		while ( $bytes >= 1024 && $jcalpro_unit < count( $jcalpro_units ) - 1 ) {
			$bytes /= 1024;
			++$jcalpro_unit;
		}
		return number_format_i18n( $bytes, 0 === $jcalpro_unit ? 0 : 1 ) . ' ' . $jcalpro_units[ $jcalpro_unit ];
	}
}
