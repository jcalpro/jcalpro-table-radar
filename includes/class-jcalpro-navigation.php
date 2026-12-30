<?php
/**
 * Shared, dependency-free JCALPRO admin navigation.
 *
 * @package JcalPro\Admin
 */

namespace JcalPro\Admin;

defined( 'ABSPATH' ) || exit;

// Each standalone JCALPRO plugin can ship this same small navigation class.
if ( ! class_exists( __NAMESPACE__ . '\\Navigation', false ) ) {
	final class Navigation {
		const SLUG       = 'jcalpro-tools';
		const CAPABILITY = 'manage_options';

		private static $tools = array();
		private static $hooks = array();
		private static $booted = false;

		/**
		 * Register a tool before the admin_menu action fires.
		 *
		 * @param string   $slug        Unique JCALPRO tool slug.
		 * @param string   $name        Display name.
		 * @param string   $description Plain-text description.
		 * @param callable $callback    Capability-checked page renderer.
		 */
		public static function add_tool( $slug, $name, $description, $callback ) {
			if ( ! is_string( $slug ) || 1 !== preg_match( '/\Ajcalpro-[a-z0-9-]+\z/', $slug ) || self::SLUG === $slug || ! is_callable( $callback ) ) {
				return;
			}

			self::$tools[ $slug ] = array(
				'name'        => $name,
				'description' => $description,
				'callback'    => $callback,
			);

			if ( ! self::$booted ) {
				self::$booted = true;
				add_action( 'admin_menu', array( __CLASS__, 'register' ) );
			}
		}

		/** Register one parent plus the currently installed tools. */
		public static function register() {
			if ( ! current_user_can( self::CAPABILITY ) ) {
				return;
			}

			add_menu_page(
				'JCALPRO',
				'JCALPRO',
				self::CAPABILITY,
				self::SLUG,
				array( __CLASS__, 'render_overview' ),
				'dashicons-dashboard'
			);

			add_submenu_page(
				self::SLUG,
				'JCALPRO',
				'Overview',
				self::CAPABILITY,
				self::SLUG,
				array( __CLASS__, 'render_overview' )
			);

			foreach ( self::$tools as $slug => $tool ) {
				self::$hooks[ $slug ] = add_submenu_page(
					self::SLUG,
					'JCALPRO ' . $tool['name'],
					$tool['name'],
					self::CAPABILITY,
					$slug,
					$tool['callback']
				);
			}
		}

		/** Return the WordPress page hook for a registered tool. */
		public static function hook( $slug ) {
			return isset( self::$hooks[ $slug ] ) ? self::$hooks[ $slug ] : false;
		}

		/** Overview links require the same authorization as each tool. */
		public static function render_overview() {
			if ( ! current_user_can( self::CAPABILITY ) ) {
				wp_die( esc_html( 'You do not have permission to view this page.' ), '', array( 'response' => 403 ) );
			}
			?>
			<div class="wrap jcalpro-tools-overview">
				<h1>JCALPRO</h1>
				<p><?php echo esc_html( 'Administration utilities by Joseph (Joe) Calcagno.' ); ?></p>
				<?php foreach ( self::$tools as $slug => $tool ) : ?>
					<div class="card jcalpro-tools-card">
						<h2><?php echo esc_html( $tool['name'] ); ?></h2>
						<p><?php echo esc_html( $tool['description'] ); ?></p>
						<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . rawurlencode( $slug ) ) ); ?>"><?php echo esc_html( 'Open ' . $tool['name'] ); ?></a></p>
					</div>
				<?php endforeach; ?>
				<p><a href="https://jcal.pro/" target="_blank" rel="noopener noreferrer">jcal.pro</a></p>
			</div>
			<?php
		}
	}
}
