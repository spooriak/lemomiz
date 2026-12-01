<?php
// Browser harness: the real invoice popup, CSS and JS, with a tiny stand-in for admin-ajax.
require __DIR__ . '/stubs.php';
require __DIR__ . '/fake-wc.php';
Lemomiz_FD_Settings::$v = array( 'invoice_seller_name' => 'فروشگاه لمومیز', 'sender_phone' => '02188776655', 'sender_address' => 'تهران، خیابان بهشتی، پلاک ۲۴' );
$path  = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$store = sys_get_temp_dir() . '/lmz-harness-saved.json';
if ( 0 === strpos( $path, '/plugin/' ) ) {
	$f = realpath( $dir . '/' . substr( $path, 8 ) );
	if ( ! $f || 0 !== strpos( $f, realpath( $dir ) ) || ! is_file( $f ) ) { http_response_code( 404 ); exit; }
	$types = array( 'css' => 'text/css', 'js' => 'application/javascript', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'png' => 'image/png', 'svg' => 'image/svg+xml' );
	header( 'Content-Type: ' . ( $types[ pathinfo( $f, PATHINFO_EXTENSION ) ] ?? 'application/octet-stream' ) );
	readfile( $f );
	exit;
}
if ( '/gateways' === $path ) {
	require __DIR__ . '/gateways-page.php';
	exit;
}
if ( '/popups' === $path ) {
	require __DIR__ . '/popups.php';
	exit;
}
if ( '/ajax' === $path ) {
	header( 'Content-Type: application/json' );
	$route = $_POST['route'] ?? '';
	if ( 'gw_month_receivables' === $route ) {
		require __DIR__ . '/fixtures.php';
		foreach ( array( 'class-gateway', 'class-ajax' ) as $c ) { require_once $dir . '/includes/' . $c . '.php'; }
		$fn = new ReflectionMethod( 'Lemomiz_FD_Ajax', 'gw_month_receivables' );
		$fn->setAccessible( true );
		$fn->invoke( null );
	}
	if ( 'invoice_data' === $route ) {
		$p = Lemomiz_FD_Invoice::order_payload( 9001 );
		if ( is_file( $store ) ) { $p['saved'] = json_decode( file_get_contents( $store ), true ); }
		echo json_encode( array( 'success' => true, 'data' => $p + array( 'message' => '' ) ) );
	} elseif ( 'invoice_save' === $route ) {
		$doc  = Lemomiz_FD_Invoice::sanitize( json_decode( wp_unslash( $_POST['doc'] ?? '' ), true ) );
		$kind = 'proforma' === ( $_POST['kind'] ?? '' ) ? 'proforma' : 'invoice';
		list( $jy ) = Lemomiz_FD_Jalali::current_shamsi();
		$suf  = Lemomiz_FD_Invoice::clamp_suffix( $_POST['suffix'] ?? 1 );
		$num  = Lemomiz_FD_Invoice::format_number( $kind, $jy, '9001', $suf );
		$all  = is_file( $store ) ? json_decode( file_get_contents( $store ), true ) : array();
		$all[ $kind ] = array( 'number' => $num, 'suffix' => $suf, 'jy' => $jy, 'data' => $doc, 'issue_date' => '1405/09/07' );
		file_put_contents( $store, json_encode( $all ) );
		echo json_encode( array( 'success' => true, 'data' => array( 'message' => 'ذخیره شد.', 'number' => $num, 'suffix' => $suf, 'base' => Lemomiz_FD_Invoice::number_base( $kind, $jy, '9001' ), 'issue_date' => '1405/09/07', 'doc' => $doc ) ) );
	} else {
		echo json_encode( array( 'success' => false, 'data' => array( 'message' => 'unknown route' ) ) );
	}
	exit;
}
$cfg = array( 'ajaxUrl' => '/ajax', 'nonce' => 'x', 'action' => 'lemomiz_finance', 'slug' => 'lemomiz-finance', 'jy' => 1405, 'jm' => 9, 'months' => array(), 'currency' => 'تومان', 'assetUrl' => '/plugin/assets/' );
?><!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/plugin/assets/css/admin-app.css"></head>
<body class="lemomiz-fd-fullscreen"><div class="lmz-app"><?php require $dir . '/templates/partials/popup-invoice.php'; ?></div>
<div id="lmz-toast" class="lmz-toast" hidden></div>
<script src="/plugin/assets/vendor/jspdf.umd.min.js"></script>
<script>var LemomizFD = <?php echo json_encode( $cfg ); ?>;</script>
<script src="/plugin/assets/js/admin-app.js"></script></body></html>
