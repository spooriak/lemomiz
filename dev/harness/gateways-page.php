<?php
// Harness page: the real gateways template with a fake gateway data layer.
require __DIR__ . '/fixtures.php';
class Lemomiz_FD_Admin_App { public static function view_url( $v, $y = null, $m = null, $q = array() ) { return '/gateways?' . http_build_query( $q ); } }
class Lemomiz_FD_Gateway {
	public static function ensure_month_built() {}
	public static function site_gateways() { return array(); }
	public static function models() { return array( array( 'id' => 1, 'name' => 'اسنپ‌پی ۴ قسطه', 'account_id' => 1 ), array( 'id' => 2, 'name' => 'دیجی‌پی ۳ قسطه', 'account_id' => 2 ) ); }
	public static function month_summary() { return array( 'registered_sales' => 120000000, 'cash_sales' => 60000000, 'installment_sales' => 60000000, 'cash_receipt' => 95400000, 'installment_due' => 35400000, 'actual_received' => 50000000, 'future' => 0, 'overdue' => 0, 'settled_actual' => 0 ); }
	public static function upcoming_schedule() { return array( 'labels' => array( 'دی', 'بهمن' ), 'by_model' => array( array( 'name' => 'اسنپ‌پی', 'data' => array( 1000000, 2000000 ) ) ), 'totals' => array( 1000000, 2000000 ), 'settled' => array( 0, 0 ), 'remaining' => array( 1000000, 2000000 ) ); }
	public static function monthly_aggregate() {
		$base = array( 'fee_percent' => 6, 'extra_fee' => 0, 'actual_received' => null, 'difference' => 0, 'status' => 'unsettled', 'actual_date' => null, 'note' => '', 'settlement_id' => 0 );
		return array(
			array( 'payment_model_id' => 1, 'gateway_name' => 'اسنپ‌پی ۴ قسطه', 'order_count' => 12, 'gross' => 40000000, 'fee_amount' => 2400000, 'expected_net' => 37600000, 'net_in_hand' => 37600000, 'account_id' => 1, 'default_account_id' => 1 ) + $base,
			array( 'payment_model_id' => 2, 'gateway_name' => 'دیجی‌پی ۳ قسطه', 'order_count' => 5, 'gross' => 15000000, 'fee_amount' => 900000, 'expected_net' => 14100000, 'extra_fee' => 50000, 'actual_received' => 14000000, 'net_in_hand' => 14000000, 'difference' => -50000, 'status' => 'mismatch', 'actual_date' => '2026-11-30', 'settlement_id' => 7, 'account_id' => 3, 'default_account_id' => 2 ) + $base,
		);
	}
	public static function count_receivables() { return 2; }
	public static function list_receivables() { return FakeWpdb::$rows['payment_receivables']; }
	public static function get_settlement() { return null; }
	public static function unmatched_orders() { return array(); }
	public static function card_to_card_orders() { return array(); }
}
define( 'LEMOMIZ_FD_SLUG', 'lemomiz-finance' );
$jy = 1405; $jm = 9; $ctx = array( 'jm' => 9 );
?><!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/plugin/assets/css/admin-app.css"></head>
<body class="lemomiz-fd-fullscreen"><div class="lmz-app"><div class="lmz-main"><main class="lmz-content"><div id="lmz-toast" class="lmz-toast" hidden></div><div id="lmz-modal-root"></div>
<?php require $dir . '/templates/gateways.php'; ?>
</main></div></div>
<script>var LemomizFD = <?php echo json_encode( array( 'ajaxUrl' => '/ajax', 'nonce' => 'x', 'action' => 'lemomiz_finance', 'currency' => 'تومان', 'jy' => 1405, 'jm' => 9, 'months' => array(), 'assetUrl' => '/plugin/assets/' ) ); ?>;</script>
<script src="/plugin/assets/js/admin-app.js"></script></body></html>
