<?php
if (!defined('ABSPATH')) {
	exit();
}
class Lemomiz_FD_Customers {
	const CACHE_KEY = 'lemomiz_fd_customers_';
	public static function iran_states() {
		if (function_exists('WC') && WC()->countries) {
			$states = WC()->countries->get_states('IR');
			if (is_array($states) && $states) {
				return $states;
			}
		}
		return [];
	}
	public static function order_source($order, $email) {
		$meta_keys = [
			'_wc_order_attribution_utm_source',
			'_wc_order_attribution_source_type',
			'_wc_order_attribution_referrer',
			'utm_source',
			'_utm_source'
		];
		foreach ($meta_keys as $mk) {
			$val = $order->get_meta($mk);
			if ($val) {
				return wp_strip_all_tags((string) $val);
			}
		}
		if ($email) {
			global $wpdb;
			$table = Lemomiz_FD_Database::table('customer_meta');
			$src = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT acquisition_source FROM {$table} WHERE customer_key = %s AND order_id IS NULL ORDER BY id DESC LIMIT 1",
					strtolower($email)
				)
			);
			if ($src) {
				return $src;
			}
		}
		return 'نامشخص';
	}
	public static function analyze($jy = null, $filters = [], $refresh = false) {
		$jy = $jy ? (int) $jy : 0;
		$from = !empty($filters['from']) ? $filters['from'] : null;
		$to = !empty($filters['to']) ? $filters['to'] : null;
		$status = !empty($filters['status']) ? $filters['status'] : null;
		if (!$from && !$to && $jy) {
			$range = Lemomiz_FD_Jalali::shamsi_year_range($jy);
			$from = substr($range['start'], 0, 10);
			$to = substr($range['end'], 0, 10);
		}
		$key = self::CACHE_KEY . md5((string) $from . '|' . (string) $to . '|' . (string) $status);
		if (!$refresh) {
			$cached = get_transient($key);
			if (false !== $cached) {
				return self::apply_filters($cached, $filters);
			}
		}
		$data = self::build($from, $to, $status);
		set_transient($key, $data, HOUR_IN_SECONDS * 6);
		return self::apply_filters($data, $filters);
	}
	private static function build($from = null, $to = null, $status = null) {
		$empty = [
			'customers' => [],
			'states' => [],
			'cities' => [],
			'payment_methods' => [],
			'sources' => [],
			'totals' => ['orders' => 0, 'revenue' => 0.0, 'customers' => 0],
			'computed_at' => current_time('mysql')
		];
		if (!Lemomiz_FD_WooCommerce_Reader::is_active()) {
			return $empty;
		}
		$args = [
			'type' => 'shop_order',
			'status' => $status ? [$status] : Lemomiz_FD_Settings::valid_statuses(),
			'limit' => 100,
			'page' => 1,
			'orderby' => 'date',
			'order' => 'ASC',
			'return' => 'objects'
		];
		if ($from && $to) {
			$args['date_created'] = $from . '...' . $to;
		} elseif ($from) {
			$args['date_created'] = '>=' . $from;
		} elseif ($to) {
			$args['date_created'] = '<=' . $to;
		}
		$state_names = self::iran_states();
		$customers = [];
		$page = 1;
		$guard = 0;
		do {
			$args['page'] = $page;
			$orders = wc_get_orders($args);
			if (empty($orders)) {
				break;
			}
			foreach ($orders as $order) {
				if (!is_a($order, 'WC_Order') || !method_exists($order, 'get_order_number')) {
					continue;
				}
				$email = strtolower((string) $order->get_billing_email());
				$cid = (int) $order->get_customer_id();
				$ckey = $email ? $email : ($cid ? 'cust:' . $cid : 'order:' . $order->get_id());
				if (!isset($customers[$ckey])) {
					$state_code = $order->get_billing_state();
					$customers[$ckey] = [
						'key' => $ckey,
						'customer_id' => $cid,
						'name' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()),
						'email' => $email,
						'phone' => $order->get_billing_phone(),
						'state_code' => $state_code,
						'state' => isset($state_names[$state_code]) ? $state_names[$state_code] : $state_code,
						'city' => $order->get_billing_city(),
						'address_1' => $order->get_billing_address_1(),
						'address_2' => $order->get_billing_address_2(),
						'postcode' => $order->get_billing_postcode(),
						'orders' => 0,
						'revenue' => 0.0,
						'first_date' => null,
						'last_date' => null,
						'products' => [],
						'payment_methods' => [],
						'statuses' => [],
						'source' => self::order_source($order, $email)
					];
				}
				$c = &$customers[$ckey];
				$c['orders']++;
				$c['revenue'] += (float) $order->get_total();
				$d = $order->get_date_created() ? $order->get_date_created()->date('Y-m-d') : '';
				if ($d) {
					if (!$c['first_date'] || $d < $c['first_date']) {
						$c['first_date'] = $d;
					}
					if (!$c['last_date'] || $d > $c['last_date']) {
						$c['last_date'] = $d;
					}
				}
				$pm = $order->get_payment_method_title();
				if ($pm) {
					$c['payment_methods'][$pm] = ($c['payment_methods'][$pm] ?? 0) + 1;
				}
				$st = wc_get_order_status_name($order->get_status());
				$c['statuses'][$st] = ($c['statuses'][$st] ?? 0) + 1;
				foreach ($order->get_items() as $item) {
					$pname = $item->get_name();
					$c['products'][$pname] = ($c['products'][$pname] ?? 0) + (int) $item->get_quantity();
				}
				unset($c);
			}
			$page++;
			$guard++;
		} while (count($orders) === 100 && $guard < 60);
		$states = [];
		$cities = [];
		$payments = [];
		$sources = [];
		$tot_orders = 0;
		$tot_rev = 0.0;
		foreach ($customers as $c) {
			$tot_orders += $c['orders'];
			$tot_rev += $c['revenue'];
			if ($c['state']) {
				$states[$c['state']] = $states[$c['state']] ?? ['orders' => 0, 'revenue' => 0.0];
				$states[$c['state']]['orders'] += $c['orders'];
				$states[$c['state']]['revenue'] += $c['revenue'];
			}
			if ($c['city']) {
				$cities[$c['city']] = $cities[$c['city']] ?? ['orders' => 0, 'revenue' => 0.0];
				$cities[$c['city']]['orders'] += $c['orders'];
				$cities[$c['city']]['revenue'] += $c['revenue'];
			}
			foreach ($c['payment_methods'] as $pm => $cnt) {
				$payments[$pm] = ($payments[$pm] ?? 0) + $cnt;
			}
			$src = $c['source'] ? $c['source'] : 'نامشخص';
			$sources[$src] = $sources[$src] ?? ['customers' => 0, 'orders' => 0, 'revenue' => 0.0];
			$sources[$src]['customers']++;
			$sources[$src]['orders'] += $c['orders'];
			$sources[$src]['revenue'] += $c['revenue'];
		}
		uasort($states, function ($a, $b) {
			return $b['revenue'] <=> $a['revenue'];
		});
		uasort($cities, function ($a, $b) {
			return $b['revenue'] <=> $a['revenue'];
		});
		arsort($payments);
		uasort($sources, function ($a, $b) {
			return $b['revenue'] <=> $a['revenue'];
		});
		uasort($customers, function ($a, $b) {
			return $b['revenue'] <=> $a['revenue'];
		});
		return [
			'customers' => array_values($customers),
			'states' => $states,
			'cities' => $cities,
			'payment_methods' => $payments,
			'sources' => $sources,
			'totals' => ['orders' => $tot_orders, 'revenue' => $tot_rev, 'customers' => count($customers)],
			'computed_at' => current_time('mysql')
		];
	}
	private static function apply_filters($data, $filters) {
		$state = isset($filters['state']) ? trim($filters['state']) : '';
		$pm = isset($filters['payment_method']) ? trim($filters['payment_method']) : '';
		$source = isset($filters['source']) ? trim($filters['source']) : '';
		$search = isset($filters['search']) ? trim($filters['search']) : '';
		$repeat = isset($filters['repeat']) ? $filters['repeat'] : '';
		if ('' === $state && '' === $pm && '' === $source && '' === $search && '' === $repeat) {
			return $data;
		}
		$out = [];
		foreach ($data['customers'] as $c) {
			if ('' !== $state && $c['state'] !== $state) {
				continue;
			}
			if ('' !== $source && $c['source'] !== $source) {
				continue;
			}
			if ('' !== $pm && !isset($c['payment_methods'][$pm])) {
				continue;
			}
			if ('' !== $search) {
				$hay = mb_strtolower($c['name'] . ' ' . $c['email'] . ' ' . $c['phone']);
				if (false === mb_strpos($hay, mb_strtolower($search))) {
					continue;
				}
			}
			if ('repeat' === $repeat && $c['orders'] < 2) {
				continue;
			}
			if ('single' === $repeat && $c['orders'] !== 1) {
				continue;
			}
			$out[] = $c;
		}
		$data['customers'] = $out;
		return $data;
	}
	public static function flush() {
		global $wpdb;
		$wpdb->query(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_" .
				self::CACHE_KEY .
				"%' OR option_name LIKE '_transient_timeout_" .
				self::CACHE_KEY .
				"%'"
		);
	}
}
