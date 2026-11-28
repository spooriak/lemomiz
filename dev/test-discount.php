<?php
// Per-row invoice discount: percent or per-unit amount, times the quantity. Runs without WordPress.
require __DIR__ . '/harness/stubs.php';
$pass = 0; $fail = 0;
function ck( $name, $ok, $info = '' ) { global $pass, $fail; $ok ? $pass++ : $fail++; echo ( $ok ? 'PASS  ' : 'FAIL  ' ) . $name . ( '' !== $info ? "  ($info)" : '' ) . "\n"; }
$rd = array( 'Lemomiz_FD_Invoice', 'row_discount' );
ck( '20% of 100 x 50,000 = 1,000,000', 1000000.0 === $rd( 100, 50000, 'pct', 20 ) );
ck( '2,000 per unit x 100 = 200,000', 200000.0 === $rd( 100, 50000, 'unit', 2000 ) );
ck( 'percent above 100 is capped at the row amount', 5000000.0 === $rd( 100, 50000, 'pct', 150 ) );
ck( 'per-unit above the unit price is capped', 5000000.0 === $rd( 100, 50000, 'unit', 60000 ) );
ck( '12.5% keeps the fraction', 62500.0 === $rd( 10, 50000, 'pct', 12.5 ) );
$doc = Lemomiz_FD_Invoice::sanitize( array( 'items' => array(
	array( 'name' => 'A', 'qty' => '۱۰۰', 'unit' => '50,000', 'disc_type' => 'pct', 'disc_value' => '۲۰', 'discount' => '1' ),
	array( 'name' => 'B', 'qty' => '100', 'unit' => '50000', 'disc_type' => 'unit', 'disc_value' => '2,000', 'discount' => '1' ),
	array( 'name' => 'C', 'qty' => '3', 'unit' => '1000', 'discount' => '700' ),
	array( 'name' => 'D', 'qty' => '1', 'unit' => '1000', 'disc_type' => 'evil', 'disc_value' => '50', 'discount' => '10' ),
) ) );
$it = $doc['items'];
ck( 'save: percent row total recomputed on the server', 'pct' === $it[0]['disc_type'] && 20.0 === $it[0]['disc_value'] && 1000000.0 === $it[0]['discount'], json_encode( $it[0] ) );
ck( 'save: per-unit row total recomputed on the server', 'unit' === $it[1]['disc_type'] && 200000.0 === $it[1]['discount'], json_encode( $it[1] ) );
ck( 'save: old documents keep their row discount as is', ! isset( $it[2]['disc_type'] ) && 700.0 === $it[2]['discount'] );
ck( 'save: unknown discount type is ignored', ! isset( $it[3]['disc_type'] ) && 10.0 === $it[3]['discount'] );
// Prefill from a WooCommerce order: the order's line discount becomes a per-unit discount.
require __DIR__ . '/harness/fake-wc.php';
$pl = Lemomiz_FD_Invoice::order_payload( 9001 );
$x = $pl['prefill']['items'];
ck( 'prefill: order line discount becomes 2,000 per unit', 'unit' === $x[0]['disc_type'] && 2000.0 === (float) $x[0]['disc_value'] && 200000.0 === (float) $x[0]['discount'], json_encode( $x[0] ) );
ck( 'prefill: a line without discount defaults to percent', 'pct' === $x[1]['disc_type'] && 0 == $x[1]['disc_value'] );
echo "\nTotal: " . ( $pass + $fail ) . " tests, $fail failed\n";
exit( $fail ? 1 : 0 );
