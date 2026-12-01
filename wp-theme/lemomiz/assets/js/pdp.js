/* Product page behaviour (warm theme). Loaded only on product-*.html.
   Depends on catalog.js (window.LMZ_PRODUCTS) and lemomiz.js (window.LMZ). */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var CAT = window.LMZ_PRODUCTS || {};
  var L = window.LMZ;
  var CFG = window.LMZ_CONFIG || {};
  var PARTS = CFG.instParts || 4;
  /* struck-through price: number only, placed before the sale price (right side in RTL) */
  var oldP = function (n) { return '<del aria-label="قیمت قبل">' + L.money(n).replace(' تومان', '') + '</del>'; };
  var store = function (k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } };

  /* ---------- gallery ---------- */
  var g = $('[data-gallery]'), track, slides, thumbs, dots, cur = 0;
  function go(i) {
    if (!g) return;
    cur = (i + slides.length) % slides.length;
    track.style.transform = 'translateX(' + (cur * 100) + '%)'; /* RTL: positive = forward */
    thumbs.forEach(function (t, k) { t.classList.toggle('active', k === cur); });
    dots.forEach(function (d, k) { d.classList.toggle('on', k === cur); });
    var at = thumbs[cur]; if (at) at.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    slides.forEach(function (s, k) {
      var v = $('video', s); if (!v) return;
      if (k === cur) { v.preload = 'auto'; v.play().catch(function () {}); } else v.pause();
    });
  }
  function initGallery() {
    if (!g) return;
    track = $('.pg-track', g); slides = $$('.pg-slide', g); thumbs = $$('.pg-thumbs button', g); dots = $$('.pg-dots span', g);
    thumbs.forEach(function (t) { t.addEventListener('click', function () { go(+t.getAttribute('data-slide')); }); });
    $$('[data-pg]', g).forEach(function (b) { b.addEventListener('click', function () { go(cur + +b.getAttribute('data-pg')); }); });
    var x0 = null, stage = $('.pg-stage', g);
    stage.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    stage.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) go(cur + (dx > 0 ? 1 : -1)); x0 = null; });
    stage.setAttribute('tabindex', '0');
    stage.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') go(cur + 1); if (e.key === 'ArrowRight') go(cur - 1); });
    go(0);
  }
  function rebuildGallery(p) {
    if (!g || !p.imgs || !p.imgs.length) return;
    var video = $('.pg-slide[data-video]', g);
    var vhtml = video ? video.outerHTML : '';
    var html = p.imgs.map(function (src, i) { return '<div class="pg-slide"><img src="' + src + '" alt=""' + (i ? ' loading="lazy"' : '') + '></div>'; });
    if (vhtml) html.splice(1, 0, vhtml);
    track.innerHTML = html.join('');
    var th = p.thumbs.map(function (src, i) { return '<button type="button" data-slide="' + i + '"><img src="' + src + '" alt=""></button>'; });
    setTimeout(fitThumbs, 50);
    if (vhtml) th.splice(1, 0, '<button type="button" data-slide="1" aria-label="ویدیو"><img src="' + p.thumbs[0] + '" alt=""><span class="play"><svg viewBox="0 0 24 24"><path d="M7 4v16l13-8z" fill="currentColor"/></svg></span></button>');
    $('.pg-thumbs', g).innerHTML = th.map(function (b, i) { return b.replace(/data-slide="\d+"/, 'data-slide="' + i + '"'); }).join('');
    $('.pg-dots', g).innerHTML = th.map(function () { return '<span></span>'; }).join('');
    slides = $$('.pg-slide', g); thumbs = $$('.pg-thumbs button', g); dots = $$('.pg-dots span', g);
    thumbs.forEach(function (t) { t.addEventListener('click', function () { go(+t.getAttribute('data-slide')); }); });
    go(0);
  }

  /* lightbox */
  var lb = $('[data-lb]');
  function openLb(src) { if (!lb) return; $('img', lb).src = src; lb.classList.add('open'); document.documentElement.style.overflow = 'hidden'; }
  function closeLb() { if (!lb) return; lb.classList.remove('open'); document.documentElement.style.overflow = ''; }

  /* ---------- options: switch to a sibling product in place ---------- */
  var ps = $('.ps');
  function priceHtml(p) {
    if (p.reg > p.price) {
      var pct = Math.round((p.reg - p.price) / p.reg * 100);
      return (CFG.wp ? (CFG.saleLine ? '<div class="sale-line">' + CFG.saleLine + '</div>' : '') : '<div class="sale-line">جشنواره یلدا · تا پایان ۳۰ آذر</div>') + '<div class="price-row">' + oldP(p.reg) + '<span class="now">' + L.money(p.price) +
        '</span><span class="save-badge">' + L.money(p.reg - p.price).replace(' تومان', '') + ' تومان صرفه‌جویی</span><span class="pct">(' + L.fa(pct) + '٪ تخفیف)</span></div>';
    }
    return '<div class="price-row"><span class="now regular">' + L.money(p.price) + '</span></div>';
  }
  function switchTo(id, btn) {
    var p = CAT[id];
    if (!p || !ps) return;
    ps.setAttribute('data-pid', id);
    $('[data-price-wrap]', ps).innerHTML = priceHtml(p);
    var atc = $('[data-atc]', ps);
    atc.setAttribute('data-atc', id);
    if (p.inStock) {
      atc.disabled = false; atc.removeAttribute('data-notify');
      refreshQty(p);
    } else {
      atc.setAttribute('data-notify', ''); atc.innerHTML = 'اطلاع از موجود شدن';
    }
    var qc = $('.qty-cards', ps); if (qc) { qc.hidden = !p.inStock || p.tier === 0; var qt = qc.previousElementSibling; if (qt) qt.hidden = qc.hidden; }
    var pn = $('[data-pname]', ps); if (pn && !document.body.getAttribute('data-grouped')) pn.textContent = p.name;
    $$('[data-inst]', ps).forEach(function (s) { s.textContent = L.money(p.price / PARTS); });
    var note = $('.atc-note', ps); if (note) note.hidden = !(p.reg > p.price && p.inStock);
    var sp = $('[data-sticky-price]');
    if (sp) sp.innerHTML = p.reg > p.price ? oldP(p.reg) + ' <span class="now">' + L.money(p.price) + '</span>' : L.money(p.price);
    var sb = $('[data-sticky] b'); if (sb) sb.textContent = p.name;
    var si = $('[data-sticky] img'); if (si && p.thumbs[0]) si.src = p.thumbs[0];
    /* grouped products pick a child without leaving the page */
    var isChild = btn && btn.closest('.sizes') && document.body.getAttribute('data-grouped');
    if (!isChild) {
      rebuildGallery(p);
      var vn = $('[data-variant-name]', ps);
      if (vn) {
        var c = $('.colors .active', ps), z = $('.sizes .active .nm', ps);
        vn.textContent = [c && c.textContent.replace(' (ناموجود)', '').trim(), z && z.textContent].filter(Boolean).join(' · ');
      }
      var lbl = $('[data-color-label]', ps), ac = $('.colors .active, .fmts .active', ps);
      if (lbl && ac) lbl.textContent = ($('.bar', ac) || ac).textContent.replace(' (ناموجود)', '').trim();
      var sl = $('[data-size-label]', ps), sc = $('.szcs .active', ps);
      if (sl && sc) sl.textContent = sc.getAttribute('data-size-text');
      document.title = p.name + ' | لمومیز';
      try { history.replaceState(null, '', p.url); } catch (e) {}
    }
  }
  var FAMILY = null;
  try { FAMILY = ps && ps.getAttribute('data-family') ? JSON.parse(ps.getAttribute('data-family')) : null; } catch (e) {}
  function resolveSibling() {
    /* colour × size family: keep the other choice when one changes */
    if (!FAMILY) return null;
    var c = $('[data-ck].active', ps), z = $('[data-sk].active', ps);
    if (!c || !z) return null;
    var ck = c.getAttribute('data-ck');
    /* refresh size cards for the chosen colour (price, photo, stock) */
    $$('[data-sk]', ps).forEach(function (card) {
      var id = FAMILY[ck + '|' + card.getAttribute('data-sk')], q = CAT[id];
      if (!q) return;
      card.setAttribute('data-go', id);
      card.classList.toggle('oos', !q.inStock);
      var im = $('img', card); if (im && q.thumbs[0]) im.src = q.thumbs[0];
      var pr = $('.pr', card);
      if (pr) pr.innerHTML = (q.reg > q.price ? oldP(q.reg) + '<b>' + L.money(q.price) + '</b>' : '<b class="regular">' + L.money(q.price) + '</b>') + (q.inStock ? '' : '<small>ناموجود</small>');
    });
    /* colour tiles point at the same size in the other colour */
    $$('[data-ck]', ps).forEach(function (tile) {
      var id = FAMILY[tile.getAttribute('data-ck') + '|' + z.getAttribute('data-sk')], q = CAT[id];
      if (!q) return;
      tile.setAttribute('data-go', id);
      tile.classList.toggle('oos', !q.inStock);
      var tag = $('.fmt-oos', tile);
      if (tile.classList.contains('fmt')) {
        if (!q.inStock && !tag) tile.insertAdjacentHTML('beforeend', '<span class="fmt-oos">ناموجود</span>');
        if (q.inStock && tag) tag.remove();
      } else {
        tile.lastChild.textContent = tile.lastChild.textContent.replace(' (ناموجود)', '') + (q.inStock ? '' : ' (ناموجود)');
      }
    });
    return FAMILY[ck + '|' + z.getAttribute('data-sk')];
  }


  /* ---------- quantity cards (sample multi-buy pricing, same tiers as the home page) ---------- */
  var QTY = { 1: null, 2: 0.15, 4: 0.36, 10: 0.53 };
  var k = function (n) { return Math.round(n / 1000) * 1000; };
  function tierPct(n) { /* WordPress: Customizer tiers, highest tier not above n */
    var pct = 0;
    Object.keys(CFG.tiers || {}).forEach(function (q) { if (n >= +q) pct = +CFG.tiers[q]; });
    return pct;
  }
  function qtyTotals(p, n) {
    if (CFG.wp) {
      var pct = p.tier === 0 ? 0 : tierPct(n);
      var t = pct ? k(p.reg * (1 - pct / 100)) * n : p.price * n;
      return { total: Math.min(t, p.price * n), old: p.reg * n };
    }
    var d = QTY[n];
    var total = d === null || d === undefined ? p.price * n : k(p.reg * n * (1 - d));
    return { total: total, old: p.reg * n };
  }
  function currentQty() { var a = ps && $('[data-qty-pick].active', ps); return a ? +a.getAttribute('data-qty-pick') : 1; }
  function refreshQty(p) {
    p = p || CAT[ps.getAttribute('data-pid')];
    if (!p) return;
    $$('[data-qty-pick]', ps).forEach(function (card) {
      var n = +card.getAttribute('data-qty-pick'), t = qtyTotals(p, n), save = t.old - t.total;
      var b = $('.save-badge', card);
      if (save > 0) {
        var txt = L.money(save).replace(' تومان', '') + ' صرفه‌جویی';
        if (b) b.textContent = txt; else card.insertAdjacentHTML('afterbegin', '<span class="save-badge">' + txt + '</span>');
      } else if (b) b.remove();
      var sm = $('small', card); if (sm) sm.textContent = n > 1 ? 'هر عدد ' + L.money(k(t.total / n)).replace(' تومان', '') : 'تک';
    });
    var n = currentQty(), t = qtyTotals(p, n), atc = $('[data-atc]', ps);
    if (!atc || atc.hasAttribute('data-notify')) return;
    atc.setAttribute('data-qty-n', n);
    atc.innerHTML = 'افزودن به سبد خرید<span class="atc-sep" aria-hidden="true"></span>' + (t.old > t.total ? oldP(t.old) + ' ' : '') + '<span data-atc-price>' + L.money(t.total) + '</span>';
    $$('[data-inst]', ps).forEach(function (s) { s.textContent = L.money(t.total / PARTS); });
  }

  /* ---------- thumbnails: as tall as the main image, fade at the end when there are more ---------- */
  function fitThumbs() {
    var col = $('.pg-thumbs'), stage = $('.pg-stage');
    if (!col || !stage) return;
    col.style.maxHeight = stage.offsetHeight + 'px';
    var more = col.scrollHeight - col.clientHeight - col.scrollTop > 4;
    col.classList.toggle('fade-end', more);
  }

  /* ---------- sticky bar ---------- */
  function initSticky() {
    var bar = $('[data-sticky]'), atc = ps && $('[data-atc]', ps);
    if (!bar || !atc || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(function (en) {
      var show = !en[0].isIntersecting && en[0].boundingClientRect.top < 0;
      bar.classList.toggle('show', show); bar.setAttribute('aria-hidden', !show);
      document.body.classList.toggle('has-sticky', show);
    }).observe(atc);
  }

  /* ---------- reviews ---------- */
  var rvFilter = 'all';
  function applyReviews(showAll) {
    var list = $('.rv-list'); if (!list) return;
    var sort = ($('[data-rv-sort]') || {}).value || 'new';
    var items = $$('.rv', list);
    items.sort(function (a, b) {
      if (sort === 'helpful') return b.dataset.helpful - a.dataset.helpful;
      if (sort === 'high') return b.dataset.stars - a.dataset.stars;
      if (sort === 'low') return a.dataset.stars - b.dataset.stars;
      return a.dataset.order - b.dataset.order;
    }).forEach(function (el) { list.appendChild(el); });
    var shown = 0, limit = showAll ? 999 : 5;
    items.forEach(function (el) {
      var ok = rvFilter === 'all' || (rvFilter === 'photos' ? !!$('.pics', el) : el.dataset.stars === rvFilter);
      el.hidden = !ok || shown >= limit;
      if (ok && !el.hidden) shown++;
    });
    var more = $('.rv-more'); if (more) more.hidden = showAll || items.filter(function (el) { return el.hidden && (rvFilter === 'all' || (rvFilter === 'photos' ? !!$('.pics', el) : el.dataset.stars === rvFilter)); }).length === 0;
  }

  /* ---------- rails ---------- */
  function scrollRail(id, dir) {
    var r = document.getElementById(id); if (!r) return;
    r.scrollBy({ left: dir * r.clientWidth * 0.8 * -1, behavior: 'smooth' }); /* RTL: next = scroll left */
  }

  /* ---------- offer popup (sample promo) ---------- */
  var offer = $('[data-offer]');
  function openOffer() { if (!offer || store('lmz_offer_seen')) return; offer.classList.add('open'); store('lmz_offer_seen', '1'); }
  function closeOffer() { if (offer) offer.classList.remove('open'); }

  var hdr = $('.hdr');
  if (hdr) window.addEventListener('scroll', function () { hdr.classList.toggle('is-stuck', window.scrollY > 8); }, { passive: true });

  /* ---------- clicks ---------- */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-qty-pick],[data-go],[data-pick-color],[data-q],[data-atc],[data-atc-proxy],[data-pg-zoom],[data-lightbox],[data-lb-close],[data-rv-filter],[data-rv-more],[data-rv-write],[data-helpful],[data-rail],[data-offer-close],[data-share]');
    if (!t) { if (lb && e.target === lb) closeLb(); if (offer && e.target === offer) closeOffer(); return; }
    if (t.hasAttribute('data-qty-pick')) {
      $$('[data-qty-pick]', ps).forEach(function (b) { b.classList.toggle('active', b === t); b.setAttribute('aria-pressed', b === t); });
      refreshQty();
      return;
    }
    if (t.hasAttribute('data-go')) {
      var group = t.parentNode;
      $$('[data-go]', group).forEach(function (b) { b.classList.toggle('active', b === t); b.setAttribute('aria-pressed', b === t); });
      switchTo(resolveSibling() || +t.getAttribute('data-go'), t);
    } else if (t.hasAttribute('data-pick-color')) {
      $$('[data-pick-color]', t.parentNode).forEach(function (b) { b.classList.toggle('active', b === t); b.setAttribute('aria-pressed', b === t); });
      var lbl = $('[data-color-label]'); if (lbl) lbl.textContent = t.getAttribute('data-pick-color');
    } else if (t.hasAttribute('data-q')) {
      var q = $('[data-qty]'); q.value = Math.max(1, (+q.value || 1) + +t.getAttribute('data-q'));
    } else if (t.hasAttribute('data-atc')) {
      if (t.hasAttribute('data-notify')) { L.toast(CFG.wp ? 'این محصول فعلا ناموجود است؛ برای سفارش با پشتیبانی در تماس باشید' : 'وقتی موجود شد بهت خبر می‌دیم (نمونه)'); return; }
      var need = $('[data-color-required]');
      var variant = '';
      if (need) {
        var act = $('.active', need);
        if (!act) { L.toast('لطفا رنگ را انتخاب کنید'); need.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
        variant = act.getAttribute('data-pick-color');
      } else {
        var col = $('.colors .active'); variant = '';
        if (col && !CAT[t.getAttribute('data-atc')]) variant = col.textContent.trim();
      }
      L.addToCart(+t.getAttribute('data-atc'), Math.max(1, +t.getAttribute('data-qty-n') || +(($('[data-qty]') || {}).value) || 1), variant);
    } else if (t.hasAttribute('data-atc-proxy')) {
      var main = ps && ($('[data-atc]', ps) || $('.single_add_to_cart_button', ps)); if (main) { main.scrollIntoView({ behavior: 'smooth', block: 'center' }); if (main.hasAttribute('data-atc')) main.click(); }
    } else if (t.hasAttribute('data-pg-zoom')) {
      var img = $('.pg-slide:nth-child(' + (cur + 1) + ') img', g) || $('.pg-slide img', g); if (img) openLb(img.src);
    } else if (t.hasAttribute('data-lightbox')) {
      openLb(t.getAttribute('data-lightbox'));
    } else if (t.hasAttribute('data-lb-close')) { closeLb(); }
    else if (t.hasAttribute('data-rv-filter')) {
      rvFilter = t.getAttribute('data-rv-filter');
      $$('.rv-chips [data-rv-filter]').forEach(function (c) { c.classList.toggle('active', c.getAttribute('data-rv-filter') === rvFilter); });
      applyReviews(false);
      if (t.closest('.rv-bars')) $('.rv-tools').scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else if (t.hasAttribute('data-rv-more')) { applyReviews(true); }
    else if (t.hasAttribute('data-rv-write')) {
      var f = $('#rv-form'); f.classList.toggle('open'); if (f.classList.contains('open')) $('textarea', f).focus();
    } else if (t.hasAttribute('data-helpful')) {
      if (t.classList.contains('voted')) return;
      var n = $('span', t); var v = +t.closest('.rv').dataset.helpful + 1; n.textContent = L.fa(v); t.classList.add('voted');
    } else if (t.hasAttribute('data-rail')) { scrollRail(t.getAttribute('data-rail'), +t.getAttribute('data-dir')); }
    else if (t.hasAttribute('data-offer-close')) { closeOffer(); }
    else if (t.hasAttribute('data-share')) {
      if (navigator.share) navigator.share({ title: document.title, url: location.href }).catch(function () {});
      else if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(function () { L.toast('لینک محصول کپی شد'); });
    }
  });
  document.addEventListener('change', function (e) { if (e.target.matches('[data-rv-sort]')) applyReviews(false); });
  document.addEventListener('submit', function (e) {
    if (e.target.matches('[data-offer-form]') && !CFG.wp) { e.preventDefault(); closeOffer(); L.toast('کد تخفیف برات پیامک شد (نمونه)'); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeLb(); closeOffer(); } });

  if (document.querySelector('.sizes') && /grouped|مجموعه/.test(($('[data-variant-name]') || {}).textContent || '')) document.body.setAttribute('data-grouped', '1');
  initGallery();
  fitThumbs();
  window.addEventListener('resize', fitThumbs);
  var tcol = $('.pg-thumbs'); if (tcol) tcol.addEventListener('scroll', fitThumbs, { passive: true });
  if (ps && $('[data-qty-pick]', ps)) refreshQty();
  initSticky();
  applyReviews(false);
  var wait = CFG.wp ? CFG.offerWait : 15;
  if (wait) setTimeout(openOffer, wait * 1000);
})();
