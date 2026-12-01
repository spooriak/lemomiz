/* Lemomiz front-end: vanilla JS, no dependencies.
   In the static preview the cart and wishlist live in localStorage; in the
   WordPress theme the same hooks talk to WooCommerce (AJAX add-to-cart,
   cart fragments) instead. */
(function () {
  'use strict';

  var CATALOG = window.LMZ_PRODUCTS || {};
  var CONFIG = window.LMZ_CONFIG || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- helpers ---------- */
  var FA = '۰۱۲۳۴۵۶۷۸۹';
  function faDigits(s) { return String(s).replace(/\d/g, function (d) { return FA[d]; }); }
  function money(n) {
    var s = Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return faDigits(s) + ' تومان';
  }
  function store(key, val) {
    try {
      if (val === undefined) return JSON.parse(localStorage.getItem(key) || 'null');
      localStorage.setItem(key, JSON.stringify(val));
    } catch (e) { return null; }
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }

  var toastEl;
  function toast(msg) {
    if (!toastEl) { toastEl = document.createElement('div'); toastEl.className = 'toast'; toastEl.setAttribute('role', 'status'); document.body.appendChild(toastEl); }
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastEl._t);
    toastEl._t = setTimeout(function () { toastEl.classList.remove('show'); }, 2600);
  }

  /* ---------- panels (cart / search / mobile menu) ---------- */
  function openPanel(name) {
    var el = $('[data-panel="' + name + '"]');
    if (!el) return;
    if (name === 'search') {
      var hdr = $('.site-header'); var top = hdr ? Math.max(0, hdr.getBoundingClientRect().bottom) : 0;
      el.style.setProperty('--sd-top', top + 'px');
      var i = $('input', el); setTimeout(function () { i && i.focus(); }, 50);
    }
    el.classList.add('open');
    if (name !== 'search') document.documentElement.style.overflow = 'hidden';
    if (name === 'cart') renderMiniCart();
  }
  function closePanels() {
    $$('[data-panel].open').forEach(function (p) { p.classList.remove('open'); });
    document.documentElement.style.overflow = '';
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closePanels(); $$('[data-modal].open').forEach(function (m) { m.classList.remove('open'); }); } });

  /* ---------- cart ---------- */
  function getCart() { return store('lmz_cart') || []; }
  function setCart(c) { store('lmz_cart', c); updateCount(); }
  function lineKey(id, variant) { return id + '|' + (variant || ''); }
  function addToCart(id, qty, variant) {
    var p = CATALOG[id];
    if (!p) return;
    if (!p.inStock) { toast('این محصول در حال حاضر ناموجود است'); return; }
    var cart = getCart(), key = lineKey(id, variant), line = cart.filter(function (l) { return l.key === key; })[0];
    if (line) line.qty += qty; else cart.push({ key: key, id: id, qty: qty, variant: variant || '' });
    setCart(cart);
    openPanel('cart');
  }
  function cartTotal(cart) {
    return cart.reduce(function (s, l) { var p = CATALOG[l.id]; return s + (p ? p.price * l.qty : 0); }, 0);
  }
  function updateCount() {
    var n = getCart().reduce(function (s, l) { return s + l.qty; }, 0);
    $$('.cart-count').forEach(function (b) { b.textContent = faDigits(n); b.setAttribute('data-count', n); });
  }
  function shipBar(total) {
    var t = CONFIG.freeShipping;
    if (!t) return '';
    var pct = Math.min(100, Math.round(total / t * 100)), done = total >= t;
    var msg = done ? '<span class="sb-ic">🚚</span> ارسال سفارش شما <b>رایگان</b> شد'
      : '<span class="sb-ic">🚚</span> <b>' + money(t - total) + '</b> تا ارسال رایگان';
    return '<div class="ship-bar' + (done ? ' done' : '') + '"><p>' + msg + '</p><div class="sb-track"><div class="sb-fill" style="width:' + pct + '%"></div>' +
      '<span class="sb-dot" style="right:' + pct + '%">' + faDigits(pct) + '٪</span></div></div>';
  }
  function shippingFor(subtotal, cart) {
    var cost = CONFIG.freeShipping && subtotal >= CONFIG.freeShipping ? 0 : (CONFIG.shippingCost || 0);
    var g = giftState(cart), off = 0, productOff = 0;
    if (g.inCart) {
      var t = g.cfg.type, v = g.cfg.value || 0;
      if (t === 'shipping_free') off = cost;
      else if (t === 'shipping_amount') off = Math.min(cost, v);
      else if (t === 'product_percent') productOff = Math.round(g.price * v / 100);
      else if (t === 'product_amount') productOff = Math.min(g.price, v);
    }
    return { cost: cost, shipOff: off, productOff: productOff };
  }
  function giftState(cart) {
    var cfg = CONFIG.gift || { ids: [] }, line = null;
    (cart || getCart()).forEach(function (l) { if (!line && cfg.ids.indexOf(l.id) > -1) line = l; });
    return { cfg: cfg, inCart: !!line, id: line && line.id, price: line && CATALOG[line.id] ? CATALOG[line.id].price : 0 };
  }
  function emptyHtml(text) {
    return '<div class="empty-state"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 6h15l-1.5 9h-12z"/><path d="M6 6 5 3H2"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/></svg><p>' + text + '</p><a class="btn btn-outline" href="shop.html">رفتن به فروشگاه</a></div>';
  }
  function renderMiniCart() {
    var box = $('#mini-cart-items'), foot = $('#mini-cart-footer');
    if (!box) return;
    var cart = getCart();
    if (!cart.length) { box.innerHTML = emptyHtml('سبد خرید شما خالی است.'); foot.hidden = true; return; }
    foot.hidden = false;
    box.innerHTML = cart.map(function (l) {
      var p = CATALOG[l.id]; if (!p) return '';
      return '<div class="mini-item"><a href="' + p.url + '"><img src="' + p.thumb + '" alt=""></a><div><a class="name" href="' + p.url + '">' + esc(p.name) + '</a>' +
        (l.variant ? '<div class="meta">رنگ: ' + esc(l.variant) + '</div>' : '') +
        '<div class="meta">' + faDigits(l.qty) + ' × ' + money(p.price) + '</div></div>' +
        '<button class="remove" data-remove="' + esc(l.key) + '" aria-label="حذف">×</button></div>';
    }).join('');
    var total = cartTotal(cart);
    $('#mini-cart-subtotal').textContent = money(total);
    $('#mini-cart-ship').innerHTML = shipBar(total);
  }

  /* cart page */
  function renderCartPage() {
    var root = $('#cart-page');
    if (!root) return;
    var cart = getCart();
    if (!cart.length) { root.innerHTML = emptyHtml('سبد خرید شما در حال حاضر خالی است.'); return; }
    var rows = cart.map(function (l) {
      var p = CATALOG[l.id]; if (!p) return '';
      return '<tr><td class="p"><a href="' + p.url + '"><img src="' + p.thumb + '" alt=""></a><div><a href="' + p.url + '"><b>' + esc(p.name) + '</b></a>' + (l.variant ? '<div class="muted">رنگ: ' + esc(l.variant) + '</div>' : '') + '</div></td>' +
        '<td>' + money(p.price) + '</td>' +
        '<td><div class="qty"><button type="button" data-line-qty="' + esc(l.key) + '" data-step="1">+</button><input value="' + l.qty + '" readonly aria-label="تعداد"><button type="button" data-line-qty="' + esc(l.key) + '" data-step="-1">−</button></div></td>' +
        '<td><b>' + money(p.price * l.qty) + '</b></td><td><button class="icon-btn" data-remove="' + esc(l.key) + '" aria-label="حذف">×</button></td></tr>';
    }).join('');
    var total = cartTotal(cart);
    root.innerHTML = '<div class="cart-layout"><div><table class="cart-table"><thead><tr><th>محصول</th><th>قیمت</th><th>تعداد</th><th>جمع جزء</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>' +
      '<div class="coupon"><input placeholder="کد تخفیف" aria-label="کد تخفیف"><button class="btn btn-outline" type="button" data-coupon>اعمال کد</button></div></div>' +
      '<aside class="totals"><h3>جمع کل سبد خرید</h3>' + shipBar(total) +
      '<div class="row"><span>جمع جزء</span><span>' + money(total) + '</span></div>' +
      (function () { var sh = shippingFor(total, cart); return '<div class="row"><span>هزینه ارسال</span><span>' + (sh.cost ? money(sh.cost) : 'رایگان') + '</span></div>' +
        (sh.shipOff ? '<div class="row save"><span>تخفیف ارسال (هدیه انتخابی)</span><span>−' + money(sh.shipOff) + '</span></div>' : '') +
        (sh.productOff ? '<div class="row save"><span>تخفیف هدیه انتخابی</span><span>−' + money(sh.productOff) + '</span></div>' : '') +
        '<div class="row total"><span>مجموع</span><span>' + money(total + sh.cost - sh.shipOff - sh.productOff) + '</span></div>'; })() +
      '<a class="btn btn-block" href="checkout.html">ادامه جهت تسویه حساب</a></aside></div>';
  }

  function renderCheckoutSummary() {
    var root = $('#checkout-summary');
    if (!root) return;
    var cart = getCart();
    if (!cart.length) { root.innerHTML = '<p class="muted">سبد خرید خالی است.</p><a class="btn btn-outline btn-block" href="shop.html">بازگشت به فروشگاه</a>'; $$('[data-place-order]').forEach(function (b) { b.disabled = true; }); return; }
    var total = cartTotal(cart), sh = shippingFor(total, cart);
    root.innerHTML = shipBar(total) + cart.map(function (l) {
      var p = CATALOG[l.id]; if (!p) return '';
      return '<div class="row"><span>' + esc(p.name) + (l.variant ? '، ' + esc(l.variant) : '') + ' × ' + faDigits(l.qty) + '</span><span>' + money(p.price * l.qty) + '</span></div>';
    }).join('') + '<div class="row"><span>جمع جزء</span><span>' + money(total) + '</span></div>' +
      '<div class="row"><span>هزینه ارسال</span><span>' + (sh.cost ? money(sh.cost) : 'رایگان') + '</span></div>' +
      (sh.shipOff ? '<div class="row save"><span>تخفیف ارسال (هدیه انتخابی)</span><span>−' + money(sh.shipOff) + '</span></div>' : '') +
      (sh.productOff ? '<div class="row save"><span>تخفیف هدیه انتخابی</span><span>−' + money(sh.productOff) + '</span></div>' : '') +
      '<div class="row total"><span>مجموع</span><span>' + money(total + sh.cost - sh.shipOff - sh.productOff) + '</span></div>';
    renderGiftOffer();
  }

  /* ---------- checkout gift offer (settings: CONFIG.gift / Customizer > Lemomiz > gift offer) ---------- */
  function renderGiftOffer() {
    var box = $('#checkout-gift'), cfg = CONFIG.gift;
    if (!box || !cfg || !cfg.ids || !cfg.ids.length || !getCart().length) { if (box) box.innerHTML = ''; return; }
    var g = giftState();
    var cards = cfg.ids.map(function (id) {
      var p = CATALOG[id]; if (!p) return '';
      var picked = g.id === id;
      return '<div class="gift-card' + (picked ? ' picked' : '') + '"><img src="' + p.thumb + '" alt=""><div class="gc-t"><b>' + esc(p.name) + '</b>' +
        '<span class="gc-p">' + (p.reg > p.price ? '<del>' + money(p.reg).replace(' تومان', '') + '</del> ' : '') + money(p.price) + '</span></div>' +
        '<button type="button" class="btn' + (picked ? ' btn-outline' : '') + '" data-gift-pick="' + id + '">' + (picked ? 'انتخاب شد ✓' : 'انتخاب هدیه') + '</button></div>';
    }).join('');
    box.innerHTML = '<section class="gift-offer' + (g.inCart ? ' on' : '') + '"><h3>' + esc(cfg.title) + '</h3><p>' + (g.inCart ? 'هدیه شما به سفارش اضافه شد و تخفیف اعمال شد.' : esc(cfg.text)) + '</p><div class="gift-cards">' + cards + '</div></section>';
  }

  /* ---------- login state (preview) ----------
     WordPress decides this server-side (is_user_logged_in / body.logged-in).
     In the static preview a floating badge switches between the two states so
     every page can be checked as a guest and as a logged-in customer. */
  function authState() { return store('lmz_auth') === 'in' ? 'in' : 'out'; }
  function setAuth(state) { store('lmz_auth', state); applyAuth(); }
  function applyAuth() {
    var st = authState();
    document.documentElement.setAttribute('data-auth', st);
    document.body.classList.toggle('logged-in', st === 'in');
    /* inputs inside the hidden state must not block form validation */
    $$('[data-auth-only]').forEach(function (box) {
      var off = box.getAttribute('data-auth-only') !== st;
      $$('input,select,textarea', box).forEach(function (i) { i.disabled = off; });
    });
    /* checkout: saved address for customers */
    $$('[data-prefill]').forEach(function (f) {
      var v = f.getAttribute('data-prefill');
      if (st === 'in' && !f.value) { f.value = v; f.setAttribute('data-filled', '1'); }
      if (st === 'out' && f.getAttribute('data-filled')) { f.value = ''; f.removeAttribute('data-filled'); }
    });
    $$('.auth-badge [data-auth-set]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-auth-set') === st); });
  }
  function mountAuthBadge() {
    var b = document.createElement('div');
    b.className = 'auth-badge' + (store('lmz_badge_min') ? ' min' : '');
    b.setAttribute('role', 'group');
    b.setAttribute('aria-label', 'حالت نمایش صفحه');
    b.innerHTML = '<span class="lbl"><span>حالت نمایش</span></span>' +
      '<button type="button" data-auth-set="out">مهمان</button>' +
      '<button type="button" data-auth-set="in">وارد شده</button>' +
      '<button type="button" class="hide" data-badge-min aria-label="کوچک کردن">' + (store('lmz_badge_min') ? '⇆' : '−') + '</button>';
    document.body.appendChild(b);
  }

  /* ---------- promo bar rotation ---------- */
  function initPromo() {
    var msgs = $$('.promo-msg');
    if (msgs.length < 2) return;
    var i = 0;
    setInterval(function () {
      msgs[i].classList.remove('active');
      i = (i + 1) % msgs.length;
      msgs[i].classList.add('active');
    }, 3500);
  }

  /* ---------- wishlist ---------- */
  function getWish() { return store('lmz_wish') || []; }
  function syncWishButtons() {
    var w = getWish();
    $$('[data-wish]').forEach(function (b) {
      var on = w.indexOf(+b.getAttribute('data-wish')) > -1;
      b.classList.toggle('active', on);
      b.setAttribute('aria-pressed', on);
    });
  }
  function renderWishlistPage() {
    var root = $('#wishlist-page');
    if (!root) return;
    var ids = getWish().filter(function (id) { return CATALOG[id]; });
    if (!ids.length) { root.innerHTML = '<div class="empty-state"><p>لیست علاقه‌مندی‌های شما خالی است.</p><a class="btn btn-outline" href="shop.html">رفتن به فروشگاه</a></div>'; return; }
    root.innerHTML = '<ul class="pc-grid">' + ids.map(function (id) { return CATALOG[id].card; }).join('') + '</ul>';
    syncWishButtons();
  }

  /* ---------- search ---------- */
  function runSearch(q) {
    var out = $('#search-results'), hint = $('#search-hint');
    if (!out) return;
    q = q.trim();
    if (q.length < 2) { out.innerHTML = ''; hint.textContent = 'حداقل دو حرف بنویسید…'; return; }
    var norm = function (s) { return s.replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/‌/g, ' ').toLowerCase(); };
    var nq = norm(q);
    var hits = Object.keys(CATALOG).map(function (k) { return CATALOG[k]; }).filter(function (p) { return norm(p.name + ' ' + p.cats).indexOf(nq) > -1; });
    hint.textContent = hits.length ? faDigits(hits.length) + ' محصول پیدا شد' : 'محصولی با این عبارت پیدا نشد.';
    out.innerHTML = hits.slice(0, 12).map(function (p) { return p.card.replace(/^<li/, '<div').replace(/<\/li>$/, '</div>'); }).join('');
    syncWishButtons();
  }

  /* ---------- hero slider ---------- */
  function initHero() {
    $$('.hero').forEach(function (hero) {
      var track = $('.slides', hero), slides = $$('.slide', hero), dots = $('.dots', hero), i = 0, timer;
      if (slides.length < 2) return;
      dots.innerHTML = slides.map(function (_, n) { return '<button aria-label="اسلاید ' + faDigits(n + 1) + '"></button>'; }).join('');
      var go = function (n) {
        i = (n + slides.length) % slides.length;
        track.style.transform = 'translateX(' + (i * 100) + '%)'; /* RTL: positive moves forward */
        $$('button', dots).forEach(function (d, k) { d.classList.toggle('active', k === i); });
      };
      var auto = function () { clearInterval(timer); timer = setInterval(function () { go(i + 1); }, 5000); };
      $$('button', dots).forEach(function (d, k) { d.addEventListener('click', function () { go(k); auto(); }); });
      var prev = $('.arrow.prev', hero), next = $('.arrow.next', hero);
      prev && prev.addEventListener('click', function () { go(i - 1); auto(); });
      next && next.addEventListener('click', function () { go(i + 1); auto(); });
      var x0 = null;
      hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
      hero.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) go(i + (dx > 0 ? 1 : -1)); x0 = null; auto(); });
      go(0); auto();
    });
  }

  /* ---------- single product ---------- */
  function initGallery() {
    var g = $('.gallery');
    if (!g) return;
    var main = $('.main img', g);
    $$('.thumbs button', g).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('.thumbs button', g).forEach(function (x) { x.classList.remove('active'); });
        b.classList.add('active');
        main.src = b.getAttribute('data-full');
      });
    });
    var box = $('.main', g);
    box.addEventListener('mousemove', function (e) {
      var r = box.getBoundingClientRect();
      main.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%';
      main.style.transform = 'scale(1.8)';
    });
    box.addEventListener('mouseleave', function () { main.style.transform = ''; });
  }

  function initTabs() {
    $$('[data-tabs]').forEach(function (wrap) {
      var btns = $$('.tabs-nav button', wrap), panels = $$('.tab-panel', wrap);
      btns.forEach(function (b, k) {
        b.addEventListener('click', function () {
          btns.forEach(function (x, j) { x.classList.toggle('active', j === k); x.setAttribute('aria-selected', j === k); });
          panels.forEach(function (p, j) { p.classList.toggle('active', j === k); });
        });
      });
    });
  }

  /* ---------- shop toolbar ---------- */
  function initShopTools() {
    var list = $('#shop-products');
    if (!list) return;
    var sort = $('[data-sort]'), only = $('[data-instock]');
    var apply = function () {
      var items = $$('.pc', list);
      var mode = sort ? sort.value : 'default';
      items.sort(function (a, b) {
        var pa = +a.dataset.price, pb = +b.dataset.price;
        if (mode === 'price-asc') return pa - pb;
        if (mode === 'price-desc') return pb - pa;
        if (mode === 'date') return +b.dataset.date - +a.dataset.date;
        return +a.dataset.order - +b.dataset.order;
      }).forEach(function (el) { list.appendChild(el); });
      items.forEach(function (el) { el.hidden = only && only.checked && el.dataset.stock === '0'; });
      var n = items.filter(function (el) { return !el.hidden; }).length;
      var c = $('#shop-count'); if (c) c.textContent = 'نمایش ' + faDigits(n) + ' محصول';
    };
    sort && sort.addEventListener('change', apply);
    only && only.addEventListener('change', apply);
    apply();
  }

  /* ---------- blog filter ---------- */
  function initBlogFilter() {
    var bar = $('[data-blog-filter]');
    if (!bar) return;
    $$('button', bar).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('button', bar).forEach(function (x) { x.classList.toggle('active', x === b); });
        var cat = b.getAttribute('data-cat');
        $$('[data-cats]').forEach(function (c) { c.hidden = cat !== 'all' && c.getAttribute('data-cats').split('|').indexOf(cat) < 0; });
      });
    });
  }

  /* ---------- reveal on scroll ---------- */
  function initReveal() {
    var els = $$('.reveal');
    if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('in'); }); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px' });
    els.forEach(function (e) { io.observe(e); });
  }

  /* ---------- global click delegation ---------- */
  document.addEventListener('click', function (e) {
    var gp = e.target.closest('[data-gift-pick]');
    if (gp) {
      var gid = +gp.getAttribute('data-gift-pick'), cart = getCart().filter(function (l) { return (CONFIG.gift.ids || []).indexOf(l.id) < 0; });
      cart.push({ key: lineKey(gid, ''), id: gid, qty: 1, variant: '' });
      setCart(cart); renderCheckoutSummary(); renderCartPage(); toast('هدیه به سفارش اضافه شد');
      return;
    }
    var mo = e.target.closest('[data-modal-open]');
    if (mo) { var m = document.getElementById(mo.getAttribute('data-modal-open')); if (m) { m.classList.add('open'); document.documentElement.style.overflow = 'hidden'; } return; }
    if (e.target.closest('[data-modal-close]') || e.target.matches('[data-modal]')) { $$('[data-modal].open').forEach(function (m) { m.classList.remove('open'); }); document.documentElement.style.overflow = ''; return; }
    var t = e.target.closest('[data-open],[data-close],[data-add],[data-remove],[data-line-qty],[data-qty-step],[data-wish],[data-swatch],[data-auth-tab],[data-star],[data-coupon],[data-promo-close],[data-auth-set],[data-badge-min],[data-logout]');
    if (!t) return;

    if (t.hasAttribute('data-auth-set')) { setAuth(t.getAttribute('data-auth-set')); toast(t.getAttribute('data-auth-set') === 'in' ? 'نمایش در حالت «وارد شده»' : 'نمایش در حالت «مهمان»'); }
    else if (t.hasAttribute('data-badge-min')) {
      var badge = t.closest('.auth-badge'), min = !badge.classList.contains('min');
      badge.classList.toggle('min', min); store('lmz_badge_min', min); t.textContent = min ? '⇆' : '−';
    }
    else if (t.hasAttribute('data-logout')) { e.preventDefault(); setAuth('out'); toast('از حساب کاربری خارج شدید'); if (!/my-account/.test(location.pathname)) location.href = 'my-account.html'; }
    else if (t.hasAttribute('data-open')) { e.preventDefault(); openPanel(t.getAttribute('data-open')); }
    else if (t.hasAttribute('data-close')) { e.preventDefault(); closePanels(); }
    else if (t.hasAttribute('data-add')) {
      e.preventDefault();
      var id = +t.getAttribute('data-add'), form = t.closest('form'), qty = 1, variant = '';
      if (form) {
        var q = $('input[name=quantity]', form); if (q) qty = Math.max(1, +q.value || 1);
        var sw = $('.swatches', form);
        if (sw) {
          var act = $('button.active', sw);
          if (!act) { toast('لطفا رنگ را انتخاب کنید'); return; }
          variant = act.getAttribute('data-swatch');
        }
        if (form.hasAttribute('data-grouped')) {
          var added = 0;
          $$('input[data-child]', form).forEach(function (inp) { var n = +inp.value; if (n > 0) { addToCart(+inp.getAttribute('data-child'), n, ''); added++; } });
          if (!added) toast('تعداد حداقل یک محصول را انتخاب کنید');
          return;
        }
      }
      addToCart(id, qty, variant);
    }
    else if (t.hasAttribute('data-remove')) {
      var key = t.getAttribute('data-remove');
      setCart(getCart().filter(function (l) { return l.key !== key; }));
      renderMiniCart(); renderCartPage(); renderCheckoutSummary();
    }
    else if (t.hasAttribute('data-line-qty')) {
      var k = t.getAttribute('data-line-qty'), step = +t.getAttribute('data-step'), cart = getCart();
      cart.forEach(function (l) { if (l.key === k) l.qty = Math.max(1, l.qty + step); });
      setCart(cart); renderCartPage(); renderMiniCart();
    }
    else if (t.hasAttribute('data-qty-step')) {
      var input = $('input', t.closest('.qty')), min = +input.min || 0;
      input.value = Math.max(min, (+input.value || 0) + +t.getAttribute('data-qty-step'));
    }
    else if (t.hasAttribute('data-wish')) {
      e.preventDefault();
      var wid = +t.getAttribute('data-wish'), w = getWish(), at = w.indexOf(wid);
      if (at > -1) { w.splice(at, 1); toast('از علاقه‌مندی‌ها حذف شد'); } else { w.push(wid); toast('به علاقه‌مندی‌ها اضافه شد'); }
      store('lmz_wish', w); syncWishButtons();
    }
    else if (t.hasAttribute('data-swatch')) {
      $$('button', t.parentNode).forEach(function (x) { x.classList.toggle('active', x === t); x.setAttribute('aria-pressed', x === t); });
      var lbl = $('[data-swatch-label]'); if (lbl) lbl.textContent = t.getAttribute('data-swatch');
    }
    else if (t.hasAttribute('data-auth-tab')) {
      var which = t.getAttribute('data-auth-tab');
      $$('[data-auth-tab]').forEach(function (x) { x.classList.toggle('active', x === t); });
      $$('[data-auth-form]').forEach(function (f) { f.hidden = f.getAttribute('data-auth-form') !== which; });
    }
    else if (t.hasAttribute('data-star')) {
      var v = +t.getAttribute('data-star');
      $$('[data-star]', t.parentNode).forEach(function (s) { s.classList.toggle('on', +s.getAttribute('data-star') <= v); });
    }
    else if (t.hasAttribute('data-coupon')) { toast('کد تخفیف معتبر نیست'); }
    else if (t.hasAttribute('data-promo-close')) { t.closest('.promo-bar').hidden = true; try { sessionStorage.setItem('lmz_promo_closed', '1'); } catch (er) {} }
  });

  /* ---------- form validation: Persian messages in the theme's style ---------- */
  function fieldMessage(el) {
    var v = el.validity;
    if (v.valueMissing) return el.type === 'checkbox' ? 'برای ادامه، این گزینه را تأیید کنید.' : (el.tagName === 'SELECT' ? 'یک گزینه را انتخاب کنید.' : 'این بخش را تکمیل کنید.');
    if (v.typeMismatch && el.type === 'email') return 'نشانی ایمیل معتبر نیست؛ مثلا name@example.com';
    if (v.tooShort) return 'دست‌کم ' + faDigits(el.minLength) + ' نویسه وارد کنید.';
    if (v.patternMismatch) return el.getAttribute('data-msg') || 'قالب این بخش درست نیست.';
    if (v.rangeUnderflow || v.rangeOverflow) return 'عدد واردشده در بازه مجاز نیست.';
    return 'مقدار این بخش معتبر نیست.';
  }
  function clearError(el) {
    var wrap = el.closest('.field, .check') || el.parentNode;
    wrap.classList.remove('has-err');
    var m = $('.err-msg', wrap); if (m) m.remove();
    el.removeAttribute('aria-invalid');
  }
  function validateForm(f) {
    var bad = [];
    $$('input, select, textarea', f).forEach(function (el) {
      if (el.disabled || el.type === 'hidden') return;
      clearError(el);
      if (!el.checkValidity()) {
        bad.push(el);
        var wrap = el.closest('.field, .check') || el.parentNode;
        wrap.classList.add('has-err');
        el.setAttribute('aria-invalid', 'true');
        wrap.insertAdjacentHTML('beforeend', '<small class="err-msg" role="alert">' + fieldMessage(el) + '</small>');
      }
    });
    if (bad.length) {
      bad[0].focus({ preventScroll: true });
      bad[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      toast(bad.length > 1 ? faDigits(bad.length) + ' بخش نیاز به بررسی دارد' : 'لطفا بخش مشخص‌شده را بررسی کنید');
      return false;
    }
    return true;
  }
  document.addEventListener('input', function (e) { if (e.target.matches('[aria-invalid]') && e.target.checkValidity()) clearError(e.target); });
  document.addEventListener('change', function (e) { if (e.target.matches('[aria-invalid]') && e.target.checkValidity()) clearError(e.target); });

  /* forms that only demo behaviour in the static preview */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.matches('[data-search-form]')) { e.preventDefault(); runSearch($('input', f).value); return; }
    if (f.matches('[data-login]')) {
      e.preventDefault();
      if (!validateForm(f)) return;
      setAuth('in'); toast('وارد شدید (پیش‌نمایش)'); window.scrollTo(0, 0);
      return;
    }
    if (f.matches('[data-demo-form]')) {
      e.preventDefault();
      if (!validateForm(f)) return;
      var out = $('[data-demo-result]', f.parentNode) || $('[data-demo-result]');
      if (out) { out.hidden = false; out.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
      toast(f.getAttribute('data-demo-form') || 'ارسال شد');
    }
  });

  document.addEventListener('input', function (e) {
    if (e.target.matches('#search-input')) runSearch(e.target.value);
  });

  /* ---------- sticky header ---------- */
  var header = $('.site-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-stuck', window.scrollY > 10); };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  }
  try { if (sessionStorage.getItem('lmz_promo_closed')) { var pb = $('.promo-bar'); if (pb) pb.hidden = true; } } catch (e) {}


  /* ---------- announcement countdown (sample promo) ---------- */
  function initCountdown() {
    var el = $('[data-countdown]');
    if (!el) return;
    var end = new Date(el.getAttribute('data-countdown')).getTime();
    var p2 = function (n) { return faDigits(String(n).padStart(2, '0')); };
    var tick = function () {
      var d = Math.max(0, end - Date.now());
      var dd = Math.floor(d / 864e5), hh = Math.floor(d / 36e5) % 24, mm = Math.floor(d / 6e4) % 60, ss = Math.floor(d / 1e3) % 60;
      el.textContent = d ? 'پایان تا ' + faDigits(dd) + ' روز ' + p2(hh) + ':' + p2(mm) + ':' + p2(ss) : 'جشنواره به پایان رسید';
    };
    tick(); setInterval(tick, 1000);
  }

  /* ---------- mega menu: tap to open on touch screens ---------- */
  function initMega() {
    $$('.has-mega > a').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var li = a.parentNode;
        if (window.matchMedia('(hover: none)').matches && !li.classList.contains('open')) { e.preventDefault(); li.classList.add('open'); }
      });
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.has-mega')) $$('.has-mega.open').forEach(function (li) { li.classList.remove('open'); }); });
  }

  /* ---------- home: colour tabs for the desk pad size band ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-band]');
    if (!b) return;
    var key = b.getAttribute('data-band');
    $$('[data-band]').forEach(function (x) { x.classList.toggle('active', x === b); x.setAttribute('aria-pressed', x === b); });
    $$('[data-band-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-band-panel') !== key; });
  });

  /* ---------- table of contents: highlight the section in view ---------- */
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


  /* ---------- Yalda page: countdown boxes, Hafez fortune, copy coupon ---------- */
  function initYalda() {
    var box = $('[data-countdown-boxes]');
    if (box) {
      var end = new Date(box.getAttribute('data-countdown-boxes')).getTime();
      var put = function (k, v) { var el = $('[data-cd="' + k + '"]', box); if (el) el.textContent = v; };
      var p2 = function (n) { return faDigits(String(n).padStart(2, '0')); };
      var tick = function () {
        var d = Math.max(0, end - Date.now());
        put('d', faDigits(Math.floor(d / 864e5))); put('h', p2(Math.floor(d / 36e5) % 24));
        put('m', p2(Math.floor(d / 6e4) % 60)); put('s', p2(Math.floor(d / 1e3) % 60));
      };
      tick(); setInterval(tick, 1000);
    }
  }
  var lastFal = -1;
  document.addEventListener('click', function (e) {
    var f = e.target.closest('[data-fal]');
    if (f) {
      var list = JSON.parse(f.getAttribute('data-fal')), i;
      do { i = Math.floor(Math.random() * list.length); } while (list.length > 1 && i === lastFal);
      lastFal = i;
      var card = $('[data-fal-card]'), v = list[i];
      $('[data-fal-a]', card).textContent = v.a; $('[data-fal-b]', card).textContent = v.b;
      $('[data-fal-t]', card).textContent = v.t; $('[data-fal-n]', card).textContent = v.n;
      $('[data-fal-u]', card).setAttribute('href', v.u);
      card.hidden = false; card.style.animation = 'none'; void card.offsetWidth; card.style.animation = '';
      f.textContent = 'یک فال دیگر';
      return;
    }
    var c = e.target.closest('[data-copy]');
    if (c) {
      var code = c.getAttribute('data-copy');
      var done = function () { c.classList.add('copied'); var sm = $('small', c); if (sm) sm.textContent = 'کپی شد'; toast('کد ' + code + ' کپی شد'); };
      if (navigator.clipboard) navigator.clipboard.writeText(code).then(done, done); else done();
    }
  });


  /* ---------- home: multi-buy tiers (quantity tabs reprice every card) ---------- */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tier]');
    if (!t) return;
    var q = t.getAttribute('data-tier');
    $$('[data-tier]').forEach(function (b) { b.classList.toggle('active', b === t); b.setAttribute('aria-pressed', b === t); });
    $$('[data-tiers]').forEach(function (card) {
      var d = JSON.parse(card.getAttribute('data-tiers'))[q];
      if (!d) return;
      $('[data-t-sub]', card).textContent = d.sub;
      $('[data-t-now]', card).textContent = d.now;
      $('[data-t-reg]', card).textContent = d.reg;
      $('[data-t-pct]', card).textContent = d.pct;
    });
  });

  /* ---------- horizontal sliders: arrows appear only when there is more to scroll,
     progress line underneath shows (and sets) the position ---------- */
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
          thumb.style.transform = 'translateX(' + (frac * (1 - ratio) * bar.clientWidth) + 'px)'; /* track runs left to right */
        }
      };
      [prev, next].forEach(function (b) {
        if (!b) return;
        b.addEventListener('click', function () {
          var card = $('li', track), step = card ? card.getBoundingClientRect().width + gap() : track.clientWidth * 0.8;
          track.scrollBy({ left: +b.getAttribute('data-dir') * step, behavior: 'smooth' }); /* next (+1) scrolls right */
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

  /* small API for page-specific scripts (e.g. pdp.js) */
  window.LMZ = { addToCart: addToCart, money: money, fa: faDigits, toast: toast, openPanel: openPanel, closePanels: closePanels };

  $$('form').forEach(function (f) { f.noValidate = true; });
  mountAuthBadge();
  applyAuth();
  initCountdown();
  initMega();
  initToc();
  initYalda();
  initSliders();
  initPromo();
  updateCount();
  syncWishButtons();
  initHero();
  initGallery();
  initTabs();
  initShopTools();
  initBlogFilter();
  initReveal();
  renderCartPage();
  renderCheckoutSummary();
  renderWishlistPage();
})();
