<?php
// Minimal WordPress/WooCommerce stand-ins so plugin classes can run outside WordPress.
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return (string) $s; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_text_field( $s ) { return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_unslash( $s ) { return $s; }
function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); }
function current_time( $f ) { return 'timestamp' === $f ? time() : gmdate( $f ); }
function get_current_user_id() { return 1; }
function wc_get_order_status_name( $s ) { return $s; }
function selected( $a, $b = true, $echo = true ) { $r = (string) $a === (string) $b ? ' selected=\'selected\'' : ''; if ( $echo ) { echo $r; } return $r; }
function checked( $a, $b = true, $echo = true ) { $r = (string) $a === (string) $b ? ' checked=\'checked\'' : ''; if ( $echo ) { echo $r; } return $r; }
function wp_send_json_success( $d = null ) { echo json_encode( array( 'success' => true, 'data' => $d ) ); exit; }
function wp_send_json_error( $d = null, $code = 400 ) { http_response_code( $code ); echo json_encode( array( 'success' => false, 'data' => $d ) ); exit; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function esc_textarea( $s ) { return esc_html( $s ); }
function esc_js( $s ) { return addslashes( (string) $s ); }
class Lemomiz_FD_Settings { public static $v = array(); public static function get( $k, $d = '' ) { return self::$v[ $k ] ?? $d; } }
class Lemomiz_FD_Database { public static function table( $k ) { return 'wp_lemomiz_finance_' . $k; } }
class FakeWpdb {
	public static $rows = array(); // table suffix => rows returned for any SELECT on that table
	public function prepare( $q, ...$a ) { return $q; }
	public function get_row() { return null; }
	public function get_var() { return null; }
	public function get_col() { return array(); }
	public function get_results( $sql = '' ) {
		foreach ( self::$rows as $table => $rows ) {
			if ( false !== strpos( (string) $sql, 'wp_lemomiz_finance_' . $table . ' ' ) || preg_match( '/wp_lemomiz_finance_' . $table . '$/', (string) $sql ) ) {
				return $rows;
			}
		}
		return array();
	}
}
$GLOBALS['wpdb'] = new FakeWpdb();
$dir = getenv( 'LMZ_PLUGIN_DIR' ) ?: dirname( __DIR__, 2 ) . '/plugin/lemomiz-finance-dashboard';
foreach ( array( 'class-jalali', 'class-security', 'class-ui', 'class-translit', 'class-invoice' ) as $c ) {
	require_once $dir . '/includes/' . $c . '.php';
}
