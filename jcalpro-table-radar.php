<?php
/**
 * Plugin Name: JCALPRO Table Radar
 * Plugin URI: https://jcal.pro/
 * Description: A read-only database metadata inventory for WordPress administrators.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Joseph (Joe) Calcagno
 * Author URI: https://jcal.pro/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: jcalpro-table-radar
 *
 * @package JcalPro\TableRadar
 */

namespace JcalPro\TableRadar;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-jcalpro-navigation.php';
require_once __DIR__ . '/includes/class-jcalpro-inventory.php';
require_once __DIR__ . '/includes/class-jcalpro-table-radar.php';

add_action( 'init', static function () {
	Plugin::boot( __FILE__ );
} );
