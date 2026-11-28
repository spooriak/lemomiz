<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Stock_Manager {
	public static function apply_production_to_stock($product_id, $variation_id, $produced, $note = '') {
		if (!Lemomiz_FD_Security::can()) {
			return new WP_Error('forbidden', 'شما اجازه‌ی آپدیت موجودی را ندارید.');
		}
		if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
			return new WP_Error('no_woo', 'ووکامرس فعال نیست.');
		}
		$product_id = (int) $product_id;
		$variation_id = (int) $variation_id;
		$produced = (int) $produced;
		if ($produced <= 0) {
			return new WP_Error('bad_qty', 'مقدار تولید باید بزرگ‌تر از صفر باشد.');
		}
		$target_id = $variation_id > 0 ? $variation_id : $product_id;
		$target = wc_get_product($target_id);
		if (!$target) {
			return new WP_Error('no_product', 'محصول یافت نشد.');
		}
		if ('variable' === $target->get_type() && 0 === $variation_id) {
			return new WP_Error(
				'need_variation',
				'این محصول متغیر (variable) است. برای آپدیت موجودی باید یک variation مشخص انتخاب شود.'
			);
		}
		$old_stock = $target->get_stock_quantity();
		$old_stock = null === $old_stock ? 0 : (int) $old_stock;
		$new_stock = $old_stock + $produced;
		if (!$target->get_manage_stock()) {
			$target->set_manage_stock(true);
		}
		$target->set_stock_quantity($new_stock);
		$target->set_stock_status($new_stock > 0 ? 'instock' : 'outofstock');
		$target->save();
		$log_id = self::log_stock_change(
			$product_id,
			$variation_id,
			$target->get_name(),
			$old_stock,
			$produced,
			$new_stock,
			true,
			$note
		);
		Lemomiz_FD_Calculator::flush_all_cache();
		return [
			'old_stock' => $old_stock,
			'new_stock' => $new_stock,
			'stock_log_id' => $log_id,
			'product_name' => $target->get_name()
		];
	}
	public static function revert_production_from_stock($product_id, $variation_id, $qty, $note = '') {
		if (!Lemomiz_FD_Security::can()) {
			return new WP_Error('forbidden', 'شما اجازه‌ی تغییر موجودی را ندارید.');
		}
		if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
			return new WP_Error('no_woo', 'ووکامرس فعال نیست.');
		}
		$product_id = (int) $product_id;
		$variation_id = (int) $variation_id;
		$qty = (int) $qty;
		if ($qty <= 0) {
			return new WP_Error('bad_qty', 'تعداد نامعتبر است.');
		}
		$target_id = $variation_id > 0 ? $variation_id : $product_id;
		$target = wc_get_product($target_id);
		if (!$target) {
			return new WP_Error('no_product', 'محصول یافت نشد.');
		}
		$old_stock = $target->get_stock_quantity();
		$old_stock = null === $old_stock ? 0 : (int) $old_stock;
		$new_stock = max(0, $old_stock - $qty);
		if (!$target->get_manage_stock()) {
			$target->set_manage_stock(true);
		}
		$target->set_stock_quantity($new_stock);
		$target->set_stock_status($new_stock > 0 ? 'instock' : 'outofstock');
		$target->save();
		$log_id = self::log_stock_change(
			$product_id,
			$variation_id,
			$target->get_name(),
			$old_stock,
			$qty,
			$new_stock,
			true,
			'برگشت موجودی هنگام حذف رکورد تولید. ' . $note,
			'revert'
		);
		Lemomiz_FD_Calculator::flush_all_cache();
		return ['old_stock' => $old_stock, 'new_stock' => $new_stock, 'stock_log_id' => $log_id];
	}
	public static function log_stock_change(
		$product_id,
		$variation_id,
		$name,
		$old,
		$produced,
		$new,
		$applied,
		$note,
		$direction = 'add'
	) {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('stock_logs');
		$wpdb->insert(
			$table,
			[
				'woo_product_id' => (int) $product_id,
				'variation_id' => $variation_id > 0 ? (int) $variation_id : null,
				'product_name_snapshot' => substr((string) $name, 0, 191),
				'old_stock' => (int) $old,
				'produced_quantity' => (int) $produced,
				'new_stock' => (int) $new,
				'direction' => 'revert' === $direction ? 'revert' : 'add',
				'applied_to_woocommerce' => $applied ? 1 : 0,
				'user_id' => get_current_user_id(),
				'note' => $note,
				'created_at' => current_time('mysql')
			],
			['%d', '%d', '%s', '%d', '%d', '%d', '%s', '%d', '%d', '%s', '%s']
		);
		return (int) $wpdb->insert_id;
	}
	public static function get_logs($limit = 50) {
		global $wpdb;
		$table = Lemomiz_FD_Database::table('stock_logs');
		$limit = (int) $limit;
		return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit), ARRAY_A);
	}
}
