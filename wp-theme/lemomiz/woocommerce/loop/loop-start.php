<?php
/**
 * Product loop start.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;
$lmz_cols = (int) wc_get_loop_prop( 'columns' );
?>
<ul class="pc-grid products<?php echo 3 === $lmz_cols ? ' cols-3' : ''; ?>">
