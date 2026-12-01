/* Lemomiz theme front-end (WordPress / WooCommerce). Vanilla JS; jQuery is used only
   to listen to WooCommerce's own events (added_to_cart, updated_checkout). */
(function () {
  'use strict';

  var CONFIG = window.LMZ_CONFIG || {};
  var MSG = CONFIG.msg || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var jq = window.jQuery;

  /* ---------- helpers ---------- */
  var FA = '۰۱۲۳۴۵۶۷۸۹';
  function faDigits(s) { return String(s).replace(/\d/g, function (d) { return FA[d]; }); }
  function money(n) { return faDigits(Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.')) + ' تومان'; }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function store(key, val) {
    try {
      if (val === undefined) return JSON.parse(localStorage.getItem(key) || 'null');
      localStorage.setItem(key, JSON.stringify(val));
    } catch (e) { return null; }
  }
  var toastEl;
  function toast(msg) {
    if (!toastEl) { toastEl = document.createElement('div'); toastEl.className = 'toast'; toastEl.setAttribute('role', 'status'); document.body.appendChild(toastEl); }
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastEl._t);
    toastEl._t = setTimeout(function () { toastEl.classList.remove('show'); }, 2600);
  }
  function post(url, data) {
    var body = new URLSearchParams();
    Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body }).then(function (r) { return r.json(); });
  }

  /* ---------- panels (cart / search / mobile menu) ---------- */
  function openPanel(name) {
    var el = $('[data-panel="' + name + '"]');
    if (!el) return;
    if (name === 'search') {
      var hdr = $('.site-header'), top = hdr ? Math.max(0, hdr.getBoundingClientRect().bottom) : 0;
      el.style.setProperty('--sd-top', top + 'px');
      var i = $('input[type=search]', el); setTimeout(function () { i && i.focus(); }, 50);
    }
    el.classList.add('open');
    if (name !== 'search') document.documentElement.style.overflow = 'hidden';
  }
  function closePanels() {
    $$('[data-panel].open').forEach(function (p) { p.classList.remove('open'); });
    document.documentElement.style.overflow = '';
  }
  function closeModals() {
    $$('[data-modal].open').forEach(function (m) { m.classList.remove('open'); });
    document.documentElement.style.overflow = '';
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closePanels(); closeModals(); } });

  /* ---------- cart (WooCommerce AJAX) ---------- */
  function applyFragments(frags) {
    if (!frags) return;
    Object.keys(frags).forEach(function (sel) { $$(sel).forEach(function (el) { el.outerHTML = frags[sel]; }); });
  }
  function addToCart(id, qty) {
    if (!CONFIG.wcAjax) return Promise.resolve();
    return post(CONFIG.wcAjax.replace('%%endpoint%%', 'add_to_cart'), { product_id: id, quantity: qty || 1 }).then(function (res) {
      if (!res || res.error) {
        toast('افزودن به سبد انجام نشد؛ دوباره تلاش کنید');
        if (res && res.product_url) location.href = res.product_url;
        return;
      }
      applyFragments(res.fragments);
      if (jq) jq(document.body).trigger('added_to_cart', [res.fragments, res.cart_hash]);
      else openPanel('cart');
    }).catch(function () { toast('ارتباط برقرار نشد؛ دوباره تلاش کنید'); });
  }
  if (jq) {
    jq(document.body).on('added_to_cart', function () { openPanel('cart'); });
    jq(document.body).on('updated_checkout', function () { bindValidation(); });
  }

  /* ---------- wishlist (saved in the browser) ---------- */
  function getWish() { return store('lmz_wish') || []; }
  function syncWishButtons() {
    var w = getWish();
    $$('[data-wish]').forEach(function (b) {
      var on = w.indexOf(+b.getAttribute('data-wish')) > -1;
      b.classList.toggle('active', on);
      b.setAttribute('aria-pressed', on);
    });
  }
  function storePrice(p) {
    var minor = p.prices ? +p.prices.currency_minor_unit || 0 : 0;
    var n = function (v) { return (+v || 0) / Math.pow(10, minor) / (CONFIG.irr ? 10 : 1); };
    return { price: n(p.prices && p.prices.price), reg: n(p.prices && p.prices.regular_price) };
  }
  function miniCard(p) {
    var pr = storePrice(p), img = p.images && p.images[0] ? p.images[0].thumbnail || p.images[0].src : '';
    var price = pr.reg > pr.price ? '<del>' + money(pr.reg).replace(' تومان', '') + '</del><b>' + money(pr.price) + '</b>' : '<b class="regular">' + money(pr.price) + '</b>';
    return '<li class="pc' + (p.is_in_stock ? '' : ' oos') + '"><div class="pc-media"><a class="pc-img" href="' + esc(p.permalink) + '" tabindex="-1"><img src="' + esc(img) + '" alt="" loading="lazy"></a>' +
      '<button class="pc-wish" type="button" data-wish="' + p.id + '" aria-label="علاقه‌مندی">♡</button></div>' +
      '<h3 class="pc-title"><a href="' + esc(p.permalink) + '">' + p.name + '</a></h3><a class="pc-price" href="' + esc(p.permalink) + '">' + price + '<span class="arr">←</span></a></li>';
  }
  function renderWishlistPage() {
    var root = $('#wishlist-page');
    if (!root) return;
    var ids = getWish();
    var empty = '<div class="empty-state"><p>لیست علاقه‌مندی‌های شما خالی است.</p><a class="btn btn-outline" href="' + esc(CONFIG.shop) + '">رفتن به فروشگاه</a></div>';
    if (!ids.length || !CONFIG.store) { root.innerHTML = empty; return; }
    fetch(CONFIG.store + 'products?per_page=50&include=' + ids.join(',')).then(function (r) { return r.json(); }).then(function (list) {
      root.innerHTML = list && list.length ? '<ul class="pc-grid">' + list.map(miniCard).join('') + '</ul>' : empty;
      syncWishButtons();
    }).catch(function () { root.innerHTML = empty; });
  }

  /* ---------- live search (Store API) ---------- */
  var searchTimer, searchSeq = 0;
  function runSearch(q) {
    var out = $('#search-results'), hint = $('#search-hint');
    if (!out || !CONFIG.store) return;
    q = q.trim();
    if (q.length < 2) { out.innerHTML = ''; hint.textContent = 'حداقل دو حرف بنویسید…'; return; }
    var seq = ++searchSeq;
    hint.textContent = 'در حال جستجو…';
    fetch(CONFIG.store + 'products?per_page=8&search=' + encodeURIComponent(q.replace(/ي/g, 'ی').replace(/ك/g, 'ک'))).then(function (r) { return r.json(); }).then(function (list) {
      if (seq !== searchSeq) return;
      hint.textContent = list.length ? faDigits(list.length) + ' محصول پیدا شد؛ Enter برای همه نتایج' : 'محصولی با این عبارت پیدا نشد.';
      out.innerHTML = list.map(function (p) { return miniCard(p).replace(/^<li/, '<div').replace(/<\/li>$/, '</div>'); }).join('');
      syncWishButtons();
    }).catch(function () { hint.textContent = 'جستجو انجام نشد؛ Enter را بزنید.'; });
  }
  document.addEventListener('input', function (e) {
    if (e.target.matches('#search-input')) { clearTimeout(searchTimer); var v = e.target.value; searchTimer = setTimeout(function () { runSearch(v); }, 250); }
  });

  /* ---------- form validation: Persian messages in the theme's style ---------- */
  function fmt(s, n) { return String(s || '').replace('{n}', faDigits(n)); }
  function isRequired(el) { return el.required || el.hasAttribute('data-required') || !!el.closest('.validate-required'); }
  function isEmpty(el) {
    if (el.type === 'checkbox' || el.type === 'radio') {
      return el.type === 'checkbox' ? !el.checked : !$$('input[name="' + el.name + '"]', el.form || document).some(function (r) { return r.checked; });
    }
    return !String(el.value || '').trim();
  }
  function problem(el) {
    if (isRequired(el) && isEmpty(el)) return el.type === 'checkbox' ? MSG.check : (el.tagName === 'SELECT' ? MSG.select : MSG.required);
    if (isEmpty(el)) return '';
    var v = String(el.value).trim();
    if ((el.type === 'email' || el.closest('.validate-email')) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return MSG.email;
    if ((el.hasAttribute('data-phone') || el.closest('.validate-phone')) && !/^(\+98|0098|0|۰)?[9۹][0-9۰-۹]{9}$/.test(v.replace(/[\s-]/g, ''))) return MSG.phone;
    if (el.validity && el.validity.tooShort) return fmt(MSG.short, el.minLength);
    if (el.validity && el.validity.patternMismatch) return el.getAttribute('data-msg') || MSG.pattern;
    if (el.validity && !el.validity.valid && !el.validity.valueMissing) return MSG.other;
    return '';
  }
  function wrapOf(el) { return el.closest('.field, .check, .form-row, p') || el.parentNode; }
  function clearError(el) {
    var wrap = wrapOf(el);
    wrap.classList.remove('has-err', 'woocommerce-invalid');
    var m = $('.err-msg', wrap); if (m) m.remove();
    el.removeAttribute('aria-invalid');
  }
  function validateForm(f) {
    var bad = [];
    $$('input, select, textarea', f).forEach(function (el) {
      if (el.disabled || el.type === 'hidden' || el.type === 'submit' || el.name === 'lmz_hp') return;
      if (!el.offsetParent && el.type !== 'checkbox') return; /* hidden sections (e.g. shipping address off) */
      if (el.type === 'radio' && bad.some(function (b) { return b.name === el.name; })) return;
      clearError(el);
      var msg = problem(el);
      if (msg) {
        bad.push(el);
        var wrap = wrapOf(el);
        wrap.classList.add('has-err');
        el.setAttribute('aria-invalid', 'true');
        wrap.insertAdjacentHTML('beforeend', '<small class="err-msg" role="alert">' + esc(msg) + '</small>');
      }
    });
    if (bad.length) {
      try { bad[0].focus({ preventScroll: true }); } catch (e) {}
      bad[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      toast(bad.length > 1 ? fmt(MSG.toastn, bad.length) : MSG.toast1);
      return false;
    }
    return true;
  }
  function bindValidation() { if (CONFIG.validate) $$('form').forEach(function (f) { f.noValidate = true; }); }
  if (CONFIG.validate) {
    /* capture phase: runs before WooCommerce's own submit handlers, so an invalid form never reaches them */
    document.addEventListener('submit', function (e) {
      var f = e.target;
      if (f.matches('[data-search-form], .woocommerce-cart-form, .lmz-novalidate')) return;
      if (!validateForm(f)) { e.preventDefault(); e.stopImmediatePropagation(); }
    }, true);
    document.addEventListener('input', function (e) { if (e.target.matches('[aria-invalid]') && !problem(e.target)) clearError(e.target); });
    document.addEventListener('change', function (e) { if (e.target.matches('[aria-invalid]') && !problem(e.target)) clearError(e.target); });
  }

  /* ---------- clicks ---------- */
  document.addEventListener('click', function (e) {
    var gp = e.target.closest('[data-gift-pick]');
    if (gp) {
      gp.disabled = true;
      post(CONFIG.ajax, { action: 'lmz_pick_gift', nonce: CONFIG.nonce, id: gp.getAttribute('data-gift-pick') }).then(function (r) {
        if (r && r.success) { toast('هدیه به سفارش اضافه شد'); location.reload(); } else { gp.disabled = false; toast('این هدیه در حال حاضر در دسترس نیست'); }
      });
      return;
    }
    var mo = e.target.closest('[data-modal-open]');
    if (mo) { var m = document.getElementById(mo.getAttribute('data-modal-open')); if (m) { m.classList.add('open'); document.documentElement.style.overflow = 'hidden'; } return; }
    if (e.target.closest('[data-modal-close]') || e.target.matches('[data-modal]')) { closeModals(); return; }

    var t = e.target.closest('[data-open],[data-close],[data-wish],[data-band],[data-tier],[data-fal],[data-copy]');
    if (!t) return;
    if (t.hasAttribute('data-open')) { e.preventDefault(); openPanel(t.getAttribute('data-open')); }
    else if (t.hasAttribute('data-close')) { e.preventDefault(); closePanels(); }
    else if (t.hasAttribute('data-wish')) {
      e.preventDefault();
      var wid = +t.getAttribute('data-wish'), w = getWish(), at = w.indexOf(wid);
      if (at > -1) { w.splice(at, 1); toast('از علاقه‌مندی‌ها حذف شد'); } else { w.push(wid); toast('به علاقه‌مندی‌ها اضافه شد'); }
      store('lmz_wish', w); syncWishButtons();
    }
    else if (t.hasAttribute('data-band')) {
      var key = t.getAttribute('data-band');
      $$('[data-band]').forEach(function (x) { x.classList.toggle('active', x === t); x.setAttribute('aria-pressed', x === t); });
      $$('[data-band-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-band-panel') !== key; });
    }
    else if (t.hasAttribute('data-tier')) {
      var q = t.getAttribute('data-tier');
      $$('[data-tier]').forEach(function (b) { b.classList.toggle('active', b === t); b.setAttribute('aria-pressed', b === t); });
      $$('[data-tiers]').forEach(function (card) {
        var d = JSON.parse(card.getAttribute('data-tiers'))[q];
        if (!d) return;
        $('[data-t-sub]', card).textContent = d.sub; $('[data-t-now]', card).textContent = d.now;
        $('[data-t-reg]', card).textContent = d.reg; $('[data-t-pct]', card).textContent = d.pct;
      });
    }
    else if (t.hasAttribute('data-fal')) { fal(t); }
    else if (t.hasAttribute('data-copy')) {
      var code = t.getAttribute('data-copy');
      var done = function () { t.classList.add('copied'); var sm = $('small', t); if (sm) sm.textContent = 'کپی شد'; toast('کد ' + code + ' کپی شد'); };
      if (navigator.clipboard) navigator.clipboard.writeText(code).then(done, done); else done();
    }
  });

  /* ---------- Hafez fortune ---------- */
  var lastFal = -1;
  function fal(btn) {
    var list = JSON.parse(btn.getAttribute('data-fal')), i;
    do { i = Math.floor(Math.random() * list.length); } while (list.length > 1 && i === lastFal);
    lastFal = i;
    var card = $('[data-fal-card]'), v = list[i];
    $('[data-fal-a]', card).textContent = v.a; $('[data-fal-b]', card).textContent = v.b;
    $('[data-fal-t]', card).textContent = v.t; $('[data-fal-n]', card).textContent = v.n;
    $('[data-fal-u]', card).setAttribute('href', v.u);
    card.hidden = false; card.style.animation = 'none'; void card.offsetWidth; card.style.animation = '';
    btn.textContent = 'یک فال دیگر';
  }

  /* ---------- countdowns ---------- */
  function initCountdown() {
    var p2 = function (n) { return faDigits(String(n).padStart(2, '0')); };
    var el = $('[data-countdown]');
    if (el) {
      var end = new Date(el.getAttribute('data-countdown')).getTime();
      var tick = function () {
        var d = Math.max(0, end - Date.now());
        el.textContent = d ? 'پایان تا ' + faDigits(Math.floor(d / 864e5)) + ' روز ' + p2(Math.floor(d / 36e5) % 24) + ':' + p2(Math.floor(d / 6e4) % 60) + ':' + p2(Math.floor(d / 1e3) % 60) : 'جشنواره به پایان رسید';
      };
      tick(); setInterval(tick, 1000);
    }
    var box = $('[data-countdown-boxes]');
    if (box) {
      var end2 = new Date(box.getAttribute('data-countdown-boxes')).getTime();
      var put = function (k, v) { var x = $('[data-cd="' + k + '"]', box); if (x) x.textContent = v; };
      var tick2 = function () {
        var d = Math.max(0, end2 - Date.now());
        put('d', faDigits(Math.floor(d / 864e5))); put('h', p2(Math.floor(d / 36e5) % 24)); put('m', p2(Math.floor(d / 6e4) % 60)); put('s', p2(Math.floor(d / 1e3) % 60));
      };
      tick2(); setInterval(tick2, 1000);
    }
  }

  /* ---------- mega menu: tap to open on touch screens ---------- */
  function initMega() {
    $$('.has-mega > a, .has-drop > a').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var li = a.parentNode;
        if (window.matchMedia('(hover: none)').matches && !li.classList.contains('open')) { e.preventDefault(); li.classList.add('open'); }
      });
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.has-mega, .has-drop')) $$('.has-mega.open, .has-drop.open').forEach(function (li) { li.classList.remove('open'); }); });
  }

  /* ---------- table of contents ---------- */
  function initToc() {
    var links = $$('.toc a[href^="#"]');
    if (!links.length || !('IntersectionObserver' in window)) return;
    var map = {};
    links.forEach(function (a) { var t = document.getElementById(a.getAttribute('href').slice(1)); if (t) map[t.id] = a; });
    var io = new IntersectionObserver(function (en) {
      en.forEach(function (x) { if (x.isIntersecting && map[x.target.id]) { links.forEach(function (a) { a.classList.remove('on'); }); map[x.target.id].classList.add('on'); } });
    }, { rootMargin: '-15% 0px -70% 0px' });
    Object.keys(map).forEach(function (id) { io.observe(document.getElementById(id)); });
  }

  /* ---------- horizontal sliders ---------- */
  function initSliders() {
    $$('[data-slider]').forEach(function (sl) {
      var track = $('.sl-track', sl), prev = $('.sl-btn.prev', sl), next = $('.sl-btn.next', sl);
      var bar = $('.sl-bar', sl), thumb = bar && $('span', bar);
      var gap = function () { return parseFloat(getComputedStyle(track).columnGap) || 20; };
      var sync = function () {
        var max = track.scrollWidth - track.clientWidth, pos = Math.abs(track.scrollLeft);
        if (prev) prev.disabled = pos < 4;
        if (next) next.disabled = pos > max - 4;
        if (bar) {
          bar.classList.toggle('off', max < 4);
          var ratio = track.clientWidth / track.scrollWidth, frac = max ? pos / max : 0;
          thumb.style.width = (ratio * 100) + '%';
          thumb.style.transform = 'translateX(' + (frac * (1 - ratio) * bar.clientWidth) + 'px)';
        }
      };
      [prev, next].forEach(function (b) {
        if (!b) return;
        b.addEventListener('click', function () {
          var card = $('li', track), step = card ? card.getBoundingClientRect().width + gap() : track.clientWidth * 0.8;
          track.scrollBy({ left: +b.getAttribute('data-dir') * step, behavior: 'smooth' });
        });
      });
      if (bar) bar.addEventListener('click', function (e) {
        var r = bar.getBoundingClientRect(), frac = (e.clientX - r.left) / r.width;
        track.scrollTo({ left: frac * (track.scrollWidth - track.clientWidth), behavior: 'smooth' });
      });
      track.addEventListener('scroll', sync, { passive: true });
      window.addEventListener('resize', sync);
      sync();
    });
  }

  /* ---------- shop: "in stock only" filter on the loaded page ---------- */
  function initShopTools() {
    var only = $('[data-instock]'), list = $('#shop-products');
    if (!only || !list) return;
    only.addEventListener('change', function () { $$('.pc', list).forEach(function (el) { el.hidden = only.checked && el.dataset.stock === '0'; }); });
  }

  /* ---------- sticky header ---------- */
  var header = $('.site-header');
  if (header && !header.classList.contains('no-stick')) {
    var onScroll = function () { header.classList.toggle('is-stuck', window.scrollY > 10); };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  }

  /* thank-you message after the built-in forms */
  var sent = new URLSearchParams(location.search).get('lmz_sent');
  if (sent === 'newsletter') toast('عضویت شما در خبرنامه ثبت شد');
  else if (sent === 'error') toast('ارسال فرم انجام نشد؛ صفحه را تازه کنید و دوباره بفرستید');

  /* small API for page scripts (pdp.js) */
  window.LMZ = { addToCart: addToCart, money: money, fa: faDigits, toast: toast, openPanel: openPanel, closePanels: closePanels };

  bindValidation();
  initCountdown();
  initMega();
  initToc();
  initSliders();
  initShopTools();
  syncWishButtons();
  renderWishlistPage();
})();
