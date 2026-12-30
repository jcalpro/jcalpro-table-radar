<?php
// CLI-only fixtures for metadata handling; no live WordPress or database needed.
if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 403 );
	exit;
}
define( 'ABSPATH', __DIR__ );
define( 'ARRAY_A', 'ARRAY_A' );

$allowed = true;
$multisite = false;
function current_user_can( $capability ) { return $GLOBALS['allowed'] && 'manage_options' === $capability; }
function is_multisite() { return $GLOBALS['multisite']; }
function __( $text, $domain ) { return $text; }
function number_format_i18n( $value, $decimals = 0 ) { return number_format( $value, $decimals ); }
class WP_Error {
	public $code;
	public function __construct( $code, $message ) { $this->code = $code; }
}
require __DIR__ . '/../includes/class-jcalpro-inventory.php';
use JcalPro\TableRadar\Inventory;

function check( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, 'FAIL: ' . $message . PHP_EOL );
		exit( 1 );
	}
}

class FixtureDatabase {
	public $prefix = 'wp_';
	public $last_error = '';
	public $suppressed = false;
	public $prepare_args = array();
	public $result = array();
	public $calls = 0;
	public function esc_like( $value ) { return addcslashes( $value, '_%\\' ); }
	public function prepare( $query, ...$args ) {
		$this->prepare_args = array( $query, $args );
		return $query;
	}
	public function suppress_errors( $next ) {
		$previous = $this->suppressed;
		$this->suppressed = $next;
		return $previous;
	}
	public function get_results( $query, $format ) {
		++$this->calls;
		check( $this->suppressed, 'suppress raw database error output during query' );
		return $this->result;
	}
}
function make_row( $name, $data, $index, $rows = 0 ) {
	return array( 'TABLE_NAME' => $name, 'ENGINE' => 'InnoDB', 'TABLE_ROWS' => $rows, 'DATA_LENGTH' => $data, 'INDEX_LENGTH' => $index );
}
$wpdb = new FixtureDatabase();
$wpdb->result = array(
	make_row( 'wp_actionscheduler_logs', '236260949248', '45487276032', '1079879019' ),
	make_row( 'wp_posts', 1048576, 1048576, 500 ),
	make_row( 'wp_unknown', null, 0, null ),
	make_row( 'other_posts', 1000, 1000 ),
);
$result = Inventory::inspect();
check( 1 === $wpdb->calls, 'one metadata query' );
check( false === $wpdb->suppressed, 'original error suppression restored' );
check( 'wp\\_%' === $wpdb->prepare_args[1][0], 'escaped literal prefix' );
check( 1001 === $wpdb->prepare_args[1][1], 'bounded metadata result' );
check( false !== strpos( $wpdb->prepare_args[0][0], 'information_schema.TABLES' ), 'metadata source' );
check( false !== strpos( $wpdb->prepare_args[0][0], 'TABLE_SCHEMA = DATABASE()' ), 'current database scope' );
check( 3 === count( $result['rows'] ), 'other prefix excluded' );
check( 1 === $result['unknown'] && 1 === $result['large'], 'unknown and large counts' );
check( 'wp_actionscheduler_logs' === $result['largest'][0]['name'], 'largest table first' );
check( null === $result['rows'][2]['rows'] && null === $result['rows'][2]['total'], 'unknown stays unknown' );
check( '1.0 GiB' === Inventory::size( 1073741824 ), 'binary size formatting' );

$wpdb->last_error = 'fixture error';
$wpdb->suppressed = true;
check( Inventory::inspect() instanceof WP_Error, 'database failure' );
check( true === $wpdb->suppressed, 'previous true suppression restored' );
$previous_calls = $wpdb->calls;
$allowed = false;
check( Inventory::inspect() instanceof WP_Error && $previous_calls === $wpdb->calls, 'capability checked before query' );
$allowed = true;
$multisite = true;
check( Inventory::inspect() instanceof WP_Error && $previous_calls === $wpdb->calls, 'multisite blocked before query' );
$many = array_fill( 0, 1001, make_row( 'wp_example', 1, 1 ) );
$summary = Inventory::summarize( $many );
check( $summary['truncated'] && 1000 === count( $summary['rows'] ), 'partial inventory explicitly marked' );
echo "Table Radar metadata fixtures passed.\n";
