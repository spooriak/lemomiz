<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_WooCommerce_Reader {
	public static function is_active() {
		return class_exists('WooCommerce') && function_exists('wc_get_products');
	}
	public static function get_product_rows($page = 1, $per_page = 20, $search = '') {
		if (!self::is_active()) {
			return ['items' => [], 'total' => 0, 'pages' => 0];
		}
		$page = max(1, (int) $page);
		$per_page = max(1, min(100, (int) $per_page));
		$args = [
			'status' => ['publish', 'private'],
			'limit' => $per_page,
			'page' => $page,
			'paginate' => true,
			'orderby' => 'title',
			'order' => 'ASC',
			'return' => 'objects'
		];
		if ('' !== $search) {
			$args['s'] = sanitize_text_field($search);
		}
		$results = wc_get_products($args);
		$items = [];
		foreach ($results->products as $product) {
			if (!is_a($product, 'WC_Product')) {
				continue;
			}
			$pid = $product->get_id();
			$type = $product->get_type();
			$row = [
				'product_id' => $pid,
				'name' => $product->get_name(),
				'type' => $type,
				'sku' => $product->get_sku(),
				'image' => wp_get_attachment_image_url($product->get_image_id(), 'thumbnail'),
				'image_md' => wp_get_attachment_image_url($product->get_image_id(), 'medium'),
				'permalink' => get_permalink($pid),
				'edit_link' => get_edit_post_link($pid, ''),
				'price' => (float) $product->get_price(),
				'stock' => $product->get_stock_quantity(),
				'variations' => []
			];
			if ('variable' === $type && method_exists($product, 'get_children')) {
				foreach ($product->get_children() as $vid) {
					$v = wc_get_product($vid);
					if (!$v) {
						continue;
					}
					$row['variations'][] = [
						'id' => $vid,
						'name' => wc_get_formatted_variation($v, true, false, false),
						'price' => (float) $v->get_price(),
						'stock' => $v->get_stock_quantity()
					];
				}
			}
			$items[] = $row;
		}
		return ['items' => $items, 'total' => (int) $results->total, 'pages' => (int) $results->max_num_pages];
	}
	public static function get_products_for_select($limit = 300) {
		if (!self::is_active()) {
			return [];
		}
		$products = wc_get_products([
			'status' => ['publish', 'private'],
			'limit' => (int) $limit,
			'orderby' => 'title',
			'order' => 'ASC',
			'return' => 'objects'
		]);
		$out = [];
		foreach ($products as $p) {
			if (!is_a($p, 'WC_Product')) {
				continue;
			}
			$out[] = [
				'id' => $p->get_id(),
				'name' => $p->get_name(),
				'sku' => $p->get_sku(),
				'type' => $p->get_type(),
				'stock' => $p->get_stock_quantity()
			];
		}
		return $out;
	}
	public static function get_order_basic($order_id) {
		if (!self::is_active()) {
			return null;
		}
		$order = wc_get_order($order_id);
		if (!$order || !is_a($order, 'WC_Order') || 'shop_order' !== $order->get_type()) {
			return null;
		}
		$date = $order->get_date_created();
		return [
			'id' => $order_id,
			'number' => $order->get_order_number(),
			'date' => $date ? $date->date('Y-m-d') : current_time('Y-m-d'),
			'total' => (float) $order->get_total(),
			'payment_title' => self::normalize_payment_title(
				$order->get_payment_method_title(),
				$order->get_payment_method()
			),
			'payment_method' => $order->get_payment_method()
		];
	}
	public static function wholesale_tiers() {
		$raw = Lemomiz_FD_Settings::get('wholesale_tiers', '');
		$arr = is_string($raw) ? json_decode($raw, true) : $raw;
		$out = [];
		foreach ((array) $arr as $t) {
			if (is_array($t) && (int) ($t['min'] ?? 0) > 0 && (float) ($t['pct'] ?? 0) > 0) {
				$out[] = ['min' => (int) $t['min'], 'pct' => (float) $t['pct']];
			}
		}
		usort($out, function ($a, $b) {
			return $a['min'] <=> $b['min'];
		});
		return $out;
	}
	public static function wholesale_cfg() {
		$raw = Lemomiz_FD_Settings::get('wholesale_cfg', '');
		$cfg = is_string($raw) && '' !== $raw ? json_decode($raw, true) : [];
		$cfg = is_array($cfg) ? $cfg : [];
		$def = [
			'title' => (string) Lemomiz_FD_Settings::get('sender_name', 'لمومیز'),
			'phone' => (string) Lemomiz_FD_Settings::get('sender_phone', ''),
			'web' => (string) Lemomiz_FD_Settings::get('sender_web', ''),
			'instagram' => '',
			'telegram' => (string) Lemomiz_FD_Settings::get('sender_messenger', ''),
			'note' => ''
		];
		foreach ($def as $k => $v) {
			if (!isset($cfg[$k]) || '' === trim((string) $cfg[$k])) {
				$cfg[$k] = $v;
			}
		}
		return $cfg;
	}
	public static function catalog_data($ids) {
		$list = [];
		if (self::is_active()) {
			$args = [
				'status' => ['publish'],
				'limit' => 300,
				'orderby' => 'menu_order title',
				'order' => 'ASC',
				'return' => 'objects'
			];
			if ($ids) {
				$args['include'] = array_slice(array_map('absint', $ids), 0, 300);
			}
			foreach ((array) wc_get_products($args) as $p) {
				if (!is_a($p, 'WC_Product') || in_array($p->get_type(), ['variation', 'grouped'], true)) {
					continue;
				}
				$desc = $p->get_short_description() ? $p->get_short_description() : $p->get_description();
				$desc = wp_trim_words(wp_strip_all_tags(strip_shortcodes((string) $desc)), 26, '…');
				$attrs = [];
				foreach ($p->get_attributes() as $key => $attr) {
					if (count($attrs) >= 4) {
						break;
					}
					if (is_a($attr, 'WC_Product_Attribute') && !$attr->get_visible() && !$attr->get_variation()) {
						continue;
					}
					$val = wp_strip_all_tags((string) $p->get_attribute($key));
					if ('' === $val) {
						continue;
					}
					$parts = array_map('trim', explode(',', str_replace('|', ',', $val)));
					$attrs[] = [
						'name' => wc_attribute_label(
							is_a($attr, 'WC_Product_Attribute') ? $attr->get_name() : $key,
							$p
						),
						'value' => implode('، ', array_slice($parts, 0, 4)) . (count($parts) > 4 ? '…' : '')
					];
				}
				$is_var = $p->is_type('variable');
				$min = $is_var ? (float) $p->get_variation_price('min', true) : (float) $p->get_price();
				$max = $is_var ? (float) $p->get_variation_price('max', true) : (float) $p->get_price();
				$img = wp_get_attachment_image_url($p->get_image_id(), 'large');
				$list[] = [
					'id' => (int) $p->get_id(),
					'name' => wp_strip_all_tags($p->get_name()),
					'sku' => (string) $p->get_sku(),
					'desc' => $desc,
					'attrs' => $attrs,
					'min' => $min,
					'max' => $max,
					'vars' => $is_var ? count($p->get_children()) : 0,
					'image' => $img ? $img : '',
					'stock' => $p->is_in_stock()
				];
			}
		}
		$logo_id = (int) Lemomiz_FD_Settings::get('logo_id', 0);
		$today = current_time('Y-m-d');
		return [
			'products' => $list,
			'tiers' => self::wholesale_tiers(),
			'cfg' => self::wholesale_cfg(),
			'logo' => $logo_id ? (string) wp_get_attachment_image_url($logo_id, 'medium') : '',
			'date' => Lemomiz_FD_Jalali::to_shamsi_string($today, false),
			'until' => Lemomiz_FD_Jalali::to_shamsi_string(gmdate('Y-m-d', strtotime($today . ' +7 days')), false),
			'currency' => (string) Lemomiz_FD_Settings::get('currency_label', 'تومان')
		];
	}
	public static function label_data($ids) {
		if (!self::is_active()) {
			return [];
		}
		$out = [];
		$states = [];
		foreach (array_slice(array_unique(array_map('absint', (array) $ids)), 0, 400) as $id) {
			$order = $id ? wc_get_order($id) : null;
			if (!$order || !is_a($order, 'WC_Order') || 'shop_order' !== $order->get_type()) {
				continue;
			}
			$ship = '' !== trim((string) $order->get_shipping_address_1());
			$country = $ship ? $order->get_shipping_country() : $order->get_billing_country();
			$country = $country ? $country : 'IR';
			if (!isset($states[$country])) {
				$states[$country] =
					function_exists('WC') && WC()->countries ? (array) WC()->countries->get_states($country) : [];
			}
			$code = $ship ? $order->get_shipping_state() : $order->get_billing_state();
			$name = $ship ? trim($order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name()) : '';
			$name =
				'' !== $name ? $name : trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
			$phone = method_exists($order, 'get_shipping_phone') ? trim((string) $order->get_shipping_phone()) : '';
			$items = [];
			foreach ($order->get_items() as $item) {
				if (is_a($item, 'WC_Order_Item_Product')) {
					$items[] = ['name' => wp_strip_all_tags($item->get_name()), 'qty' => (int) $item->get_quantity()];
				}
			}
			$out[] = [
				'id' => (int) $id,
				'number' => (string) $order->get_order_number(),
				'name' => Lemomiz_FD_Translit::name_to_fa($name),
				'state' => isset($states[$country][$code])
					? html_entity_decode((string) $states[$country][$code], ENT_QUOTES, 'UTF-8')
					: (string) $code,
				'city' => (string) ($ship ? $order->get_shipping_city() : $order->get_billing_city()),
				'address' => trim(
					implode(
						'، ',
						array_filter([
							$ship ? $order->get_shipping_address_1() : $order->get_billing_address_1(),
							$ship ? $order->get_shipping_address_2() : $order->get_billing_address_2()
						])
					)
				),
				'postcode' => (string) ($ship ? $order->get_shipping_postcode() : $order->get_billing_postcode()),
				'phone' => '' !== $phone ? $phone : (string) $order->get_billing_phone(),
				'items' => $items
			];
		}
		return $out;
	}
	public static function get_orders_page($page = 1, $per_page = 40) {
		if (!self::is_active()) {
			return [];
		}
		$statuses = Lemomiz_FD_Settings::valid_statuses();
		$orders = wc_get_orders([
			'type' => 'shop_order',
			'status' => $statuses,
			'limit' => $per_page,
			'page' => $page,
			'orderby' => 'date',
			'order' => 'DESC',
			'paginate' => false
		]);
		$out = [];
		foreach ((array) $orders as $order) {
			if (!is_a($order, 'WC_Order') || 'shop_order' !== $order->get_type()) {
				continue;
			}
			$date = $order->get_date_created();
			$out[] = [
				'id' => $order->get_id(),
				'number' => $order->get_order_number(),
				'date' => $date ? $date->date('Y-m-d') : current_time('Y-m-d'),
				'total' => (float) $order->get_total(),
				'payment_title' => self::normalize_payment_title(
					$order->get_payment_method_title(),
					$order->get_payment_method()
				),
				'payment_method' => $order->get_payment_method()
			];
		}
		return $out;
	}
	public static function get_month_sales($jy, $jm) {
		static $memo = [];
		$k = (int) $jy . '_' . (int) $jm;
		if (isset($memo[$k])) {
			return $memo[$k];
		}
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$end = substr($range['end'], 0, 10);
		$past = $end < current_time('Y-m-d');
		$tkey = Lemomiz_FD_Calculator::CACHE_PREFIX . 'sales_' . $k;
		if ($past) {
			$cached = get_transient($tkey);
			if (is_array($cached)) {
				$memo[$k] = $cached;
				return $cached;
			}
		}
		$out = self::get_range_sales(substr($range['start'], 0, 10), $end);
		if ($past && isset($out['orders']) && count((array) $out['orders']) < 1500) {
			set_transient($tkey, $out, 30 * MINUTE_IN_SECONDS);
		}
		$memo[$k] = $out;
		return $out;
	}
	public static function normalize_payment_title($title, $method = '') {
		$title = trim((string) $title);
		$hay = mb_strtolower($title . ' ' . (string) $method);
		$norm = str_replace(["\xE2\x80\x8C", ' '], '', $hay);
		if (false !== mb_strpos($norm, 'ترب') || false !== strpos($norm, 'torob')) {
			return 'ترب‌پی';
		}
		return '' !== $title ? $title : 'نامشخص';
	}
	public static function get_today_sales() {
		if (!self::is_active()) {
			return ['count' => 0, 'total' => 0.0];
		}
		$today = current_time('Y-m-d');
		$s = self::get_range_sales($today, $today);
		return ['count' => (int) $s['order_count'], 'total' => (float) $s['total_revenue']];
	}
	public static function get_daily_sales($jy, $jm) {
		$out = ['labels' => [], 'revenue' => [], 'count' => []];
		if (!self::is_active()) {
			return $out;
		}
		$range = Lemomiz_FD_Jalali::shamsi_month_range($jy, $jm);
		$s = self::get_range_sales(substr($range['start'], 0, 10), substr($range['end'], 0, 10));
		$rev = [];
		$cnt = [];
		foreach ($s['orders'] as $o) {
			if (empty($o['date'])) {
				continue;
			}
			[$djy, $djm, $djd] = Lemomiz_FD_Jalali::gregorian_to_jalali(
				substr($o['date'], 0, 4),
				substr($o['date'], 5, 2),
				substr($o['date'], 8, 2)
			);
			if ((int) $djm !== (int) $jm) {
				continue;
			}
			$djd = (int) $djd;
			$rev[$djd] = (isset($rev[$djd]) ? $rev[$djd] : 0) + (float) $o['total'];
			$cnt[$djd] = (isset($cnt[$djd]) ? $cnt[$djd] : 0) + 1;
		}
		$len = $jm <= 6 ? 31 : ($jm <= 11 ? 30 : 29);
		if (12 === (int) $jm) {
			$g = Lemomiz_FD_Jalali::jalali_to_gregorian($jy, 12, 30);
			$back = Lemomiz_FD_Jalali::gregorian_to_jalali($g[0], $g[1], $g[2]);
			if ((int) $back[1] === 12 && (int) $back[2] === 30) {
				$len = 30;
			}
		}
		for ($d = 1; $d <= $len; $d++) {
			$out['labels'][] = Lemomiz_FD_Jalali::to_persian_digits($d);
			$out['revenue'][] = round(isset($rev[$d]) ? $rev[$d] : 0);
			$out['count'][] = isset($cnt[$d]) ? $cnt[$d] : 0;
		}
		return $out;
	}
	public static function get_range_sales($start_g, $end_g, $extra_statuses = null) {
		$empty = [
			'total_revenue' => 0.0,
			'total_shipping' => 0.0,
			'total_discount' => 0.0,
			'order_count' => 0,
			'product_qty' => [],
			'product_rev' => [],
			'orders' => []
		];
		if (!self::is_active()) {
			return $empty;
		}
		$statuses = null !== $extra_statuses ? $extra_statuses : Lemomiz_FD_Settings::valid_statuses();
		$result = $empty;
		$page = 1;
		$per_page = 100;
		do {
			$orders = wc_get_orders([
				'type' => 'shop_order',
				'status' => $statuses,
				'date_created' => $start_g . '...' . $end_g,
				'limit' => $per_page,
				'page' => $page,
				'orderby' => 'date',
				'order' => 'DESC',
				'return' => 'objects'
			]);
			if (empty($orders)) {
				break;
			}
			foreach ($orders as $order) {
				if (!is_a($order, 'WC_Order') || 'shop_order' !== $order->get_type()) {
					continue;
				}
				$result['order_count']++;
				$result['total_revenue'] += (float) $order->get_total();
				$result['total_shipping'] += (float) $order->get_shipping_total();
				$result['total_discount'] += (float) $order->get_total_discount();
				$items_detail = [];
				foreach ($order->get_items() as $item) {
					if (!is_a($item, 'WC_Order_Item_Product')) {
						continue;
					}
					$pid = $item->get_product_id();
					$qty = (int) $item->get_quantity();
					$rev = (float) $item->get_total();
					if (!isset($result['product_qty'][$pid])) {
						$result['product_qty'][$pid] = 0;
						$result['product_rev'][$pid] = 0.0;
					}
					$result['product_qty'][$pid] += $qty;
					$result['product_rev'][$pid] += $rev;
					$items_detail[] = ['name' => $item->get_name(), 'qty' => $qty];
				}
				if (count($result['orders']) < 1000) {
					$result['orders'][] = [
						'id' => $order->get_id(),
						'number' => $order->get_order_number(),
						'date' => $order->get_date_created() ? $order->get_date_created()->date('Y-m-d') : '',
						'total' => (float) $order->get_total(),
						'shipping' => (float) $order->get_shipping_total(),
						'discount' => (float) $order->get_total_discount(),
						'status_key' => $order->get_status(),
						'status' => wc_get_order_status_name($order->get_status()),
						'payment_method' => $order->get_payment_method(),
						'payment_title' => self::normalize_payment_title(
							$order->get_payment_method_title(),
							$order->get_payment_method()
						),
						'item_count' => $order->get_item_count(),
						'items' => $items_detail,
						'customer_name' => trim($order->get_formatted_billing_full_name()),
						'phone' => $order->get_billing_phone(),
						'phone_shipping' => method_exists($order, 'get_shipping_phone')
							? $order->get_shipping_phone()
							: '',
						'email' => $order->get_billing_email(),
						'city' => $order->get_billing_city(),
						'state' => $order->get_billing_state(),
						'address_1' => $order->get_billing_address_1(),
						'address_2' => $order->get_billing_address_2(),
						'postcode' => $order->get_billing_postcode(),
						'created_via' => $order->get_created_via(),
						'edit_url' => admin_url('post.php?post=' . $order->get_id() . '&action=edit'),
						'customer_note' => $order->get_customer_note()
					];
				}
			}
			$page++;
			if ($page > 50) {
				break;
			}
		} while (count($orders) === $per_page);
		return $result;
	}
	public static function get_low_stock($thresholds = [], $default_threshold = 5, $limit = 50) {
		if (!self::is_active()) {
			return [];
		}
		$products = wc_get_products([
			'status' => ['publish'],
			'limit' => (int) $limit,
			'manage_stock' => true,
			'return' => 'objects'
		]);
		$out = [];
		foreach ($products as $p) {
			if (!is_a($p, 'WC_Product')) {
				continue;
			}
			$stock = $p->get_stock_quantity();
			if (null === $stock) {
				continue;
			}
			$pid = $p->get_id();
			$threshold =
				isset($thresholds[$pid]) && $thresholds[$pid] > 0 ? (int) $thresholds[$pid] : (int) $default_threshold;
			if ($stock <= $threshold) {
				$out[] = ['product_id' => $pid, 'name' => $p->get_name(), 'stock' => $stock, 'threshold' => $threshold];
			}
		}
		return $out;
	}
	public static function product_name($pid) {
		$p = $pid && self::is_active() ? wc_get_product((int) $pid) : null;
		return $p ? $p->get_name() : ($pid ? 'محصول #' . (int) $pid : '-');
	}
}
