!(function () {
	'use strict';
	var e = window.LemomizFD || {},
		t =
			'<svg class="lmz-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/></svg>';
	function n(e, t) {
		var n = document.getElementById('lmz-toast');
		n
			? ((n.textContent = e),
				(n.className = 'lmz-toast is-show' + (t ? ' is-error' : ' is-ok')),
				(n.hidden = !1),
				window.clearTimeout(n._t),
				(n._t = window.setTimeout(function () {
					((n.hidden = !0), (n.className = 'lmz-toast'));
				}, 3500)))
			: window.alert(e);
	}
	function a(t, a) {
		var l = new URLSearchParams();
		(l.append('action', e.action),
			l.append('nonce', e.nonce),
			l.append('req_id', Date.now().toString(36) + Math.random().toString(36).slice(2, 10)),
			Object.keys(t).forEach(function (e) {
				var n = t[e];
				Array.isArray(n)
					? n.forEach(function (t) {
							l.append(e, null == t ? '' : t);
						})
					: l.append(e, null == n ? '' : n);
			}),
			fetch(e.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: l.toString(),
			})
				.then(function (e) {
					return e.json();
				})
				.then(function (e) {
					e && e.success
						? ((e.data && '' === e.data.message) || n((e.data && e.data.message) || 'انجام شد.', !1),
							a && a(!0, e.data || {}))
						: (n((e && e.data && e.data.message) || 'خطا در انجام عملیات.', !0),
							a && a(!1, (e && e.data) || {}));
				})
				.catch(function () {
					(n('خطای ارتباط با سرور.', !0), a && a(!1, {}));
				}));
	}
	function l(e) {
		var t = {};
		return (
			Array.prototype.forEach.call(e.elements, function (e) {
				if (
					e.name &&
					!e.disabled &&
					'submit' !== e.type &&
					'button' !== e.type &&
					'file' !== e.type &&
					(('checkbox' !== e.type && 'radio' !== e.type) || e.checked)
				) {
					var n = e.value;
					(e.classList && e.classList.contains('lmz-money') && (n = String(n).replace(/[,٬،\s]/g, '')),
						/\[\]$/.test(e.name) ? (t[e.name] = t[e.name] || []).push(n) : (t[e.name] = n));
				}
			}),
			t
		);
	}
	function r() {
		window.setTimeout(function () {
			window.location.reload();
		}, 700);
	}
	function i(e) {
		var t = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
		return String(e).replace(/\d/g, function (e) {
			return t[e];
		});
	}
	function o(e) {
		return String(e).replace(/[۰-۹]/g, function (e) {
			return '۰۱۲۳۴۵۶۷۸۹'.indexOf(e);
		});
	}
	function c(e, t) {
		return ~~(e / t);
	}
	function s(e, t) {
		return e - ~~(e / t) * t;
	}
	function d(e) {
		var t,
			n,
			a,
			l,
			r,
			i = [
				-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456,
				3178,
			],
			o = i.length,
			d = e + 621,
			u = -14,
			m = i[0];
		for (r = 1; r < o && ((n = (t = i[r]) - m), !(e < t)); r += 1)
			((u = u + 8 * c(n, 33) + c(s(n, 33), 4)), (m = t));
		((u = u + 8 * c((l = e - m), 33) + c(s(l, 33) + 3, 4)), 4 === s(n, 33) && n - l == 4 && (u += 1));
		var p = 20 + u - (c(d, 4) - c(3 * (c(d, 100) + 1), 4) - 150);
		return (
			n - l < 6 && (l = l - n + 33 * c(n + 4, 33)),
			-1 === (a = s(s(l + 1, 33) - 1, 4)) && (a = 4),
			{ leap: a, gy: d, march: p }
		);
	}
	function u(e, t) {
		return t <= 6
			? 31
			: t <= 11 ||
				  (function (e) {
						return 0 === d(e).leap;
				  })(e)
				? 30
				: 29;
	}
	function m(e, t, n) {
		var a = c(1461 * (e + c(t - 8, 6) + 100100), 4) + c(153 * s(t + 9, 12) + 2, 5) + n - 34840408;
		return a - c(3 * c(e + 100100 + c(t - 8, 6), 100), 4) + 752;
	}
	function p(e) {
		var t = 4 * e + 139361631;
		t = t + 4 * c(3 * c(4 * e + 183187720, 146097), 4) - 3908;
		var n = 5 * c(s(t, 1461), 4) + 308,
			a = c(s(n, 153), 5) + 1,
			l = s(c(n, 153), 12) + 1;
		return { gy: c(t, 1461) - 100100 + c(8 - l, 6), gm: l, gd: a };
	}
	function f(e, t, n) {
		return (function (e) {
			var t,
				n = p(e).gy,
				a = n - 621,
				l = d(a);
			if ((t = e - m(n, 3, l.march)) >= 0) {
				if (t <= 185) return { jy: a, jm: 1 + c(t, 31), jd: s(t, 31) + 1 };
				t -= 186;
			} else ((a -= 1), (t += 179), 1 === l.leap && (t += 1));
			return { jy: a, jm: 7 + c(t, 30), jd: s(t, 30) + 1 };
		})(m(e, t, n));
	}
	function v() {
		var e = new Date();
		return f(e.getFullYear(), e.getMonth() + 1, e.getDate());
	}
	var g,
		h,
		b,
		y,
		z,
		w =
			e.months && 12 === e.months.length
				? e.months
				: [
						'فروردین',
						'اردیبهشت',
						'خرداد',
						'تیر',
						'مرداد',
						'شهریور',
						'مهر',
						'آبان',
						'آذر',
						'دی',
						'بهمن',
						'اسفند',
					],
		x = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
	function S(e) {
		return (
			((e = Math.round(+e || 0)) < 0 ? '−' : '') + i(String(Math.abs(e)).replace(/\B(?=(\d{3})+(?!\d))/g, ','))
		);
	}
	function E(e, t, n) {
		var a = Number(e || 0) / 1e6,
			l = Math.abs(a),
			r = l >= 100 ? 0 : l >= 1 ? 1 : 2,
			o = l.toFixed(r);
		(-1 !== o.indexOf('.') && (o = o.replace(/0+$/, '').replace(/\.$/, '')), 0 === Number(e) && (o = '0'));
		var c =
			(a < 0 ? '−' : '') + (o = i(o.replace(/\B(?=(\d{3})+(?!\d))/g, ','))) + (0 === Number(e) ? '' : ' میلیون');
		return n && t ? c + ' ' + t : c;
	}
	function k() {
		if (void 0 !== window.Chart && !k.done) {
			k.done = !0;
			var e = document.querySelector('.lmz-app'),
				t = e ? window.getComputedStyle(e).fontFamily : '';
			(t && (window.Chart.defaults.font.family = t),
				(window.Chart.defaults.font.size = 12),
				(window.Chart.defaults.color = '#3d4363'),
				window.Chart.defaults.plugins &&
					window.Chart.defaults.plugins.tooltip &&
					((window.Chart.defaults.plugins.tooltip.rtl = !0),
					(window.Chart.defaults.plugins.tooltip.textDirection = 'rtl'),
					(window.Chart.defaults.plugins.tooltip.titleFont = { family: t, weight: '700' }),
					(window.Chart.defaults.plugins.tooltip.bodyFont = { family: t })),
				window.Chart.defaults.plugins &&
					window.Chart.defaults.plugins.legend &&
					((window.Chart.defaults.plugins.legend.rtl = !0),
					(window.Chart.defaults.plugins.legend.labels = window.Chart.defaults.plugins.legend.labels || {}),
					(window.Chart.defaults.plugins.legend.labels.font = { family: t })));
		}
	}
	function q(e) {
		e = o(String(e))
			.replace(/[٠-٩]/g, function (e) {
				return '٠١٢٣٤٥٦٧٨٩'.indexOf(e);
			})
			.replace(/[٫\/]/g, '.')
			.trim();
		var t = /^[-−]/.test(e),
			n = e.split('.'),
			a = n[0].replace(/[^\d]/g, ''),
			l = n.length > 1,
			r = l ? n.slice(1).join('').replace(/[^\d]/g, '').slice(0, 1) : '';
		if (!a && !l) return '';
		var i = (a = (a || '0').replace(/^0+(?=\d)/, '')).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
		return (
			l && (i += '.' + r),
			/\.0$/.test(i) && 'final' === arguments[1] && (i = i.slice(0, -2)),
			(t ? '-' : '') + i
		);
	}
	function L(e) {
		(e.addEventListener('input', function () {
			var t = e.value.length - e.selectionStart;
			e.value = q(e.value);
			var n = e.value.length - t;
			try {
				e.setSelectionRange(n, n);
			} catch (e) {}
		}),
			e.addEventListener('blur', function () {
				e.value = q(e.value, 'final').replace(/\.$/, '');
			}),
			e.value && (e.value = q(e.value, 'final').replace(/\.$/, '')));
	}
	function A(t) {
		if (
			(document.querySelectorAll('.lmz-cal').forEach(function (e) {
				e !== t._lmzPop && e.remove();
			}),
			!t._lmzPop || !document.body.contains(t._lmzPop))
		) {
			var n = (function (t) {
				var n = document.createElement('div');
				n.className = 'lmz-cal';
				var a = { jy: e.jy || 1404, jm: e.jm || 1 },
					l = o(t.value || '').split('/');
				if (3 === l.length && +l[0] > 1300) ((a.jy = +l[0]), (a.jm = +l[1]));
				else {
					var r = v();
					((a.jy = r.jy), (a.jm = r.jm));
				}
				return (
					(function e() {
						n.innerHTML = '';
						var l = document.createElement('div');
						l.className = 'lmz-cal-head';
						var r = document.createElement('button');
						((r.type = 'button'), (r.className = 'lmz-cal-nav'), (r.textContent = '‹'));
						var o = document.createElement('button');
						((o.type = 'button'), (o.className = 'lmz-cal-nav'), (o.textContent = '›'));
						var s = document.createElement('select');
						s.className = 'lmz-select lmz-cal-sel';
						for (var f = 1; f <= 12; f++) {
							var g = document.createElement('option');
							((g.value = f),
								(g.textContent = w[f - 1]),
								f === a.jm && (g.selected = !0),
								s.appendChild(g));
						}
						var h = document.createElement('select');
						h.className = 'lmz-select lmz-cal-sel';
						for (var b = a.jy + 2; b >= a.jy - 8; b--) {
							var y = document.createElement('option');
							((y.value = b), (y.textContent = i(b)), b === a.jy && (y.selected = !0), h.appendChild(y));
						}
						(r.addEventListener('click', function (t) {
							(t.stopPropagation(), a.jm--, a.jm < 1 && ((a.jm = 12), a.jy--), e());
						}),
							o.addEventListener('click', function (t) {
								(t.stopPropagation(), a.jm++, a.jm > 12 && ((a.jm = 1), a.jy++), e());
							}),
							s.addEventListener('click', function (e) {
								e.stopPropagation();
							}),
							h.addEventListener('click', function (e) {
								e.stopPropagation();
							}),
							s.addEventListener('change', function (t) {
								(t.stopPropagation(), (a.jm = +s.value), e());
							}),
							h.addEventListener('change', function (t) {
								(t.stopPropagation(), (a.jy = +h.value), e());
							}),
							l.appendChild(r),
							l.appendChild(s),
							l.appendChild(h),
							l.appendChild(o),
							n.appendChild(l));
						var z,
							S,
							E = document.createElement('div');
						((E.className = 'lmz-cal-grid'),
							x.forEach(function (e) {
								var t = document.createElement('span');
								((t.className = 'lmz-cal-wd'), (t.textContent = e), E.appendChild(t));
							}));
						for (
							var k =
									((z = a.jy),
									(S = a.jm),
									p(
										(function (e, t, n) {
											var a = d(e);
											return m(a.gy, 3, a.march) + 31 * (t - 1) - c(t, 7) * (t - 7) + n - 1;
										})(z, S, 1),
									)),
								q = (new Date(k.gy, k.gm - 1, k.gd).getDay() + 1) % 7,
								L = 0;
							L < q;
							L++
						)
							E.appendChild(document.createElement('span'));
						for (var A = u(a.jy, a.jm), C = v(), _ = a.jy === C.jy && a.jm === C.jm, j = 1; j <= A; j++)
							!(function (e) {
								var l = document.createElement('button');
								((l.type = 'button'),
									(l.className = 'lmz-cal-day'),
									(l.textContent = i(e)),
									_ && e === C.jd && l.classList.add('lmz-cal-today'),
									l.addEventListener('click', function () {
										((t.value = i(a.jy + '/' + ('0' + a.jm).slice(-2) + '/' + ('0' + e).slice(-2))),
											n.remove(),
											t.dispatchEvent(new Event('change', { bubbles: !0 })));
									}),
									E.appendChild(l));
							})(j);
						n.appendChild(E);
						var I = document.createElement('button');
						((I.type = 'button'),
							(I.className = 'lmz-cal-clear'),
							(I.textContent = 'پاک کردن'),
							I.addEventListener('click', function (e) {
								(e.stopPropagation(),
									(t.value = ''),
									n.remove(),
									t.dispatchEvent(new Event('change', { bubbles: !0 })));
							}),
							n.appendChild(I));
					})(),
					n
				);
			})(t);
			t._lmzPop = n;
			var a = t.parentNode;
			((a.style.position = a.style.position || 'relative'), a.appendChild(n));
		}
	}
	function C(e, t, n) {
		return i(e + '/' + ('0' + t).slice(-2) + '/' + ('0' + n).slice(-2));
	}
	function _() {
		var e = document.getElementById('lmz-modal-root');
		e && (e.innerHTML = '');
	}
	function j(e, t) {
		return null == t || '' === t ? '' : '<div class="lmz-modal-row"><span>' + e + '</span><b>' + t + '</b></div>';
	}
	function I(e) {
		return String(null == e ? '' : e).replace(/[&<>"']/g, function (e) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[e];
		});
	}
	(document.addEventListener('submit', function (e) {
		var t = e.target;
		if (t.classList && t.classList.contains('lmz-ajax-form')) {
			e.preventDefault();
			var n = t.getAttribute('data-route');
			if (n) {
				var i = e.submitter || t.querySelector('[type="submit"]');
				if (!i || !i.getAttribute('data-confirm') || window.confirm(i.getAttribute('data-confirm'))) {
					var o = t.querySelector('input[name="apply_to_stock"]');
					if (
						(!o ||
							!o.checked ||
							window.confirm(
								'هشدار: موجودی این محصول در ووکامرس تغییر می‌کند (فقط تعداد). ادامه می‌دهید؟',
							)) &&
						!t.getAttribute('data-busy')
					) {
						var c = l(t);
						c.route = n;
						var s = t.querySelector('[type="submit"]');
						(s && (s.disabled = !0),
							t.setAttribute('data-busy', '1'),
							a(c, function (e) {
								e ? r() : (t.removeAttribute('data-busy'), s && (s.disabled = !1));
							}));
					}
				}
			}
		}
	}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-del') : null;
			if (t) {
				e.preventDefault();
				var n = t.getAttribute('data-confirm') || 'این رکورد حذف شود؟';
				if (t.getAttribute('data-busy') || !window.confirm(n)) return;
				return (
					t.setAttribute('data-busy', '1'),
					void a({ route: t.getAttribute('data-route'), id: t.getAttribute('data-id') }, function (e) {
						e ? r() : t.removeAttribute('data-busy');
					})
				);
			}
			var l = e.target.closest ? e.target.closest('.lmz-action-btn') : null;
			if (l) {
				if ((e.preventDefault(), l.getAttribute('data-busy'))) return;
				if (l.getAttribute('data-confirm') && !window.confirm(l.getAttribute('data-confirm'))) return;
				(l.setAttribute('data-busy', '1'),
					a({ route: l.getAttribute('data-route'), id: l.getAttribute('data-id') }, function (e) {
						e ? r() : l.removeAttribute('data-busy');
					}));
			}
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-edit') : null;
			if (t) {
				e.preventDefault();
				var n = t.getAttribute('data-target') ? document.querySelector(t.getAttribute('data-target')) : null;
				if (n) {
					n.closest('.lmz-popup') && M(n);
					var a = t.getAttribute('data-show');
					if (a) {
						var l = document.querySelector(a);
						l && (l.hidden = !1);
					}
					var r = {};
					try {
						r = JSON.parse(t.getAttribute('data-json') || '{}');
					} catch (e) {
						r = {};
					}
					(Object.keys(r).forEach(function (e) {
						var t = n.querySelector('[name="' + e + '"]');
						if (t)
							if ('radio' !== t.type)
								if ('checkbox' === t.type) t.checked = '1' === r[e] || 1 === r[e] || !0 === r[e];
								else {
									if (
										'SELECT' === t.tagName &&
										'' !== r[e] &&
										null != r[e] &&
										!Array.prototype.some.call(t.options, function (t) {
											return t.value === String(r[e]);
										})
									) {
										var a = document.createElement('option');
										((a.value = r[e]), (a.textContent = r[e]), t.appendChild(a));
									}
									((t.value = r[e]),
										t.classList &&
											t.classList.contains('lmz-money') &&
											t.value &&
											(t.value = q(t.value, 'final').replace(/\.$/, '')));
								}
							else
								n.querySelectorAll('[name="' + e + '"]').forEach(function (t) {
									t.checked = String(t.value) === String(r[e]);
								});
					}),
						n.querySelectorAll('select').forEach(function (e) {
							e.closest('.lmz-txn-form') || e.dispatchEvent(new Event('change', { bubbles: !0 }));
						}),
						n.dispatchEvent(new CustomEvent('lmz:filled', { detail: r })));
					var i = n.querySelector('.lmz-cancel-edit');
					i && (i.hidden = !1);
					var o = n.closest('.lmz-popup');
					o ? T(o) : n.scrollIntoView({ behavior: 'smooth', block: 'center' });
					var c = n.querySelector('.lmz-form-mode') || (o ? o.querySelector('.lmz-form-mode') : null);
					c && (c.textContent = r.id && '0' !== String(r.id) ? 'حالت ویرایش (#' + r.id + ')' : '');
				}
			}
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-cancel-edit') : null;
			if (t) {
				e.preventDefault();
				var n = t.closest('form');
				if (n) {
					n.reset();
					var a = n.querySelector('[name="id"]');
					a && (a.value = '0');
					var l = n.querySelector('.lmz-form-mode');
					l && (l.textContent = '');
				}
				((t.hidden = !0), t.closest('.lmz-popup') && N(t.closest('.lmz-popup')));
				var r = t.getAttribute('data-hide');
				if (r) {
					var i = document.querySelector(r);
					i && (i.hidden = !0);
				}
			}
		}),
		document.querySelectorAll('.lmz-money').forEach(function (e) {
			((e.lmzBound = !0), L(e));
		}),
		document.addEventListener('focusin', function (e) {
			var t = e.target;
			t.classList && t.classList.contains('lmz-money') && !t.lmzBound && ((t.lmzBound = !0), L(t));
		}),
		document.addEventListener('focusin', function (e) {
			e.target.classList && e.target.classList.contains('lmz-date') && A(e.target);
		}),
		document.addEventListener('click', function (e) {
			e.target.classList && e.target.classList.contains('lmz-date')
				? A(e.target)
				: document.querySelectorAll('.lmz-cal').forEach(function (t) {
						var n = t.parentNode ? t.parentNode.querySelector('.lmz-date') : null;
						t.contains(e.target) || e.target === n || t.remove();
					});
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-quick') : null;
			if (t) {
				e.preventDefault();
				var n = t.getAttribute('data-range'),
					a = v(),
					l = document.getElementById('lmz-cust-from'),
					r = document.getElementById('lmz-cust-to');
				if (l && r) {
					var i,
						o,
						c = a.jy,
						s = a.jm;
					if ('this_month' === n) ((i = C(c, s, 1)), (o = C(c, s, u(c, s))));
					else if ('this_year' === n) ((i = C(c, 1, 1)), (o = C(c, 12, u(c, 12))));
					else if ('last_month' === n) {
						var d = c,
							m = s - 1;
						(m < 1 && ((m = 12), d--), (i = C(d, m, 1)), (o = C(d, m, u(d, m))));
					} else 'last_year' === n && ((i = C(c - 1, 1, 1)), (o = C(c - 1, 12, u(c - 1, 12))));
					((l.value = i), (r.value = o));
					var p = document.getElementById('lmz-cust-filter');
					p && p.submit();
				}
			}
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-order-view') : null;
			if (t) {
				e.preventDefault();
				var n = {};
				try {
					n = JSON.parse(t.getAttribute('data-order') || '{}');
				} catch (e) {
					return;
				}
				var a = (n.items || [])
						.map(function (e) {
							return I(e.name) + ' × ' + i(e.qty);
						})
						.join('<br>'),
					l = [];
				(n.state && l.push(I(n.state)),
					n.city && l.push(I(n.city)),
					n.address_1 && l.push(I(n.address_1)),
					n.address_2 && l.push(I(n.address_2)),
					l.join('، '));
				var r = 1 === n.is_customer || '1' === n.is_customer,
					o = r ? 'مشتری: ' + I(n.number) : 'سفارش #' + i(I(n.number)),
					c = '';
				((c += j(
					'تاریخ' + (r ? ' آخرین سفارش' : ''),
					(function (e) {
						if (!e) return '-';
						var t = String(e).substr(0, 10).split('-');
						if (t.length < 3) return e;
						var n = f(+t[0], +t[1], +t[2]);
						return i(n.jy + '/' + ('0' + n.jm).slice(-2) + '/' + ('0' + n.jd).slice(-2));
					})(n.date),
				)),
					(c += j('نام گیرنده', I(n.customer_name))),
					(c += j('شماره تماس', n.phone ? i(I(n.phone)) : '')),
					(c += j('استان / شهر', [n.state, n.city].filter(Boolean).map(I).join(' / '))),
					(c += j('آدرس', [n.address_1, n.address_2].filter(Boolean).map(I).join('، '))),
					n.phone_shipping &&
						n.phone_shipping !== n.phone &&
						(c += j('شماره تماس (گیرنده)', i(I(n.phone_shipping)))),
					(c += j('کد پستی', n.postcode ? i(I(n.postcode)) : '')),
					(c += j('محصولات', a)),
					r
						? ((c += j('تعداد سفارش‌ها', n.orders_count ? i(n.orders_count) : '')),
							(c += j('مجموع خرید', i(q(n.total)))),
							(c += j('روش پرداخت', I(n.payment_title))),
							(c += j('منبع جذب', I(n.source))))
						: ((c += j('مبلغ کل', i(q(n.total)))),
							(c += j('تخفیف', i(q(n.discount)))),
							(c += j('روش پرداخت', I(n.payment_title))),
							(c += j('وضعیت', I(n.status))),
							(c += j('مبدأ ثبت سفارش', I(n.created_via)))));
				var s =
						'<div class="lmz-modal-overlay"><div class="lmz-modal-box" role="dialog"><div class="lmz-modal-head"><h3>' +
						o +
						'</h3><button type="button" class="lmz-modal-close" aria-label="بستن">×</button></div><div class="lmz-modal-body">' +
						c +
						(!r && n.edit_url
							? '<div class="lmz-modal-foot"><a class="lmz-btn lmz-btn-light" href="' +
								I(n.edit_url) +
								'" target="_blank" rel="noopener">ویرایش سفارش در ووکامرس ↗</a></div>'
							: '') +
						'</div></div></div>',
					d = document.getElementById('lmz-modal-root');
				d && (d.innerHTML = s);
			}
		}),
		document.addEventListener('click', function (e) {
			e.target.classList &&
				(e.target.classList.contains('lmz-modal-overlay') || e.target.classList.contains('lmz-modal-close')) &&
				_();
		}),
		document.addEventListener('keydown', function (e) {
			'Escape' === e.key && _();
		}),
		// Eye button in the monthly gateway settlement: list the installments behind that row.
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-gw-recv-view') : null,
				root = document.getElementById('lmz-modal-root');
			if (t && root && !t.disabled) {
				t.disabled = !0;
				a(
					{
						route: 'gw_month_receivables',
						jy: t.getAttribute('data-jy'),
						jm: t.getAttribute('data-jm'),
						model_id: t.getAttribute('data-model'),
					},
					function (ok, d) {
						t.disabled = !1;
						ok &&
							(root.innerHTML =
								'<div class="lmz-modal-overlay"><div class="lmz-modal-box lmz-modal-wide" role="dialog" aria-modal="true"><div class="lmz-modal-head"><h3>تراکنش‌های ' +
								I(d.title || '') +
								'</h3><button type="button" class="lmz-modal-close" aria-label="بستن">×</button></div><div class="lmz-modal-body">' +
								(d.html || '') +
								'</div></div></div>');
					},
				);
			}
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-client-pagination .lmz-page-link') : null;
			if (t) {
				e.preventDefault();
				var n = t.closest('.lmz-client-pagination'),
					a = n.getAttribute('data-group'),
					l = +t.getAttribute('data-page'),
					r = document.querySelector('.lmz-sales-table[data-group="' + a + '"]');
				if (r) {
					var i = +r.getAttribute('data-perpage') || 50;
					(r.querySelectorAll('.lmz-sales-row').forEach(function (e, t) {
						e.hidden = !(t >= (l - 1) * i && t < l * i);
					}),
						n.querySelectorAll('.lmz-page-link').forEach(function (e) {
							e.classList.remove('is-active');
						}),
						t.classList.add('is-active'));
				}
			}
		}),
		(h = document.getElementById('lmz-logo-pick')),
		(b = document.getElementById('lmz-logo-clear')),
		(y = document.getElementById('lmz-logo-id')),
		(z = document.getElementById('lmz-logo-preview')),
		h &&
			h.addEventListener('click', function (e) {
				(e.preventDefault(),
					window.wp && window.wp.media
						? (g ||
								(g = window.wp.media({
									title: 'انتخاب لوگو',
									button: { text: 'انتخاب' },
									multiple: !1,
									library: { type: 'image' },
								})).on('select', function () {
									var e = g.state().get('selection').first().toJSON();
									if ((y && (y.value = e.id), z)) {
										var t = e.sizes && e.sizes.medium ? e.sizes.medium.url : e.url;
										z.innerHTML = '<img src="' + I(t) + '" alt="لوگو">';
									}
								}),
							g.open())
						: window.alert(
								'کتابخانه رسانه‌ی وردپرس هنوز بارگذاری نشده است. لطفاً صفحه را یک‌بار تازه کنید.',
							));
			}),
		b &&
			b.addEventListener('click', function (e) {
				(e.preventDefault(),
					y && (y.value = '0'),
					z && (z.innerHTML = '<span class="lmz-brand-mark">L</span>'));
			}),
		(function () {
			var e = document.getElementById('lmz-report-charts');
			if (e) {
				var t;
				try {
					t = JSON.parse(e.textContent || '{}');
				} catch (e) {
					return;
				}
				var n = 0;
				!(function e() {
					if (void 0 === window.Chart) {
						if (n++ > 40) return;
						return window.setTimeout(e, 150);
					}
					var r;
					((r = t),
						k(),
						r.revexp &&
							l('lmz-chart-revexp', {
								type: 'bar',
								data: {
									labels: r.revexp.labels,
									datasets: [
										{ label: 'درآمد', data: r.revexp.revenue, backgroundColor: '#16a34a' },
										{ label: 'هزینه', data: r.revexp.expense, backgroundColor: '#dc2626' },
									],
								},
								options: {
									responsive: !0,
									maintainAspectRatio: !1,
									plugins: { legend: { position: 'bottom' } },
								},
							}),
						r.expcat &&
							r.expcat.labels.length &&
							l('lmz-chart-expcat', {
								type: 'doughnut',
								data: {
									labels: r.expcat.labels,
									datasets: [{ data: r.expcat.values, backgroundColor: a(r.expcat.labels.length) }],
								},
								options: {
									responsive: !0,
									maintainAspectRatio: !1,
									plugins: { legend: { position: 'bottom' } },
								},
							}),
						r.products &&
							r.products.labels.length &&
							l('lmz-chart-products', {
								type: 'bar',
								data: {
									labels: r.products.labels,
									datasets: [{ label: 'درآمد', data: r.products.values, backgroundColor: '#4f46e5' }],
								},
								options: {
									indexAxis: 'y',
									responsive: !0,
									maintainAspectRatio: !1,
									plugins: { legend: { display: !1 } },
								},
							}),
						r.payments &&
							r.payments.labels.length &&
							l('lmz-chart-payments', {
								type: 'pie',
								data: {
									labels: r.payments.labels,
									datasets: [
										{ data: r.payments.values, backgroundColor: a(r.payments.labels.length) },
									],
								},
								options: {
									responsive: !0,
									maintainAspectRatio: !1,
									plugins: { legend: { position: 'bottom' } },
								},
							}),
						r.reserves &&
							r.reserves.labels.length &&
							l('lmz-chart-reserves', {
								type: 'bar',
								data: {
									labels: r.reserves.labels,
									datasets: [
										{
											label: 'تولید مجدد',
											data: r.reserves.production,
											backgroundColor: '#FFC832',
											borderRadius: 5,
										},
										{
											label: 'تحقیق و توسعه',
											data: r.reserves.rnd,
											backgroundColor: '#1f2440',
											borderRadius: 5,
										},
										{
											label: 'رشد کسب‌وکار',
											data: r.reserves.growth,
											backgroundColor: '#14b8a6',
											borderRadius: 5,
										},
									],
								},
								options: {
									responsive: !0,
									maintainAspectRatio: !1,
									plugins: {
										legend: { position: 'bottom' },
										tooltip: {
											callbacks: {
												label: function (e) {
													return (
														' ' +
														e.dataset.label +
														': ' +
														E(e.parsed.y, r.currency || '', !0)
													);
												},
											},
										},
									},
									scales: {
										y: {
											beginAtZero: !0,
											ticks: {
												callback: function (e) {
													return E(e);
												},
											},
										},
									},
								},
							}),
						r.cashflow &&
							r.cashflow.labels &&
							r.cashflow.labels.length &&
							l('lmz-chart-cashflow', {
								type: 'bar',
								data: {
									labels: r.cashflow.labels,
									datasets: [
										{
											label: 'دریافت نقدی',
											data: r.cashflow.cash,
											backgroundColor: '#FFC832',
											borderRadius: 5,
										},
										{
											label: 'فروش ثبت‌شده',
											data: r.cashflow.revenue,
											backgroundColor: '#1f2440',
											borderRadius: 5,
										},
										{
											label: 'مطالبات آینده',
											type: 'line',
											data: r.cashflow.future,
											borderColor: '#14b8a6',
											backgroundColor: '#14b8a6',
											tension: 0.3,
											fill: !1,
										},
									],
								},
								options: {
									responsive: !0,
									maintainAspectRatio: !1,
									plugins: {
										legend: { position: 'bottom' },
										tooltip: {
											callbacks: {
												label: function (e) {
													return (
														' ' +
														e.dataset.label +
														': ' +
														E(e.parsed.y, r.currency || '', !0)
													);
												},
											},
										},
									},
									scales: {
										y: {
											beginAtZero: !0,
											ticks: {
												callback: function (e) {
													return E(e);
												},
											},
										},
									},
								},
							}));
				})();
			}
			function a(e) {
				for (
					var t = [
							'#4f46e5',
							'#14b8a6',
							'#d97706',
							'#dc2626',
							'#16a34a',
							'#8a7bff',
							'#0284c7',
							'#db2777',
							'#65a30d',
							'#d97706',
							'#4f46e5',
							'#14b8a6',
						],
						n = [],
						a = 0;
					a < e;
					a++
				)
					n.push(t[a % t.length]);
				return n;
			}
			function l(e, n) {
				var a = document.getElementById(e);
				if (a) {
					var l = (n.options = n.options || {});
					l.plugins = l.plugins || {};
					var r = 'pie' === n.type || 'doughnut' === n.type;
					if (
						(l.plugins.tooltip ||
							(l.plugins.tooltip = {
								callbacks: {
									label: function (e) {
										var n = r ? e.parsed : 'y' === l.indexAxis ? e.parsed.x : e.parsed.y;
										return (
											' ' +
											(r ? e.label : e.dataset.label) +
											': ' +
											E(n, t.currency || 'تومان', !0)
										);
									},
								},
							}),
						!r && !l.scales)
					) {
						var i = {
							beginAtZero: !0,
							ticks: {
								callback: function (e) {
									return E(e);
								},
							},
						};
						l.scales = 'y' === l.indexAxis ? { x: i } : { y: i };
					}
					new window.Chart(a, n);
				}
			}
		})(),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-pcost-view') : null;
			if (t) {
				e.preventDefault();
				var n = {};
				try {
					n = JSON.parse(t.getAttribute('data-pcost') || '{}');
				} catch (e) {
					return;
				}
				var a =
						'<div class="lmz-modal-overlay"><div class="lmz-modal-box" role="dialog"><div class="lmz-modal-head"><h3>جزئیات هزینه واحد</h3><button type="button" class="lmz-modal-close" aria-label="بستن">×</button></div><div class="lmz-modal-body">' +
						(j('محصول', I(n.product)) +
							j('هزینه مواد اولیه', I(n.material_cost)) +
							j('هزینه تولید', I(n.production_cost)) +
							j('هزینه بسته‌بندی', I(n.packaging_cost)) +
							j('هزینه جعبه ارسال', I(n.shipping_cost)) +
							j('مجموع هزینه تولید', I(n.sum)) +
							j('توضیحات', I(n.internal_note)) +
							j('تاریخ ثبت', I(n.created_at)) +
							j('آخرین ویرایش', I(n.updated_at))) +
						'</div></div></div>',
					l = document.getElementById('lmz-modal-root');
				l && (l.innerHTML = a);
			}
		}),
		(function () {
			var e = document.getElementById('lmz-sidebar-toggle'),
				t = document.querySelector('.lmz-app');
			if (e && t) {
				var n = 'lmzSidebarCollapsed';
				try {
					'1' === window.localStorage.getItem(n) &&
						window.innerWidth >= 900 &&
						t.classList.add('is-collapsed');
				} catch (e) {}
				(e.addEventListener('click', function (e) {
					if ((e.preventDefault(), window.innerWidth < 900)) t.classList.toggle('is-open');
					else {
						t.classList.toggle('is-collapsed');
						try {
							window.localStorage.setItem(n, t.classList.contains('is-collapsed') ? '1' : '0');
						} catch (e) {}
					}
				}),
					document.addEventListener('click', function (e) {
						window.innerWidth >= 900 ||
							(t.classList.contains('is-open') &&
								(e.target.closest('.lmz-sidebar') ||
									e.target.closest('#lmz-sidebar-toggle') ||
									e.target.closest('.lmz-tabbar-menu') ||
									t.classList.remove('is-open')));
					}));
				var a = document.querySelector('.lmz-tabbar-menu');
				a &&
					a.addEventListener('click', function () {
						t.classList.toggle('is-open');
					});
			}
		})(),
		(function () {
			var e = document.documentElement.classList.contains('lmz-framed'),
				t = null;
			try {
				t = window.LmzBridge || (e && window.parent.LmzBridge) || null;
			} catch (e) {}
			var n =
				/iP(hone|ad|od)/.test(navigator.userAgent) ||
				('MacIntel' === navigator.platform && navigator.maxTouchPoints > 1);
			if (t || (e && n && navigator.canShare)) {
				var a = HTMLAnchorElement.prototype.click;
				HTMLAnchorElement.prototype.click = function () {
					if (!r(this)) return a.apply(this, arguments);
				};
				var l = HTMLAnchorElement.prototype.dispatchEvent;
				((HTMLAnchorElement.prototype.dispatchEvent = function (e) {
					return !(!e || 'click' !== e.type || !r(this)) || l.apply(this, arguments);
				}),
					t &&
						t.print &&
						(window.print = function () {
							t.print();
						}));
			}
			function r(e) {
				return (
					!!(e && e.download && e.href && 0 === e.href.indexOf('blob:')) &&
					(fetch(e.href)
						.then(function (e) {
							return e.blob();
						})
						.then(function (n) {
							if (t) {
								var a = new FileReader();
								return (
									(a.onload = function () {
										t.save(
											String(a.result).split(',')[1],
											e.download,
											n.type || 'application/octet-stream',
										);
									}),
									void a.readAsDataURL(n)
								);
							}
							var l = new File([n], e.download, { type: n.type || 'application/pdf' }),
								r = document.querySelector('.lmz-share-bar');
							r && r.remove();
							var i = document.createElement('div');
							((i.className = 'lmz-share-bar'),
								(i.innerHTML =
									'<span>' +
									I(e.download) +
									' آماده است.</span><button type="button" class="lmz-btn lmz-btn-sm">ذخیره / ارسال</button><button type="button" class="lmz-icon-btn" aria-label="بستن">×</button>'),
								i.querySelector('.lmz-btn').addEventListener('click', function () {
									(navigator.canShare({ files: [l] }) &&
										navigator.share({ files: [l], title: e.download }).catch(function () {}),
										i.remove());
								}),
								i.querySelector('.lmz-icon-btn').addEventListener('click', function () {
									i.remove();
								}),
								document.body.appendChild(i));
						}),
					!0)
				);
			}
		})(),
		(function () {
			var e = document.getElementById('lmz-expense-chart-data');
			if (e) {
				var t;
				try {
					t = JSON.parse(e.textContent || '{}');
				} catch (e) {
					return;
				}
				var n = 0;
				!(function e() {
					if (void 0 === window.Chart) {
						if (n++ > 40) return;
						return window.setTimeout(e, 150);
					}
					var a = document.getElementById('lmz-expense-chart');
					a &&
						(k(),
						new window.Chart(a, {
							type: 'bar',
							data: {
								labels: t.labels,
								datasets: [
									{ label: 'هزینه ماه', data: t.values, backgroundColor: '#d97706', borderRadius: 6 },
								],
							},
							options: {
								responsive: !0,
								maintainAspectRatio: !1,
								plugins: {
									legend: { display: !1 },
									tooltip: {
										callbacks: {
											label: function (e) {
												return ' ' + E(e.parsed.y, t.currency || '', !0);
											},
										},
									},
								},
								scales: {
									y: {
										beginAtZero: !0,
										ticks: {
											callback: function (e) {
												return E(e);
											},
										},
									},
								},
							},
						}));
				})();
			}
		})(),
		(document || document)
			.querySelectorAll(
				'.lmz-card-value, .lmz-kv b, .lmz-fa-num, .lmz-net-balance b, .lmz-table td, .lmz-table th, .lmz-stat-value, .lmz-today-val',
			)
			.forEach(function (e) {
				if (
					(function (e) {
						for (var t = !0, n = 0; n < e.children.length; n++)
							if ('SMALL' !== e.children[n].tagName) {
								t = !1;
								break;
							}
						return (
							!(e.children.length && !t) &&
							/^[-\u2212][۰-۹0-9]/.test(
								(function (e) {
									var t = e.cloneNode(!0);
									return (
										t.querySelectorAll('small').forEach(function (e) {
											e.remove();
										}),
										(t.textContent || '').replace(/[\s\u200c]/g, '')
									);
								})(e),
							)
						);
					})(e) &&
					(e.classList.add('lmz-neg'), e.classList.contains('lmz-card-value'))
				) {
					var t = e.closest('.lmz-card');
					t && t.classList.add('lmz-card-neg');
				}
			}),
		document.addEventListener('click', function () {
			window.setTimeout(function () {
				var e = document.getElementById('lmz-modal-root');
				e &&
					e.querySelectorAll('.lmz-modal-row b').forEach(function (e) {
						var t = (e.textContent || '').replace(/[\s\u200c]/g, '');
						/^[-\u2212][۰-۹0-9]/.test(t) && e.classList.add('lmz-neg');
					});
			}, 30);
		}),
		(function () {
			var e = document.getElementById('lmz-live-clock');
			function t() {
				var t = new Date(),
					n = ('0' + t.getHours()).slice(-2),
					a = ('0' + t.getMinutes()).slice(-2),
					l = ('0' + t.getSeconds()).slice(-2);
				e.textContent = i(n + ':' + a + ':' + l);
			}
			e && (t(), window.setInterval(t, 1e3));
		})(),
		(function () {
			var e = document.getElementById('lmz-daily-sales-data');
			if (e) {
				var t;
				try {
					t = JSON.parse(e.textContent || '{}');
				} catch (e) {
					return;
				}
				var n = 0;
				!(function e() {
					if (void 0 === window.Chart) {
						if (n++ > 40) return;
						return window.setTimeout(e, 150);
					}
					var a = document.getElementById('lmz-daily-sales-chart');
					a &&
						(k(),
						new window.Chart(a, {
							data: {
								labels: t.labels,
								datasets: [
									{
										type: 'bar',
										label: 'مبلغ فروش',
										data: t.revenue,
										backgroundColor: '#FFC832',
										borderRadius: 5,
										yAxisID: 'y',
									},
									{
										type: 'line',
										label: 'تعداد سفارش',
										data: t.count,
										borderColor: '#1f2440',
										backgroundColor: '#1f2440',
										tension: 0.3,
										yAxisID: 'y1',
									},
								],
							},
							options: {
								responsive: !0,
								maintainAspectRatio: !1,
								plugins: {
									legend: { position: 'bottom' },
									tooltip: {
										callbacks: {
											label: function (e) {
												var n = e.parsed.y;
												return 'y1' === e.dataset.yAxisID
													? ' تعداد: ' + Number(n).toLocaleString('fa-IR')
													: ' ' + E(n, t.currency || '', !0);
											},
										},
									},
								},
								scales: {
									y: {
										position: 'right',
										beginAtZero: !0,
										ticks: {
											callback: function (e) {
												return E(e);
											},
										},
									},
									y1: {
										position: 'left',
										beginAtZero: !0,
										grid: { drawOnChartArea: !1 },
										ticks: {
											precision: 0,
											callback: function (e) {
												return Number(e).toLocaleString('fa-IR');
											},
										},
									},
								},
							},
						}));
				})();
			}
		})(),
		(function () {
			var e = document.getElementById('lmz-gw-model-form');
			function t() {
				if (e) {
					var t = e.querySelector('#lmz-gw-ptype').value,
						n = e.querySelector('#lmz-gw-split').value,
						a = e.querySelector('#lmz-gw-interval').value,
						l = e.querySelector('#lmz-gw-start').value,
						r = 'installment' === t;
					(e.querySelectorAll('.lmz-gw-inst-only').forEach(function (e) {
						e.style.display = r ? '' : 'none';
					}),
						e.querySelectorAll('.lmz-gw-cash-only').forEach(function (e) {
							e.style.display = r ? 'none' : '';
						}),
						(e.querySelector('#lmz-gw-custom-wrap').style.display = r && 'custom' === n ? '' : 'none'),
						(e.querySelector('#lmz-gw-idays-wrap').style.display = r && 'days' === a ? '' : 'none'),
						(e.querySelector('#lmz-gw-sday-wrap').style.display = r && 'monthly' === a ? '' : 'none'),
						(e.querySelector('#lmz-gw-safter-wrap').style.display = r && 'after_days' === l ? '' : 'none'));
				}
			}
			function l() {
				e && T(document.getElementById('lmz-pop-model'));
			}
			function o() {
				if (e) {
					(e.reset(),
						(e.querySelector('input[name="id"]').value = '0'),
						(e.querySelector('#lmz-gw-custom-csv').value = ''));
					var n = e.querySelector('input[name="date_start"]'),
						a = e.querySelector('input[name="date_end"]');
					(n && (n.value = ''), a && (a.value = ''), t(), G());
				}
			}
			e &&
				['#lmz-gw-ptype', '#lmz-gw-split', '#lmz-gw-interval', '#lmz-gw-start'].forEach(function (n) {
					var a = e.querySelector(n);
					a && a.addEventListener('change', t);
				});
			var c = document.getElementById('lmz-gw-add-model');
			function s(t) {
				var n = {};
				(e.querySelectorAll('input, select, textarea').forEach(function (e) {
					if (e.name)
						if ('checkbox' !== e.type) {
							var t = e.value;
							(e.classList && e.classList.contains('lmz-money') && (t = String(t).replace(/,/g, '')),
								/\[\]$/.test(e.name) ? (n[e.name] = n[e.name] || []).push(t) : (n[e.name] = t));
						} else n[e.name] = e.checked ? e.value || '1' : '0';
				}),
					(n.route = 'gw_model_save'),
					t && (n.force = '1'));
				var l = e.querySelector('[type="submit"]');
				(l && (l.disabled = !0),
					a(n, function (e, t) {
						(l && (l.disabled = !1),
							e
								? r()
								: t &&
									'overlap' === t.code &&
									window.confirm((t.message || 'هشدار تداخل بازه.') + '\n\nبا این حال ذخیره شود؟') &&
									s(!0));
					}));
			}
			// Account <option>s grouped by owner; data comes from #lmz-gw-accounts.
			function d(e, t, n) {
				var a = { active: {}, all: {}, owner: {} },
					l = document.getElementById('lmz-gw-accounts');
				try {
					l && (a = JSON.parse(l.textContent) || a);
				} catch (e) {}
				var r = a.all || {},
					i = a.active || {},
					w = a.owner || {},
					o = '',
					groups = {},
					order = [];
				((e = parseInt(e, 10) || 0), (t = parseInt(t, 10) || 0));
				n
					? (o +=
							'<option value="0"' +
							(e ? '' : ' selected') +
							'>حساب پیش‌فرض' +
							(t && r[t] ? ' (' + I(r[t]) + (w[t] ? '، ' + I(w[t]) : '') + ')' : '') +
							'</option>')
					: e || (e = t);
				Object.keys(r).forEach(function (a) {
					var l = parseInt(a, 10),
						g = w[a] || '';
					(i[a] || l === e) &&
						(groups[g] || ((groups[g] = ''), order.push(g)),
						(groups[g] +=
							'<option value="' +
							l +
							'"' +
							(l === e ? ' selected' : '') +
							'>' +
							I(r[a]) +
							(n || l !== t ? '' : ' (پیش‌فرض)') +
							'</option>'));
				});
				order.forEach(function (g) {
					o += g ? '<optgroup label="' + I(g) + '">' + groups[g] + '</optgroup>' : groups[g];
				});
				return o;
			}
			(c &&
				c.addEventListener('click', function () {
					(o(), l());
				}),
				document.getElementById('lmz-gw-cancel-model'),
				document.querySelectorAll('.lmz-gw-edit-model').forEach(function (n) {
					n.addEventListener('click', function () {
						var a;
						try {
							a = JSON.parse(n.getAttribute('data-json'));
						} catch (e) {
							return;
						}
						(o(),
							(e.querySelector('input[name="id"]').value = a.id),
							(e.querySelector('input[name="name"]').value = a.name || ''),
							(e.querySelector('textarea[name="match_keywords"]').value = a.match_keywords || ''),
							(e.querySelector('select[name="payment_type"]').value = a.payment_type || 'installment'),
							(e.querySelector('input[name="installment_count"]').value = a.installment_count || 1),
							(e.querySelector('input[name="fee_percent"]').value = a.fee_percent || 0),
							(e.querySelector('select[name="split_type"]').value = a.split_type || 'equal'),
							(e.querySelector('select[name="interval_type"]').value = a.interval_type || 'monthly'),
							(e.querySelector('input[name="interval_days"]').value = a.interval_days || 30),
							(e.querySelector('input[name="settlement_day"]').value = a.settlement_day || 1),
							(e.querySelector('select[name="start_type"]').value = a.start_type || 'next_month'),
							(e.querySelector('input[name="start_after_days"]').value = a.start_after_days || 0));
						var r = e.querySelector('input[name="date_start"]'),
							i = e.querySelector('input[name="date_end"]');
						(r && (r.value = a.date_start || ''),
							i && (i.value = a.date_end || ''),
							(e.querySelector('input[name="is_active"]').checked = !!a.is_active));
						var c = e.querySelector('select[name="gateway_id"]');
						if (c) {
							var s = a.gateway_id || '',
								d = Array.prototype.some.call(c.options, function (e) {
									return e.value === s;
								});
							if (s && !d) {
								var u = document.createElement('option');
								((u.value = s), (u.textContent = s), c.appendChild(u));
							}
							c.value = s;
						}
						var m = e.querySelector('select[name="account_id"]');
						m && (m.value = a.account_id ? String(a.account_id) : '');
						var p = document.getElementById('lmz-gw-noend');
						if ((p && (p.checked = !!a.no_end), i && a.no_end && (i.value = ''), G(), a.custom_splits_json))
							try {
								var f = JSON.parse(a.custom_splits_json);
								Array.isArray(f) && (e.querySelector('#lmz-gw-custom-csv').value = f.join(','));
							} catch (e) {}
						(t(), l());
					});
				}),
				e &&
					(e.addEventListener(
						'submit',
						function () {
							e.querySelectorAll('input[name="custom_splits[]"]').forEach(function (e) {
								e.remove();
							});
							var t = e.querySelector('#lmz-gw-custom-csv');
							t &&
								'custom' === e.querySelector('select[name="split_type"]').value &&
								t.value.trim() &&
								t.value.split(',').forEach(function (t) {
									if ('' !== (t = t.trim())) {
										var n = document.createElement('input');
										((n.type = 'hidden'),
											(n.name = 'custom_splits[]'),
											(n.value = t),
											e.appendChild(n));
									}
								});
						},
						!0,
					),
					t(),
					e.addEventListener('submit', function (e) {
						(e.preventDefault(), e.stopImmediatePropagation(), s(!1));
					})),
				document.querySelectorAll('.lmz-gw-rebuild').forEach(function (e) {
					e.addEventListener('click', function () {
						window.confirm(e.getAttribute('data-confirm')) &&
							a({ route: 'gw_model_rebuild', id: e.getAttribute('data-id') }, function (e) {
								e && r();
							});
					});
				}),
				document.querySelectorAll('.lmz-gw-assign-btn').forEach(function (e) {
					e.addEventListener('click', function () {
						var t = e.closest('.lmz-gw-assign'),
							l = t ? t.querySelector('.lmz-gw-assign-model') : null;
						l && l.value
							? a(
									{
										route: 'gw_order_assign',
										order_id: t.getAttribute('data-order'),
										model_id: l.value,
									},
									function (e) {
										e && r();
									},
								)
							: n('ابتدا یک مدل انتخاب کنید.', !0);
					});
				}),
				document.querySelectorAll('.lmz-gw-pay').forEach(function (e) {
					e.addEventListener('click', function () {
						var t;
						try {
							t = JSON.parse(e.getAttribute('data-json'));
						} catch (e) {
							return;
						}
						var n = document.getElementById('lmz-modal-root');
						if (n) {
							var l = '' !== t.amount ? t.amount : t.expected;
							n.innerHTML =
								'<div class="lmz-modal-overlay"><div class="lmz-modal"><div class="lmz-modal-head"><h3>ثبت واریزی، سفارش ' +
								I(String(t.order)) +
								'</h3><button type="button" class="lmz-modal-close">×</button></div><div class="lmz-modal-body"><p class="lmz-muted lmz-tiny">مبلغ خالص مورد انتظار: ' +
								i(q(t.expected)) +
								'</p><div class="lmz-field"><label>مبلغ واقعی واریزشده</label><input class="lmz-input lmz-money" id="lmz-gwp-amount" type="text" inputmode="decimal" value="' +
								i(q(l)) +
								'"></div><div class="lmz-field"><label>تاریخ واریز</label><input class="lmz-input lmz-date" id="lmz-gwp-date" type="text" readonly autocomplete="off" value="' +
								I(t.date || '') +
								'"></div><div class="lmz-field"><label>واریز به حساب</label><select class="lmz-select" id="lmz-gwp-account">' +
								d(t.account, t.def_acc, !0) +
								'</select></div><div class="lmz-field"><label>توضیحات</label><input class="lmz-input" id="lmz-gwp-note" type="text" value="' +
								I(t.note || '') +
								'"></div></div><div class="lmz-modal-foot"><button type="button" class="lmz-btn" id="lmz-gwp-save">ذخیره واریزی</button></div></div></div>';
							var o = document.getElementById('lmz-gwp-amount');
							(o && L(o),
								document.getElementById('lmz-gwp-save').addEventListener('click', function () {
									a(
										{
											route: 'gw_receivable_pay',
											id: t.id,
											amount: String(document.getElementById('lmz-gwp-amount').value).replace(
												/,/g,
												'',
											),
											date: document.getElementById('lmz-gwp-date').value,
											account_id: document.getElementById('lmz-gwp-account').value,
											note: document.getElementById('lmz-gwp-note').value,
										},
										function (e) {
											e && (_(), r());
										},
									);
								}));
						}
					});
				}),
				document.querySelectorAll('.lmz-gw-settle').forEach(function (e) {
					e.addEventListener('click', function () {
						var t;
						try {
							t = JSON.parse(e.getAttribute('data-json'));
						} catch (e) {
							return;
						}
						var n = document.getElementById('lmz-modal-root');
						if (n) {
							var l = '' !== t.actual && null != t.actual ? t.actual : t.expected,
								o = [
									['settled', 'تسویه شد'],
									['mismatch', 'مغایرت دارد'],
									['partial', 'تسویه ناقص'],
									['unsettled', 'تسویه نشده'],
								]
									.map(function (e) {
										return (
											'<option value="' +
											e[0] +
											'"' +
											(t.status === e[0] ? ' selected' : '') +
											'>' +
											e[1] +
											'</option>'
										);
									})
									.join('');
							n.innerHTML =
								'<div class="lmz-modal-overlay"><div class="lmz-modal"><div class="lmz-modal-head"><h3>تسویه‌ی ماهانه، ' +
								I(String(t.gateway)) +
								'</h3><button type="button" class="lmz-modal-close">×</button></div><div class="lmz-modal-body"><p class="lmz-muted lmz-tiny">فروش ناخالص: ' +
								i(q(t.gross)) +
								'، کسر درگاه: ' +
								i(q(t.fee)) +
								'، خالص مورد انتظار: <b>' +
								i(q(t.expected)) +
								'</b></p><div class="lmz-field"><label>کارمزد تراکنش / کسورات اضافه</label><input class="lmz-input lmz-money" id="lmz-gws-extra" type="text" inputmode="decimal" value="' +
								i(q(t.extra_fee || 0)) +
								'"></div><div class="lmz-field"><label>مبلغ واریزیِ واقعی</label><input class="lmz-input lmz-money" id="lmz-gws-actual" type="text" inputmode="decimal" value="' +
								i(q(l)) +
								'"></div><div class="lmz-field"><label>تاریخ واریزِ واقعی</label><input class="lmz-input lmz-date" id="lmz-gws-date" type="text" readonly autocomplete="off" value="' +
								I(t.date || '') +
								'"></div><div class="lmz-field"><label>واریز به حساب</label><select class="lmz-select" id="lmz-gws-account">' +
								d(t.account, t.def_acc, !1) +
								'</select></div><div class="lmz-field"><label>وضعیت تسویه</label><select class="lmz-select" id="lmz-gws-status">' +
								o +
								'</select></div><div class="lmz-field"><label>توضیحات</label><input class="lmz-input" id="lmz-gws-note" type="text" value="' +
								I(t.note || '') +
								'"></div></div><div class="lmz-modal-foot"><button type="button" class="lmz-btn" id="lmz-gws-save">ذخیره تسویه</button></div></div></div>';
							var c = document.getElementById('lmz-gws-extra'),
								s = document.getElementById('lmz-gws-actual');
							(c && L(c),
								s && L(s),
								document.getElementById('lmz-gws-save').addEventListener('click', function () {
									a(
										{
											route: 'gw_settlement_save',
											jy: t.jy,
											jm: t.jm,
											model_id: t.model_id,
											extra_transaction_fee: String(
												document.getElementById('lmz-gws-extra').value,
											).replace(/,/g, ''),
											actual_received_amount: String(
												document.getElementById('lmz-gws-actual').value,
											).replace(/,/g, ''),
											actual_received_date: document.getElementById('lmz-gws-date').value,
											settlement_status: document.getElementById('lmz-gws-status').value,
											account_id: document.getElementById('lmz-gws-account').value,
											note: document.getElementById('lmz-gws-note').value,
										},
										function (e) {
											e && (_(), r());
										},
									);
								}));
						}
					});
				}));
			var u = document.getElementById('lmz-gw-backfill');
			if (u) {
				var m = document.getElementById('lmz-gw-backfill-log'),
					p = { built: 0, exists: 0, unmatched: 0 };
				function f(e) {
					((m.textContent += 'در حال پردازش صفحه ' + i(e) + ' …\n'),
						a({ route: 'gw_backfill', page: e }, function (t, n) {
							t
								? ((p.built += n.built || 0),
									(p.exists += n.exists || 0),
									(p.unmatched += n.unmatched || 0),
									(m.textContent +=
										'صفحه ' +
										i(e) +
										': ساخته‌شده ' +
										i(n.built) +
										'، از قبل ' +
										i(n.exists) +
										'، بدون مدل ' +
										i(n.unmatched) +
										'\n'),
									n.has_more
										? f(e + 1)
										: ((m.textContent +=
												'\nپایان. مجموع ساخته‌شده: ' +
												i(p.built) +
												'، از قبل: ' +
												i(p.exists) +
												'، بدون مدل: ' +
												i(p.unmatched) +
												'\n'),
											(u.disabled = !1),
											r()))
								: (u.disabled = !1);
						}));
				}
				u.addEventListener('click', function () {
					window.confirm('ساخت برنامه‌ی اقساط برای سفارش‌های قبلی آغاز شود؟') &&
						((u.disabled = !0), (m.textContent = ''), (p = { built: 0, exists: 0, unmatched: 0 }), f(1));
				});
			}
			!(function () {
				var e = document.getElementById('lmz-gw-upcoming-data');
				if (e) {
					var t;
					try {
						t = JSON.parse(e.textContent || '{}');
					} catch (e) {
						return;
					}
					var n = 0;
					!(function e() {
						if (void 0 === window.Chart) {
							if (n++ > 40) return;
							return window.setTimeout(e, 150);
						}
						var a = document.getElementById('lmz-gw-upcoming-chart');
						a &&
							(k(),
							new window.Chart(a, {
								type: 'bar',
								data: {
									labels: t.labels,
									datasets: [
										{
											label: 'مورد انتظار',
											data: t.totals,
											backgroundColor: '#FFC832',
											borderRadius: 5,
										},
										{
											label: 'تسویه‌شده',
											data: t.settled || [],
											backgroundColor: '#16a34a',
											borderRadius: 5,
										},
									],
								},
								options: {
									responsive: !0,
									maintainAspectRatio: !1,
									plugins: {
										legend: { display: !0 },
										tooltip: {
											callbacks: {
												label: function (e) {
													return (
														' ' +
														e.dataset.label +
														': ' +
														E(e.parsed.y, t.currency || '', !0)
													);
												},
											},
										},
									},
									scales: {
										y: {
											beginAtZero: !0,
											ticks: {
												callback: function (e) {
													return E(e);
												},
											},
										},
									},
								},
							}));
					})();
				}
			})();
		})());
	var B = null;
	function M(e) {
		if (e) {
			(e.reset(),
				e.querySelectorAll('[data-default]').forEach(function (e) {
					e.value = e.getAttribute('data-default');
				}));
			var t = e.querySelector('[name="id"]');
			t && (t.value = '0');
			var n = e.closest('.lmz-popup'),
				a = e.querySelector('.lmz-form-mode') || (n ? n.querySelector('.lmz-form-mode') : null);
			(a && (a.textContent = ''),
				e.querySelectorAll('.lmz-cancel-edit').forEach(function (e) {
					e.hidden = !0;
				}),
				e.querySelectorAll('select').forEach(function (e) {
					e.closest('.lmz-txn-form') || e.dispatchEvent(new Event('change', { bubbles: !0 }));
				}),
				e.querySelectorAll('.lmz-money').forEach(function (e) {
					e.value && (e.value = q(e.value, 'final').replace(/\.$/, ''));
				}),
				e.dispatchEvent(new CustomEvent('lmz:reset')));
		}
	}
	function T(e) {
		if (e) {
			((B = document.activeElement),
				(e.hidden = !1),
				e.classList.add('is-open'),
				document.documentElement.classList.add('lmz-popup-lock'),
				e.querySelector('canvas[data-lmz-chart]') &&
					window.setTimeout(function () {
						H(e);
					}, 20));
			var t = e.querySelector('input:not([type="hidden"]):not([readonly]), select, textarea');
			if (t)
				try {
					t.focus({ preventScroll: !0 });
				} catch (e) {
					t.focus();
				}
		}
	}
	function N(e) {
		if (
			e &&
			(e.classList.remove('is-open'),
			(e.hidden = !0),
			document.querySelector('.lmz-popup.is-open') || document.documentElement.classList.remove('lmz-popup-lock'),
			B && B.focus)
		)
			try {
				B.focus();
			} catch (e) {}
	}
	function O(e) {
		e = (e = String(null == e ? '' : e)
			.replace(/[۰-۹]/g, function (e) {
				return '۰۱۲۳۴۵۶۷۸۹'.indexOf(e);
			})
			.replace(/[٠-٩]/g, function (e) {
				return '٠١٢٣٤٥٦٧٨٩'.indexOf(e);
			})).replace(/[^\d.\-]/g, '');
		var t = parseFloat(e);
		return isNaN(t) ? 0 : t;
	}
	function R(e) {
		return Number(e || 0).toLocaleString('fa-IR');
	}
	function D(e) {
		var t = e.closest('[data-mtabs-root]') || e.closest('.lmz-panel') || document,
			n = e.getAttribute('data-mtab');
		t.querySelectorAll('.lmz-mtab').forEach(function (t) {
			var n = t === e;
			(t.classList.toggle('is-active', n),
				t.setAttribute('aria-selected', n ? 'true' : 'false'),
				t.setAttribute('tabindex', n ? '0' : '-1'));
		});
		var a =
				t === document
					? document.querySelectorAll('.lmz-mtab-pane')
					: t.querySelectorAll(':scope > .lmz-mtab-pane'),
			l = null;
		(a.forEach(function (e) {
			var t = e.getAttribute('data-mpane') === n;
			((e.hidden = !t), t && (l = e));
		}),
			t !== document &&
				t.hasAttribute('data-mtabs-url') &&
				(function (e) {
					var t = function (t) {
						try {
							var n = new URL(t, window.location.href);
							return (n.searchParams.has('page') && n.searchParams.set('jm', e), n.toString());
						} catch (e) {
							return t;
						}
					};
					try {
						window.history.replaceState(null, '', t(window.location.href));
					} catch (e) {}
					(document.querySelectorAll('.lmz-year-nav option').forEach(function (e) {
						e.value = t(e.value);
					}),
						document.querySelectorAll('.lmz-nav a, .lmz-header a').forEach(function (e) {
							e.href && -1 !== e.href.indexOf('jm=') && (e.href = t(e.href));
						}));
				})(n),
			l && l.dispatchEvent(new CustomEvent('lmz:pane-shown', { bubbles: !0 })));
	}
	(document.addEventListener('click', function (e) {
		var t = e.target.closest ? e.target.closest('[data-lmz-open]') : null;
		if (t) {
			e.preventDefault();
			var n = document.querySelector(t.getAttribute('data-lmz-open'));
			n && (M(n.querySelector('form')), T(n));
		} else {
			var a = e.target.closest ? e.target.closest('.lmz-popup-close') : null;
			if (a) return (e.preventDefault(), void N(a.closest('.lmz-popup')));
			e.target.classList && e.target.classList.contains('lmz-popup') && N(e.target);
		}
	}),
		document.addEventListener('keydown', function (e) {
			if ('Escape' === e.key) {
				var t = document.querySelectorAll('.lmz-popup.is-open');
				t.length && N(t[t.length - 1]);
			}
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-mtab') : null;
			t && t.hasAttribute('data-mtab') && D(t);
		}),
		document.addEventListener('keydown', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-mtab') : null;
			if (t && t.hasAttribute('data-mtab') && -1 !== ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(e.key)) {
				var n = Array.prototype.slice.call(t.parentNode.querySelectorAll('.lmz-mtab')),
					a = n.indexOf(t);
				('ArrowLeft' === e.key && (a = Math.min(n.length - 1, a + 1)),
					'ArrowRight' === e.key && (a = Math.max(0, a - 1)),
					'Home' === e.key && (a = 0),
					'End' === e.key && (a = n.length - 1),
					e.preventDefault(),
					n[a].focus(),
					D(n[a]));
			}
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-year-go') : null;
			if (t) {
				var n = t.parentNode.querySelector('.lmz-year-nav');
				n && n.value && (window.location.href = n.value);
			}
		}));
	var P = [
		'#4f46e5',
		'#16a34a',
		'#dc2626',
		'#d97706',
		'#14b8a6',
		'#7c3aed',
		'#0284c7',
		'#db2777',
		'#65a30d',
		'#5d6386',
		'#c7cbef',
		'#b45309',
	];
	function H(e) {
		var t = (e = e || document).querySelectorAll ? e.querySelectorAll('canvas[data-lmz-chart]') : [];
		if (t.length) {
			if (void 0 === window.Chart)
				return (
					(H.tries = (H.tries || 0) + 1),
					void (
						H.tries < 60 &&
						window.setTimeout(function () {
							H(e);
						}, 150)
					)
				);
			(k(),
				t.forEach(function (e) {
					if (!e.lmzChart && !e.closest('[hidden]')) {
						var t;
						try {
							t = JSON.parse(e.getAttribute('data-lmz-chart'));
						} catch (e) {
							return;
						}
						var n = 'doughnut' === t.type || 'pie' === t.type,
							a = (t.datasets || []).map(function (e, a) {
								var l =
										e.colors ||
										(n ? P.slice(0, (t.labels || []).length) : e.color || P[a % P.length]),
									r = {
										label: e.label || '',
										data: e.data || [],
										backgroundColor: l,
										borderColor: n ? '#fff' : l,
										borderWidth: n ? 2 : 0,
										borderRadius: n ? 0 : 6,
										maxBarThickness: 46,
									};
								return (
									'line' === e.type &&
										((r.type = 'line'),
										(r.tension = 0.3),
										(r.fill = !1),
										(r.pointRadius = 3),
										(r.borderWidth = 2),
										(r.order = -1)),
									e.stack && (r.stack = e.stack),
									r
								);
							}),
							l = {
								responsive: !0,
								maintainAspectRatio: !1,
								plugins: {
									legend: { display: n || a.length > 1, position: 'bottom' },
									tooltip: {
										callbacks: {
											label: function (e) {
												var l = n ? e.parsed : t.horizontal ? e.parsed.x : e.parsed.y;
												return (
													' ' +
													(n ? e.label : a.length > 1 ? e.dataset.label : e.label) +
													': ' +
													S(l) +
													' ' +
													(t.currency || '')
												);
											},
										},
									},
								},
							};
						if (n) l.cutout = 'doughnut' === t.type ? '58%' : 0;
						else {
							var r = {
									beginAtZero: !0,
									stacked: !!t.stacked,
									ticks: {
										callback: function (e) {
											return E(e);
										},
									},
								},
								i = { stacked: !!t.stacked, grid: { display: !1 } };
							((l.indexAxis = t.horizontal ? 'y' : 'x'),
								(l.scales = t.horizontal ? { x: r, y: i } : { x: i, y: r }));
						}
						e.lmzChart = new window.Chart(e, {
							type: n ? t.type : 'bar',
							data: { labels: t.labels || [], datasets: a },
							options: l,
						});
					}
				}));
		}
	}
	function F(e) {
		var t,
			n = ((t = (e.querySelector('.lmz-sf-q') || {}).value || ''),
			String(t)
				.replace(/[۰-۹]/g, function (e) {
					return '۰۱۲۳۴۵۶۷۸۹'.indexOf(e);
				})
				.replace(/[٠-٩]/g, function (e) {
					return '٠١٢٣٤٥٦٧٨٩'.indexOf(e);
				}))
				.trim()
				.toLowerCase(),
			a = (e.querySelector('.lmz-sf-pm') || {}).value || '',
			l = (e.querySelector('.lmz-sf-st') || {}).value || '',
			r = (e.querySelector('.lmz-sf-cat') || {}).value || '',
			i = (e.querySelector('.lmz-sf-sort') || {}).value || 'date_desc',
			o = e.getAttribute('data-noun') || 'سفارش',
			c = e.querySelector('.lmz-sf-table tbody');
		if (c) {
			var s = Array.prototype.slice.call(c.querySelectorAll('.lmz-sf-row')),
				d = 0 === i.indexOf('total') ? 'total' : 'ts',
				u = /_asc$/.test(i) ? 1 : -1;
			(s.sort(function (e, t) {
				return (parseFloat(e.getAttribute('data-' + d)) - parseFloat(t.getAttribute('data-' + d))) * u;
			}),
				s.forEach(function (e) {
					c.appendChild(e);
				}));
			var m = e.lmzLimit || 50,
				p = 0,
				f = 0;
			s.forEach(function (e) {
				var t = !(
					(a && e.getAttribute('data-pm') !== a) ||
					(l && e.getAttribute('data-st') !== l) ||
					(r && e.getAttribute('data-cat') !== r) ||
					(n && -1 === (e.getAttribute('data-q') || '').indexOf(n))
				);
				(t && (p++, (f += parseFloat(e.getAttribute('data-total')) || 0)), (e.hidden = !t || p > m));
			});
			var v = e.querySelector('.lmz-sales-count');
			v &&
				(v.textContent =
					R(p) + ' ' + o + ' · جمع ' + R(Math.round(f)) + ' ' + (e.getAttribute('data-currency') || ''));
			var g = e.querySelector('.lmz-sf-empty');
			g && (g.hidden = p > 0);
			var h = e.querySelector('.lmz-sf-more');
			(h && ((h.hidden = p <= m), (h.textContent = 'نمایش بیشتر (' + R(Math.max(0, p - m)) + ' ' + o + ' دیگر)')),
				e.querySelectorAll('.lmz-card-filter').forEach(function (e) {
					var t;
					((t = e.hasAttribute('data-sf-cat')
						? !!r && e.getAttribute('data-sf-cat') === r
						: e.hasAttribute('data-sf-st')
							? !!l && e.getAttribute('data-sf-st') === l
							: (e.getAttribute('data-sf-pm') || '') === a),
						e.classList.toggle('is-active', t),
						e.setAttribute('aria-pressed', t ? 'true' : 'false'));
				}),
				e.querySelectorAll('.lmz-th-sort').forEach(function (e) {
					var t = 'total' === e.getAttribute('data-sort') ? 'total' : 'ts';
					e.setAttribute('aria-sort', t === d ? (1 === u ? 'ascending' : 'descending') : 'none');
				}));
		}
	}
	(H(document),
		document.addEventListener('lmz:pane-shown', function (e) {
			H(e.target);
		}),
		document.addEventListener('click', function (e) {
			e.target.closest &&
				e.target.closest('.lmz-mtab') &&
				window.setTimeout(function () {
					H(document);
				}, 30);
		}),
		document.querySelectorAll('.lmz-sales-wrap').forEach(function (e) {
			F(e);
		}));
	var U,
		J = null;
	function W(e) {
		if (e) {
			var t = e.querySelectorAll('.lmz-pc-sel'),
				n = e.querySelectorAll('.lmz-pc-sel:checked');
			e.querySelectorAll('.lmz-pc-parent').forEach(function (t) {
				var n = e.querySelectorAll('.lmz-pc-sel[data-parent="' + t.getAttribute('data-pid') + '"]'),
					a = Array.prototype.filter.call(n, function (e) {
						return e.checked;
					}).length;
				((t.checked = n.length > 0 && a === n.length), (t.indeterminate = a > 0 && a < n.length));
			});
			var a = e.querySelector('.lmz-pc-all');
			a &&
				((a.checked = t.length > 0 && n.length === t.length),
				(a.indeterminate = n.length > 0 && n.length < t.length));
			var l = e.querySelector('.lmz-bulk-bar');
			l &&
				(l.classList.toggle('has-sel', n.length > 0),
				(l.querySelector('.lmz-bulk-count').textContent = n.length
					? R(n.length) + ' مورد انتخاب شده'
					: 'برای ثبت گروهی هزینه‌ی تولید، محصولات یا تنوع‌ها را تیک بزنید.'),
				(l.querySelector('.lmz-pc-bulk-open').disabled = 0 === n.length),
				(l.querySelector('.lmz-pc-clear').hidden = 0 === n.length));
		}
	}
	function Z() {
		var e = document.getElementById('lmz-pcost-bulk-form');
		if (e) {
			var t = 0;
			e.querySelectorAll('.lmz-bcost-amount').forEach(function (e) {
				t += O(e.value);
			});
			var n = e.querySelector('.lmz-bulk-total');
			n && (n.textContent = R(t));
		}
	}
	function V(e) {
		if (e) {
			var t = e.querySelector('.lmz-ftx-type'),
				n = e.querySelector('.lmz-ftx-to');
			if (t && n) {
				var a = 'transfer' === t.value;
				n.hidden = !a;
				var l = n.querySelector('select');
				l && (l.required = a);
				var r = e.querySelector('.lmz-ftx-acc-label');
				(r && (r.textContent = a ? 'از حساب *' : 'حساب *'), $(e));
			}
		}
	}
	function $(e) {
		var t = e.querySelector('.lmz-ftx-purpose'),
			n = e.querySelector('.lmz-ftx-purpose-sel'),
			a = e.querySelector('.lmz-ftx-type');
		if (t && n && a) {
			var l = a.value;
			((t.hidden = 'transfer' === l),
				Array.prototype.forEach.call(n.options, function (e) {
					if (e.value) {
						var t = e.getAttribute('data-for') === l;
						((e.hidden = !t), (e.disabled = !t));
					}
				}));
			var r = n.options[n.selectedIndex];
			('transfer' === l || (r && r.disabled)) && ((n.value = ''), (r = n.options[n.selectedIndex]));
			var i = (r && r.getAttribute('data-link')) || '';
			[
				['.lmz-ftx-person', 'person'],
				['.lmz-ftx-loan', 'loan'],
			].forEach(function (t) {
				var n = e.querySelector(t[0]);
				if (n) {
					var a = i === t[1];
					n.hidden = !a;
					var l = n.querySelector('select');
					l && ((l.required = a), a || (l.value = ''));
				}
			});
		}
	}
	function G() {
		var e = document.getElementById('lmz-gw-noend'),
			t = document.querySelector('.lmz-gw-end-wrap');
		if (e && t && ((t.style.display = e.checked ? 'none' : ''), e.checked)) {
			var n = t.querySelector('input');
			n && (n.value = '');
		}
	}
	function X(t, a) {
		var l = new URLSearchParams();
		return (
			l.append('action', e.action),
			l.append('nonce', e.nonce),
			l.append('route', 'notif_read'),
			Object.keys(t).forEach(function (e) {
				l.append(e, t[e]);
			}),
			fetch(e.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				keepalive: !0,
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: l.toString(),
			})
				.then(function (e) {
					return e.json();
				})
				.then(function (e) {
					e && e.success ? a && a(e.data) : n((e && e.data && e.data.message) || 'خطا', !0);
				})
				.catch(function () {})
		);
	}
	function Y(e) {
		(document.querySelectorAll('.lmz-notif-count').forEach(function (t) {
			((t.textContent = i(e)), (t.hidden = e <= 0));
		}),
			document.querySelectorAll('.lmz-notif-count-plain').forEach(function (t) {
				t.textContent = i(e);
			}),
			document.querySelectorAll('.lmz-notif-all').forEach(function (t) {
				t.hidden = e <= 0;
			}));
		var t = document.getElementById('lmz-bell');
		t &&
			(t.classList.toggle('has-unread', e > 0),
			t.setAttribute('aria-label', 'اعلانات' + (e > 0 ? '، ' + i(e) + ' خوانده‌نشده' : '')));
	}
	function K(e, t) {
		(document
			.querySelectorAll('.lmz-notif[data-key="' + (window.CSS && CSS.escape ? CSS.escape(e) : e) + '"]')
			.forEach(function (e) {
				(e.classList.toggle('is-read', t), e.classList.toggle('is-unread', !t));
				var n = e.querySelector('.lmz-unread-dot');
				if (t && n) {
					n.remove();
					var a = e.querySelector('.lmz-notif-title .screen-reader-text');
					a && a.remove();
				}
				if (!t && !n) {
					var l = e.querySelector('.lmz-notif-title');
					if (l) {
						var r = document.createElement('span');
						((r.className = 'lmz-unread-dot'), (r.title = 'خوانده‌نشده'), l.insertBefore(r, l.firstChild));
					}
				}
				var i = e.querySelector('.lmz-notif-check');
				i &&
					(i.setAttribute('aria-pressed', t ? 'true' : 'false'),
					(i.title = t ? 'برگرداندن به خوانده‌نشده' : 'علامت‌گذاری به‌عنوان خوانده‌شده'),
					i.setAttribute('aria-label', t ? 'برگرداندن به خوانده‌نشده' : 'خوانده شد'));
			}),
			Q());
	}
	function Q() {
		var e = document.querySelector('.lmz-notif-page');
		if (e) {
			var t = e.querySelector('.lmz-seg-tab.is-active'),
				n = t ? t.getAttribute('data-nf') : 'all',
				a = 0;
			e.querySelectorAll('.lmz-notif').forEach(function (e) {
				var t = e.classList.contains('is-resolved'),
					l =
						'all' === n ||
						('resolved' === n && t) ||
						('unread' === n && !t && e.classList.contains('is-unread')) ||
						('read' === n && !t && e.classList.contains('is-read'));
				((e.hidden = !l), l && a++);
			});
			var l = e.querySelector('[data-nf-sep]');
			l && (l.hidden = !('all' === n));
			var r = e.querySelector('.lmz-nf-empty');
			r && (r.hidden = a > 0);
		}
	}
	function ee(e) {
		(e || document).querySelectorAll('.lmz-mtabs').forEach(function (e) {
			if (!(e.scrollWidth <= e.clientWidth + 2)) {
				var t = e.querySelector('.lmz-mtab.is-active');
				if (t) {
					var n = e.getBoundingClientRect(),
						a = t.getBoundingClientRect();
					e.scrollLeft += a.left + a.width / 2 - (n.left + n.width / 2);
				}
			}
		});
	}
	if (
		(document.addEventListener('input', function (e) {
			if (e.target.classList && e.target.classList.contains('lmz-sf-q')) {
				var t = e.target.closest('.lmz-sales-wrap');
				(window.clearTimeout(J),
					(J = window.setTimeout(function () {
						((t.lmzLimit = 50), F(t));
					}, 150)));
			}
		}),
		document.addEventListener('change', function (e) {
			if (
				e.target.classList &&
				(e.target.classList.contains('lmz-sf-pm') ||
					e.target.classList.contains('lmz-sf-st') ||
					e.target.classList.contains('lmz-sf-cat') ||
					e.target.classList.contains('lmz-sf-sort'))
			) {
				var t = e.target.closest('.lmz-sales-wrap');
				((t.lmzLimit = 50), F(t));
			}
		}),
		document.addEventListener('click', function (e) {
			if (e.target.closest) {
				var t = e.target.closest('.lmz-sales-wrap');
				if (t) {
					var n = t.querySelector('.lmz-sf-pm'),
						a = e.target.closest('.lmz-card-filter');
					if (a) {
						var l = a.hasAttribute('data-sf-cat')
								? ['.lmz-sf-cat', a.getAttribute('data-sf-cat')]
								: a.hasAttribute('data-sf-st')
									? ['.lmz-sf-st', a.getAttribute('data-sf-st')]
									: ['.lmz-sf-pm', a.getAttribute('data-sf-pm') || ''],
							r = t.querySelector(l[0]);
						r && ((r.value = r.value === l[1] ? '' : l[1]), (t.lmzLimit = 50), F(t));
					} else {
						if (e.target.closest('.lmz-sf-reset')) {
							((t.querySelector('.lmz-sf-q').value = ''), n && (n.value = ''));
							var i = t.querySelector('.lmz-sf-cat');
							return (
								i && (i.value = ''),
								(t.querySelector('.lmz-sf-st').value = ''),
								(t.querySelector('.lmz-sf-sort').value = 'date_desc'),
								(t.lmzLimit = 50),
								void F(t)
							);
						}
						if (e.target.closest('.lmz-sf-more'))
							return ((t.lmzLimit = (t.lmzLimit || 50) + 50), void F(t));
						var o = e.target.closest('.lmz-th-sort');
						if (o) {
							var c = t.querySelector('.lmz-sf-sort'),
								s = 'total' === o.getAttribute('data-sort') ? 'total' : 'date';
							((c.value = c.value === s + '_desc' ? s + '_asc' : s + '_desc'), F(t));
						}
					}
				}
			}
		}),
		document.addEventListener('change', function (e) {
			var t = e.target;
			if (t.classList) {
				var n = t.closest ? t.closest('.lmz-pc-panel') : null;
				if (n) {
					if (t.classList.contains('lmz-pc-all'))
						n.querySelectorAll('.lmz-pc-sel').forEach(function (e) {
							e.checked = t.checked;
						});
					else if (t.classList.contains('lmz-pc-parent'))
						n.querySelectorAll('.lmz-pc-sel[data-parent="' + t.getAttribute('data-pid') + '"]').forEach(
							function (e) {
								e.checked = t.checked;
							},
						);
					else if (!t.classList.contains('lmz-pc-sel')) return;
					W(n);
				}
			}
		}),
		document.addEventListener('input', function (e) {
			e.target.classList && e.target.classList.contains('lmz-bcost-amount') && Z();
		}),
		document.addEventListener('click', function (e) {
			if (e.target.closest) {
				var t = e.target.closest('.lmz-pc-panel');
				if (e.target.closest('.lmz-pc-clear') && t)
					return (
						t.querySelectorAll('.lmz-pc-sel, .lmz-pc-parent, .lmz-pc-all').forEach(function (e) {
							((e.checked = !1), (e.indeterminate = !1));
						}),
						void W(t)
					);
				if (e.target.closest('.lmz-pc-bulk-open') && t) {
					var n = document.getElementById('lmz-pcost-bulk-form');
					if (!n) return;
					var a = n.querySelector('.lmz-bulk-items');
					a.innerHTML = '';
					var l = t.querySelectorAll('.lmz-pc-sel:checked');
					return (
						l.forEach(function (e) {
							var t = document.createElement('input');
							((t.type = 'hidden'), (t.name = 'items[]'), (t.value = e.value), a.appendChild(t));
						}),
						(n.querySelector('.lmz-bulk-sel-label').textContent = R(l.length) + ' مورد انتخاب‌شده'),
						n.querySelectorAll('.lmz-bulk-rows .lmz-cost-row').forEach(function (e, t) {
							t > 0
								? e.remove()
								: e.querySelectorAll('input').forEach(function (e) {
										e.value = '';
									});
						}),
						Z(),
						void T(document.getElementById('lmz-pop-pcost-bulk'))
					);
				}
				if (e.target.closest('.lmz-bcost-add')) {
					var r = document.querySelector('#lmz-pcost-bulk-form .lmz-bulk-rows'),
						i = r ? r.querySelector('.lmz-cost-row') : null;
					if (i) {
						var o = i.cloneNode(!0);
						(o.querySelectorAll('input').forEach(function (e) {
							e.value = '';
						}),
							r.appendChild(o),
							o.querySelector('input').focus());
					}
				} else {
					var c = e.target.closest('.lmz-bcost-del');
					if (c) {
						var s = c.closest('.lmz-cost-row');
						(s.parentNode.querySelectorAll('.lmz-cost-row').length > 1
							? s.remove()
							: s.querySelectorAll('input').forEach(function (e) {
									e.value = '';
								}),
							Z());
					}
				}
			}
		}),
		document.addEventListener('click', function (e) {
			if (e.target.closest) {
				if (e.target.closest('.lmz-cat-add')) {
					e.preventDefault();
					var n = document.getElementById('lmz-cat-rows');
					if (!n) return;
					var a = document.createElement('div');
					return (
						(a.className = 'lmz-cat-row'),
						(a.innerHTML =
							'<input type="hidden" name="cat_key[]" value=""><input class="lmz-input" type="text" name="cat_label[]" placeholder="نام دسته" aria-label="نام دسته" required><select name="cat_type[]" class="lmz-select" aria-label="نوع دسته"><option value="operating">عملیاتی</option><option value="direct">مستقیم</option></select><button type="button" class="lmz-btn lmz-btn-danger lmz-cat-del lmz-minus-btn" aria-label="حذف دسته">' +
							t +
							'</button>'),
						n.appendChild(a),
						void a.querySelector('input[type="text"]').focus()
					);
				}
				var l = e.target.closest('.lmz-cat-del');
				if (l) {
					e.preventDefault();
					var r = l.closest('.lmz-cat-row');
					if (
						'' !== r.querySelector('input[name="cat_key[]"]').value &&
						!window.confirm(
							'با ذخیره‌ی تنظیمات، همه‌ی هزینه‌های این دسته به «سایر» منتقل می‌شوند. حذف شود؟',
						)
					)
						return;
					r.remove();
				}
			}
		}),
		(function () {
			var e = document.getElementById('lmz-pop-pcost');
			if (e) {
				var t = document.getElementById('lmz-pcost-form'),
					n = document.getElementById('lmz-pcost-product'),
					a = document.getElementById('lmz-pcost-variation'),
					l = document.getElementById('lmz-pcost-var-wrap'),
					r = document.getElementById('lmz-cost-rows'),
					i = document.getElementById('lmz-cost-row-tpl'),
					o = document.getElementById('lmz-cost-total'),
					c = {};
				try {
					c = JSON.parse(document.getElementById('lmz-var-map').textContent || '{}') || {};
				} catch (e) {
					c = {};
				}
				(n.addEventListener('change', function () {
					u(n.value, 0);
				}),
					r.addEventListener('input', function (e) {
						e.target.classList.contains('lmz-cost-amount') && s();
					}),
					e.addEventListener('click', function (e) {
						if (e.target.closest('.lmz-cost-add')) {
							e.preventDefault();
							var t = d('', '');
							return (t && t.querySelector('input').focus(), void s());
						}
						var n = e.target.closest('.lmz-cost-del');
						if (n) {
							e.preventDefault();
							var a = n.closest('.lmz-cost-row');
							(a && a.remove(), r.children.length || d('', ''), s());
						}
					}),
					document.addEventListener('click', function (a) {
						var l = a.target.closest ? a.target.closest('.lmz-pcost-open') : null;
						if (l) {
							a.preventDefault();
							var i = {};
							try {
								i = JSON.parse(l.getAttribute('data-json') || '{}') || {};
							} catch (e) {
								i = {};
							}
							(t.reset(),
								(r.innerHTML = ''),
								(n.value = i.product_id ? String(i.product_id) : '0'),
								u(n.value, i.variation_id || 0));
							var o = Array.isArray(i.items) ? i.items : [];
							o.length
								? o.forEach(function (e) {
										d(e.title, e.amount);
									})
								: (d('مواد اولیه', ''), d('تولید', ''), d('بسته‌بندی', ''));
							var c = t.querySelector('[name="internal_note"]');
							(c && (c.value = i.note || ''), s(), T(e));
						}
					}));
			}
			function s() {
				var e,
					t = 0;
				(r.querySelectorAll('.lmz-cost-amount').forEach(function (e) {
					t += (function (e) {
						e = String(e || '')
							.replace(/[۰-۹]/g, function (e) {
								return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(e));
							})
							.replace(/[٠-٩]/g, function (e) {
								return String('٠١٢٣٤٥٦٧٨٩'.indexOf(e));
							})
							.replace(/[^\d.\-]/g, '');
						var t = parseFloat(e);
						return isNaN(t) ? 0 : t;
					})(e.value);
				}),
					(o.textContent =
						((e = t),
						Math.round(e)
							.toString()
							.replace(/\B(?=(\d{3})+(?!\d))/g, '٬')
							.replace(/\d/g, function (e) {
								return '۰۱۲۳۴۵۶۷۸۹'.charAt(+e);
							}))));
			}
			function d(e, t) {
				if (!i || !i.content || !i.content.firstElementChild) return null;
				var n = i.content.firstElementChild.cloneNode(!0);
				n.querySelector('[name="cost_title[]"]').value = e || '';
				var a = n.querySelector('.lmz-cost-amount');
				return ((a.value = t ? q(String(t)) : ''), r.appendChild(n), L(a), n);
			}
			function u(e, t) {
				var n = c[e] || [];
				a.innerHTML = '';
				var r = document.createElement('option');
				((r.value = '0'),
					(r.textContent = 'همه‌ی تنوع‌ها (هزینه‌ی کلی)'),
					a.appendChild(r),
					n.forEach(function (e) {
						var t = document.createElement('option');
						((t.value = String(e.id)), (t.textContent = e.name), a.appendChild(t));
					}),
					(l.hidden = 0 === n.length),
					(a.value = t ? String(t) : '0'));
			}
		})(),
		document.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('.lmz-role-add')) {
				e.preventDefault();
				var n = document.getElementById('lmz-role-rows');
				if (!n) return;
				var a = document.createElement('div');
				return (
					(a.className = 'lmz-cost-row lmz-role-row'),
					(a.innerHTML =
						'<input class="lmz-input" type="text" name="roles[]" placeholder="نام نقش" aria-label="نام نقش"><button type="button" class="lmz-btn lmz-btn-danger lmz-role-del lmz-minus-btn" aria-label="حذف نقش">' +
						t +
						'</button>'),
					n.appendChild(a),
					void a.querySelector('input').focus()
				);
			}
			var l = e.target.closest ? e.target.closest('.lmz-role-del') : null;
			if (l) {
				e.preventDefault();
				var r = l.closest('.lmz-role-row');
				r && r.remove();
			}
		}),
		document.addEventListener('change', function (e) {
			(e.target.classList && e.target.classList.contains('lmz-ftx-type') && V(e.target.closest('form')),
				e.target.classList &&
					e.target.classList.contains('lmz-ftx-purpose-sel') &&
					$(e.target.closest('form')));
		}),
		V(document.getElementById('lmz-ftx-form')),
		(U = document.getElementById('lmz-ftx-form')) &&
			U.addEventListener('reset', function () {
				setTimeout(function () {
					V(U);
				}, 0);
			}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-copy') : null;
			if (t)
				return (
					e.preventDefault(),
					void (function (e, t) {
						var a = document.querySelector(e);
						if (a) {
							var l = void 0 !== a.value && 'INPUT' === a.tagName ? a.value : a.textContent,
								r = function () {
									(n('کپی شد.', !1),
										t &&
											(t.classList.add('is-copied'),
											setTimeout(function () {
												t.classList.remove('is-copied');
											}, 1200)));
								};
							if (navigator.clipboard && window.isSecureContext)
								navigator.clipboard.writeText(l).then(r, function () {
									n('کپی انجام نشد؛ متن را دستی انتخاب کنید.', !0);
								});
							else {
								var i = document.createElement('textarea');
								((i.value = l),
									i.setAttribute('readonly', ''),
									(i.style.position = 'fixed'),
									(i.style.opacity = '0'),
									document.body.appendChild(i),
									i.select());
								try {
									(document.execCommand('copy'), r());
								} catch (e) {
									n('کپی انجام نشد؛ متن را دستی انتخاب کنید.', !0);
								}
								document.body.removeChild(i);
							}
						}
					})(t.getAttribute('data-copy'), t)
				);
			var l = e.target.closest ? e.target.closest('#lmz-api-rotate') : null;
			l &&
				(e.preventDefault(),
				l.getAttribute('data-busy') ||
					(l.getAttribute('data-confirm') && !window.confirm(l.getAttribute('data-confirm'))) ||
					(l.setAttribute('data-busy', '1'),
					(l.disabled = !0),
					a({ route: 'api_key_rotate' }, function (e, t) {
						if ((l.removeAttribute('data-busy'), (l.disabled = !1), e && t.secret)) {
							var n = document.getElementById('lmz-api-key'),
								a = document.getElementById('lmz-api-hint'),
								r = document.getElementById('lmz-api-secret'),
								i = document.getElementById('lmz-api-secret-val');
							(n && (n.textContent = t.key_id),
								a && (a.textContent = '••••••••' + t.hint),
								i && (i.textContent = t.secret),
								r && (r.hidden = !1),
								l.setAttribute(
									'data-confirm',
									'کلید جدید ساخته شود؟ کلید فعلی فوراً باطل می‌شود و افزونه سبد تا وارد کردن کلید جدید قطع خواهد شد.',
								));
						}
					})));
		}),
		(function () {
			var e = document.getElementById('lmz-move-form');
			if (e) {
				var t = {
						tx: 'واریز، برداشت و انتقال',
						expenses: 'هزینه',
						salary: 'پرداخت حقوق',
						installments: 'قسط پرداخت‌شده',
						gateways: 'درگاه پرداخت متصل (تسویه‌ها و واریزهای لحظه‌ای)',
						receipts: 'واریز کارت‌به‌کارت',
					},
					n = function (t, n) {
						var a = e.querySelector(t);
						a && (a.textContent = n);
					};
				(e.addEventListener('lmz:filled', function (l) {
					var r = l.detail || {};
					(n('.lmz-move-from', r.from_name || '-'),
						n('.lmz-move-acc', r.acc_name || ''),
						n('.lmz-move-bal', i(String(r.balance || '0'))));
					var o = e.querySelector('.lmz-move-sel');
					(Array.prototype.forEach.call(o.options, function (e) {
						var t = e.value && String(e.value) === String(r.from_space);
						((e.disabled = t), (e.hidden = t));
					}),
						(o.value = ''));
					var c = e.querySelector('.lmz-move-list');
					c.innerHTML = '';
					var s = r.use || {},
						d = !1;
					if (
						(Object.keys(t).forEach(function (e) {
							var n = parseInt(s[e] || 0, 10);
							if (n) {
								d = !0;
								var a = document.createElement('li');
								((a.innerHTML = '<b></b> <span></span>'),
									(a.querySelector('b').textContent = i(String(n))),
									(a.querySelector('span').textContent = t[e]),
									c.appendChild(a));
							}
						}),
						!d)
					) {
						var u = document.createElement('li');
						((u.textContent = 'هنوز گردشی روی این حساب ثبت نشده است؛ فقط مانده‌ی اول دوره منتقل می‌شود.'),
							c.appendChild(u));
					}
					a();
					var m = e.closest('.lmz-popup').querySelector('.lmz-form-mode');
					m && (m.textContent = '');
				}),
					e.addEventListener('change', function (e) {
						e.target.classList.contains('lmz-move-sel') && a();
					}));
			}
			function a() {
				var t = e.querySelector('.lmz-move-sel'),
					a = t && t.options[t.selectedIndex];
				n('.lmz-move-to', a && a.value ? a.textContent : 'مقصد را انتخاب کنید');
			}
		})(),
		document.addEventListener('change', function (e) {
			e.target && 'lmz-gw-noend' === e.target.id && G();
		}),
		G(),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-nav-caret') : null;
			if (t) {
				e.preventDefault();
				var n = t.closest('.lmz-nav-group'),
					a = document.getElementById(t.getAttribute('aria-controls')),
					l = 'true' !== t.getAttribute('aria-expanded');
				(t.setAttribute('aria-expanded', l ? 'true' : 'false'),
					a && (a.hidden = !l),
					n && n.classList.toggle('is-open', l));
			}
		}),
		(function () {
			var e = document.getElementById('lmz-bell'),
				t = document.getElementById('lmz-bell-pop');
			function n(n) {
				((t.hidden = !n),
					e.setAttribute('aria-expanded', n ? 'true' : 'false'),
					document.documentElement.classList.toggle('lmz-bell-open', n));
			}
			e &&
				t &&
				(e.addEventListener('click', function (e) {
					(e.preventDefault(), e.stopPropagation(), n(t.hidden));
				}),
				document.addEventListener('click', function (e) {
					t.hidden ||
						(e.target.closest && (e.target.closest('#lmz-bell-pop') || e.target.closest('#lmz-bell'))) ||
						n(!1);
				}),
				document.addEventListener('keydown', function (a) {
					'Escape' !== a.key || t.hidden || (n(!1), e.focus());
				}));
		})(),
		document.addEventListener('click', function (e) {
			if (e.target.closest) {
				var t = e.target.closest('[data-notif-read]');
				if (t) {
					e.preventDefault();
					var a = t.getAttribute('data-notif-read'),
						l = 'true' !== t.getAttribute('aria-pressed');
					return (
						K(a, l),
						void X({ key: a, read: l ? '1' : '0' }, function (e) {
							Y(e.unread);
						})
					);
				}
				if (e.target.closest('.lmz-notif-all'))
					return (
						e.preventDefault(),
						document.querySelectorAll('.lmz-notif.is-unread').forEach(function (e) {
							K(e.getAttribute('data-key'), !0);
						}),
						void X({ key: 'all', read: '1' }, function (e) {
							(Y(e.unread), n('همه‌ی اعلان‌ها خوانده شد.', !1));
						})
					);
				var r = e.target.closest('[data-notif-go]');
				if (r) {
					var i = r.closest('.lmz-notif');
					i && i.classList.contains('is-unread') && X({ key: r.getAttribute('data-notif-go'), read: '1' });
				}
			}
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-seg-tab[data-nf]') : null;
			t &&
				(t.parentNode.querySelectorAll('.lmz-seg-tab').forEach(function (e) {
					var n = e === t;
					(e.classList.toggle('is-active', n), e.setAttribute('aria-selected', n ? 'true' : 'false'));
				}),
				Q());
		}),
		(function () {
			var e = null,
				t = null;
			function n() {
				(e && (e.hidden = !0), t && t.setAttribute('aria-expanded', 'false'), (t = null));
			}
			function a(n) {
				(e ||
					(((e = document.createElement('div')).className = 'lmz-tip'),
					e.setAttribute('role', 'tooltip'),
					(e.id = 'lmz-tip'),
					(document.querySelector('.lmz-app') || document.body).appendChild(e)),
					(t = n),
					n.setAttribute('aria-expanded', 'true'),
					(e.textContent = n.getAttribute('data-tip') || ''),
					(e.hidden = !1),
					(e.style.left = '0px'),
					(e.style.top = '0px'));
				var a = n.getBoundingClientRect(),
					l = e.offsetWidth,
					r = e.offsetHeight,
					i = document.documentElement.clientWidth,
					o = window.innerHeight,
					c = Math.min(Math.max(8, a.left + a.width / 2 - l / 2), i - l - 8),
					s = a.top - r - 8;
				(e.classList.toggle('is-below', s < 8),
					s < 8 && (s = Math.min(a.bottom + 8, o - r - 8)),
					(e.style.left = c + 'px'),
					(e.style.top = s + 'px'));
			}
			(document.addEventListener('mouseover', function (e) {
				var n = e.target.closest ? e.target.closest('.lmz-info') : null;
				n && n !== t && a(n);
			}),
				document.addEventListener('mouseout', function (e) {
					var a = e.target.closest ? e.target.closest('.lmz-info') : null;
					!a ||
						a !== t ||
						(e.relatedTarget && a.contains(e.relatedTarget)) ||
						document.activeElement === a ||
						n();
				}),
				document.addEventListener('focusin', function (e) {
					e.target.classList && e.target.classList.contains('lmz-info') && a(e.target);
				}),
				document.addEventListener('focusout', function (e) {
					e.target === t && n();
				}),
				document.addEventListener(
					'click',
					function (l) {
						var r = l.target.closest ? l.target.closest('.lmz-info') : null;
						if (r)
							return (
								l.preventDefault(),
								l.stopPropagation(),
								void (t === r && e && !e.hidden ? n() : a(r))
							);
						n();
					},
					!0,
				),
				document.addEventListener('keydown', function (e) {
					'Escape' === e.key && n();
				}),
				window.addEventListener('scroll', n, !0),
				window.addEventListener('resize', n));
		})(),
		(function () {
			var t = document.getElementById('lmz-txn-form');
			if (t) {
				var n = { people: {}, biz: 0 };
				try {
					n = JSON.parse((document.getElementById('lmz-txn-people') || {}).textContent || '{}') || n;
				} catch (e) {}
				var a = t.querySelector('input[name="kind"]'),
					l = t.querySelectorAll('input[name="category"]'),
					r = t.querySelector('[name="personnel_id"]'),
					o = t.querySelector('[name="to_account_id"]'),
					c = t.querySelector('[name="account_id"]'),
					s = t.querySelector('[name="amount"]'),
					d = t.querySelector('[name="sal_jm"]'),
					u = t.querySelector('[name="sal_jy"]'),
					m = t.querySelector('.lmz-txn-sal-hint'),
					p = t.querySelector('.lmz-txn-to-hint');
				(l.forEach(function (e) {
					e.addEventListener('change', function () {
						(h(), 'salary' === g() && r && !r.value && r.focus());
					});
				}),
					r &&
						r.addEventListener('change', function () {
							y(!0);
							var e = z(),
								t = String(s.value || '').replace(/[^\d۰-۹]/g, '');
							e > 0 && (!t || '0' === t) && (s.value = q(Math.round(e)));
						}),
					[d, u].forEach(function (e) {
						e && e.addEventListener('change', z);
					}),
					t.addEventListener('lmz:reset', function () {
						((a.value = 'expense'),
							c && c.getAttribute('data-default') && (c.value = c.getAttribute('data-default')),
							h());
					}),
					t.addEventListener('lmz:filled', function (e) {
						var t = e.detail || {},
							n = t.kind || 'expense';
						if (((a.value = n), !t.category)) {
							var r = 'salary' === n ? 'salary' : 'transfer' === n ? 'transfer' : 'general';
							l.forEach(function (e) {
								e.checked = e.value === r;
							});
						}
						(!t.account_id &&
							c &&
							c.getAttribute('data-default') &&
							!f() &&
							(c.value = c.getAttribute('data-default')),
							h(),
							'salary' === n &&
								(y(!t.to_account_id), t.to_account_id && (o.value = String(t.to_account_id)), z()));
					}),
					h());
			}
			function f() {
				var e = t.querySelector('[name="id"]');
				return !(!e || !e.value || '0' === e.value);
			}
			function v() {
				return t.querySelector('input[name="category"]:checked');
			}
			function g() {
				return a.value || 'expense';
			}
			function h() {
				if (!v()) {
					var e = t.querySelector('input[name="category"][value="general"]');
					e && (e.checked = !0);
				}
				var n = v();
				!f() && n && (a.value = n.getAttribute('data-kind') || 'expense');
				var r = g();
				(t.setAttribute('data-kind', r),
					t.querySelectorAll('[data-kinds]').forEach(function (e) {
						var t = (function (e, t) {
							return -1 !== (' ' + (e.getAttribute('data-kinds') || '') + ' ').indexOf(' ' + t + ' ');
						})(e, r);
						((e.hidden = !t),
							e.classList.contains('lmz-field') &&
								e.querySelectorAll('input, select, textarea').forEach(function (e) {
									e.disabled = !t;
								}));
					}),
					t.querySelectorAll('[data-req-kinds]').forEach(function (e) {
						e.required = -1 !== (' ' + e.getAttribute('data-req-kinds') + ' ').indexOf(' ' + r + ' ');
					}));
				var i = f();
				l.forEach(function (e) {
					e.disabled = i && e.getAttribute('data-kind') !== r && !e.checked;
					var t = e.closest('label');
					t && t.classList.toggle('is-checked', e.checked);
				});
				var c = t.querySelector('.lmz-chip-picker');
				c && (c.hidden = 'expense' !== r);
				var s = t.querySelector('.lmz-seg-expense');
				s && s.classList.toggle('is-sub', 'expense' === r && n && 'general' !== n.value);
				var d = t.querySelector('#lmz-txn-title');
				(d &&
					(d.placeholder =
						'transfer' === r
							? 'مثلاً شارژ صندوق، انتقال به حساب پس‌انداز'
							: 'مثلاً خرید کارتن ارسال، اجاره‌ی سرور'),
					'salary' === r
						? y(!1)
						: (Array.prototype.forEach.call(o.options, function (e) {
								((e.hidden = !1), (e.disabled = !1));
							}),
							p && (p.hidden = !0)),
					z());
			}
			function b() {
				return (r && r.value && n.people[r.value]) || null;
			}
			function y(e) {
				var t = b(),
					a = t ? +t.space : 0,
					l = '';
				Array.prototype.forEach.call(o.options, function (e) {
					if (!e.value) return ((e.hidden = !1), void (e.disabled = !1));
					var t = +e.getAttribute('data-space'),
						r = a ? t === a : t !== +n.biz;
					((e.hidden = !r), (e.disabled = !r), r && !l && (l = e.value));
				});
				o.querySelectorAll('optgroup').forEach(function (g) {
					g.hidden = !g.querySelector('option:not([hidden])');
				});
				var i = o.options[o.selectedIndex];
				((e || (i && i.disabled)) && (o.value = a ? l : i && !i.disabled ? o.value : ''),
					p &&
						((p.hidden = !r.value),
						(p.textContent = a
							? 'حساب‌های فضای مالی همین فرد. حقوق به این حساب واریز و از طلب حقوقش کم می‌شود.'
							: 'این فرد فضای مالی ندارد؛ از بخش پرسنل یک فضا برایش بسازید.')));
			}
			function z() {
				if (!m) return 0;
				var t = b();
				if ('salary' !== g() || !t) return ((m.hidden = !0), 0);
				var n = d ? +d.value : 0,
					a = t.months && +u.value == +t.year && null != t.months[n] ? t.months[n] : t.salary;
				return (
					(m.hidden = !(a > 0)),
					(m.textContent = 'حقوق تعیین‌شده‌ی این ماه: ' + i(q(Math.round(a))) + ' ' + (e.currency || '')),
					a
				);
			}
		})(),
		(function () {
			var e = window.location.hash;
			if (e && !(e.length < 2)) {
				var t;
				try {
					t = document.querySelector(e);
				} catch (e) {
					return;
				}
				if (t) {
					var n = t.closest('details');
					n && (n.open = !0);
					var a = t.closest('.lmz-mtab-pane[hidden]');
					if (a) {
						var l = document.querySelector('.lmz-mtab[data-mtab="' + a.getAttribute('data-mpane') + '"]');
						l && l.click();
					}
					window.setTimeout(function () {
						(t.scrollIntoView({ behavior: 'smooth', block: 'center' }),
							t.classList.add('lmz-flash'),
							window.setTimeout(function () {
								t.classList.remove('lmz-flash');
							}, 2600));
					}, 250);
				}
			}
		})(),
		ee(document),
		document.addEventListener('click', function (e) {
			e.target.closest &&
				e.target.closest('.lmz-mtab') &&
				window.setTimeout(function () {
					ee(document);
				}, 20);
		}),
		window.addEventListener('resize', function () {
			ee(document);
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('[data-stab]') : null;
			if (t) {
				e.preventDefault();
				var n = t.getAttribute('data-stab');
				(document.querySelectorAll('[data-stab]').forEach(function (e) {
					var n = e === t;
					(e.classList.toggle('is-active', n), e.setAttribute('aria-selected', n ? 'true' : 'false'));
				}),
					document.querySelectorAll('[data-stab-pane]').forEach(function (e) {
						e.hidden = e.getAttribute('data-stab-pane') !== n;
					}));
				try {
					window.history.replaceState(null, '', t.href);
				} catch (e) {}
				var a = document.querySelector('.lmz-header-title h1');
				(a && (a.textContent = (t.textContent || '').trim()),
					document.querySelectorAll('.lmz-nav-subitem').forEach(function (e) {
						var t = e.href && -1 !== e.href.indexOf('view=settings') && -1 !== e.href.indexOf('tab=' + n);
						e.classList.toggle('is-active', t);
					}));
			}
		}),
		(function () {
			var e = document.querySelectorAll('[data-setview]');
			if (e.length) {
				e.forEach(function (e) {
					e.addEventListener('click', function () {
						n(e.getAttribute('data-setview'));
					});
				});
				var t = 'list';
				try {
					t = window.localStorage.getItem('lmzProductsView') || 'list';
				} catch (e) {}
				n('cards' === t ? 'cards' : 'list');
			}
			function n(t) {
				(e.forEach(function (e) {
					var n = e.getAttribute('data-setview') === t;
					(e.classList.toggle('is-active', n), e.setAttribute('aria-pressed', n ? 'true' : 'false'));
				}),
					document.querySelectorAll('[data-pview]').forEach(function (e) {
						e.hidden = e.getAttribute('data-pview') !== t;
					}));
				var n = document.querySelector('.lmz-pc-panel .lmz-bulk-bar');
				n && (n.hidden = 'list' !== t);
				try {
					window.localStorage.setItem('lmzProductsView', t);
				} catch (e) {}
			}
		})(),
		document.addEventListener('input', function (e) {
			if (e.target.classList && e.target.classList.contains('lmz-salgrid-all')) {
				var t = e.target.value;
				e.target
					.closest('tr')
					.querySelectorAll('input[name^="sal_"]')
					.forEach(function (e) {
						e.value = t;
					});
			}
		}),
		document.addEventListener('change', function (e) {
			e.target.classList &&
				e.target.classList.contains('lmz-salgrid-year') &&
				e.target.value &&
				(window.location.href = e.target.value);
		}),
		'#salgrid' === window.location.hash)
	) {
		var te = document.getElementById('lmz-pop-salgrid');
		te && T(te);
	}
	var ne,
		ae = (function () {
			var t = [
					['Vazirmatn-Medium.woff2', 500],
					['Vazirmatn-ExtraBold.woff2', 800],
				],
				a = null,
				l = 2.5;
			function r() {
				return t
					.map(function (t) {
						return (
							'@font-face{font-family:LmzLabel;font-weight:' +
							t[1] +
							';src:url(' +
							(e.assetUrl || '') +
							'fonts/' +
							t[0] +
							') format("woff2")}'
						);
					})
					.join('');
			}
			function i(e, t, a) {
				var l = window.open('', '_blank');
				l
					? (l.document.write(
							'<!doctype html><html dir="rtl"><head><meta charset="utf-8"><title>' +
								I(a) +
								'</title><style>' +
								r() +
								'@page{size:A4;margin:0}body{margin:0}' +
								t +
								'.lmz-pdf-page{page-break-after:always;break-after:page}</style></head><body>' +
								e.join('') +
								'</body></html>',
						),
						l.document.close(),
						l.setTimeout(function () {
							(l.focus(), l.print());
						}, 900))
					: n('پنجره‌ی چاپ باز نشد؛ اجازه‌ی پاپ‌آپ را بدهید.', !0);
			}
			return {
				save: function (r, o, c, s, d) {
					var u = window.jspdf && window.jspdf.jsPDF;
					if (!u) return (i(r, o, s || c), Promise.resolve());
					var m = d && 'a5l' === d.paper,
						p = m ? { w: 794, h: 561 } : null;
					return (
						n('در حال ساخت PDF…', !1),
						(a
							? Promise.resolve(a)
							: Promise.all(
									t.map(function (t) {
										return fetch((e.assetUrl || '') + 'fonts/' + t[0])
											.then(function (e) {
												if (!e.ok) throw new Error('font');
												return e.arrayBuffer();
											})
											.then(function (e) {
												return (
													'@font-face{font-family:LmzLabel;font-weight:' +
													t[1] +
													';src:url(data:font/woff2;base64,' +
													(function (e) {
														for (
															var t = '', n = new Uint8Array(e), a = 0;
															a < n.length;
															a += 32768
														)
															t += String.fromCharCode.apply(
																null,
																n.subarray(a, a + 32768),
															);
														return window.btoa(t);
													})(e) +
													') format("woff2")}'
												);
											});
									}),
								).then(function (e) {
									return (a = e.join(''));
								})
						)
							.then(function (e) {
								var t = new u(
										m
											? { orientation: 'l', unit: 'mm', format: 'a5', compress: !0 }
											: { orientation: 'p', unit: 'mm', format: 'a4', compress: !0 },
									),
									a = Promise.resolve();
								return (
									r.forEach(function (n, r) {
										a = a
											.then(function () {
												return (function (e, t, n, a) {
													var r = a ? a.w : 794,
														i = a ? a.h : 1123;
													return new Promise(function (a, o) {
														var c = document.createElement('div');
														c.innerHTML = e;
														var s = new XMLSerializer().serializeToString(c.firstChild),
															d =
																'<svg xmlns="http://www.w3.org/2000/svg" width="' +
																r * l +
																'" height="' +
																i * l +
																'" viewBox="0 0 ' +
																r +
																' ' +
																i +
																'"><foreignObject x="0" y="0" width="' +
																r +
																'" height="' +
																i +
																'"><div xmlns="http://www.w3.org/1999/xhtml"><style>' +
																n +
																t +
																'</style>' +
																s +
																'</div></foreignObject></svg>',
															u = new Image();
														((u.onload = function () {
															try {
																var e = document.createElement('canvas');
																((e.width = r * l), (e.height = i * l));
																var t = e.getContext('2d');
																((t.fillStyle = '#fff'),
																	t.fillRect(0, 0, e.width, e.height),
																	t.drawImage(u, 0, 0, e.width, e.height),
																	a(e.toDataURL('image/jpeg', 0.92)));
															} catch (e) {
																o(e);
															}
														}),
															(u.onerror = o),
															(u.src =
																'data:image/svg+xml;charset=utf-8,' +
																encodeURIComponent(d)));
													});
												})(n, o, e, p);
											})
											.then(function (e) {
												(r > 0 && t.addPage(),
													t.addImage(e, 'JPEG', 0, 0, 210, m ? 148 : 297, void 0, 'FAST'));
											});
									}),
									a.then(function () {
										(t.save(c), n('PDF آماده شد.', !1));
									})
								);
							})
							.catch(function () {
								i(r, o, s || c);
							})
					);
				},
				printWindow: i,
				imageData: function (e, t) {
					return e
						? fetch(e, { credentials: 'same-origin' })
								.then(function (e) {
									if (!e.ok) throw new Error('img');
									return e.blob();
								})
								.then(function (e) {
									return new Promise(function (n) {
										var a = URL.createObjectURL(e),
											l = new Image();
										((l.onload = function () {
											var e = Math.min(1, (t || 700) / Math.max(l.width, l.height)),
												r = document.createElement('canvas');
											((r.width = Math.round(l.width * e)),
												(r.height = Math.round(l.height * e)));
											var i = r.getContext('2d');
											((i.fillStyle = '#fff'),
												i.fillRect(0, 0, r.width, r.height),
												i.drawImage(l, 0, 0, r.width, r.height),
												URL.revokeObjectURL(a));
											try {
												n(r.toDataURL('image/jpeg', 0.88));
											} catch (e) {
												n('');
											}
										}),
											(l.onerror = function () {
												(URL.revokeObjectURL(a), n(''));
											}),
											(l.src = a));
									});
								})
								.catch(function () {
									return '';
								})
						: Promise.resolve('');
				},
				fontCss: r,
			};
		})();
	(!(function () {
		if (document.querySelector('.lmz-label-bar')) {
			var t = 'lmzLabelSel',
				a = c();
			(document.addEventListener('change', function (e) {
				var t = e.target;
				if (t.classList) {
					if (t.classList.contains('lmz-lbl-all'))
						t.closest('table')
							.querySelectorAll('.lmz-sf-row')
							.forEach(function (e) {
								var n = e.querySelector('.lmz-lbl-sel');
								n && !e.hidden && u(n, t.checked);
							});
					else {
						if (!t.classList.contains('lmz-lbl-sel')) return;
						u(t, t.checked);
					}
					(s(a), d());
				}
			}),
				document.addEventListener('click', function (t) {
					if (t.target.closest) {
						if (t.target.closest('.lmz-label-clear')) return (s((a = {})), void d());
						var r = t.target.closest('.lmz-label-print');
						r &&
							(t.preventDefault(),
							(function (t) {
								var r = Object.keys(a).sort(function (e, t) {
									return a[e] - a[t] || e - t;
								});
								if (r.length) {
									(l.name ||
										l.address ||
										n('ابتدا مشخصات فرستنده را در تنظیمات › برچسب پستی وارد کنید.', !0),
										(t.disabled = !0));
									var i = new URLSearchParams();
									(i.append('action', e.action),
										i.append('nonce', e.nonce),
										i.append('route', 'label_data'),
										r.forEach(function (e) {
											i.append('ids[]', e);
										}),
										fetch(e.ajaxUrl, {
											method: 'POST',
											credentials: 'same-origin',
											headers: {
												'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
											},
											body: i.toString(),
										})
											.then(function (e) {
												return e.json();
											})
											.then(function (e) {
												h(e && e.success && e.data && e.data.labels ? e.data.labels : g(r), t);
											})
											.catch(function () {
												h(g(r), t);
											}));
								}
							})(r));
					}
				}),
				window.addEventListener('storage', function (e) {
					e.key === t && ((a = c()), d());
				}));
			var l = e.sender || {},
				r =
					'<svg class="l-mark" viewBox="0 0 323.55 405.36" aria-hidden="true"><path fill="#efefef" d="M269.83,76.44c-16.96-14.62-40.7-41.32-59.92-58.06C190.7,1.65,161.77,0,161.77,0c0,0-28.93,1.65-48.14,18.39-19.22,16.74-42.96,43.43-59.92,58.06C28.92,97.83,0,130.16,0,202.68s28.92,104.85,53.72,126.24c16.96,14.62,40.7,41.32,59.92,58.06,19.21,16.74,48.14,18.39,48.14,18.39,0,0,28.93-1.65,48.14-18.39,19.22-16.74,42.96-43.43,59.92-58.06,24.79-21.38,53.72-53.72,53.72-126.24s-28.92-104.85-53.72-126.24Zm-23.28,173.78c-9.3,13.64-36.51,37.29-51.31,53.8-14.26,15.91-26.03,31.09-33.47,31.09s-19.21-15.18-33.47-31.09c-14.79-16.51-42.01-40.16-51.31-53.8-3.72-5.45-6.17-14.15-7.77-22.63-3.11-16.45-3.11-33.38,0-49.83,1.6-8.47,4.06-17.17,7.77-22.63,9.3-13.64,36.51-37.29,51.31-53.8,14.26-15.91,26.03-31.09,33.47-31.09s19.21,15.18,33.47,31.09c14.79,16.51,42.01,40.16,51.31,53.8,3.72,5.45,6.17,14.15,7.77,22.63,3.11,16.45,3.11,33.38,0,49.83-1.6,8.47-4.06,17.17-7.77,22.63Z"/></svg>',
				o =
					'.lmz-lbl-page{width:794px;height:1123px;background:#fff;box-sizing:border-box;padding:13px 14px;display:flex;flex-direction:column;gap:9.6px;direction:rtl;font-family:LmzLabel, Vazirmatn, Tahoma, sans-serif;color:#161616;overflow:hidden}.lmz-lbl-page *{box-sizing:border-box}.lmz-lbl-row{height:148.5px;display:grid;grid-template-columns:56fr 44fr;gap:12px;flex:0 0 auto}.l-box{position:relative;overflow:hidden;height:148.5px;border:1.5px solid #c8c8c8;border-radius:9px;padding:9px 13px 8px;display:flex;flex-direction:column;justify-content:space-between;font-weight:500;font-size:14px;line-height:1.5;text-align:right}.l-box>*{position:relative;z-index:1}.l-box>.l-mark{position:absolute;z-index:0;top:-3px;left:40%;height:154px;width:123px;display:block}.l-kv{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.l-kv b{font-weight:800}.l-big{font-size:17px;font-weight:800}.l-head{display:flex;justify-content:space-between;align-items:baseline;gap:12px}.l-head .l-name{flex:1 1 auto;min-width:0;white-space:normal;overflow:visible;line-height:1.35}.l-tel{flex:0 0 auto;white-space:nowrap;direction:ltr}.l-goods{font-size:11px;line-height:1.5;max-height:calc(3em + 6px);overflow:hidden;background:#f2f3f6;border-radius:6px;padding:3px 8px;color:#222}.l-goods b{font-weight:800}.l-sep{font-style:normal;color:#9a9a9a}.l-more{color:#555}.l-fit1{font-size:13px}.l-fit1 .l-big{font-size:15.5px}.l-fit1 .l-addr .l-kv{font-size:12.5px}.l-fit1 .l-goods{font-size:10.5px}.l-fit2{font-size:12px;padding-top:6px;padding-bottom:6px}.l-fit2 .l-big{font-size:14px}.l-fit2 .l-addr .l-kv{font-size:11.5px}.l-fit2 .l-goods{font-size:10px}.l-pair{display:grid;grid-template-columns:1fr 1fr;gap:12px}.l-addr .l-kv{white-space:normal;font-size:13.5px;line-height:1.55;max-height:3.1em;overflow:hidden;text-overflow:clip}.l-snd .l-addr .l-kv{font-size:13px}.l-snd .l-pair:last-child{grid-template-columns:auto minmax(0,1fr);gap:16px}bdi{unicode-bidi:isolate}';
			((window.lmzLabelPages = f), (window.lmzLabelCss = o), d());
		}
		function c() {
			try {
				return JSON.parse(window.localStorage.getItem(t) || '{}') || {};
			} catch (e) {
				return {};
			}
		}
		function s(e) {
			try {
				window.localStorage.setItem(t, JSON.stringify(e));
			} catch (e) {}
		}
		function d() {
			var e = Object.keys(a),
				t = {};
			e.forEach(function (e) {
				t[a[e]] = 1;
			});
			var n = Object.keys(t).length,
				l = e.length;
			(document.querySelectorAll('.lmz-label-bar').forEach(function (e) {
				(e.classList.toggle('has-sel', l > 0),
					(e.querySelector('.lmz-label-count').textContent = l
						? i(l) +
							' سفارش' +
							(n > 1 ? ' از ' + i(n) + ' ماه' : '') +
							' انتخاب شده · ' +
							i(Math.ceil(l / 7)) +
							' صفحه‌ی A4'
						: 'سفارش‌ها را تیک بزنید؛ می‌توانید از چند ماه انتخاب کنید و همه را یک‌جا چاپ کنید.'),
					(e.querySelector('.lmz-label-print').disabled = 0 === l),
					(e.querySelector('.lmz-label-clear').hidden = 0 === l));
			}),
				document.querySelectorAll('.lmz-lbl-sel').forEach(function (e) {
					e.checked = !!a[e.value];
				}),
				document.querySelectorAll('.lmz-lbl-all').forEach(function (e) {
					var t = e.closest('table').querySelectorAll('.lmz-sf-row:not([hidden]) .lmz-lbl-sel'),
						n = 0;
					(t.forEach(function (e) {
						e.checked && n++;
					}),
						(e.checked = t.length > 0 && n === t.length),
						(e.indeterminate = n > 0 && n < t.length));
				}));
		}
		function u(e, t) {
			t ? (a[e.value] = parseInt(e.getAttribute('data-ym'), 10) || 0) : delete a[e.value];
		}
		function m(e) {
			return i(I(null == e ? '' : String(e)));
		}
		function p(e, t, n) {
			return '<div class="l-kv ' + (n || '') + '"><b>' + e + ':</b> <span>' + t + '</span></div>';
		}
		function f(e) {
			for (var t, n, a, o = [], c = 0; c < Math.max(1, e.length); c += 7) {
				for (var s = '<div class="lmz-lbl-page lmz-pdf-page">', d = 0; d < 7; d++)
					s +=
						'<div class="lmz-lbl-row">' +
						(void 0,
						(a = ((n = (n = e[c + d]) || {}).items || [])
							.map(function (e) {
								return (
									'<span class="l-it">' +
									m(e.name) +
									(e.qty > 1 ? '، ' + i(e.qty) + ' عدد' : '') +
									'</span>'
								);
							})
							.join('<i class="l-sep"> • </i>')),
						'<div class="l-box l-rcv"><div class="l-head">' +
							p('گیرنده', m(n.name), 'l-big l-name') +
							'<div class="l-tel l-big">' +
							m(n.phone) +
							'</div></div><div class="l-pair">' +
							p('استان', m(n.state)) +
							p('شهر', m(n.city)) +
							'</div><div class="l-addr">' +
							p('آدرس', m(n.address)) +
							'</div>' +
							(a ? '<div class="l-goods"><b>محتویات: </b>' + a + '<b class="l-more"></b></div>' : '') +
							'</div>') +
						(void 0,
						(t = l.messenger ? '<bdi dir="ltr">' + I(l.messenger) + '</bdi>' : ''),
						'<div class="l-box l-snd">' +
							r +
							p('فرستنده', m(l.name), 'l-big') +
							'<div class="l-addr">' +
							p('آدرس', m(l.address)) +
							'</div><div class="l-pair">' +
							p('تلفن', m(l.phone)) +
							p('صاپست', m(l.sapost)) +
							'</div><div class="l-pair">' +
							p('کدملی', m(l.nid)) +
							p('تلگرام و بله', t) +
							'</div></div></div>');
				o.push(s + '</div>');
			}
			return o;
		}
		function g(e) {
			var t = [];
			return (
				e.forEach(function (e) {
					var n = document.querySelector('.lmz-lbl-sel[value="' + e + '"]'),
						a = n ? n.closest('tr').querySelector('.lmz-order-view') : null;
					if (a)
						try {
							var l = JSON.parse(a.getAttribute('data-order') || '{}');
							t.push({
								name: l.customer_name,
								state: l.state,
								city: l.city,
								address: [l.address_1, l.address_2].filter(Boolean).join('، '),
								phone: l.phone_shipping || l.phone,
								items: l.items || [],
							});
						} catch (e) {}
				}),
				t
			);
		}
		function h(e, t) {
			if (!e.length) return ((t.disabled = !1), void n('اطلاعات سفارش‌ها دریافت نشد.', !0));
			var a,
				l,
				r = v();
			((a = f(e)),
			(l = document.createElement('div')),
			l.setAttribute('aria-hidden', 'true'),
			(l.style.cssText = 'position:fixed;top:0;left:-20000px;visibility:hidden;pointer-events:none'),
			(l.innerHTML = '<style>' + ae.fontCss() + o + '</style>' + a.join('')),
			document.body.appendChild(l),
			(document.fonts && document.fonts.load
				? Promise.all([
						document.fonts.load('500 14px LmzLabel'),
						document.fonts.load('800 14px LmzLabel'),
					]).catch(function () {})
				: Promise.resolve()
			).then(function () {
				function e(e) {
					return e.scrollHeight > e.clientHeight + 1;
				}
				l.querySelectorAll('.l-box').forEach(function (t) {
					['l-fit1', 'l-fit2'].forEach(function (n) {
						e(t) && t.classList.add(n);
					});
					var n = t.querySelector('.l-goods');
					if (n)
						for (var a = n.querySelectorAll('.l-it').length, l = 0; e(n) && l < a - 1;) {
							var r = n.querySelectorAll('.l-it'),
								o = r[r.length - 1],
								c = o.previousElementSibling;
							(o.remove(),
								c && c.classList.contains('l-sep') && c.remove(),
								l++,
								(n.querySelector('.l-more').textContent = ' + ' + i(l) + ' قلم دیگر'));
						}
				});
				var t = Array.prototype.map.call(l.querySelectorAll('.lmz-lbl-page'), function (e) {
					return e.outerHTML;
				});
				return (l.remove(), t);
			}))
				.then(function (e) {
					return ae.save(
						e,
						o,
						'lemomiz-labels-' + r.jy + '-' + ('0' + r.jm).slice(-2) + '-' + ('0' + r.jd).slice(-2) + '.pdf',
					);
				})
				.then(function () {
					t.disabled = !1;
				});
		}
	})(),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('.lmz-clickable[data-href]') : null;
			t &&
				!e.target.closest('a, button, input, select, label, summary') &&
				((window.getSelection && String(window.getSelection()).length) ||
					(window.location.href = t.getAttribute('data-href')));
		}),
		document.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('[data-ptab]') : null;
			if (t) {
				var n = t.closest('[data-ptabs]');
				(n.querySelectorAll('[data-ptab]').forEach(function (e) {
					var n = e === t;
					(e.classList.toggle('is-active', n), e.setAttribute('aria-selected', n ? 'true' : 'false'));
				}),
					n.querySelectorAll('[data-ptab-pane]').forEach(function (e) {
						e.hidden = e.getAttribute('data-ptab-pane') !== t.getAttribute('data-ptab');
					}));
			}
		}),
		!(ne = document.querySelectorAll('[data-count]')).length ||
			(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) ||
			ne.forEach(function (e) {
				var t = parseFloat(e.getAttribute('data-count'));
				if (isFinite(t) && !(Math.abs(t) < 10)) {
					var n = e.textContent,
						a = null;
					window.requestAnimationFrame(function l(r) {
						null === a && (a = r);
						var o = Math.min(1, (r - a) / 650),
							c = 1 - Math.pow(1 - o, 3);
						if (o < 1) {
							var s = Math.round(t * c);
							((e.textContent =
								(s < 0 ? '−' : '') + i(String(Math.abs(s)).replace(/\B(?=(\d{3})+(?!\d))/g, ','))),
								window.requestAnimationFrame(l));
						} else e.textContent = n;
					});
				}
			}),
		(function () {
			var e = document.getElementById('lmz-main-data'),
				t = document.getElementById('lmz-main-chart');
			if (e && t) {
				var n;
				try {
					n = JSON.parse(e.textContent);
				} catch (e) {
					return;
				}
				var a = t.closest('.lmz-dash-main'),
					l = null;
				a.addEventListener('click', function (e) {
					var t = e.target.closest('[data-range]');
					t &&
						(a.querySelectorAll('[data-range]').forEach(function (e) {
							var n = e === t;
							(e.classList.toggle('is-active', n), e.setAttribute('aria-selected', n ? 'true' : 'false'));
						}),
						i(t.getAttribute('data-range')));
				});
				var r = 0;
				(!(function e() {
					if (void 0 === window.Chart && r++ < 40) return (window.setTimeout(e, 150), void (i.pending = !0));
					i(n.default || '6m');
				})(),
					i(n.default || '6m'));
			}
			function i(e) {
				var r = n.ranges[e];
				if (
					r &&
					(a.querySelectorAll('[data-sum]').forEach(function (e) {
						var t = (r[e.getAttribute('data-sum')] || []).reduce(function (e, t) {
							return e + (+t || 0);
						}, 0);
						((e.textContent = E(t, n.currency, !0)), e.classList.toggle('lmz-neg', t < 0));
					}),
					void 0 !== window.Chart)
				) {
					k();
					var i = t.getContext('2d').createLinearGradient(0, 0, 0, t.clientHeight || 300);
					(i.addColorStop(0, 'rgba(99,102,241,.22)'), i.addColorStop(1, 'rgba(99,102,241,0)'));
					var o = [
						{
							type: 'line',
							label: 'درآمد',
							data: r.revenue,
							borderColor: '#4f46e5',
							backgroundColor: i,
							fill: !0,
							tension: 0.35,
							borderWidth: 2.2,
							pointRadius: r.labels.length > 14 ? 0 : 3,
							pointHoverRadius: 5,
							pointBackgroundColor: '#fff',
							order: 1,
						},
						{
							type: 'line',
							label: 'هزینه',
							data: r.expense,
							borderColor: '#dc2626',
							backgroundColor: 'transparent',
							fill: !1,
							tension: 0.35,
							borderWidth: 2,
							borderDash: [5, 4],
							pointRadius: 0,
							pointHoverRadius: 4,
							order: 2,
						},
						{
							type: 'bar',
							label: 'سود',
							data: r.profit,
							backgroundColor: r.profit.map(function (e) {
								return e < 0 ? 'rgba(244,63,94,.35)' : 'rgba(16,185,129,.38)';
							}),
							borderRadius: 6,
							maxBarThickness: 26,
							order: 3,
						},
					];
					if (l) return ((l.data.labels = r.labels), (l.data.datasets = o), void l.update());
					l = new window.Chart(t, {
						data: { labels: r.labels, datasets: o },
						options: {
							responsive: !0,
							maintainAspectRatio: !1,
							interaction: { mode: 'index', intersect: !1 },
							plugins: {
								legend: { display: !1 },
								tooltip: {
									backgroundColor: 'rgba(17,17,17,.88)',
									padding: 10,
									cornerRadius: 10,
									callbacks: {
										label: function (e) {
											return ' ' + e.dataset.label + ': ' + S(e.parsed.y) + ' ' + n.currency;
										},
									},
								},
							},
							scales: {
								x: {
									grid: { display: !1 },
									ticks: { maxRotation: 0, autoSkip: !0, maxTicksLimit: 10 },
								},
								y: {
									beginAtZero: !0,
									border: { display: !1 },
									grid: { color: 'rgba(17,17,17,.05)' },
									ticks: {
										callback: function (e) {
											return E(e);
										},
									},
								},
							},
						},
					});
				}
			}
		})(),
		(function () {
			var t = document.getElementById('lmz-ws-form');
			if (t) {
				var a = t.querySelector('.lmz-ws-tiers');
				(t.addEventListener('click', function (e) {
					if (e.target.closest('.lmz-ws-add')) {
						var t = a.querySelectorAll('.lmz-ws-tier');
						if (t.length >= 12) return;
						var n = t[t.length - 1].cloneNode(!0);
						(n.querySelectorAll('input').forEach(function (e) {
							e.value = '';
						}),
							a.appendChild(n),
							n.querySelector('input').focus());
					}
					var l = e.target.closest('.lmz-ws-del');
					if (l) {
						var r = a.querySelectorAll('.lmz-ws-tier');
						r.length > 1
							? l.closest('.lmz-ws-tier').remove()
							: r[0].querySelectorAll('input').forEach(function (e) {
									e.value = '';
								});
					}
				}),
					document.addEventListener('change', function (e) {
						if (
							e.target.matches &&
							e.target.matches('.lmz-pc-sel, .lmz-pc-parent, .lmz-pc-all, .lmz-pc-card-sel')
						) {
							var n = c().length,
								a = t.querySelector('.lmz-ws-selcount');
							a && (a.textContent = n ? i(n) + ' محصول انتخاب شده' : 'از فهرست یا کارت‌ها تیک بزنید');
						}
					}));
				var r =
						'M269.83,76.44c-16.96-14.62-40.7-41.32-59.92-58.06C190.7,1.65,161.77,0,161.77,0c0,0-28.93,1.65-48.14,18.39-19.22,16.74-42.96,43.43-59.92,58.06C28.92,97.83,0,130.16,0,202.68s28.92,104.85,53.72,126.24c16.96,14.62,40.7,41.32,59.92,58.06,19.21,16.74,48.14,18.39,48.14,18.39,0,0,28.93-1.65,48.14-18.39,19.22-16.74,42.96-43.43,59.92-58.06,24.79-21.38,53.72-53.72,53.72-126.24s-28.92-104.85-53.72-126.24Zm-23.28,173.78c-9.3,13.64-36.51,37.29-51.31,53.8-14.26,15.91-26.03,31.09-33.47,31.09s-19.21-15.18-33.47-31.09c-14.79-16.51-42.01-40.16-51.31-53.8-3.72-5.45-6.17-14.15-7.77-22.63-3.11-16.45-3.11-33.38,0-49.83,1.6-8.47,4.06-17.17,7.77-22.63,9.3-13.64,36.51-37.29,51.31-53.8,14.26-15.91,26.03-31.09,33.47-31.09s19.21,15.18,33.47,31.09c14.79,16.51,42.01,40.16,51.31,53.8,3.72,5.45,6.17,14.15,7.77,22.63,3.11,16.45,3.11,33.38,0,49.83-1.6,8.47-4.06,17.17-7.77,22.63Z',
					o =
						'.lmz-pdf-page{width:794px;height:1123px;position:relative;overflow:hidden;background:#fff;direction:rtl;font-family:LmzLabel,Vazirmatn,Tahoma,sans-serif;color:#16181d;font-weight:500;box-sizing:border-box}.lmz-pdf-page *{box-sizing:border-box}bdi{unicode-bidi:isolate}.c-cover{padding:64px 60px 54px;display:flex;flex-direction:column;background:linear-gradient(160deg,#f7f7fb 0%,#ffffff 46%,#f3f4ff 100%)}.c-bigmark{position:absolute;width:520px;height:auto;left:-120px;bottom:-90px;opacity:1}.c-brand{display:flex;align-items:center;gap:14px;position:relative}.c-brand img{height:58px;width:auto;object-fit:contain}.c-brand .c-m{width:46px;height:58px}.c-brand b{font-size:22px;font-weight:800}.c-kicker{margin-top:120px;font-size:15px;color:#5b5bea;font-weight:800;letter-spacing:.2px;position:relative}.c-title{margin:8px 0 0;font-size:54px;line-height:1.25;font-weight:800;letter-spacing:-1px;position:relative}.c-sub{margin-top:14px;font-size:17px;color:#55585f;line-height:1.9;max-width:560px;position:relative}.c-meta{margin-top:40px;display:grid;grid-template-columns:repeat(3,1fr);gap:14px;position:relative}.c-meta div{background:#fff;border-radius:18px;padding:16px 18px;box-shadow:0 10px 30px rgba(24,30,28,.07)}.c-meta small{display:block;font-size:12.5px;color:#676a6e}.c-meta b{display:block;margin-top:4px;font-size:19px;font-weight:800}.c-tiers{margin-top:26px;background:#fff;border-radius:22px;padding:20px 22px;box-shadow:0 10px 30px rgba(24,30,28,.07);position:relative}.c-tiers h3{margin:0 0 12px;font-size:16px;font-weight:800}.c-tier-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}.c-tier{border-radius:16px;padding:12px 14px;background:#f4f4ff}.c-tier b{display:block;font-size:26px;font-weight:800;color:#4f46e5}.c-tier span{font-size:13px;color:#3a3d44}.c-note{margin-top:18px;font-size:14px;line-height:1.9;color:#3a3d44;position:relative;background:#fffbea;border-radius:16px;padding:12px 16px}.c-contact{margin-top:auto;display:flex;flex-wrap:wrap;gap:10px 26px;font-size:14.5px;position:relative;padding-top:24px;border-top:1px solid #e9eaee}.c-contact span{display:inline-flex;gap:6px;align-items:baseline}.c-contact small{color:#676a6e;font-size:12.5px}.c-contact b{font-weight:800}.p-page{padding:30px 34px 26px;display:flex;flex-direction:column}.p-head{display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #ececf0;font-size:12.5px;color:#676a6e}.p-head b{color:#1f2440;font-size:14.5px;font-weight:800}.p-head .p-hm{display:inline-flex;align-items:center;gap:8px}.p-head svg{width:16px;height:20px}.p-list{flex:1 1 auto;display:flex;flex-direction:column;gap:14px;padding:16px 0 12px}.p-item{display:grid;grid-template-columns:236px minmax(0,1fr);gap:20px;height:302px;background:#fff;border-radius:22px;padding:14px;box-shadow:0 8px 26px rgba(24,30,28,.07);border:1px solid #f1f1f4}.p-img{width:236px;height:272px;border-radius:16px;background:#f5f6f7;overflow:hidden;display:flex;align-items:center;justify-content:center}.p-img img{width:100%;height:100%;object-fit:cover;display:block}.p-img svg{width:60px;height:76px}.p-info{display:flex;flex-direction:column;gap:7px;min-width:0;padding-top:4px}.p-name{font-size:18px;font-weight:800;line-height:1.55;margin:0;max-height:56px;overflow:hidden}.p-sku{font-size:11px;color:#8d9094;margin-inline-start:6px;font-weight:500}.p-desc{font-size:12px;line-height:1.85;color:#55585f;max-height:45px;overflow:hidden}.p-attrs{display:flex;flex-wrap:wrap;gap:5px;max-height:50px;overflow:hidden}.p-attrs span{font-size:11px;background:#f4f5f7;border-radius:999px;padding:2px 9px;color:#3a3d44}.p-attrs b{font-weight:800}.p-price{display:flex;align-items:baseline;gap:8px;font-size:12.5px;color:#676a6e;margin-top:auto}.p-price b{font-size:17px;color:#1f2440;font-weight:800}.p-tiers{display:grid;grid-template-columns:repeat(var(--n),minmax(0,1fr));gap:6px}.p-tier{border-radius:12px;background:#f4f4ff;padding:6px 8px;text-align:center}.p-tier small{display:block;font-size:10.5px;color:#55585f}.p-tier em{display:block;font-style:normal;font-size:11px;color:#4f46e5;font-weight:800}.p-tier b{display:block;font-size:13.5px;font-weight:800;margin-top:1px}.p-out{font-size:11px;color:#b91c1c;background:#fdecec;border-radius:999px;padding:1px 9px;font-weight:800;margin-inline-start:6px}.p-foot{display:flex;justify-content:space-between;align-items:center;padding-top:10px;border-top:1px solid #ececf0;font-size:11.5px;color:#676a6e}';
				((window.lmzCatalogPages = function (e, t, n) {
					return [p(e, n)].concat(
						(function (e, t) {
							for (
								var n = [], a = Math.ceil(e.products.length / 3), l = 0;
								l < e.products.length;
								l += 3
							) {
								var r = l / 3 + 1,
									o = e.products
										.slice(l, l + 3)
										.map(function (n, a) {
											return f(n, e, t[l + a]);
										})
										.join('');
								n.push(
									'<div class="lmz-pdf-page p-page"><div class="p-head"><span class="p-hm">' +
										d('#1f2440', '') +
										'<b>' +
										I(e.cfg.title) +
										'</b>، کاتالوگ فروش عمده</span><span>صدور ' +
										i(I(e.date)) +
										'، معتبر تا ' +
										i(I(e.until)) +
										'</span></div><div class="p-list">' +
										o +
										'</div><div class="p-foot"><span>' +
										(e.cfg.phone ? 'سفارش عمده: ' + i(I(e.cfg.phone)) : '') +
										(e.cfg.web ? '، ' + m(e.cfg.web) : '') +
										'</span><span>صفحه ' +
										i(r + 1) +
										' از ' +
										i(a + 1) +
										'</span></div></div>',
								);
							}
							return n;
						})(e, t || []),
					);
				}),
					(window.lmzCatalogCss = o),
					t.querySelector('.lmz-ws-pdf').addEventListener('click', function () {
						var e = this;
						if (!e.disabled) {
							var a = (t.querySelector('[name="ws_scope"]:checked') || {}).value || 'all',
								r = c();
							if ('selected' !== a || r.length) {
								e.disabled = !0;
								var i = l(t);
								((i.route = 'wholesale_save'),
									s(i)
										.then(function (e) {
											if (!e || !e.success)
												throw new Error((e && e.data && e.data.message) || 'خطا در ذخیره.');
											return (
												n('در حال جمع‌آوری محصولات و عکس‌ها…', !1),
												s(
													'all' === a
														? { route: 'catalog_data', all: 1 }
														: { route: 'catalog_data', 'ids[]': r },
												)
											);
										})
										.then(function (e) {
											if (!e || !e.success)
												throw new Error(
													(e && e.data && e.data.message) || 'داده‌ی محصولات دریافت نشد.',
												);
											var t = e.data;
											if (!t.products.length) throw new Error('محصولی برای کاتالوگ پیدا نشد.');
											var n = t.products.map(function (e) {
												return ae.imageData(e.image, 640);
											});
											return (
												n.push(ae.imageData(t.logo, 300)),
												Promise.all(n).then(function (e) {
													var n = e.pop(),
														a = window.lmzCatalogPages(t, e, n);
													return ae.save(
														a,
														o,
														'lemomiz-wholesale-' +
															String(t.date).replace(/\//g, '-') +
															'.pdf',
														'کاتالوگ فروش عمده',
													);
												})
											);
										})
										.catch(function (e) {
											n(e.message || 'خطا در ساخت کاتالوگ.', !0);
										})
										.then(function () {
											e.disabled = !1;
										}));
							} else n('ابتدا محصولات را در فهرست یا کارت‌ها تیک بزنید.', !0);
						}
					}));
			}
			function c() {
				var e = {};
				return (
					document.querySelectorAll('.lmz-pc-sel:checked').forEach(function (t) {
						e[String(t.value).split(':')[0]] = 1;
					}),
					document.querySelectorAll('.lmz-pc-parent:checked').forEach(function (t) {
						e[t.getAttribute('data-pid')] = 1;
					}),
					document.querySelectorAll('.lmz-pc-card-sel:checked').forEach(function (t) {
						e[t.value] = 1;
					}),
					Object.keys(e)
				);
			}
			function s(t) {
				var n = new URLSearchParams();
				return (
					n.append('action', e.action),
					n.append('nonce', e.nonce),
					n.append('req_id', Date.now().toString(36) + Math.random().toString(36).slice(2, 10)),
					Object.keys(t).forEach(function (e) {
						var a = t[e];
						Array.isArray(a)
							? a.forEach(function (t) {
									n.append(e, t);
								})
							: n.append(e, a);
					}),
					fetch(e.ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
						body: n.toString(),
					}).then(function (e) {
						return e.json();
					})
				);
			}
			function d(e, t) {
				return (
					'<svg class="' +
					t +
					'" viewBox="0 0 323.55 405.36" aria-hidden="true"><path fill="' +
					e +
					'" d="' +
					r +
					'"/></svg>'
				);
			}
			function u(e) {
				return S(e);
			}
			function m(e) {
				return '<bdi dir="ltr">' + I(e) + '</bdi>';
			}
			function p(e, t) {
				var n = e.cfg,
					a = e.tiers
						.map(function (e) {
							return (
								'<div class="c-tier"><b>' +
								i(String(e.pct)) +
								'٪</b><span>تخفیف از ' +
								i(e.min) +
								' عدد به بالا</span></div>'
							);
						})
						.join('');
				return (
					'<div class="lmz-pdf-page c-cover">' +
					d('#eef0ff', 'c-bigmark') +
					'<div class="c-brand">' +
					(t ? '<img src="' + t + '" alt=""/>' : d('#1f2440', 'c-m')) +
					'<b>' +
					I(n.title) +
					'</b></div><div class="c-kicker">ویژه‌ی همکاران و خرید عمده</div><h1 class="c-title">کاتالوگ قیمت<br/>فروش عمده</h1><div class="c-sub">قیمت عمده‌ی هر محصول بر اساس قیمت روز روی سایت ' +
					I(n.title) +
					' و پله‌های تخفیف زیر محاسبه شده است.</div><div class="c-meta"><div><small>تاریخ صدور</small><b>' +
					i(I(e.date)) +
					'</b></div><div><small>اعتبار قیمت‌ها</small><b>یک هفته</b></div><div><small>معتبر تا</small><b>' +
					i(I(e.until)) +
					'</b></div></div><div class="c-tiers"><h3>پله‌های تخفیف عمده</h3><div class="c-tier-list">' +
					a +
					'</div></div>' +
					(n.note ? '<div class="c-note">' + I(n.note) + '</div>' : '') +
					'<div class="c-contact">' +
					(function (e) {
						var t = [];
						return (
							e.phone && t.push('<span><small>تلفن</small><b>' + i(I(e.phone)) + '</b></span>'),
							e.web && t.push('<span><small>وب‌سایت</small><b>' + m(e.web) + '</b></span>'),
							e.instagram &&
								t.push('<span><small>اینستاگرام</small><b>' + m(e.instagram) + '</b></span>'),
							e.telegram &&
								t.push('<span><small>تلگرام و بله</small><b>' + m(e.telegram) + '</b></span>'),
							t.join('')
						);
					})(n) +
					'</div></div>'
				);
			}
			function f(e, t, n) {
				var a = t.tiers.slice(0, 5),
					l = e.max > e.min ? 'از ' : '',
					r = a
						.map(function (t) {
							return (
								'<div class="p-tier"><small>از ' +
								i(t.min) +
								' عدد</small><em>' +
								i(String(t.pct)) +
								'٪ تخفیف</em><b>' +
								l +
								u(Math.round(e.min * (1 - t.pct / 100))) +
								'</b></div>'
							);
						})
						.join(''),
					o = (e.attrs || [])
						.map(function (e) {
							return '<span><b>' + I(e.name) + ':</b> ' + i(I(e.value)) + '</span>';
						})
						.join('');
				return (
					'<div class="p-item"><div class="p-img">' +
					(n ? '<img src="' + n + '" alt=""/>' : d('#e3e4e8', '')) +
					'</div><div class="p-info"><h2 class="p-name">' +
					I(e.name) +
					(e.sku ? '<span class="p-sku">کد ' + m(e.sku) + '</span>' : '') +
					(e.stock ? '' : '<span class="p-out">ناموجود</span>') +
					'</h2>' +
					(e.desc ? '<div class="p-desc">' + i(I(e.desc)) + '</div>' : '') +
					(o ? '<div class="p-attrs">' + o + '</div>' : '') +
					'<div class="p-price">قیمت روی سایت <b>' +
					l +
					u(e.min) +
					(e.max > e.min ? ' تا ' + u(e.max) : '') +
					'</b> ' +
					I(t.currency) +
					(e.vars ? '، ' + i(e.vars) + ' تنوع' : '') +
					'</div><div class="p-tiers" style="--n:' +
					Math.max(1, a.length) +
					'">' +
					r +
					'</div></div></div>'
				);
			}
		})(),
		(function () {
			var t = document.getElementById('lmz-pop-invoice');
			if (t) {
				var l = t.querySelector('.lmz-inv-form'),
					r = t.querySelector('.lmz-inv-items'),
					o = t.querySelector('.lmz-inv-preview'),
					c = null,
					s = { invoice: 'فاکتور فروش', proforma: 'پیش‌فاکتور' },
					d =
						'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>',
					u = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه'],
					m = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'],
					p = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'],
					f = ['', 'یکصد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد'],
					v = ['', ' هزار', ' میلیون', ' میلیارد', ' هزار میلیارد'],
					g =
						'.lmz-ipdf{width:794px;height:561px;box-sizing:border-box;padding:10px 14px 12px;position:relative;overflow:hidden;background:#fff;direction:rtl;font-family:LmzLabel,Vazirmatn,Tahoma,sans-serif;font-weight:500;color:#1f2440;font-size:9.5px;line-height:1.45;display:flex;flex-direction:column}.lmz-ipdf *{box-sizing:border-box}.ip-top{display:grid;grid-template-columns:1fr auto 1fr;align-items:end;margin-bottom:6px}.ip-top h1{margin:0;font-size:15px;font-weight:800;text-align:center;line-height:1.3;padding-bottom:3px;border-bottom:3px solid #ffc832}.ip-top .ip-brand{font-size:11px;font-weight:800}.ip-top .ip-web{text-align:left;direction:ltr;color:#5d6386;font-size:9px}.ip-frame{flex:1 1 auto;display:flex;flex-direction:column;border:1.5px solid #1f2440;border-radius:9px;overflow:hidden}.ip-sec{background:#f1f2f7;border-bottom:1px solid #c4c8dc;text-align:center;font-weight:800;font-size:10.5px;padding:2px 0}.ip-sec+.ip-sec,.ip-body+.ip-sec{border-top:1px solid #c4c8dc}.ip-body{display:grid;gap:3px 14px;padding:5px 10px 6px;align-items:center}.ip-seller{grid-template-columns:1.15fr 1.2fr .85fr}.ip-buyer{grid-template-columns:1.35fr 1fr 1.05fr}.ip-f{display:flex;align-items:baseline;gap:5px;min-width:0}.ip-f>span{color:#5d6386;font-weight:700;flex:0 0 auto;white-space:nowrap}.ip-f>em{font-style:normal;font-weight:600;line-height:1.35;overflow-wrap:anywhere}.ip-f.wide{grid-column:1/-1}.ip-f.span2{grid-column:span 2}.ip-f .ip-box,.ip-f .ip-num{align-self:center}.ip-f .nm{font-size:12px;font-weight:800}.ip-box{display:inline-flex;direction:ltr;margin-inline-start:auto}.ip-box i{font-style:normal;width:12.5px;height:16px;border:1px solid #9aa0bd;border-left-width:0;display:grid;place-items:center;font-size:9.5px;font-weight:700;line-height:1}.ip-box i:first-child{border-left-width:1px;border-radius:3px 0 0 3px}.ip-box i:last-child{border-radius:0 3px 3px 0}.ip-num{margin-inline-start:auto;border:1.5px solid #1f2440;border-radius:5px;padding:1px 7px;font-weight:800;direction:ltr;font-size:10px}.ip-table{width:100%;border-collapse:collapse;table-layout:fixed}.ip-table th{background:#f1f2f7;font-weight:800;font-size:9px;line-height:1.3;padding:3px 3px;border:1px solid #c4c8dc;border-top:0;text-align:center;vertical-align:middle}.ip-table th small{display:block;font-weight:500;color:#5d6386;font-size:8px}.ip-table th:first-child,.ip-table td:first-child{border-right:0}.ip-table th:last-child,.ip-table td:last-child{border-left:0}.ip-table td{border-left:1px solid #c4c8dc;border-right:1px solid #c4c8dc;border-bottom:1px dotted #b8bdd3;padding:2px 4px;height:19px;vertical-align:middle;font-size:9.5px}.ip-table td.c{text-align:center}.ip-table td.m{text-align:left;direction:ltr;white-space:nowrap}.ip-table td.d{white-space:normal;overflow-wrap:anywhere;line-height:1.35}.ip-table tr.sum td{border-top:1px solid #1f2440;border-bottom:1px solid #c4c8dc;height:22px;font-weight:700}.ip-table tr.sum td.words{text-align:right;white-space:normal;line-height:1.35}.ip-table tr.sum td.words b{font-weight:800}.ip-table tr.sum td.words .lbl{float:left;font-weight:800}.ip-table tr.sum td.pay{background:#ffc832;font-weight:800;font-size:10.5px}.ip-row{border-top:1px solid #c4c8dc;padding:4px 10px;min-height:22px;display:flex;align-items:center;gap:6px}.ip-row b{font-weight:800}.ip-row.note{align-items:flex-start;min-height:26px}.ip-row .ip-pro{color:#92400e;font-weight:700}.ip-chk{display:inline-flex;align-items:center;gap:4px;margin-inline-start:12px}.ip-chk i{font-style:normal;width:13px;height:13px;border:1px solid #1f2440;border-radius:3px;display:grid;place-items:center;font-size:10px;line-height:1;font-weight:800}.ip-sign{margin-top:auto;border-top:1px solid #c4c8dc;display:grid;grid-template-columns:1fr 1fr;min-height:46px}.ip-sign div{padding:4px 12px;font-weight:800}.ip-sign div+div{border-right:1px solid #c4c8dc}.ip-cont{font-size:9.5px;color:#5d6386;text-align:center;padding:3px}.ip-mark{position:absolute;inset:0;display:grid;place-items:center;pointer-events:none;z-index:0}.ip-mark span{transform:rotate(-20deg);font-size:110px;font-weight:800;color:rgba(31,36,64,.045);white-space:nowrap}.ip-page{position:absolute;bottom:2px;left:16px;font-size:8px;color:#8a8fa8}',
					h = null;
				(l.addEventListener('input', function () {
					(window.clearTimeout(D.t), (D.t = window.setTimeout(D, 180)));
				}),
					t.addEventListener('change', function (e) {
						'inv_kind' === e.target.name && H(e.target.value, !0);
					}),
					t.querySelector('.lmz-inv-add').addEventListener('click', function () {
						(S({ qty: 1 }), D());
					}),
					['input', 'change'].forEach(function (e) {
						r.addEventListener(e, function (e) {
							var t = e.target.closest('.lmz-inv-item');
							t && showRowDiscount(t);
						});
					}),
					r.addEventListener('click', function (e) {
						var t = e.target.closest('.lmz-inv-del');
						t && (t.closest('.lmz-inv-item').remove(), D());
					}),
					t.querySelector('.lmz-inv-save').addEventListener('click', function () {
						U();
					}),
					t.querySelector('.lmz-inv-reset').addEventListener('click', function () {
						window.confirm(
							'همه‌ی تغییرات این ' +
								s[c.kind] +
								' پاک شود و همه‌چیز، از جمله شماره‌ی برگه، دوباره از سفارش ساخته شود؟',
						) &&
							a({ route: 'invoice_data', order_id: c.order_id }, function (e, a) {
								if (e) {
									((c.prefill = a.prefill), (c.base[c.kind] = a.fresh_base[c.kind]));
									var l = JSON.parse(JSON.stringify(a.prefill));
									((l.title = s[c.kind]),
										(l.discount = 0),
										E(l),
										w('suffix', '01'),
										(t.querySelector('.lmz-inv-base').textContent = c.base[c.kind]),
										D(),
										c.saved[c.kind] ? U(null, !0) : n('همه‌چیز دوباره از سفارش ساخته شد.', !1));
								}
							});
					}),
					t.querySelector('.lmz-inv-pdf').addEventListener('click', function () {
						var e = this;
						((e.disabled = !0),
							U(function (t) {
								ae.save(
									R(t),
									g,
									('proforma' === c.kind ? 'proforma-' : 'invoice-') + A() + '.pdf',
									s[c.kind],
									{ paper: 'a5l' },
								).then(function () {
									e.disabled = !1;
								});
							}),
							window.setTimeout(function () {
								e.disabled = !1;
							}, 15e3));
					}),
					window.addEventListener('resize', function () {
						t.hidden || P();
					}),
					document.addEventListener('click', function (e) {
						var t = e.target.closest ? e.target.closest('.lmz-invoice-open') : null;
						t && F(t.getAttribute('data-id'));
					}),
					document.addEventListener('submit', function (e) {
						if (e.target.classList && e.target.classList.contains('lmz-invoice-find')) {
							e.preventDefault();
							var t = parseInt(O(e.target.querySelector('.lmz-invoice-find-id').value), 10);
							t > 0 && F(t);
						}
					}));
				try {
					var b = new URL(window.location.href).searchParams.get('lmz_invoice');
					b && /^\d+$/.test(b) && F(b);
				} catch (e) {}
			}
			function y(e) {
				var t = [];
				return (
					e >= 100 && (t.push(f[Math.floor(e / 100)]), (e %= 100)),
					e >= 20
						? (t.push(p[Math.floor(e / 10)]), (e %= 10) && t.push(u[e]))
						: e >= 10
							? t.push(m[e - 10])
							: e > 0 && t.push(u[e]),
					t.join(' و ')
				);
			}
			function z(e) {
				return i(q(String(Math.round(e))));
			}
			function w(e, t) {
				var n = l.querySelector('[data-f="' + e + '"]');
				n && (n.value = null == t ? '' : String(t));
			}
			function x(e) {
				var t = l.querySelector('[data-f="' + e + '"]');
				return t ? t.value : '';
			}
			function S(e) {
				var t = document.createElement('div');
				t.className = 'lmz-inv-item';
				var n = function (e, t, n) {
					return (
						'<label class="lmz-inv-sm"><span>' +
						t +
						'</span><input class="lmz-input" data-i="' +
						e +
						'"' +
						(n ? ' inputmode="' + n + '"' : '') +
						'></label>'
					);
				};
				((t.innerHTML =
					'<input class="lmz-input lmz-inv-name" data-i="name" placeholder="شرح کالا یا خدمات" aria-label="شرح کالا یا خدمات"><button type="button" class="lmz-icon-btn lmz-icon-danger lmz-inv-del" aria-label="حذف ردیف" title="حذف ردیف">' +
					d +
					'</button>' +
					n('qty', 'تعداد', 'decimal') +
					n('uom', 'واحد', '') +
					n('unit', 'مبلغ واحد', 'decimal') +
					'<label class="lmz-inv-sm lmz-inv-disc"><span>تخفیف</span><span class="lmz-inv-dwrap"><input class="lmz-input" data-i="disc_value" inputmode="decimal" aria-label="مقدار تخفیف"><select class="lmz-select" data-i="disc_type" aria-label="نوع تخفیف"><option value="pct">درصد</option><option value="unit">تومان هر واحد</option></select></span></label><div class="lmz-inv-sm lmz-inv-dsum"><span>جمع تخفیف ردیف</span><output></output></div>'),
					(t.querySelector('[data-i="name"]').value = e.name || ''),
					(t.querySelector('[data-i="qty"]').value = i(String(null == e.qty ? 1 : e.qty))),
					(t.querySelector('[data-i="uom"]').value = e.uom || 'عدد'),
					(t.querySelector('[data-i="unit"]').value = i(q(String(Math.round(e.unit || 0))))),
					(function () {
						var n = e.discount > 0,
							a = 'pct' === e.disc_type || 'unit' === e.disc_type ? e.disc_type : n ? 'unit' : 'pct',
							l = e.disc_type
								? +e.disc_value || 0
								: n
									? Math.round((e.discount / (+e.qty || 1)) * 10) / 10
									: 0;
						((t.querySelector('[data-i="disc_type"]').value = a),
							(t.querySelector('[data-i="disc_value"]').value = l ? i(q(String(l))) : ''));
					})(),
					r.appendChild(t),
					showRowDiscount(t));
			}
			// Row discount in toman: a percent of the row, or a per-unit amount times the quantity.
			function discountOf(e, t, n, a) {
				var l = e * t,
					r = 'unit' === n ? e * a : (l * a) / 100;
				return Math.max(0, Math.min(l, Math.round(r)));
			}
			function rowDiscount(e) {
				return discountOf(
					O(e.querySelector('[data-i="qty"]').value) || 0,
					O(e.querySelector('[data-i="unit"]').value) || 0,
					e.querySelector('[data-i="disc_type"]').value,
					O(e.querySelector('[data-i="disc_value"]').value) || 0,
				);
			}
			function showRowDiscount(e) {
				e.querySelector('.lmz-inv-dsum output').textContent = z(rowDiscount(e)) + ' تومان';
			}
			function E(e) {
				(l.querySelectorAll('[data-f]').forEach(function (e) {
					e.value = '';
				}),
					['title', 'date', 'shipping', 'discount', 'tax', 'payment', 'note', 'terms'].forEach(function (t) {
						var n = e[t];
						(-1 !== ['shipping', 'discount', 'tax'].indexOf(t) && (n = i(q(String(Math.round(n || 0))))),
							'terms' === t && (n = n || 'cash'),
							w(t, n));
					}),
					['seller', 'buyer'].forEach(function (t) {
						Object.keys(e[t] || {}).forEach(function (n) {
							w(t + '.' + n, e[t][n]);
						});
					}),
					(r.innerHTML = ''),
					(e.items || []).forEach(S),
					(e.items || []).length || S({}));
			}
			function k() {
				var e = { title: x('title'), date: x('date'), seller: {}, buyer: {}, items: [] };
				return (
					['name', 'phone', 'nid', 'eco', 'reg', 'postcode', 'web', 'address'].forEach(function (t) {
						e.seller[t] = x('seller.' + t);
					}),
					['name', 'phone', 'nid', 'eco', 'reg', 'state', 'city', 'postcode', 'address'].forEach(
						function (t) {
							e.buyer[t] = x('buyer.' + t);
						},
					),
					r.querySelectorAll('.lmz-inv-item').forEach(function (t) {
						var n = t.querySelector('[data-i="name"]').value.trim();
						n &&
							e.items.push({
								name: n,
								qty: O(t.querySelector('[data-i="qty"]').value) || 0,
								uom: t.querySelector('[data-i="uom"]').value.trim(),
								unit: O(t.querySelector('[data-i="unit"]').value),
								disc_type: t.querySelector('[data-i="disc_type"]').value,
								disc_value: O(t.querySelector('[data-i="disc_value"]').value) || 0,
								discount: rowDiscount(t),
							});
					}),
					(e.shipping = O(x('shipping'))),
					(e.discount = O(x('discount'))),
					(e.tax = O(x('tax'))),
					(e.payment = x('payment')),
					(e.note = x('note')),
					(e.terms = x('terms') || 'cash'),
					e
				);
			}
			function L() {
				var e = parseInt(O(x('suffix')), 10);
				return e >= 1 && e <= 99 ? e : 1;
			}
			function A() {
				return c.base[c.kind] + ('0' + L()).slice(-2);
			}
			function C(e) {
				return I(null == e ? '' : String(e));
			}
			function _(e) {
				return C(i(String(null == e ? '' : e)));
			}
			function j(e, t) {
				for (
					var n = i(String(null == e ? '' : e).replace(/[^0-9۰-۹]/g, '')).split(''),
						a = Math.max(t, n.length),
						l = '',
						r = 0;
					r < a;
					r++
				)
					l += '<i>' + (n[r] || '') + '</i>';
				return '<span class="ip-box">' + l + '</span>';
			}
			function B(e, t, n) {
				return '<div class="ip-f ' + (n || '') + '"><span>' + e + '</span>' + t + '</div>';
			}
			function M(t, n, a, l) {
				for (
					var r = 'proforma' === c.kind,
						i = t.seller,
						o = t.buyer,
						d = A(),
						u = C(e.currency || 'تومان'),
						m = r
							? 'پیش‌فاکتور فروش کالا و خدمات'
							: t.title && t.title !== s.invoice
								? t.title
								: 'صورت‌حساب فروش کالا و خدمات',
						p = a.start,
						f = n
							.map(function (e) {
								return (
									'<tr><td class="c">' +
									_(++p) +
									'</td><td class="d">' +
									C(e.name) +
									'</td><td class="c">' +
									_(e.qty) +
									'</td><td class="c">' +
									C(e.uom) +
									'</td><td class="m">' +
									z(e.unit) +
									'</td><td class="m">' +
									z(e.gross) +
									'</td><td class="m">' +
									(e.disc ? z(e.disc) : '-') +
									'</td><td class="m">' +
									z(e.net) +
									'</td><td class="m">' +
									(e.tax ? z(e.tax) : '-') +
									'</td><td class="m">' +
									z(e.total) +
									'</td></tr>'
								);
							})
							.join(''),
						g = 0;
					g < (a.pad || 0);
					g++
				)
					f +=
						'<tr><td class="c">' +
						_(++p) +
						'</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
				var h =
					'<div class="lmz-ipdf">' +
					(r ? '<div class="ip-mark"><span>پیش‌فاکتور</span></div>' : '') +
					'<div class="ip-top"><div class="ip-brand">' +
					C(i.name) +
					'</div><h1>' +
					C(m) +
					'</h1><div class="ip-web">' +
					C(i.web || '') +
					'</div></div><div class="ip-frame">';
				return (
					a.first
						? (h +=
								'<div class="ip-sec">مشخصات فروشنده</div><div class="ip-body ip-seller">' +
								B('شرکت:', '<em class="nm">' + C(i.name) + '</em>') +
								B('شماره اقتصادی:', j(i.eco, 12)) +
								B('تاریخ:', '<b class="ip-num">' + _(t.date) + '</b>') +
								B('تلفن:', '<em dir="ltr">' + _(i.phone) + '</em>') +
								B('شماره ثبت / شناسه ملی:', j(i.reg || i.nid, 11)) +
								B('شماره:', '<b class="ip-num">' + C(d) + '</b>') +
								B('وب‌سایت:', '<em dir="ltr">' + C(i.web || '') + '</em>') +
								B('کد پستی ۱۰ رقمی:', j(i.postcode, 10)) +
								B('سفارش:', '<b class="ip-num">#' + _(c.order_number) + '</b>') +
								B('نشانی:', '<em>' + _(i.address) + '</em>', 'wide') +
								'</div><div class="ip-sec">مشخصات خریدار</div><div class="ip-body ip-buyer">' +
								B('نام شخص حقیقی / حقوقی:', '<em class="nm">' + C(o.name) + '</em>') +
								B('شماره ثبت:', j(o.reg, 10)) +
								B('شماره اقتصادی:', j(o.eco, 12)) +
								B(
									'نشانی کامل: استان:',
									'<em>' + C(o.state) + '</em><span>شهرستان:</span><em>' + C(o.city) + '</em>',
								) +
								B('کد پستی:', j(o.postcode, 10)) +
								B('شناسه ملی:', j(o.nid, 11)) +
								B('نشانی:', '<em>' + _(o.address) + '</em>', 'span2') +
								B('تلفن / نمابر:', '<em dir="ltr">' + _(o.phone) + '</em>') +
								'</div>')
						: (h += '<div class="ip-cont">ادامه‌ی ' + C(m) + ' شماره‌ی ' + C(d) + '</div>'),
					(h +=
						'<table class="ip-table"><colgroup><col style="width:24px"><col><col style="width:34px"><col style="width:42px"><col style="width:66px"><col style="width:70px"><col style="width:62px"><col style="width:72px"><col style="width:62px"><col style="width:84px"></colgroup><thead><tr><th>ردیف</th><th>شرح کالا یا خدمات</th><th>تعداد</th><th>واحد<small>اندازه‌گیری</small></th><th>مبلغ واحد<small>(' +
						u +
						')</small></th><th>مبلغ کل<small>(' +
						u +
						')</small></th><th>مبلغ تخفیف<small>(' +
						u +
						')</small></th><th>مبلغ کل پس از تخفیف<small>(' +
						u +
						')</small></th><th>جمع مالیات و عوارض<small>(' +
						u +
						')</small></th><th>جمع کل با مالیات و عوارض<small>(' +
						u +
						')</small></th></tr></thead><tbody>' +
						f),
					a.last &&
						(h +=
							'<tr class="sum"><td class="words" colspan="5"><b>جمع نهایی به حروف: </b>' +
							C(
								(function (e) {
									if (!(e = Math.floor(Math.abs(e)))) return 'صفر';
									for (var t = [], n = 0; e > 0 && n < v.length;) {
										var a = e % 1e3;
										(a && t.unshift(y(a) + v[n]), (e = Math.floor(e / 1e3)), n++);
									}
									return t.join(' و ');
								})(l.total),
							) +
							' ' +
							u +
							'<span class="lbl">جمع کل:</span></td><td class="m">' +
							z(l.gross) +
							'</td><td class="m">' +
							z(l.disc) +
							'</td><td class="m">' +
							z(l.net) +
							'</td><td class="m">' +
							z(l.tax) +
							'</td><td class="m pay">' +
							z(l.total) +
							'</td></tr>'),
					(h += '</tbody></table>'),
					a.last &&
						(h +=
							'<div class="ip-row note"><b>توضیحات:</b><span>' +
							(r
								? '<span class="ip-pro">این برگه پیش‌فاکتور است و سند فروش قطعی نیست؛ پس از پرداخت، صورت‌حساب صادر می‌شود. </span>'
								: '') +
							(t.payment ? 'روش پرداخت: ' + C(t.payment) + '. ' : '') +
							_(t.note || '') +
							'</span></div><div class="ip-row"><b>شرایط و نحوه فروش:</b><span class="ip-chk">نقدی <i>' +
							('credit' !== t.terms ? '✓' : '') +
							'</i></span><span class="ip-chk">غیر نقدی <i>' +
							('credit' === t.terms ? '✓' : '') +
							'</i></span></div><div class="ip-sign"><div>مهر و امضای فروشنده</div><div>مهر و امضای خریدار</div></div>'),
					h + '</div>\x3c!--page--\x3e</div>'
				);
			}
			function N(e) {
				h ||
					((h = document.createElement('div')).setAttribute('aria-hidden', 'true'),
					(h.style.cssText = 'position:fixed;top:0;left:-20000px;visibility:hidden;pointer-events:none'),
					(h.innerHTML = '<style>' + ae.fontCss() + g + '</style><div class="lmz-meter-page"></div>'),
					document.body.appendChild(h));
				var t = h.querySelector('.lmz-meter-page');
				t.innerHTML = e;
				var n = t.querySelector('.ip-frame'),
					a = n.scrollHeight <= n.clientHeight + 1;
				return ((t.innerHTML = ''), a);
			}
			function R(e) {
				var t = (function (e) {
						var t = e.items.map(function (e) {
							return {
								name: e.name,
								qty: e.qty,
								uom: e.uom || 'عدد',
								unit: e.unit,
								gross: e.qty * e.unit,
								disc: e.discount,
							};
						});
						e.shipping > 0 &&
							t.push({
								name: 'هزینه ارسال',
								qty: 1,
								uom: 'خدمت',
								unit: e.shipping,
								gross: e.shipping,
								disc: 0,
							});
						var n = t.reduce(function (e, t) {
								return e + t.gross;
							}, 0),
							a = function (e, n, a) {
								var l = Math.round(e),
									r = t.reduce(function (e, t) {
										return e + n(t);
									}, 0);
								t.forEach(function (i, o) {
									var c = o === t.length - 1 ? l : r > 0 ? Math.round((e * n(i)) / r) : 0;
									((i[a] = (i[a] || 0) + c), (l -= c));
								});
							};
						return (
							e.discount > 0 &&
								n > 0 &&
								a(
									e.discount,
									function (e) {
										return e.gross;
									},
									'disc',
								),
							t.forEach(function (e) {
								e.net = e.gross - e.disc;
							}),
							a(
								e.tax || 0,
								function (e) {
									return Math.max(0, e.net);
								},
								'tax',
							),
							t.forEach(function (e) {
								e.total = e.net + e.tax;
							}),
							t
						);
					})(e),
					n = { gross: 0, disc: 0, net: 0, tax: 0, total: 0 };
				t.forEach(function (e) {
					Object.keys(n).forEach(function (t) {
						n[t] += e[t];
					});
				});
				for (var a = [], l = 0; a.length < 40;) {
					var r = 0 === a.length,
						i = t.slice(l);
					if (N(M(e, i, { first: r, last: !0, start: l }, n))) {
						for (
							var o = Math.max(0, 5 - i.length);
							o > 0 && !N(M(e, i, { first: r, last: !0, start: l, pad: o }, n));
						)
							o--;
						a.push(M(e, i, { first: r, last: !0, start: l, pad: o }, n));
						break;
					}
					for (
						var c = Math.max(1, i.length - 1);
						c > 1 && !N(M(e, i.slice(0, c), { first: r, last: !1, start: l }, n));
					)
						c--;
					(a.push(M(e, i.slice(0, c), { first: r, last: !1, start: l }, n)), (l += c));
				}
				return a.length > 1
					? a.map(function (e, t) {
							return e.replace(
								'\x3c!--page--\x3e',
								'<div class="ip-page">صفحه ' + _(t + 1) + ' از ' + _(a.length) + '</div>',
							);
						})
					: a;
			}
			function D() {
				if (c) {
					var e = R(k());
					((o.innerHTML =
						'<style>' +
						ae.fontCss() +
						g +
						'.lmz-inv-preview .lmz-ipdf{margin-bottom:12px;box-shadow:0 4px 18px rgba(24,30,60,.12)}</style>' +
						e.join('')),
						P());
					var n = c.saved[c.kind];
					t.querySelector('.lmz-inv-meta').textContent =
						(n
							? 'شماره ' +
								A() +
								'، صادرشده در ' +
								i(n.issue_date) +
								(A() !== n.number ? ' (شماره‌ی جدید با ذخیره ثبت می‌شود)' : '')
							: 'شماره ' + A() + ' هنگام اولین ذخیره ثبت می‌شود') +
						'؛ وضعیت سفارش: ' +
						c.status_label;
				}
			}
			function P() {
				var e = o.parentNode.clientWidth,
					t = Math.min(1, (e - 4) / 794);
				((o.style.transform = 'scale(' + t + ')'),
					(o.style.height = o.scrollHeight * t + 'px'),
					(o.style.width = '794px'));
			}
			function H(e, n) {
				var a = n ? k() : null;
				((c.kind = e),
					t.querySelectorAll('input[name="inv_kind"]').forEach(function (t) {
						((t.checked = t.value === e), t.parentNode.classList.toggle('is-active', t.checked));
					}),
					c.saved[e] || !a
						? E(
								(function (e) {
									var t = c.saved[e];
									if (t) return t.data;
									var n = JSON.parse(JSON.stringify(c.prefill));
									return ((n.title = s[e]), (n.discount = 0), n);
								})(e),
							)
						: ((a.title = s[e]), E(a)),
					(function () {
						var e = c.saved[c.kind];
						w('suffix', ('0' + (e ? e.suffix : 1)).slice(-2));
						var n = t.querySelector('.lmz-inv-base');
						n && (n.textContent = c.base[c.kind]);
					})(),
					D());
			}
			function F(n) {
				a({ route: 'invoice_data', order_id: n }, function (n, a) {
					n &&
						(((c = a).saved = Array.isArray(a.saved) ? {} : a.saved || {}),
						(c.logo = ''),
						(t.querySelector('.lmz-inv-order').textContent = '#' + i(a.order_number)),
						T(t),
						H(c.saved.invoice && 'invoice' === a.kind ? 'invoice' : a.kind, !1),
						e.logoUrl &&
							ae.imageData(e.logoUrl, 260).then(function (e) {
								((c.logo = e), D());
							}));
				});
			}
			function U(e, t) {
				var l = k();
				l.items.length
					? a(
							{
								route: 'invoice_save',
								order_id: c.order_id,
								kind: c.kind,
								suffix: L(),
								reset: t ? 1 : 0,
								doc: JSON.stringify(l),
							},
							function (t, n) {
								if (t) {
									((c.saved[c.kind] = {
										number: n.number,
										suffix: n.suffix,
										issue_date: n.issue_date,
										data: l,
									}),
										(c.base[c.kind] = n.base),
										D());
									var a = document.querySelector('.lmz-invoice-open[data-id="' + c.order_id + '"]');
									(a && a.classList.add('has-doc'), e && e(l));
								}
							},
						)
					: n('دست‌کم یک ردیف کالا وارد کنید.', !0);
			}
		})());
})();
