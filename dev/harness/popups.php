<?php
// Harness page: the transaction and account-transaction popups with sample spaces and accounts.
class Lemomiz_FD_Personnel {
	public static function all() { return array( array( 'id' => 1, 'full_name' => 'علی رضایی', 'role' => 'مدیر', 'space_id' => 2, 'account_id' => 3, 'monthly_salary' => 30000000 ), array( 'id' => 2, 'full_name' => 'سارا احمدی', 'role' => 'طراح', 'space_id' => 3, 'account_id' => 4, 'monthly_salary' => 25000000 ) ); }
	public static function salary_for( $p, $y, $m ) { return $p['monthly_salary']; }
}
class Lemomiz_FD_Calculator { public static function expense_categories() { return array( 'general' => 'هزینه عمومی', 'salary' => 'حقوق', 'ads' => 'تبلیغات', 'shipping' => 'ارسال', 'packaging' => 'بسته‌بندی', 'fee' => 'کارمزد تراکنش', 'rent' => 'اجاره' ); } }
require __DIR__ . '/fixtures.php';
$cur = 'تومان';
?><!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/plugin/assets/css/admin-app.css"></head>
<body class="lemomiz-fd-fullscreen"><div class="lmz-app" style="padding:16px">
<p><button type="button" class="lmz-btn" data-lmz-open="#lmz-pop-txn" id="open-txn">ثبت تراکنش</button>
<button type="button" class="lmz-btn" data-lmz-open="#lmz-pop-ftx" id="open-ftx">تراکنش حساب</button></p>
<p>نمایش حساب: <?php echo Lemomiz_FD_Finspace::account_html( 1 ); ?> و <?php echo Lemomiz_FD_Finspace::account_html( 3 ); ?></p>
<?php require $dir . '/templates/partials/popup-txn.php'; ?>
<?php require $dir . '/templates/partials/popup-ftx.php'; ?>
</div>
<div id="lmz-toast" class="lmz-toast" hidden></div><div id="lmz-modal-root"></div>
<script>var LemomizFD = <?php echo json_encode( array( 'ajaxUrl' => '/ajax', 'nonce' => 'x', 'action' => 'lemomiz_finance', 'currency' => 'تومان', 'jy' => 1405, 'jm' => 9, 'months' => array(), 'assetUrl' => '/plugin/assets/' ) ); ?>;</script>
<script src="/plugin/assets/js/admin-app.js"></script></body></html>
