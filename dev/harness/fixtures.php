<?php
// Sample spaces, accounts and gateway installments shared by the harness pages.
require_once $dir . '/includes/class-finspace.php';
FakeWpdb::$rows = array(
	'fin_spaces' => array(
		array( 'id' => 1, 'name' => 'لمومیز', 'space_type' => 'business', 'is_active' => 1 ),
		array( 'id' => 2, 'name' => 'علی', 'space_type' => 'personal', 'is_active' => 1 ),
		array( 'id' => 3, 'name' => 'سارا', 'space_type' => 'personal', 'is_active' => 1 ),
	),
	'fin_accounts' => array(
		array( 'id' => 1, 'space_id' => 1, 'name' => 'ملی-کوتاه مدت', 'is_active' => 1 ),
		array( 'id' => 2, 'space_id' => 1, 'name' => 'صندوق نقدی', 'is_active' => 1 ),
		array( 'id' => 3, 'space_id' => 2, 'name' => 'ملت-جاری', 'is_active' => 1 ),
		array( 'id' => 4, 'space_id' => 3, 'name' => 'سامان-جاری', 'is_active' => 1 ),
	),
	'payment_receivables' => array(
		array( 'id' => 11, 'order_id' => 8301, 'order_number' => '8301', 'payment_model_id' => 1, 'gateway_name' => 'اسنپ‌پی ۴ قسطه', 'installment_number' => 2, 'total_installments' => 4, 'due_date' => '2026-11-25', 'gross_installment_amount' => 2500000, 'fee_amount' => 150000, 'net_expected_amount' => 2350000, 'actual_paid_amount' => null, 'paid_status' => 'unpaid', 'account_id' => 0, 'difference_amount' => 0 ),
		array( 'id' => 12, 'order_id' => 8320, 'order_number' => '8320', 'payment_model_id' => 1, 'gateway_name' => 'اسنپ‌پی ۴ قسطه', 'installment_number' => 1, 'total_installments' => 4, 'due_date' => '2026-12-05', 'gross_installment_amount' => 1800000, 'fee_amount' => 108000, 'net_expected_amount' => 1692000, 'actual_paid_amount' => 1692000, 'paid_status' => 'paid', 'account_id' => 3, 'difference_amount' => 0 ),
	),
);
