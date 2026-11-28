<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Invoice {
	const UNPAID_STATUSES = ['pending', 'on-hold', 'failed', 'checkout-draft'];
	private static function t() {
		return Lemomiz_FD_Database::table('invoices');
	}
	public static function prefix($kind) {
		if ('proforma' === $kind) {
			return 'Q';
		}
		$p = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) Lemomiz_FD_Settings::get('invoice_prefix', 'L')));
		return '' !== $p && 'Q' !== $p ? substr($p, 0, 4) : 'L';
	}
	public static function number_base($kind, $jy, $order_number) {
		return self::prefix($kind) . (int) $jy . preg_replace('/[^A-Za-z0-9]/', '', (string) $order_number);
	}
	public static function clamp_suffix($suffix) {
		return max(1, min(99, (int) $suffix));
	}
	public static function format_number($kind, $jy, $order_number, $suffix) {
		return self::number_base($kind, $jy, $order_number) .
			str_pad((string) self::clamp_suffix($suffix), 2, '0', STR_PAD_LEFT);
	}
	private static function order_number($order_id) {
		$o = Lemomiz_FD_WooCommerce_Reader::get_order_basic((int) $order_id);
		return $o ? (string) $o['number'] : (string) (int) $order_id;
	}
	public static function get($order_id, $kind) {
		global $wpdb;
		$t = self::t();
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$t} WHERE order_id = %d AND kind = %s", (int) $order_id, $kind),
			ARRAY_A
		);
		if ($row) {
			$row['data'] = json_decode((string) $row['data_json'], true);
			$row['data'] = is_array($row['data']) ? $row['data'] : [];
		}
		return $row;
	}
	public static function numbers_for($order_ids) {
		global $wpdb;
		$ids = array_filter(array_map('intval', (array) $order_ids));
		if (!$ids) {
			return [];
		}
		$t = self::t();
		$rows = (array) $wpdb->get_results(
			"SELECT order_id, kind, number FROM {$t} WHERE order_id IN (" . implode(',', $ids) . ')',
			ARRAY_A
		);
		$out = [];
		foreach ($rows as $r) {
			$out[(int) $r['order_id']][$r['kind']] = $r['number'];
		}
		return $out;
	}
	public static function save($order_id, $kind, $data, $suffix = 1, $reset = false) {
		global $wpdb;
		$t = self::t();
		$now = current_time('mysql');
		$json = wp_json_encode($data, JSON_UNESCAPED_UNICODE);
		$suffix = self::clamp_suffix($suffix);
		$cur = self::get($order_id, $kind);
		$taken = function ($number, $own_id) use ($wpdb, $t) {
			return (bool) $wpdb->get_var(
				$wpdb->prepare("SELECT id FROM {$t} WHERE number = %s AND id <> %d", $number, (int) $own_id)
			);
		};
		$dup = new WP_Error(
			'lmz_invoice_number',
			'این شماره قبلاً برای برگه‌ی دیگری ثبت شده است؛ دو رقم آخر را عوض کنید.'
		);
		if ($cur) {
			$row = ['data_json' => $json, 'updated_at' => $now];
			$jy = (int) $cur['jy'];
			if ($reset) {
				[$jy] = Lemomiz_FD_Jalali::current_shamsi();
				$row['jy'] = (int) $jy;
				$row['issue_date'] = current_time('Y-m-d');
			}
			$number = self::format_number($kind, $jy, self::order_number($order_id), $suffix);
			if ($number !== $cur['number']) {
				if ($taken($number, $cur['id'])) {
					return $dup;
				}
				$row['seq'] = $suffix;
				$row['number'] = $number;
			}
			$wpdb->update($t, $row, ['id' => (int) $cur['id']]);
			return self::get($order_id, $kind);
		}
		[$jy] = Lemomiz_FD_Jalali::current_shamsi();
		$number = self::format_number($kind, $jy, self::order_number($order_id), $suffix);
		if ($taken($number, 0)) {
			return $dup;
		}
		$row = [
			'order_id' => (int) $order_id,
			'kind' => $kind,
			'jy' => (int) $jy,
			'seq' => $suffix,
			'number' => $number,
			'issue_date' => current_time('Y-m-d'),
			'data_json' => $json,
			'created_by' => get_current_user_id(),
			'created_at' => $now,
			'updated_at' => $now
		];
		$wpdb->suppress_errors(true);
		$ok = $wpdb->insert($t, $row);
		if (!$ok && !self::get($order_id, $kind)) {
			$wpdb->query("ALTER TABLE {$t} DROP INDEX uk_seq");
			$ok = $wpdb->insert($t, $row);
		}
		$wpdb->suppress_errors(false);
		if ($ok) {
			return self::get($order_id, $kind);
		}
		$cur = self::get($order_id, $kind);
		return $cur ? $cur : $dup;
	}
	/** Row discount in toman: a percent of the row, or a per-unit amount times the quantity. */
	public static function row_discount($qty, $unit, $type, $value) {
		$gross = (float) $qty * (float) $unit;
		$disc = 'unit' === $type ? (float) $qty * (float) $value : ($gross * (float) $value) / 100;
		return (float) max(0, min($gross, round($disc)));
	}
	public static function seller() {
		$g = function ($k) {
			return (string) Lemomiz_FD_Settings::get($k, '');
		};
		return [
			'name' => '' !== $g('invoice_seller_name') ? $g('invoice_seller_name') : $g('sender_name'),
			'nid' => '' !== $g('invoice_seller_nid') ? $g('invoice_seller_nid') : $g('sender_national_id'),
			'eco' => $g('invoice_seller_eco'),
			'reg' => $g('invoice_seller_reg'),
			'phone' => $g('sender_phone'),
			'address' => $g('sender_address'),
			'postcode' => $g('invoice_seller_postcode'),
			'web' => $g('sender_web')
		];
	}
	public static function order_payload($order_id) {
		if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
			return null;
		}
		$order = wc_get_order((int) $order_id);
		if (!$order || !is_a($order, 'WC_Order') || 'shop_order' !== $order->get_type()) {
			return null;
		}
		$status = (string) $order->get_status();
		$kind = in_array($status, self::UNPAID_STATUSES, true) ? 'proforma' : 'invoice';
		$items = [];
		foreach ($order->get_items() as $item) {
			if (!is_a($item, 'WC_Order_Item_Product')) {
				continue;
			}
			$qty = max(1, (float) $item->get_quantity());
			$sub = (float) $item->get_subtotal();
			$total = (float) $item->get_total();
			$disc = round(max(0, $sub - $total), 2);
			$items[] = [
				'name' => wp_strip_all_tags($item->get_name()),
				'qty' => $qty,
				'uom' => 'عدد',
				'unit' => round($sub / $qty, 2),
				'disc_type' => $disc > 0 ? 'unit' : 'pct',
				'disc_value' => $disc > 0 ? round($disc / $qty, 2) : 0,
				'discount' => $disc
			];
		}
		foreach ($order->get_fees() as $fee) {
			$items[] = [
				'name' => wp_strip_all_tags($fee->get_name()),
				'qty' => 1,
				'uom' => 'خدمت',
				'unit' => round((float) $fee->get_total(), 2),
				'disc_type' => 'pct',
				'disc_value' => 0,
				'discount' => 0
			];
		}
		$states =
			function_exists('WC') && WC()->countries
				? (array) WC()->countries->get_states(
					$order->get_billing_country() ? $order->get_billing_country() : 'IR'
				)
				: [];
		$state = (string) $order->get_billing_state();
		$state = isset($states[$state]) ? html_entity_decode((string) $states[$state], ENT_QUOTES, 'UTF-8') : $state;
		$address = trim(
			implode('، ', array_filter([$order->get_billing_address_1(), $order->get_billing_address_2()]))
		);
		$terms = 'cash';
		if (class_exists('Lemomiz_FD_Gateway')) {
			$model = Lemomiz_FD_Gateway::match_model_for(
				$order->get_payment_method_title(),
				$order->get_payment_method()
			);
			if ($model && 'installment' === $model['payment_type']) {
				$terms = 'credit';
			}
		}
		$created = $order->get_date_created();
		$nid = (string) $order->get_meta('_billing_national_code');
		$prefill = [
			'buyer' => [
				'name' =>
					Lemomiz_FD_Translit::name_to_fa(
						trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name())
					) . ($order->get_billing_company() ? ' (' . $order->get_billing_company() . ')' : ''),
				'phone' => (string) $order->get_billing_phone(),
				'nid' => $nid,
				'eco' => '',
				'reg' => '',
				'state' => $state,
				'city' => (string) $order->get_billing_city(),
				'address' => $address,
				'postcode' => (string) $order->get_billing_postcode()
			],
			'terms' => $terms,
			'seller' => self::seller(),
			'items' => $items,
			'shipping' => round((float) $order->get_shipping_total(), 2),
			'tax' => round((float) $order->get_total_tax(), 2),
			'payment' => Lemomiz_FD_WooCommerce_Reader::normalize_payment_title(
				$order->get_payment_method_title(),
				$order->get_payment_method()
			),
			'note' => (string) Lemomiz_FD_Settings::get('invoice_note', ''),
			'date' => Lemomiz_FD_Jalali::to_shamsi_string(current_time('Y-m-d'), false)
		];
		[$jy_now] = Lemomiz_FD_Jalali::current_shamsi();
		$saved = [];
		foreach (['invoice', 'proforma'] as $k) {
			$row = self::get($order_id, $k);
			if ($row) {
				$saved[$k] = [
					'number' => $row['number'],
					'suffix' => (int) $row['seq'],
					'jy' => (int) $row['jy'],
					'data' => $row['data'],
					'issue_date' => Lemomiz_FD_Jalali::to_shamsi_string($row['issue_date'], false)
				];
			}
		}
		return [
			'order_id' => (int) $order_id,
			'order_number' => (string) $order->get_order_number(),
			'order_date' => $created ? Lemomiz_FD_Jalali::to_shamsi_string($created->date('Y-m-d'), false) : '',
			'status' => $status,
			'status_label' => wc_get_order_status_name($status),
			'kind' => $kind,
			'total' => round((float) $order->get_total(), 2),
			'prefill' => $prefill,
			'saved' => $saved,
			'base' => [
				'invoice' => self::number_base(
					'invoice',
					isset($saved['invoice']) ? $saved['invoice']['jy'] : $jy_now,
					$order->get_order_number()
				),
				'proforma' => self::number_base(
					'proforma',
					isset($saved['proforma']) ? $saved['proforma']['jy'] : $jy_now,
					$order->get_order_number()
				)
			],
			'fresh_base' => [
				'invoice' => self::number_base('invoice', $jy_now, $order->get_order_number()),
				'proforma' => self::number_base('proforma', $jy_now, $order->get_order_number())
			]
		];
	}
	public static function sanitize($raw) {
		$raw = is_array($raw) ? $raw : [];
		$txt = function ($v, $len = 300) {
			return mb_substr(sanitize_text_field((string) $v), 0, $len);
		};
		$num = function ($v) {
			return max(0, Lemomiz_FD_Security::amount($v));
		};
		$part = function ($src, $keys) use ($txt) {
			$o = [];
			foreach ($keys as $k) {
				$o[$k] = $txt(is_array($src) && isset($src[$k]) ? $src[$k] : '');
			}
			return $o;
		};
		$items = [];
		foreach (array_slice((array) ($raw['items'] ?? []), 0, 60) as $it) {
			if (!is_array($it) || '' === trim((string) ($it['name'] ?? ''))) {
				continue;
			}
			$row = [
				'name' => $txt($it['name']),
				'qty' => $num($it['qty'] ?? 1),
				'uom' => $txt($it['uom'] ?? 'عدد', 20),
				'unit' => $num($it['unit'] ?? 0),
				'discount' => $num($it['discount'] ?? 0)
			];
			$type = (string) ($it['disc_type'] ?? '');
			if (in_array($type, ['pct', 'unit'], true)) {
				$row['disc_type'] = $type;
				$row['disc_value'] = $num($it['disc_value'] ?? 0);
				$row['discount'] = self::row_discount($row['qty'], $row['unit'], $type, $row['disc_value']);
			}
			$items[] = $row;
		}
		return [
			'title' => $txt($raw['title'] ?? '', 60),
			'date' => $txt($raw['date'] ?? '', 20),
			'seller' => $part($raw['seller'] ?? [], [
				'name',
				'nid',
				'eco',
				'reg',
				'phone',
				'address',
				'postcode',
				'web'
			]),
			'buyer' => $part($raw['buyer'] ?? [], [
				'name',
				'phone',
				'nid',
				'eco',
				'reg',
				'state',
				'city',
				'address',
				'postcode'
			]),
			'terms' => in_array($raw['terms'] ?? '', ['cash', 'credit'], true) ? $raw['terms'] : 'cash',
			'items' => $items,
			'shipping' => $num($raw['shipping'] ?? 0),
			'discount' => $num($raw['discount'] ?? 0),
			'tax' => $num($raw['tax'] ?? 0),
			'payment' => $txt($raw['payment'] ?? '', 120),
			'note' => mb_substr(sanitize_textarea_field((string) ($raw['note'] ?? '')), 0, 600)
		];
	}
	public static function init() {
		add_action('add_meta_boxes', [__CLASS__, 'meta_box']);
	}
	public static function meta_box() {
		if (!Lemomiz_FD_Security::can()) {
			return;
		}
		$screens = ['shop_order'];
		if (function_exists('wc_get_page_screen_id')) {
			$screens[] = wc_get_page_screen_id('shop-order');
		}
		foreach (array_unique($screens) as $screen) {
			add_meta_box('lemomiz-fd-invoice', 'فاکتور لمومیز', [__CLASS__, 'meta_box_html'], $screen, 'side', 'high');
		}
	}
	public static function meta_box_html($post_or_order) {
		$id = is_a($post_or_order, 'WP_Post')
			? (int) $post_or_order->ID
			: (is_object($post_or_order) && method_exists($post_or_order, 'get_id')
				? (int) $post_or_order->get_id()
				: 0);
		if (!$id) {
			return;
		}
		$nums = self::numbers_for([$id]);
		$url = Lemomiz_FD_Admin_App::view_url('sales', null, null, ['lmz_invoice' => $id]);
		echo '<p>';
		foreach ((array) ($nums[$id] ?? []) as $k => $n) {
			echo esc_html('proforma' === $k ? 'پیش‌فاکتور: ' : 'فاکتور: ') . '<code>' . esc_html($n) . '</code><br>';
		}
		echo '</p><a class="button button-primary" href="' . esc_url($url) . '">صدور فاکتور / پیش‌فاکتور</a>';
	}
}
