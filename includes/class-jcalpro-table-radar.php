<?php
/**
 * Admin integration for Table Radar.
 *
 * @package JcalPro\TableRadar
 */

namespace JcalPro\TableRadar;

use JcalPro\Admin\Navigation;

defined( 'ABSPATH' ) || exit;

final class Plugin {
	const VERSION = '1.0.0';
	const SLUG = 'jcalpro-table-radar';
	const SCAN_ACTION = 'jcalpro_table_radar_scan';
	const NONCE = 'jcalpro_table_radar_nonce';

	private $plugin_file;

	public static function boot( $plugin_file ) {
		if ( ! is_admin() ) {
			return;
		}

		$jcalpro_plugin = new self( $plugin_file );
		Navigation::add_tool(
			self::SLUG,
			__( 'Table Radar', 'jcalpro-table-radar' ),
			__( 'Find the largest WordPress database tables using read-only metadata.', 'jcalpro-table-radar' ),
			array( $jcalpro_plugin, 'render_page' )
		);
		add_action( 'admin_enqueue_scripts', array( $jcalpro_plugin, 'enqueue_assets' ) );
	}

	private function __construct( $plugin_file ) {
		$this->plugin_file = $plugin_file;
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( Navigation::hook( self::SLUG ) !== $hook_suffix || ! current_user_can( Navigation::CAPABILITY ) ) {
			return;
		}

		$jcalpro_url = plugin_dir_url( $this->plugin_file ) . 'assets/';
		wp_enqueue_style( self::SLUG, $jcalpro_url . 'jcalpro-table-radar.css', array(), self::VERSION );
		wp_enqueue_script( self::SLUG, $jcalpro_url . 'jcalpro-table-radar.js', array(), self::VERSION, true );
	}

	/** The scan is manual, capability-checked and protected by a WP nonce. */
	public function render_page() {
		if ( ! current_user_can( Navigation::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'jcalpro-table-radar' ), '', array( 'response' => 403 ) );
		}

		$jcalpro_inventory = null;
		$jcalpro_error     = null;
		$jcalpro_supported = ! is_multisite();

		if ( $jcalpro_supported && isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST[ self::SCAN_ACTION ] ) ) {
			check_admin_referer( self::SCAN_ACTION, self::NONCE );

			$jcalpro_response = Inventory::inspect();
			if ( is_wp_error( $jcalpro_response ) ) {
				$jcalpro_error = $jcalpro_response->get_error_message();
			} else {
				$jcalpro_inventory = $jcalpro_response;
			}
		}

		require plugin_dir_path( $this->plugin_file ) . 'views/admin-page.php';
	}
}
