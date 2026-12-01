#!/usr/bin/env python3
"""Generate the static HTML rebuild of lemomiz.com.

Reads the JSON exported from the live site (build/data) and writes every page
into ../html. Run:  python3 -I build/build.py
The markup mirrors the WordPress template parts that the theme will use, so
each function here maps to one PHP template later.
"""
import datetime
import html
import json
import os
import re
from html.parser import HTMLParser

ROOT = os.path.dirname(os.path.abspath(__file__))
DATA = os.path.join(ROOT, 'data')
OUT = os.path.join(os.path.dirname(ROOT), 'html')
SITE = 'https://lemomiz.com'
UP = SITE + '/wp-content/uploads/'


def load(name):
    with open(os.path.join(DATA, name), encoding='utf-8') as f:
        return json.load(f)


PRODUCTS = load('products.json')
CATS = load('cats.json')
POSTS = load('posts.json')
PAGES = {p['slug']: p for p in load('pages.json')}
PBYID = {p['id']: p for p in PRODUCTS}
CBYSLUG = {c['slug']: c for c in CATS}

# ---------------------------------------------------------------- helpers
FA = str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹')


def fa(s):
    return str(s).translate(FA)


def money(n):
    n = int(round(float(n)))
    return fa(f'{n:,}'.replace(',', '.')) + ' تومان'


def esc(s):
    return html.escape(str(s), quote=True)


def g2j(gy, gm, gd):
    """Gregorian -> Jalali (standard arithmetic algorithm)."""
    g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334]
    gy2 = gy + 1 if gm > 2 else gy
    days = 355666 + (365 * gy) + ((gy2 + 3) // 4) - ((gy2 + 99) // 100) + ((gy2 + 399) // 400) + gd + g_d_m[gm - 1]
    jy = -1595 + (33 * (days // 12053))
    days %= 12053
    jy += 4 * (days // 1461)
    days %= 1461
    if days > 365:
        jy += (days - 1) // 365
        days = (days - 1) % 365
    if days < 186:
        jm, jd = 1 + days // 31, 1 + days % 31
    else:
        jm, jd = 7 + (days - 186) // 30, 1 + (days - 186) % 30
    return jy, jm, jd


def jdate(iso):
    d = datetime.date.fromisoformat(iso[:10])
    y, m, dd = g2j(d.year, d.month, d.day)
    return fa(f'{y}/{m:02d}/{dd:02d}')


def ptxt(s):
    return html.unescape(re.sub(r'<[^>]+>', '', s or '')).strip()


# ---------------------------------------------------------------- URL map
PAGE_FILES = {
    '': 'index.html', 'shop': 'shop.html', 'blog': 'blog.html', 'about-us': 'about.html',
    'contact_us': 'contact.html', 'bulk-purchase': 'bulk-purchase.html', 'terms': 'terms.html',
    'privacy_policy': 'privacy.html', 'cart': 'cart.html', 'checkout': 'checkout.html',
    'my-account': 'my-account.html', 'order-tracking': 'order-tracking.html',
    'account-security': 'account-security.html', 'wishlist': 'wishlist.html', 'yalda': 'yalda.html',
}
PROD_SLUGS = {p['slug'] for p in PRODUCTS}
POST_SLUGS = {p['slug'] for p in POSTS}


def local(url):
    """Rewrite a lemomiz.com URL to the matching static file."""
    if not url:
        return url
    m = re.match(r'^(?:https?://(?:www\.)?lemomiz\.com)?(/[^#?]*)?([#?].*)?$', url)
    if not m or (not url.startswith('/') and 'lemomiz.com' not in url):
        return url
    path, frag = (m.group(1) or '/'), (m.group(2) or '')
    if path.startswith('/wp-content/'):
        return SITE + path + frag
    parts = [x for x in path.strip('/').split('/') if x]
    target = None
    if not parts:
        target = 'index.html'
    elif parts[0] == 'shop' and len(parts) == 2 and parts[1] in PROD_SLUGS:
        target = f'product-{parts[1]}.html'
    elif parts[0] == 'category' and len(parts) >= 2 and parts[-1] in CBYSLUG:
        target = f'category-{parts[-1]}.html'
    elif parts[0] == 'blog' and len(parts) == 2 and parts[1] in POST_SLUGS:
        target = f'post-{parts[1]}.html'
    elif len(parts) == 1 and parts[0] in PAGE_FILES:
        target = PAGE_FILES[parts[0]]
    if target is None:
        return SITE + path + frag
    return target + (frag if frag.startswith('#') else '')


# ---------------------------------------------------------------- HTML cleaner
KEEP = {'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'a', 'strong', 'b', 'em', 'i', 'br', 'img',
        'figure', 'figcaption', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'hr', 'iframe', 'sup', 'sub',
        'video', 'source', 'mark', 'u', 'del', 'ins', 'code', 'pre', 'dl', 'dt', 'dd'}
DROP = {'script', 'style', 'noscript', 'svg', 'form', 'button', 'input', 'select', 'textarea', 'template', 'nav', 'head', 'title'}
VOID = {'br', 'img', 'hr', 'source'}


class Cleaner(HTMLParser):
    def __init__(self, demote_h1=True):
        super().__init__(convert_charrefs=True)
        self.out, self.skip, self.demote = [], 0, demote_h1

    def handle_starttag(self, tag, attrs):
        if tag in DROP:
            if tag not in VOID:
                self.skip += 1
            return
        if self.skip or tag not in KEEP:
            return
        a = dict(attrs)
        if tag == 'h1' and self.demote:
            tag = 'h2'
        keep = []
        if tag == 'a' and a.get('href'):
            href = local(a['href'])
            keep.append(('href', href))
            if href.startswith('http') and 'lemomiz.com' not in href:
                keep += [('target', '_blank'), ('rel', 'noopener')]
        if tag == 'img':
            src = a.get('data-lazy-src') or a.get('data-src') or a.get('src') or ''
            if not src or src.startswith('data:') or 'transparent.gif' in src:
                return
            keep += [('src', src), ('alt', a.get('alt', '')), ('loading', 'lazy')]
            for k in ('width', 'height'):
                if a.get(k, '').isdigit():
                    keep.append((k, a[k]))
        if tag == 'iframe':
            src = a.get('data-src') or a.get('src') or ''
            if not re.search(r'(youtube|aparat|vimeo)', src):
                self.skip += 1
                return
            keep += [('src', src), ('loading', 'lazy'), ('allowfullscreen', '')]
        if tag in ('h2', 'h3', 'h4') and a.get('id'):
            keep.append(('id', a['id']))
        if tag in ('td', 'th'):
            keep += [(k, a[k]) for k in ('colspan', 'rowspan') if a.get(k)]
        if tag in ('video', 'source'):
            keep += [(k, a[k]) for k in ('src', 'type', 'poster') if a.get(k)] + ([('controls', '')] if tag == 'video' else [])
        attr = ''.join(f' {k}="{esc(v)}"' if v != '' else f' {k}' for k, v in keep)
        self.out.append(f'<{tag}{attr}>')
        self._last = tag

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)

    def handle_endtag(self, tag):
        if tag in DROP and tag not in VOID:
            self.skip = max(0, self.skip - 1)
            return
        if self.skip or tag not in KEEP or tag in VOID:
            return
        if tag == 'h1' and self.demote:
            tag = 'h2'
        self.out.append(f'</{tag}>')

    def handle_data(self, data):
        if not self.skip:
            self.out.append(esc(data).replace('&#x27;', "'").replace('&quot;', '"'))


def clean(fragment, demote_h1=True):
    c = Cleaner(demote_h1)
    c.feed(fragment or '')
    c.close()
    s = ''.join(c.out)
    s = re.sub(r'\[/?[a-z_\-]+[^\]]*\]', '', s)                       # leftover shortcodes
    s = re.sub(r'\s+', ' ', s)
    for _ in range(3):
        s = re.sub(r'<(p|li|h[2-6]|strong|b|em|a|figure|blockquote)[^>]*>\s*(&nbsp;| )?\s*</\1>', '', s)
    s = re.sub(r'\s*(</?(?:p|h[1-6]|ul|ol|li|figure|table|tr|blockquote)[^>]*>)\s*', r'\1', s)
    s = re.sub(r'(<(?:/p|/h[1-6]|/ul|/ol|/figure|/table|/blockquote|br)>)', r'\1\n', s)
    return s.strip()


def extract_block(raw, marker):
    """Return the outer HTML of the element that carries `marker` (balanced <div>)."""
    i = raw.find(marker)
    if i < 0:
        return ''
    start = raw.rfind('<div', 0, i)
    depth, pos = 0, start
    for m in re.finditer(r'<(/?)div\b[^>]*>', raw[start:]):
        depth += -1 if m.group(1) else 1
        if depth == 0:
            return raw[start:start + m.end()]
    return raw[start:]


# ---------------------------------------------------------------- icons
def icon(name, cls=''):
    paths = {
        'search': '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'user': '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'bag': '<path d="M5 7h14l-1 14H6z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/>',
        'menu': '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'close': '<path d="M6 6l12 12M18 6 6 18"/>',
        'heart': '<path d="M12 20s-7-4.4-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.6-9 9-9 9z"/>',
        'arrow-r': '<path d="m9 6 6 6-6 6"/>',
        'arrow-l': '<path d="m15 6-6 6 6 6"/>',
        'mail': '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'clock': '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'pin': '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'phone': '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'instagram': '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/>',
        'linkedin': '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v7M8 7v.01M12 17v-7M12 13a3 3 0 0 1 6 0v4"/>',
        'pinterest': '<circle cx="12" cy="12" r="9"/><path d="M11 8.5c3-1 5 .5 5 2.8 0 2.4-1.7 4-3.6 3.5-1.1-.3-1.4-1.4-1.4-1.4L9.5 20"/>',
        'spotify': '<circle cx="12" cy="12" r="9"/><path d="M7.5 9.5c3-1 6.5-.7 9 .8M8 12.5c2.5-.7 5.3-.4 7.4.8M8.6 15.3c2-.5 4-.3 5.6.6"/>',
        'telegram': '<path d="m21 4-18 7 6 2 2 6 3-4 5 4z"/><path d="m9 13 9-6"/>',
        'youtube': '<rect x="2.5" y="6" width="19" height="12" rx="4"/><path d="m10 9.5 5 2.5-5 2.5z" fill="currentColor"/>',
        'share': '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.6M8.2 13.2l7.6 4.6"/>',
    }
    return (f'<svg class="{cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" '
            f'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{paths[name]}</svg>')


CLOVER = ('<svg class="clover" viewBox="0 0 40 40" aria-hidden="true"><g fill="#1cb04f">'
          '<circle cx="20" cy="11" r="8"/><circle cx="29" cy="20" r="8"/><circle cx="20" cy="29" r="8"/><circle cx="11" cy="20" r="8"/></g>'
          '<circle cx="20" cy="20" r="5" fill="#9ce76a"/></svg>')

SOCIAL = [
    ('instagram', 'اینستاگرام', 'https://www.instagram.com/lemomiz'),
    ('linkedin', 'لینکدین', 'https://www.linkedin.com/company/lemomiz'),
    ('pinterest', 'پینترست', 'https://www.pinterest.com/lemomiz/'),
    ('spotify', 'اسپاتیفای', 'https://open.spotify.com/user/31n7cbl3ij6ua4pbn2itucrmx7vu'),
    ('telegram', 'تلگرام', 'https://t.me/lemomiz'),
    ('youtube', 'یوتیوب', 'https://www.youtube.com/channel/UCH_R_ZA64K_cmPyM9BBItQg'),
]


def social_links():
    return '<div class="social">' + ''.join(
        f'<a href="{u}" target="_blank" rel="noopener" aria-label="{label}">{icon(n)}</a>' for n, label, u in SOCIAL) + '</div>'


# ---------------------------------------------------------------- menus
MENU = [
    ('خانه', 'index.html', 'home', []),
    ('محصولات', 'shop.html', 'shop', [
        ('محصولات', 'shop.html'), ('پد های رومیزی', 'category-desk-pads.html'),
        ('نظم دهنده میز کار', 'category-organizers.html'), ('تجهیزات ارگونومی', 'category-ergonomics.html'),
        ('استند یادداشت', 'category-paper-stands.html'), ('پایه مانیتور', 'category-monitor-stand.html'),
        ('نوت پد', 'category-notepad.html'), ('زیرلیوانی', 'category-coaster.html')]),
    ('هدایای سازمانی', 'bulk-purchase.html', 'bulk', [('همه هدایای سازمانی', 'bulk-purchase.html'), ('پک خوش‌آمدگویی', 'bulk-purchase.html#welcome-kit'),
                                                      ('هدایای مناسبتی', 'bulk-purchase.html#occasions'), ('هدیه ماندگار برای مشتریان', 'bulk-purchase.html#client-gifts')]),
    ('بلاگ', 'blog.html', 'blog', []),
    ('🎁 جشنواره یلدا', 'yalda.html', 'yalda', []),
]

ACCOUNT_NAV = [('پیشخوان', 'my-account.html#dashboard'), ('سفارش‌ها', 'my-account.html#orders'), ('آدرس‌ها', 'my-account.html#address'),
               ('جزئیات حساب', 'my-account.html#details'), ('امنیت حساب', 'account-security.html'), ('علاقه‌مندی‌ها', 'wishlist.html'),
               ('خروج', 'my-account.html')]

FOOTER_LINKS = [('درباره ما', 'about.html'), ('تماس با ما', 'contact.html'), ('سفارش سازمانی', 'bulk-purchase.html'),
                ('پیگیری سفارش', 'order-tracking.html'), ('قوانین', 'terms.html'), ('حریم خصوصی', 'privacy.html')]

TRUST = [  # same order as the live footer widget
    ('https://trustseal.enamad.ir/?id=316428&Code=ZzELxbsI0DqzV7ODEE0P', 'https://trustseal.enamad.ir/logo.aspx?id=316428&Code=ZzELxbsI0DqzV7ODEE0P', 'نماد اعتماد الکترونیکی'),
    ('https://logo.samandehi.ir/Verify.aspx?id=344365&p=xlaoaodsaodsxlaogvkadshw', 'https://logo.samandehi.ir/logo.aspx?id=344365&p=qftishwlshwlqftiwlbqujyn', 'ساماندهی'),
    ('https://www.zarinpal.com/trustPage/lemomiz.com', 'https://cdn.zarinpal.com/badges/trustLogo/1.png', 'دروازه پرداخت معتبر زرین‌پال'),
    (None, UP + '2025/08/Nopay-Logo-181x250-1.png', 'BMICC'),
    (None, UP + '2025/08/RLg1001060www.tiktarh.com_.jpg', 'سداد'),
    (None, UP + '2025/10/torobpay.png', 'ترب‌پی'),
    (None, UP + '2025/12/snapp-pay.e0f63c71.svg', 'اسنپ‌پی'),
]

PROMO = ['تخصیص اعتبار اولیه تا ۳۰ میلیون تومان', 'خرید قسطی با ترب‌پی', '۴ قسط، بدون کارمزد', 'بدون ضامن، بدون چک']


def layout(fname, title, body, active='', desc='', body_class='', variant='', head=''):
    desc = desc or 'هدف ما در lemomiz تولید محصولات با دوام از مواد اولیه با کیفیت برای میز کار شماست.'
    url = canon(fname)
    og_img = UP + '2024/01/elt-desk-pad-light-mediumplus-gal3-min.png'
    m = re.search(r'<img src="(https://lemomiz.com/wp-content/uploads/[^"]+)"', body)
    if m:
        og_img = m.group(1)
    page = f'''<!DOCTYPE html>
<html lang="fa-IR" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{esc(title)}</title>
<meta name="description" content="{esc(desc)}">
<link rel="canonical" href="{url}">
<meta property="og:locale" content="fa_IR">
<meta property="og:site_name" content="لمومیز">
<meta property="og:type" content="{'product' if variant == 'pdp' else 'website'}">
<meta property="og:title" content="{esc(title)}">
<meta property="og:description" content="{esc(desc)}">
<meta property="og:url" content="{url}">
<meta property="og:image" content="{og_img}">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#f8f6ef">
<link rel="icon" href="assets/img/favicon.png">
<link rel="preload" href="assets/fonts/IRANYekanX-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/base.css?v={VER}">
<link rel="stylesheet" href="assets/css/theme.css?v={VER}">
<script>/* preview only: apply the guest / logged-in state before paint (WordPress sets body.logged-in itself) */
try{{document.documentElement.setAttribute('data-auth',JSON.parse(localStorage.getItem('lmz_auth'))==='in'?'in':'out')}}catch(e){{document.documentElement.setAttribute('data-auth','out')}}</script>
{head}
</head>
<body class="lmz {body_class}">
<a class="sr-only" href="#main">رفتن به محتوا</a>
{header(active)}
<main id="main">
{body}
</main>
{footer()}
<script src="assets/js/catalog.js?v={VER}"></script>
<script src="assets/js/lemomiz.js?v={VER}"></script>{'<script src="assets/js/pdp.js?v=' + VER + '"></script>' if variant == 'pdp' else ''}
</body>
</html>
'''
    page = dedash(page)
    with open(os.path.join(OUT, fname), 'w', encoding='utf-8') as f:
        f.write(page)
    WRITTEN.append(fname)


def dedash(html_):
    """Remove long dashes (U+2013, U+2014) from visible text: number ranges get the Persian word for "to", separators become a comma."""
    def fix(m):
        t = m.group(1)
        t = re.sub(r'([0-9\u06f0-\u06f9])\s*[\u2013\u2014]\s*([0-9\u06f0-\u06f9])', lambda m: m.group(1) + ' \u062a\u0627 ' + m.group(2), t)
        t = re.sub(r'\s+[\u2013\u2014]\s+', '\u060c ', t)
        t = re.sub(r'[\u2013\u2014]', '\u060c ', t)
        return '>' + t + '<'
    return re.sub(r'>([^<]+)<', fix, html_)


WRITTEN = []
VER = datetime.datetime.now().strftime('%Y%m%d%H%M')

# ---------------------------------------------------------------- product helpers
SWATCH = {'مشکی': '#111', 'سفید': '#f4f4f4', 'خاکستری تیره': '#4a4a4a', 'خاکستری روشن': '#c4c4c4'}


def pinfo(p):
    pr = p['prices']
    price, reg = int(pr['price']), int(pr['regular_price'] or pr['price'])
    rng = pr.get('price_range')
    return price, reg, rng


def price_html(p):
    price, reg, rng = pinfo(p)
    if rng and rng['min_amount'] != rng['max_amount']:
        return f'<div class="price"><span class="range">از {money(rng["min_amount"])} تا {money(rng["max_amount"])}</span></div>'
    if reg > price:
        return f'<div class="price"><del aria-label="قیمت اصلی">{money(reg)}</del><ins aria-label="قیمت فعلی">{money(price)}</ins></div>'
    return f'<div class="price"><span class="range">{money(price)}</span></div>'


def discount(p):
    price, reg, _ = pinfo(p)
    return round((reg - price) / reg * 100) if reg > price else 0


def colors(p):
    for a in p['attributes']:
        if a['has_variations']:
            return a['name'], [t['name'] for t in a['terms']]
    return None, []


CARD_SIZES = '(max-width:600px) 48vw, (max-width:1100px) 32vw, 25vw'


def img_attrs(im, sizes=CARD_SIZES):
    """src + srcset so cards get the 680/768/1024 crops on sharp screens instead of the 350px thumbnail."""
    src = im.get('thumbnail') or im['src']
    srcset = im.get('srcset') or ''
    if srcset:
        keep = [c.strip() for c in srcset.split(',') if c.strip() and int(re.search(r'(\d+)w$', c.strip()).group(1)) >= 300]
        srcset = ', '.join(keep)
    return f'src="{src}"' + (f' srcset="{srcset}" sizes="{sizes}"' if srcset else '')


def old_price(n):
    """Struck-through price: number only (the currency is shown once, on the sale price)."""
    return f'<del aria-label="قیمت قبل">{fa(f"{int(n):,}".replace(",", "."))}</del>'


def img_src(im, size='thumbnail'):
    return im.get(size) or im['src']


def by_slugs(*slugs):
    bs = {p['slug']: p for p in PRODUCTS}
    return [bs[s] for s in slugs if s in bs]


def in_cat(slug):
    return [p for p in PRODUCTS if slug in [c['slug'] for c in p['categories']]]


YALDA_BANNER_URL = UP + '2026/12/%D9%87%D8%AF%DB%8C%D9%87-%D8%B4%D8%A8-%DB%8C%D9%84%D8%AF%D8%A7.jpg'  # live site's Yalda banner (1952x436)

# Preview settings; in WordPress each of these lives in Customizer > Lemomiz (see wp-theme/).
SHOP_CONFIG = {
    'freeShipping': 5000000,          # free delivery threshold (toman)
    'shippingCost': 120000,           # flat delivery cost below the threshold (sample)
    'gift': {                         # checkout gift offer
        'ids': [3161, 3162],          # coaster 4-packs, dark and light
        'type': 'shipping_amount',    # shipping_amount | shipping_free | product_percent | product_amount
        'value': 100000,
        'title': 'تبریک 🎁 ۱۰۰ هزار تومان تخفیف هزینه ارسال در انتظار شماست!',
        'text': 'یکی از دو رنگ زیر را به سفارش خود اضافه کنید تا تخفیف ارسال اعمال شود:',
    },
}


def write_catalog():
    cat = {}
    for p in PRODUCTS:
        price, _, _ = pinfo(p)
        cat[p['id']] = {
            'name': p['name'], 'price': price, 'url': f'product-{p["slug"]}.html',
            'thumb': img_src(p['images'][0]) if p['images'] else '', 'inStock': p['is_in_stock'],
            'cats': ' '.join(c['name'] for c in p['categories']), 'card': card(p),
            'reg': pinfo(p)[1], 'slug': p['slug'], 'imgs': [im['src'] for im in p['images'][:10]],
            'thumbs': [img_src(im) for im in p['images'][:10]],
        }
    js = ('/* generated by build.py from the live WooCommerce catalogue */\n'
          'window.LMZ_CONFIG = ' + json.dumps(SHOP_CONFIG, ensure_ascii=False) + ';\n'
          'window.LMZ_PRODUCTS = ' + re.sub(r'\s*[\u2013\u2014]\s*', '\u060c ', json.dumps(cat, ensure_ascii=False)) + ';\n')
    with open(os.path.join(OUT, 'assets/js/catalog.js'), 'w', encoding='utf-8') as f:
        f.write(js)


# ---------------------------------------------------------------- shared blocks


HOME_CATS = ['desk-pads', 'monitor-stand', 'notepad', 'paper-stands', 'ergonomics', 'coaster', 'organizers']
CAT_ICONS = {  # cut-out images used on the live home page tiles
}


# ---------------------------------------------------------------- pages


SHOP_CATS = ['desk-pads', 'desk-stands', 'monitor-stand', 'notepad', 'ergonomics', 'bag', 'special-pack', 'organizers']


def cat_extra(slug):
    raw_map = {'desk-pads': ('cat-desk-pads.html', 'data-elementor-id="4275"'), 'notepad': ('cat-notepad.html', 'data-elementor-id="2325"')}
    if slug not in raw_map:
        return ''
    fn, marker = raw_map[slug]
    with open(os.path.join(DATA, 'raw', fn), encoding='utf-8') as f:
        raw = f.read()
    block = clean(extract_block(raw, marker), demote_h1=True)
    return f'<section class="section" style="background:var(--c-surface)"><div class="container-narrow entry">{block}</div></section>' if block else ''


def rating_line(p):
    n = p['review_count']
    if not n:
        return ''
    avg = float(p['average_rating'] or 0)
    full = int(round(avg))
    stars = '★' * full + f'<span class="off">{"★" * (5 - full)}</span>'
    return f'<div class="rating-line"><span class="stars-static" aria-label="امتیاز {fa(avg)} از ۵">{stars}</span>({fa(n)} بازخورد مشتری)</div>'


TILE_RE = re.compile(r'<a href="([^"]+)">\s*<img src="([^"]+)" alt="([^"]*)"[^>]*>\s*</a>\s*<p><a href="\1">([^<]+)</a></p>')


def short_desc(p):
    """Short description as shown on the live site: text + light/dark variant tiles."""
    html_ = clean(p['short_description'])
    own = f'product-{p["slug"]}.html'

    def tile(m):
        cur = ' current' if m.group(1) == own else ''
        aria = ' aria-current="page"' if cur else ''
        return f'<a class="variant-tile{cur}" href="{m.group(1)}"{aria}><img src="{m.group(2)}" alt="{m.group(3)}" loading="lazy"><span>{m.group(4)}</span></a>'

    html_ = TILE_RE.sub(tile, html_)
    html_ = re.sub(r'((?:<a class="variant-tile[^>]*>.*?</a>\s*)+)', r'<div class="variant-tiles">\1</div>', html_)
    return html_


BLOG_CATS = ['همه', 'چیدمان', 'رشد', 'طراحی', 'محصولات', 'همراه با لمومیز']


PROVINCES = ['خراسان رضوی', 'تهران', 'اصفهان', 'فارس', 'آذربایجان شرقی', 'آذربایجان غربی', 'اردبیل', 'البرز', 'ایلام', 'بوشهر', 'چهارمحال و بختیاری',
             'خراسان جنوبی', 'خراسان شمالی', 'خوزستان', 'زنجان', 'سمنان', 'سیستان و بلوچستان', 'قزوین', 'قم', 'کردستان', 'کرمان', 'کرمانشاه',
             'کهگیلویه و بویراحمد', 'گلستان', 'گیلان', 'لرستان', 'مازندران', 'مرکزی', 'هرمزگان', 'همدان', 'یزد']


def steps(n):
    labels = ['سبد خرید', 'جزئیات پرداخت', 'تکمیل سفارش']
    return '<ol class="steps">' + ''.join(f'<li class="{"on" if i <= n else ""}"><b>{fa(i + 1)}</b>{t}</li>' for i, t in enumerate(labels)) + '</ol>'


def login_forms(note=''):
    """WooCommerce login / register forms (guest state)."""
    return f'''<div class="auth-wrap">{note}
<div class="auth-tabs"><button class="active" data-auth-tab="login">ورود</button><button data-auth-tab="register">عضویت</button></div>
<form class="form-grid" data-auth-form="login" data-login><div class="field full"><label for="lu">موبایل یا ایمیل <span class="req">*</span></label><input id="lu" required autocomplete="username"></div>
<div class="field full"><label for="lp">رمز عبور <span class="req">*</span></label><input id="lp" type="password" required autocomplete="current-password"></div>
<label class="check full"><input type="checkbox"> مرا به خاطر بسپار</label><div class="full"><button class="btn btn-block">ورود</button></div><a class="full muted" href="#">رمز عبور خود را فراموش کرده اید؟</a></form>
<form class="form-grid" data-auth-form="register" data-login hidden><div class="field full"><label for="rm">شماره موبایل <span class="req">*</span></label><input id="rm" type="tel" required inputmode="numeric"></div>
<div class="field full"><label for="rp">رمز عبور <span class="req">*</span></label><input id="rp" type="password" required minlength="8" autocomplete="new-password"></div>
<p class="full muted">اطلاعات شخصی شما برای پردازش سفارش و پشتیبانی از تجربه شما در این وبسایت و برای اهداف دیگری که در <a href="privacy.html">سیاست حفظ حریم خصوصی</a> توضیح داده شده است استفاده می‌شود.</p>
<div class="full"><button class="btn btn-block">عضویت</button></div></form>
<p class="muted" style="font-size:12px;margin-top:16px">پیش‌نمایش: با زدن «ورود» یا «عضویت» صفحه به حالت «وارد شده» می‌رود.</p></div>'''


def account_nav(active):
    links = ''.join(
        f'<li><a class="{"active" if t == active else ""}" href="{h}"{" data-logout" if t == "خروج" else ""}>{t}</a></li>' for t, h in ACCOUNT_NAV)
    return f'<ul class="account-nav">{links}</ul>'


SAMPLE_ORDERS = [
    {'no': '۱۰۲۴', 'date': '۱۴۰۵/۰۹/۰۲', 'status': 'در حال آماده‌سازی', 'st': 'processing', 'pay': 'ترب‌پی، ۴ قسط', 'track': '',
     'items': [('deskpad-f-d-l', 1), ('coasters-f-d-4', 1)], 'shipping': 0, 'discount': 100000},
    {'no': '۹۸۷', 'date': '۱۴۰۵/۰۷/۱۵', 'status': 'تحویل شده', 'st': 'done', 'pay': 'زرین‌پال', 'track': '۲۴۱۸۸۰۱۹۳۶۵۷۲',
     'items': [('wrist-rest-right-hand-d', 1)], 'shipping': 120000, 'discount': 0},
]


def order_modal(o):
    rows, sub, sale = '', 0, 0
    for slug, n in o['items']:
        q = by_slugs(slug)[0]
        price, reg, _ = pinfo(q)
        sub += price * n
        sale += (reg - price) * n
        rows += (f'<div class="om-item"><img src="{img_src(q["images"][0])}" alt=""><div><b>{esc(q["name"])}</b><small>{fa(n)} عدد × {money(price)}</small>'
                 f'{f"<small class=save>تخفیف محصول: {money((reg - price) * n)}</small>" if reg > price else ""}</div><span>{money(price * n)}</span></div>')
    total = sub + o['shipping'] - o['discount']
    return f'''<div class="modal" id="order-{o["st"]}" data-modal role="dialog" aria-modal="true" aria-label="جزئیات سفارش {o["no"]}"><div class="modal-box">
<button class="icon-btn modal-x" type="button" data-modal-close aria-label="بستن">{icon('close')}</button>
<header class="om-head"><div><h3>سفارش #{o["no"]}</h3><small>ثبت‌شده در {o["date"]}</small></div><span class="chip {o["st"]}">{o["status"]}</span></header>
<div class="om-grid"><section><h4>محصولات</h4>{rows}</section>
<section><h4>خلاصه پرداخت</h4><div class="om-row"><span>جمع محصولات</span><span>{money(sub)}</span></div>
{f'<div class="om-row save"><span>تخفیف محصولات</span><span>{money(sale)}</span></div>' if sale else ''}
<div class="om-row"><span>هزینه ارسال</span><span>{money(o["shipping"]) if o["shipping"] else "رایگان"}</span></div>
{f'<div class="om-row save"><span>تخفیف ارسال (هدیه انتخابی)</span><span>−{money(o["discount"])}</span></div>' if o["discount"] else ''}
<div class="om-row total"><span>مبلغ پرداخت‌شده</span><span>{money(total)}</span></div><div class="om-row"><span>روش پرداخت</span><span>{o["pay"]}</span></div>
<h4 style="margin-top:20px">آدرس تحویل</h4><p class="om-addr">کاربر لمومیز<br>خراسان رضوی، مشهد، بلوار نمونه، پلاک ۱<br>کد پستی ۹۱۰۰۰۰۰۰۰۰ · ۰۹۱۲۰۰۰۰۰۰۰</p>
{f'<p class="om-track">کد رهگیری پست: <b dir="ltr">{o["track"]}</b></p>' if o["track"] else '<p class="om-track muted">کد رهگیری پس از ارسال پیامک می‌شود.</p>'}</section></div>
<p class="sample-note">جزئیات این سفارش نمونه است.</p></div></div>'''


def page_account():
    orders = ''
    for o in SAMPLE_ORDERS:
        thumbs = ''.join(f'<img src="{img_src(by_slugs(s_)[0]["images"][0])}" alt="">' for s_, _ in o['items'])
        sub = sum(pinfo(by_slugs(s_)[0])[0] * n for s_, n in o['items']) + o['shipping'] - o['discount']
        orders += (f'<article class="order-card"><div class="oc-top"><b>سفارش #{o["no"]}</b><span class="chip {o["st"]}">{o["status"]}</span></div>'
                   f'<div class="oc-meta"><span>{o["date"]}</span><span>{money(sub)}</span></div><div class="oc-thumbs">{thumbs}</div>'
                   f'<div class="oc-actions"><button class="btn btn-outline" type="button" data-modal-open="order-{o["st"]}">نمایش جزئیات</button>'
                   f'<a class="btn-text" href="order-tracking.html">پیگیری سفارش ←</a></div></article>')
    inner = f'''<div class="acc-cards">
<section class="acc-card" id="dashboard"><h2>سلام، <b data-user-name>کاربر لمومیز</b></h2><p class="muted">سفارش‌های اخیر، آدرس‌ها و اطلاعات حساب خود را از اینجا مدیریت کنید. <a href="my-account.html" data-logout>خروج از حساب</a></p></section>
<section class="acc-card" id="orders"><div class="acc-card-head"><h2>سفارش‌های اخیر</h2><a class="btn-text" href="order-tracking.html">پیگیری سفارش ←</a></div><div class="order-cards">{orders}</div>
<p class="sample-note" style="text-align:right">سفارش‌ها نمونه‌اند و فقط چیدمان صفحه را نشان می‌دهند.</p></section>
<section class="acc-card" id="address"><div class="acc-card-head"><h2>آدرس‌ها</h2><button class="btn-text" type="button">افزودن آدرس +</button></div>
<div class="addr-cards"><div class="addr"><b>آدرس ارسال</b><p>کاربر لمومیز<br>خراسان رضوی، مشهد، بلوار نمونه، پلاک ۱<br>کد پستی ۹۱۰۰۰۰۰۰۰۰</p><button class="btn-text" type="button">ویرایش</button></div>
<div class="addr"><b>آدرس صورتحساب</b><p class="muted">مانند آدرس ارسال</p><button class="btn-text" type="button">ویرایش</button></div></div></section>
<section class="acc-card" id="details"><h2>جزئیات حساب</h2><form class="form-grid" data-demo-form="تغییرات ذخیره شد"><div class="field"><label for="ad-fn">نام</label><input id="ad-fn" value="کاربر"></div><div class="field"><label for="ad-ln">نام خانوادگی</label><input id="ad-ln" value="لمومیز"></div>
<div class="field full"><label for="ad-dn">نام نمایشی</label><input id="ad-dn" value="کاربر لمومیز"></div><div class="field full"><label for="ad-em">ایمیل</label><input id="ad-em" type="email"></div><div class="full"><button class="btn">ذخیره تغییرات</button></div></form></section>
</div>{''.join(order_modal(o) for o in SAMPLE_ORDERS)}'''
    account_page('my-account.html', 'حساب کاربری من', 'پیشخوان', inner)


def page_security():
    inner = '''<div class="notice info">این صفحه در سایت فعلی با شورت‌کد <code>[df-account-manage]</code> ساخته شده است؛ اینجا یک چیدمان پیشنهادی برای آن آمده است.</div>
<h3>تغییر رمز عبور</h3><form class="form-grid" data-demo-form="رمز عبور تغییر کرد (نمونه)"><div class="field full"><label>رمز عبور فعلی</label><input type="password" required autocomplete="current-password"></div>
<div class="field"><label>رمز عبور جدید</label><input type="password" required minlength="8" autocomplete="new-password"></div><div class="field"><label>تکرار رمز عبور جدید</label><input type="password" required minlength="8" autocomplete="new-password"></div>
<div class="full"><button class="btn">به‌روزرسانی رمز عبور</button></div></form>
<h3 style="margin-top:32px">نشست‌های فعال</h3><table class="cart-table"><tbody><tr><td><b>همین دستگاه</b><div class="muted">Chrome · مشهد</div></td><td>فعال</td></tr></tbody></table>
<button class="btn btn-outline" style="margin-top:14px" type="button" data-coupon>خروج از همه دستگاه‌های دیگر</button>'''
    account_page('account-security.html', 'امنیت حساب کاربری', 'امنیت حساب', inner,
                 '<div class="notice info">برای مدیریت امنیت حساب ابتدا وارد شوید.</div>')


def page_index_of_pages():
    """A plain sitemap of every generated page, handy for review."""
    groups = [
        ('صفحات اصلی', [('index.html', 'خانه'), ('yalda.html', 'جشنواره یلدا'), ('shop.html', 'فروشگاه'), ('blog.html', 'بلاگ'), ('about.html', 'درباره ما'), ('contact.html', 'تماس با ما'),
                         ('bulk-purchase.html', 'خرید عمده / هدایای سازمانی'), ('terms.html', 'قوانین'), ('privacy.html', 'حریم خصوصی')]),
        ('فروشگاه و حساب', [('cart.html', 'سبد خرید'), ('checkout.html', 'پرداخت'), ('my-account.html', 'حساب کاربری (ورود / پیشخوان)'),
                            ('account-security.html', 'امنیت حساب'), ('order-tracking.html', 'پیگیری سفارش'), ('wishlist.html', 'علاقه‌مندی‌ها'), ('404.html', 'صفحه ۴۰۴')]),
        ('دسته‌بندی‌ها', [(f'category-{c["slug"]}.html', c['name']) for c in CATS]),
        ('محصولات', [(f'product-{p["slug"]}.html', p['name']) for p in PRODUCTS]),
        ('نوشته‌ها', [(f'post-{p["slug"]}.html', ptxt(p['title']['rendered'])) for p in POSTS]),
    ]
    out = ''.join(f'<h2 style="margin-top:32px">{t} ({fa(len(items))})</h2><ul class="footer-links" style="columns:3">' + ''.join(f'<li><a href="{h}">{n}</a></li>' for h, n in items) + '</ul>' for t, items in groups)
    layout('pages.html', 'فهرست صفحات | لمومیز', f'<div class="page-head"><h1>فهرست همه صفحات</h1></div><div class="container" style="padding-bottom:60px">{out}</div>')


# ====================================================================== product page v2
# Warm theme modelled on ugmonk.com's product page. Scoped to product pages
# only (layout variant 'pdp' -> pdp.css / pdp.js / header_v2) until the user
# asks to roll the look out to the rest of the site.

SALE_NAME = 'جشنواره یلدا'           # sample promotion
SALE_ENDS = 'تا پایان ۳۰ آذر'
SALE_ENDS_ISO = '2026-12-21T20:29:59Z'  # 30 Azar 1405, 23:59 Tehran

SAMPLE_VIDEO = 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4'  # CC0 placeholder


def stars_svg(n=5):
    star = '<svg viewBox="0 0 20 20" aria-hidden="true"><path fill="currentColor" d="m10 1.5 2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z"/></svg>'
    off = star.replace('fill="currentColor"', 'fill="#cfc8b9"')
    return '<span class="stars-svg">' + star * n + off * (5 - n) + '</span>'


def mini_icon(name):
    paths = {
        'truck': '<path d="M3 6h11v9H3zM14 9h4l3 3v3h-7"/><circle cx="7" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/>',
        'pin': '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'shield': '<path d="M12 3 5 6v6c0 4.4 3 7.6 7 9 4-1.4 7-4.6 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'zoom': '<circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5M11 8v6M8 11h6"/>',
        'play': '<path d="M7 4v16l13-8z" fill="currentColor" stroke="none"/>',
        'check': '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'pause': '<path d="M8 5v14M16 5v14"/>',
    }
    return (f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" '
            f'stroke-linejoin="round" aria-hidden="true">{paths[name]}</svg>')


# --- variant families: separate WooCommerce products that are really sizes/colours of one item
COLOR_NAME = {'d': 'خاکستری تیره', 'l': 'خاکستری روشن'}
FAMILY_DEF = {
    'deskpad': {'title': 'دسک پد نمدی لمومیز', 'sizes': [('s', 'کوچک'), ('sm', 'متوسط ویژه'), ('l', 'بزرگ'), ('xl', 'خیلی بزرگ')],
                'tags': {'l': ('پرفروش‌ترین', ''), 'xl': ('بهترین ارزش', 'dark')},
                'bullets': ['نمد پشمی + فوم حجیم + آستر مخملی', 'یک زیرلیوانی نمدی هدیه']},
    'mouspad': {'title': 'ماوس پد نمدی لمومیز', 'sizes': [('s', 'کوچک'), ('l', 'بزرگ')], 'tags': {'l': ('پرفروش‌ترین', '')},
                'bullets': ['۱۰۰٪ نمد پشمی', 'سطح صاف برای حرکت روان ماوس']},
    'coaster': {'title': 'زیرلیوانی نمدی لمومیز', 'sizes': [('1', 'تکی'), ('4', 'پک ۴ تایی')], 'tags': {'4': ('بهترین ارزش', 'dark')},
                'bullets': ['۱۰ × ۱۰ سانتی‌متر', 'جاذب رطوبت، بدون لغزش']},
}
NOTEPAD_COLORS = [('silver', 'نقره‌ای'), ('gold', 'طلایی'), ('black', 'مشکی')]


def fam_key(slug):
    m = re.match(r'^(deskpad|mouspad)-f-([dl])-(s|sm|l|xl)$', slug)
    if m:
        return m.group(1), m.group(2), m.group(3)
    m = re.match(r'^coasters?-f-([dl])-(1|4)$', slug)
    if m:
        return 'coaster', m.group(1), m.group(2)
    return None


def fam_slug(kind, color, size):
    if kind == 'coaster':
        return f'coaster-f-{color}-1' if size == '1' else f'coasters-f-{color}-4'
    return f'{kind}-f-{color}-{size}'


def dims(p):
    m = re.search(r'سایز\s*([۰-۹0-9]+)\s*در\s*([۰-۹0-9]+)', ptxt(p['short_description']))
    if m:
        return f'{fa(m.group(1))} × {fa(m.group(2))} سانتی‌متر'
    m = re.search(r'([۰-۹0-9]+)\s*[×x]\s*([۰-۹0-9]+)', p['name'])
    return f'{fa(m.group(1))} × {fa(m.group(2))} سانتی‌متر' if m else ''


def variant_model(p):
    """Return (title, variant_name, colors, sizes) for the option pickers."""
    bs = {x['slug']: x for x in PRODUCTS}
    fk = fam_key(p['slug'])
    if fk:
        kind, col, size = fk
        d = FAMILY_DEF[kind]
        colors = []
        for c in ('l', 'd'):
            q = bs.get(fam_slug(kind, c, size))
            if q:
                colors.append({'id': q['id'], 'label': COLOR_NAME[c], 'img': img_src(q['images'][0]) if q['images'] else '', 'active': c == col, 'oos': not q['is_in_stock'], 'ck': c})
        sizes = []
        for key, label in d['sizes']:
            q = bs.get(fam_slug(kind, col, key))
            if not q:
                continue
            tag = d['tags'].get(key)
            bullets = ([dims(q)] if dims(q) and kind != 'coaster' else []) + d['bullets']
            sizes.append({'id': q['id'], 'label': label, 'p': q, 'active': key == size, 'tag': tag, 'bullets': bullets, 'sk': key})
        vname = f'{COLOR_NAME[col]} · {dict(d["sizes"])[size]}'
        return d['title'], vname, colors, sizes
    m = re.match(r'^notepad-slim-(silver|gold|black)$', p['slug'])
    if m:
        colors = []
        for key, label in NOTEPAD_COLORS:
            q = bs.get(f'notepad-slim-{key}')
            if q:
                colors.append({'id': q['id'], 'label': label, 'img': img_src(q['images'][0]), 'active': key == m.group(1), 'oos': not q['is_in_stock']})
        return 'نوت پد فلزی باریک لمومیز', dict(NOTEPAD_COLORS)[m.group(1)], colors, []
    if p['type'] == 'grouped':
        kids = [PBYID[i] for i in (p['grouped_products'].values() if isinstance(p['grouped_products'], dict) else p['grouped_products']) if i in PBYID]
        sizes = [{'id': k['id'], 'label': k['name'].replace('لمومیز', '').strip(), 'p': k, 'active': i == 0, 'tag': None, 'bullets': [dims(k)] if dims(k) else []}
                 for i, k in enumerate(kids)]
        return p['name'], 'مجموعه', [], sizes
    return p['name'], '', [], []


def opt_price(q):
    price, reg, _ = pinfo(q)
    if reg > price:
        return f'{old_price(reg)}<b>{money(price)}</b>'
    return f'<b class="regular">{money(price)}</b>'


def price_block(p):
    price, reg, rng = pinfo(p)
    sale = ''
    if rng and rng['min_amount'] != rng['max_amount']:
        row = f'<span class="now regular">از {money(rng["min_amount"])} تا {money(rng["max_amount"])}</span>'
    elif reg > price:
        sale = f'<div class="sale-line">{SALE_NAME} · {SALE_ENDS}</div>'
        row = (f'{old_price(reg)}<span class="now">{money(price)}</span>'
               f'<span class="save-badge">{money(reg - price).replace(" تومان", "")} تومان صرفه‌جویی</span><span class="pct">({fa(discount(p))}٪ تخفیف)</span>')
    else:
        row = f'<span class="now regular">{money(price)}</span>'
    return f'{sale}<div class="price-row" data-price-row>{row}</div>'


def rail_card(p, quick=True):
    price, reg, _ = pinfo(p)
    url = f'product-{p["slug"]}.html'
    pct = discount(p)
    flag = f'<span class="flag save-badge">{fa(pct)}٪ تخفیف</span>' if pct and p['is_in_stock'] else ('<span class="flag tag dark">ناموجود</span>' if not p['is_in_stock'] else '')
    pp = f'{old_price(reg)}<b>{money(price)}</b>' if reg > price else f'<b class="regular">{money(price)}</b>'
    qbtn = ''
    if quick and p['is_in_stock']:
        qbtn = (f'<button class="quick" type="button" data-add="{p["id"]}">+ افزودن سریع</button>' if p['type'] == 'simple'
                else f'<a class="quick" href="{url}" style="text-align:center">انتخاب گزینه‌ها</a>')
    img_a = img_attrs(p['images'][0]) if p['images'] else 'src=""'
    return (f'<div class="rcard"><div class="ph"><a href="{url}" tabindex="-1" aria-hidden="true"><img {img_a} alt="" loading="lazy"></a>{flag}{qbtn}</div>'
            f'<h3><a href="{url}">{esc(p["name"])}</a></h3><div class="pp">{pp}</div></div>')


def rail(title, sub, products, rid):
    cards = ''.join(rail_card(p) for p in products)
    return f'''<section class="sec"><div class="container">
<div class="sec-head"><div><h2>{title}</h2>{f'<p>{sub}</p>' if sub else ''}</div>
<div class="nav"><button class="round-btn" data-rail="{rid}" data-dir="1" aria-label="قبلی">{icon('arrow-r')}</button><button class="round-btn" data-rail="{rid}" data-dir="-1" aria-label="بعدی">{icon('arrow-l')}</button></div></div>
<div class="rail" id="{rid}">{cards}</div></div></section>'''


SAMPLE_REVIEWS = [
    (5, 'مریم ک.', 'تهران', '۱۴۰۵/۰۹/۰۲', 'دقیقا همونی که می‌خواستم', 'کیفیت دوخت و ضخامت نمد عالیه. میز کارم از وقتی دسک‌پد رو گذاشتم خیلی مرتب‌تر و گرم‌تر شده. بسته‌بندی هم خیلی تمیز و با حوصله بود.', 2, 14, None),
    (5, 'علی ر.', 'مشهد', '۱۴۰۵/۰۸/۲۷', 'ارزش خرید داره', 'قبلا یه ماوس‌پد ارزون داشتم که بعد از دو ماه لبه‌هاش ریش‌ریش شد. این یکی بعد از چند ماه استفاده هنوز مثل روز اوله.', 0, 9,
     'ممنون علی جان 🙏 خوشحالیم که راضی هستی. اگه زمانی نیاز به تمیز کردن داشت، با یه غلتک پرزگیر به راحتی تمیز میشه.'),
    (4, 'سارا م.', 'اصفهان', '۱۴۰۵/۰۸/۱۹', 'خوش‌رنگ و نرم', 'رنگ روشنش توی عکس‌ها کمی متفاوت‌تر بود ولی در واقعیت قشنگ‌تره. فقط ارسالش یک روز دیرتر از چیزی که فکر می‌کردم رسید.', 1, 5, None),
    (5, 'امیرحسین ت.', 'شیراز', '۱۴۰۵/۰۸/۰۳', 'هدیه برای تیممون', 'برای ۸ نفر از همکارا به عنوان هدیه گرفتیم. همه خوششون اومد و میزها یه حس یکدست و حرفه‌ای پیدا کردن.', 0, 11, None),
    (5, 'نگار ف.', 'کرج', '۱۴۰۵/۰۷/۲۲', 'برای عکاسی محصول عالیه', 'من برای عکاسی محصولاتم ازش استفاده می‌کنم، بافتش توی عکس خیلی خوب درمیاد و نور رو قشنگ پخش می‌کنه.', 3, 7, None),
    (5, 'رضا ن.', 'تبریز', '۱۴۰۵/۰۷/۱۰', 'سبک و جمع‌وجور', 'برای میز کوچیک خونه گرفتم. اندازه‌اش دقیقا مطابق توضیحات بود.', 0, 2, None),
    (3, 'حمید ج.', 'رشت', '۱۴۰۵/۰۶/۲۸', 'خوبه ولی…', 'جنسش خوبه ولی کاش رنگ‌بندی بیشتری داشت. امیدوارم رنگ سبز یا سرمه‌ای هم اضافه بشه.', 0, 3, None),
]


def reviews_block(p):
    real = p['review_count'] > 0
    count = p['review_count'] if real else 46
    avg = float(p['average_rating']) if real and float(p['average_rating'] or 0) else 4.8
    dist = [(5, 88), (4, 8), (3, 3), (2, 1), (1, 0)]
    bars = ''.join(f'<button type="button" data-rv-filter="{n}" aria-label="فقط نظرات {fa(n)} ستاره"><span>{fa(n)} ★</span><span class="track"><span class="fill" style="width:{w}%"></span></span><span>{fa(round(count * w / 100))}</span></button>'
                   for n, w in dist)
    imgs = [img_src(im) for im in p['images']][:7] or [UP + '2023/01/empty-1.png']
    photos = ''.join(f'<button type="button" data-lightbox="{im}"><img src="{im}" alt="عکس مشتری" loading="lazy">{"<span class=more>+۱۲</span>" if i == 7 else ""}</button>'
                     for i, im in enumerate((imgs * 3)[:8]))
    items = []
    for i, (st, who, city, date, title, body, npics, helpful, reply) in enumerate(SAMPLE_REVIEWS):
        pics = ''.join(f'<img src="{im}" alt="عکس ارسالی مشتری" loading="lazy" data-lightbox="{im}">' for im in imgs[1:1 + npics])
        items.append(f'''<li class="rv" data-stars="{st}" data-helpful="{helpful}" data-order="{i}"{" hidden" if i >= 5 else ""}>
<div class="who"><b>{who}</b><span>{city}</span>{stars_svg(st)}<span>{date}</span><span class="verified">{mini_icon('check')} خریدار تایید شده</span></div>
<div><h3>{title}</h3><p>{body}</p>{f'<div class="pics">{pics}</div>' if pics else ''}<div class="bought">خریداری شده: {esc(p["name"])}</div>
<div class="helpful">این نظر مفید بود؟ <button type="button" data-helpful>بله · <span>{fa(helpful)}</span></button></div>
{f'<div class="reply"><b>پاسخ لمومیز:</b> {reply}</div>' if reply else ''}</div></li>''')
    form = f'''<form class="rv-form form-grid" id="rv-form" data-demo-form="نظر شما ثبت شد و پس از بررسی نمایش داده می‌شود">
<div class="field full"><label>امتیاز شما <span class="req">*</span></label><div class="stars">{''.join(f'<button type="button" data-star="{i}" aria-label="{fa(i)} ستاره">★</button>' for i in range(1, 6))}</div></div>
<div class="field full"><label for="rv-t">عنوان نظر</label><input id="rv-t" placeholder="مثلا: دقیقا همونی که می‌خواستم"></div>
<div class="field full"><label for="rv-b">نظر شما <span class="req">*</span></label><textarea id="rv-b" required></textarea></div>
<div class="field" data-auth-only="out"><label for="rv-n">نام <span class="req">*</span></label><input id="rv-n" required></div>
<div class="field" data-auth-only="out"><label for="rv-m">موبایل یا ایمیل <span class="req">*</span></label><input id="rv-m" required></div>
<p class="full muted" data-auth-only="in">وارد شده با نام <b data-user-name>کاربر لمومیز</b>.</p>
<div class="field full"><label for="rv-f">افزودن عکس (اختیاری)</label><input id="rv-f" type="file" accept="image/*" multiple></div>
<div class="full"><button class="atc" style="max-width:240px;min-height:48px">ثبت نظر</button></div></form>'''
    return f'''<section class="sec reviews" id="reviews"><div class="container">
<h2>نظرات مشتریان</h2>
<div class="rv-summary">
  <div class="rv-score"><div class="big">{fa(f"{avg:.1f}")} {stars_svg(round(avg))}</div><small>بر اساس {fa(count)} نظر</small><button class="btn-write" type="button" data-rv-write>نوشتن نظر</button></div>
  <div class="rv-bars">{bars}</div>
  <div class="rv-photos">{photos}</div>
</div>
{form}
<div class="rv-tools"><div class="rv-chips"><button type="button" class="active" data-rv-filter="all">همه</button><button type="button" data-rv-filter="photos">با عکس</button><button type="button" data-rv-filter="5">۵ ستاره</button><button type="button" data-rv-filter="4">۴ ستاره</button></div>
<label class="sr-only" for="rv-sort">مرتب‌سازی نظرات</label><select id="rv-sort" data-rv-sort><option value="new">جدیدترین</option><option value="helpful">مفیدترین</option><option value="high">بیشترین امتیاز</option><option value="low">کمترین امتیاز</option></select></div>
<ul class="rv-list">{''.join(items)}</ul>
<div class="rv-more"><button type="button" data-rv-more>نمایش نظرات بیشتر</button></div>
<p class="sample-note">نظرات و آمار این بخش نمونه هستند و بعدا با نظرات واقعی جایگزین می‌شوند.</p>
</div></section>'''


def product_ld(p, buy):
    price, reg, _ = pinfo(buy)
    obj = {'@context': 'https://schema.org', '@type': 'Product', 'name': p['name'], 'sku': p.get('sku') or str(p['id']),
           'image': [im['src'] for im in p['images'][:5]], 'description': ptxt(p['short_description'])[:300] or p['name'],
           'brand': {'@type': 'Brand', 'name': 'لمومیز'},
           'offers': {'@type': 'Offer', 'url': canon(f'product-{p["slug"]}.html'), 'priceCurrency': 'IRR', 'price': price * 10,
                      'availability': 'https://schema.org/' + ('InStock' if buy['is_in_stock'] else 'OutOfStock'), 'itemCondition': 'https://schema.org/NewCondition'}}
    if p['review_count']:  # only real reviews go into the schema, never the sample ones
        obj['aggregateRating'] = {'@type': 'AggregateRating', 'ratingValue': p['average_rating'], 'reviewCount': p['review_count']}
    return jsonld(obj)


def kattr(d, key):
    return f' data-{key}="{d[key]}"' if d.get(key) else ''


# ---- ugmonk-style variant pickers for products that come in colours / sizes
QTY_TIERS = [(1, None), (2, 0.15), (4, 0.36), (10, 0.53)]  # sample multi-buy pricing, same as the home page
COLOR_BAR = {'خاکستری تیره': ('#3d3d3b', '#fff'), 'خاکستری روشن': ('#cfcdc6', '#111'), 'مشکی': ('#151515', '#fff'), 'سفید': ('#f1efe9', '#111'),
             'نقره‌ای': ('#c9cbcd', '#111'), 'طلایی': ('#c8a456', '#111')}
FA_DIGITS = str.maketrans('۰۱۲۳۴۵۶۷۸۹', '0123456789')


def dims_wh(q):
    m = re.search(r'سایز\s*([۰-۹0-9]+)\s*در\s*([۰-۹0-9]+)', ptxt(q['short_description'])) or re.search(r'([۰-۹0-9]+)\s*[×x]\s*([۰-۹0-9]+)', q['name'])
    if not m:
        return None
    a, b = int(m.group(1).translate(FA_DIGITS)), int(m.group(2).translate(FA_DIGITS))
    return (max(a, b), min(a, b))


def size_icon(q, key):
    wh = dims_wh(q)
    if wh:
        w, h = wh
        scale = 64 / max(w, h)
        bw, bh = max(18, round(w * scale)), max(14, round(h * scale))
        return f'<span class="sz-ico" style="width:{bw}px;height:{bh}px">{fa(h)}×{fa(w)}</span>'
    n = 4 if key == '4' else 1
    return '<span class="sz-ico multi">' + '<i></i>' * n + '</span>'


def qty_cards(q):
    price, reg, _ = pinfo(q)
    out = ''
    for i, (n, d) in enumerate(QTY_TIERS):
        total = price if d is None else thousand(reg * n * (1 - d))
        save = reg * n - total
        badge = f'<span class="save-badge">{money_plain(save)} صرفه‌جویی</span>' if save > 0 else ''
        unit = f'هر عدد {money_plain(thousand(total / n))}' if n > 1 else 'تک'
        out += (f'<button type="button" class="qty-card{" active" if i == 0 else ""}" data-qty-pick="{n}" aria-pressed="{str(i == 0).lower()}">{badge}'
                f'<b>{fa(n)} عدد</b><small>{unit}</small></button>')
    return f'<h3 class="opt-title">تعداد</h3><div class="qty-cards">{out}</div>'


def variant_pickers(p, color_opts, sizes):
    """Colour cards with a coloured label bar, large size cards with a to-scale outline, qty cards."""
    out = ''
    if color_opts:
        cards = ''
        for c in color_opts:
            bg, fg = COLOR_BAR.get(c['label'], ('#ddd', '#111'))
            cards += (f'<button type="button" class="fmt{" active" if c["active"] else ""}{" oos" if c["oos"] else ""}" data-go="{c["id"]}"{kattr(c, "ck")} aria-pressed="{str(c["active"]).lower()}">'
                      f'<span class="ph"><img src="{c["img"]}" alt=""></span><span class="bar" style="background:{bg};color:{fg}">{c["label"]}</span>'
                      f'{"<span class=fmt-oos>ناموجود</span>" if c["oos"] else ""}</button>')
        active = next(c['label'] for c in color_opts if c['active'])
        out += f'<h3 class="opt-title">رنگ: <b data-color-label>{active}</b></h3><div class="fmts">{cards}</div>'
    else:
        attr, cols = colors(p)
        if cols:
            cards = ''
            for c in cols:
                bg, fg = COLOR_BAR.get(c, (SWATCH.get(c, '#ddd'), '#111'))
                cards += (f'<button type="button" class="fmt" data-pick-color="{c}" aria-pressed="false"><span class="ph swatch" style="background:{bg}"></span>'
                          f'<span class="bar" style="background:{bg};color:{fg}">{c}</span></button>')
            out += f'<h3 class="opt-title">{attr}: <b data-color-label>انتخاب کنید</b></h3><div class="fmts" data-color-required>{cards}</div>'
    if sizes and p['type'] != 'grouped':
        cards = ''
        active = ''
        for z in sizes:
            q = z['p']
            d = dims(q)
            if z['active']:
                active = z['label'] + (f'، {d}' if d else '')
            tag = f'<span class="tag {z["tag"][1]}">{z["tag"][0]}</span>' if z['tag'] else ''
            cards += (f'<button type="button" class="szc{" active" if z["active"] else ""}{"" if q["is_in_stock"] else " oos"}" data-go="{q["id"]}"{kattr(z, "sk")} '
                      f'data-size-text="{z["label"]}{"، " + d if d else ""}" aria-pressed="{str(z["active"]).lower()}">{tag}'
                      f'<span class="t"><b>{z["label"]}</b><small>{d or ("پک ۴ عددی" if z.get("sk") == "4" else "تکی")}</small></span>{size_icon(q, z.get("sk"))}</button>')
        out += f'<h3 class="opt-title">سایز: <b data-size-label>{active}</b></h3><div class="szcs">{cards}</div>'
    return out


def page_product_v2(p):
    title, vname, color_opts, sizes = variant_model(p)
    price, reg, rng = pinfo(p)
    imgs = p['images'] or [{'src': UP + '2023/01/empty-1.png', 'thumbnail': UP + '2023/01/empty-1.png'}]
    # gallery: product photos + one sample video slide in 2nd place
    media = [('img', im['src'], img_src(im)) for im in imgs]
    media.insert(min(1, len(media)), ('video', SAMPLE_VIDEO, img_src(imgs[0])))
    slides = ''.join(
        (f'<div class="pg-slide"><img src="{src}" alt="{esc(p["name"])}، تصویر {fa(i + 1)}"{"" if i == 0 else " loading=lazy"}></div>' if kind == 'img'
         else f'<div class="pg-slide" data-video><video src="{src}" poster="{poster}" muted loop playsinline preload="none"></video></div>')
        for i, (kind, src, poster) in enumerate(media))
    thumbs = ''.join(
        f'<button type="button" class="{"active" if i == 0 else ""}" data-slide="{i}" aria-label="{"ویدیو" if kind == "video" else "تصویر " + fa(i + 1)}">'
        f'<img src="{th}" alt="">{"<span class=play>" + mini_icon("play") + "</span>" if kind == "video" else ""}</button>'
        for i, (kind, _, th) in enumerate(media))
    pct = discount(p)
    flag = f'<span class="pg-flag save-badge">{fa(pct)}٪ تخفیف</span>' if pct and p['is_in_stock'] else ''
    gallery = f'''<div class="pg" data-gallery><div class="pg-thumbs">{thumbs}</div>
<div><div class="pg-stage">{flag}<div class="pg-track">{slides}</div>
<button class="pg-arrow prev" type="button" data-pg="-1" aria-label="قبلی">{icon('arrow-r')}</button><button class="pg-arrow next" type="button" data-pg="1" aria-label="بعدی">{icon('arrow-l')}</button>
<button class="pg-zoom" type="button" data-pg-zoom aria-label="بزرگ‌نمایی">{mini_icon('zoom')}</button></div>
<div class="pg-dots">{''.join('<span></span>' for _ in media)}</div></div></div>'''

    # option pickers
    color_html = ''
    if color_opts:
        tiles = ''.join(f'<button type="button" class="color{" active" if c["active"] else ""}{" oos" if c["oos"] else ""}" data-go="{c["id"]}"{kattr(c, "ck")} aria-pressed="{str(c["active"]).lower()}">'
                        f'<span class="ph"><img src="{c["img"]}" alt=""></span>{c["label"]}{" (ناموجود)" if c["oos"] else ""}</button>' for c in color_opts)
        active = next(c['label'] for c in color_opts if c['active'])
        color_html = f'<h3 class="opt-title">رنگ <span data-color-label>{active}</span></h3><div class="colors">{tiles}</div>'
    else:
        attr, cols = colors(p)
        if cols:
            tiles = ''.join(f'<button type="button" class="color" data-pick-color="{c}" aria-pressed="false"><span class="ph" style="background:{SWATCH.get(c, "#ddd")}"></span>{c}</button>' for c in cols)
            color_html = f'<h3 class="opt-title">{attr} <span data-color-label>انتخاب کنید</span></h3><div class="colors" data-color-required>{tiles}</div>'
    size_html = ''
    if sizes:
        cards = ''
        for z in sizes:
            q = z['p']
            tag = f'<span class="tag {z["tag"][1]}">{z["tag"][0]}</span>' if z['tag'] else ''
            bl = ''.join(f'<li>{b}</li>' for b in z['bullets'] if b)
            oos = '' if q['is_in_stock'] else '<small>ناموجود</small>'
            cards += (f'<button type="button" class="size{" active" if z["active"] else ""}{"" if q["is_in_stock"] else " oos"}" data-go="{q["id"]}"{kattr(z, "sk")} aria-pressed="{str(z["active"]).lower()}">{tag}'
                      f'<img src="{img_src(q["images"][0]) if q["images"] else ""}" alt=""><span><span class="nm">{z["label"]}</span><ul>{bl}</ul></span>'
                      f'<span class="pr">{opt_price(q)}{oos}</span></button>')
        size_html = f'<h3 class="opt-title">{"انتخاب محصول" if p["type"] == "grouped" else "انتخاب سایز"}</h3><div class="sizes">{cards}</div>'

    has_variants = bool(color_opts) or bool(colors(p)[1]) or (bool(sizes) and p['type'] != 'grouped')
    if has_variants:
        color_html, size_html = variant_pickers(p, color_opts, sizes), ''
    buy_id = sizes[0]['id'] if p['type'] == 'grouped' and sizes else p['id']
    buy_p = PBYID.get(buy_id, p)
    bprice, breg, _ = pinfo(buy_p)
    in_stock = buy_p['is_in_stock']
    atc_label = (f'افزودن به سبد خرید<span class="atc-sep" aria-hidden="true"></span>' + (old_price(breg) + ' ' if breg > bprice else '') + f'<span data-atc-price>{money(bprice)}</span>') if in_stock else 'اطلاع از موجود شدن'
    inst = ''
    if in_stock:
        inst = (f'<p class="inst-line">{CLOVER}<img src="https://lemomiz.com/wp-content/plugins/snapppay-woocommerce-gateway/assets/images/logo-bg.png" alt="">'
                f'<span>یا ۴ قسط <b data-inst>{money(bprice / 4)}</b> با ترب‌پی یا اسنپ‌پی، بدون کارمزد</span></p>')
    lead_m = re.search(r'<h2[^>]*>(.*?)</h2>', clean(p['description']))
    lead = ptxt(lead_m.group(1)) if lead_m else ''
    why = re.sub(r'<div class="variant-tiles">.*?</div>', '', short_desc(p), flags=re.S)
    why = re.sub(r'<p>(\s|<img[^>]*>|<a[^>]*>\s*</a>|\|)*</p>', '', why)
    attrs_rows = ''.join(f'<tr><th>{a["name"]}</th><td>{"، ".join(t["name"] for t in a["terms"])}</td></tr>' for a in p['attributes'])
    if dims(p):
        attrs_rows = f'<tr><th>ابعاد</th><td>{dims(p)}</td></tr>' + attrs_rows
    if p.get('sku'):
        attrs_rows += f'<tr><th>شناسه محصول</th><td dir="ltr" style="text-align:right">{esc(p["sku"])}</td></tr>'
    desc = clean(p['description'])
    cat = p['categories'][-1] if p['categories'] else None
    trail = [('خانه', 'index.html'), ('فروشگاه', 'shop.html')] + ([(cat['name'], f'category-{cat["slug"]}.html')] if cat else []) + [(esc(p['name']), None)]

    fk = fam_key(p['slug'])
    fam_attr = ''
    if fk:
        bs = {x['slug']: x['id'] for x in PRODUCTS}
        fmap = {f'{c}|{k}': bs[fam_slug(fk[0], c, k)] for c in ('d', 'l') for k, _ in FAMILY_DEF[fk[0]]['sizes'] if fam_slug(fk[0], c, k) in bs}
        fam_attr = f" data-family='{json.dumps(fmap)}'"
    summary = f'''<div class="ps" data-pid="{buy_id}"{fam_attr}>
<h1 class="h-serif" data-pname>{esc(p['name'] if has_variants else title)}</h1>
{f'<div class="variant-name" data-variant-name>{vname}</div>' if vname and not has_variants else ''}
{f'<p class="lead">{esc(lead)}</p>' if lead else ''}
<div class="stars-row">{stars_svg(5)}<a href="#reviews">{fa(p["review_count"] or 46)} نظر</a></div>
<div data-price-wrap>{price_block(buy_p)}</div>
<hr>
{color_html}{size_html}{qty_cards(buy_p) if has_variants and in_stock else ''}
<button class="atc atc-main" type="button" data-atc="{buy_id}"{'' if in_stock else ' data-notify'}>{atc_label}</button>
{f'<p class="atc-note">قیمت ویژه {SALE_NAME} {SALE_ENDS}</p>' if in_stock and breg > bprice else ''}
{inst}
<div class="trust3"><div>{mini_icon('truck')}ارسال رایگان سفارش‌های بالای ۲ میلیون</div><div>{mini_icon('pin')}طراحی و ساخت ایران</div><div>{mini_icon('shield')}ضمانت کیفیت ساخت</div></div>
<div class="wish-line"><button type="button" data-wish="{p["id"]}">{icon('heart')} افزودن به علاقه‌مندی‌ها</button><button type="button" data-share>{icon('share')} اشتراک‌گذاری</button></div>
<div class="acc">
  <details open><summary>چرا دوستش خواهید داشت</summary><div class="body">{why or '<p>محصولی ساده و ماندگار، از متریال طبیعی و ممتاز؛ برای میز کاری که سطح کار شما را بالاتر می‌برد.</p>'}</div></details>
  <details><summary>مشخصات و ابعاد</summary><div class="body"><table>{attrs_rows}</table></div></details>
  <details><summary>ارسال و مرجوعی</summary><div class="body"><ul><li>ارسال به سراسر ایران با پست پیشتاز و تیپاکس</li><li>آماده‌سازی و ارسال سفارش‌ها ۱ تا ۳ روز کاری</li><li>۷ روز ضمانت بازگشت کالا در صورت مغایرت یا آسیب‌دیدگی</li></ul><p><a href="terms.html">قوانین کامل ارسال و مرجوعی ←</a></p></div></details>
</div>
</div>'''

    addons = [x for x in by_slugs('coasters-f-d-4', 'felt-cable-organizers', 'mouspad-f-d-l', 'wrist-rest-right-hand-d', 'analog-paper-daily', 'coaster-f-l-1', 'notepad-refills-pack-slim') if x['id'] != p['id']]
    setups = [x for x in by_slugs('desk-organizer-small-pack', 'desk-organizer-medium-pack', 'desk-organizer-special-pack', 'monitor-stand', 'notepad-stand', 'metal-box-package') if x['id'] != p['id']]
    principles = [
        (UP + '2025/12/header-big-5-min.png', 'کیفیت در سادگی', 'کیفیت در سادگی، پیش‌شرط کیفیت در پیچیدگی است. کمتر می‌سازیم، اما بهتر.'),
        (UP + '2024/01/elt-desk-pad-light-mediumplus-gal4-min.png', 'ساخته‌شده برای ماندن', 'متریالی را برمی‌گزینیم که سال‌ها بماند و تا آخرین روز، همان حس روز نخست را داشته باشد.'),
        (UP + '2022/07/1401-05-09-00.36.57.jpg', 'جزئیات، یعنی احترام', 'ساعت‌ها صرف کوچک‌ترین جزئیات می‌کنیم، تا شما تنها به کارتان بیندیشید.'),
    ]
    pcards = ''.join(f'<div class="pcard"><div class="ph"><img src="{im}" alt="" loading="lazy"></div><div class="t"><h3>{t}</h3><p>{d}</p></div></div>' for im, t, d in principles)
    sticky_img = img_src(imgs[0])

    body = f'''<div class="container">{crumbs(trail)}
<div class="pdp">{gallery}{summary}</div></div>
{f'<section class="sec pd-desc" id="description"><div class="container-narrow"><div class="sec-title sm"><h2>درباره این محصول</h2></div><div class="entry">{desc}</div></div></section>' if desc else ''}
{rail('تکمیل‌کننده‌های میز شما', 'جزئیاتی که یک میز خوب را به میزی ممتاز بدل می‌کند', addons, 'rail-addons')}
<section class="sec sand"><div class="container"><div class="sec-head"><div><h2>اصول لمومیز</h2><p>اصولی که در طراحی، ساخت و بسته‌بندی هر قطعه به آن‌ها وفاداریم.</p></div></div><div class="principles">{pcards}</div></div></section>
{story_band()}
{reviews_block(p)}
{rail('مجموعه‌های کامل لمومیز', 'هماهنگ، آماده و درخور یک میز کار حرفه‌ای', setups, 'rail-setups')}
<div class="sticky-atc" aria-hidden="true" data-sticky><img src="{sticky_img}" alt=""><div class="t"><b>{esc(p["name"])}</b><span data-sticky-price>{(old_price(breg) + ' <span class=now>' + money(bprice) + '</span>') if breg > bprice else money(bprice)}</span></div>
<button class="atc" type="button" data-atc-proxy{'' if in_stock else ' disabled'}>{'افزودن به سبد خرید' if in_stock else 'ناموجود'}</button></div>
<div class="offer" data-offer role="dialog" aria-modal="true" aria-label="پیشنهاد ویژه"><div class="box"><div class="ph"><img src="{UP}2024/01/elt-desk-pad-light-mediumplus-gal2-min.png" alt=""></div>
<div class="c"><h3>۱۰٪ تخفیف نخستین خرید</h3><p>شماره موبایل خود را وارد کنید تا کد تخفیف و دعوت‌نامه جشنواره‌ها برایتان ارسال شود.</p>
<form data-offer-form><label class="sr-only" for="offer-m">شماره موبایل</label><input id="offer-m" type="tel" inputmode="numeric" placeholder="۰۹۱۲۰۰۰۰۰۰۰" required><button class="atc" style="margin-top:10px">ارسال کد تخفیف</button></form>
<button class="no" type="button" data-offer-close>نه، ممنون</button><small style="opacity:.5">پیشنهاد نمونه</small></div>
<button class="x" type="button" data-offer-close aria-label="بستن">×</button></div></div>
<div class="lightbox" data-lb role="dialog" aria-label="نمایش تصویر"><button class="icon-btn x" type="button" data-lb-close aria-label="بستن">{icon('close')}</button><img alt=""></div>'''
    layout(f'product-{p["slug"]}.html', f'{p["name"]} | لمومیز', body, 'shop', ptxt(p['short_description'])[:160], body_class='pdp', variant='pdp', head=product_ld(p, buy_p))


# ====================================================================== warm theme, site wide
# Every page shares header(), footer() and card(). Layouts follow ugmonk.com;
# copy is placeholder where marked "sample".

def jsonld(obj):
    return '<script type="application/ld+json">' + json.dumps(obj, ensure_ascii=False) + '</script>'


def canon(fname):
    """Live lemomiz.com URL for a generated file (used for rel=canonical)."""
    rev = {v: k for k, v in PAGE_FILES.items()}
    if fname in rev:
        k = rev[fname]
        return SITE + '/' + (k + '/' if k else '')
    m = re.match(r'^(product|category|post)-(.+)\.html$', fname)
    if m:
        kind, slug = m.groups()
        if kind == 'product':
            return f'{SITE}/shop/{slug}/'
        if kind == 'post':
            return f'{SITE}/blog/{slug}/'
        c = CBYSLUG.get(slug)
        par = next((x for x in CATS if c and x['id'] == c['parent']), None)
        return f'{SITE}/category/' + (par['slug'] + '/' if par else '') + slug + '/'
    return SITE + '/'


def crumbs(items):
    """Breadcrumb trail + BreadcrumbList schema. items: [(label, href or None)]"""
    parts, ld = [], []
    for i, (t, h) in enumerate(items):
        parts.append(f'<a href="{h}">{t}</a>' if h else f'<span aria-current="page">{t}</span>')
        if i < len(items) - 1:
            parts.append('<span aria-hidden="true">/</span>')
        ld.append({'@type': 'ListItem', 'position': i + 1, 'name': ptxt(t), **({'item': canon(h)} if h else {})})
    return (f'<nav class="crumbs" aria-label="مسیر">{"".join(parts)}</nav>' +
            jsonld({'@context': 'https://schema.org', '@type': 'BreadcrumbList', 'itemListElement': ld}))


def add_ids(html_):
    """Give h2/h3 headings ids and return (html, toc entries)."""
    found, n = {'h2': [], 'h3': []}, [0]

    def rep(m):
        n[0] += 1
        tag, attrs, inner = m.group(1), m.group(2), m.group(3)
        idm = re.search(r'id="([^"]+)"', attrs)
        hid = idm.group(1) if idm else f's{n[0]}'
        if ptxt(inner):
            found[tag].append((hid, ptxt(inner)))
        return f'<{tag} id="{hid}">{inner}</{tag}>'

    out = re.sub(r'<(h2|h3)([^>]*)>(.*?)</\1>', rep, html_, flags=re.S)
    return out, (found['h2'] or found['h3'])


def toc_html(toc, title='در این صفحه'):
    if len(toc) < 2:
        return ''
    items = ''.join(f'<li><a href="#{i}">{esc(t)}</a></li>' for i, t in toc)
    return f'<aside class="toc" aria-label="{title}"><b>{title}</b><ol>{items}</ol></aside>'


# ---------------------------------------------------------------- header / panels / footer
def panels():
    mobile = []
    for label, href, key, sub in MENU:
        subhtml = ''
        if sub:
            subhtml = '<ul class="sub-menu">' + ''.join(f'<li><a href="{h}">{t}</a></li>' for t, h in sub[1:]) + '</ul>'
        mobile.append(f'<li><a href="{href}">{label}</a>{subhtml}</li>')
    mobile += [f'<li><a href="{h}">{t}</a></li>' for t, h in FOOTER_LINKS[:2]]
    mobile += ['<li data-auth-only="out"><a href="my-account.html">ورود / عضویت</a></li>',
               '<li data-auth-only="in"><a href="my-account.html">حساب کاربری من</a></li>',
               '<li data-auth-only="in"><a href="my-account.html" data-logout>خروج</a></li>']
    return f'''
<div class="mobile-menu" data-panel="menu" aria-hidden="true"><div class="scrim" data-close></div><div class="panel">
  <div class="panel-head"><img src="assets/img/logo.svg" alt="lemomiz" width="100" height="20"><button class="icon-btn" data-close aria-label="بستن">{icon('close')}</button></div>
  <ul>{''.join(mobile)}</ul>
  <div style="margin-top:24px">{social_links()}</div>
</div></div>
<div class="search-drop" data-panel="search" role="dialog" aria-label="جستجو"><div class="scrim" data-close></div><div class="sd-panel"><div class="container inner"><button class="icon-btn close" data-close aria-label="بستن">{icon('close')}</button>
  <form data-search-form role="search"><label class="sr-only" for="search-input">جستجوی محصولات</label><input id="search-input" type="search" placeholder="جستجوی محصولات…" autocomplete="off"><button class="icon-btn" aria-label="جستجو">{icon('search')}</button></form>
  <p class="search-hint" id="search-hint">نام محصول را بنویسید، مثلا «دسک پد» یا «نوت پد»</p>
  <div class="search-results" id="search-results"></div>
</div></div></div>
<div class="cart-panel" data-panel="cart" role="dialog" aria-label="سبد خرید"><div class="scrim" data-close></div><div class="panel">
  <header><h3>سبد خرید</h3><button class="icon-btn" data-close aria-label="بستن">{icon('close')}</button></header>
  <div class="items" id="mini-cart-items"></div>
  <footer id="mini-cart-footer" hidden><div id="mini-cart-ship"></div><div class="subtotal-row"><span>جمع جزء:</span><span id="mini-cart-subtotal"></span></div>
  <a class="btn btn-outline btn-block" href="cart.html">مشاهده سبد خرید</a><a class="btn btn-block" href="checkout.html">تسویه حساب</a></footer>
</div></div>'''


def header(active=''):
    mega_cats = ['desk-pads', 'mousepads', 'coaster', 'organizers', 'notepad', 'paper-stands', 'monitor-stand', 'ergonomics', 'special-pack', 'bag']
    cats = ''
    for s_ in mega_cats:
        c = CBYSLUG.get(s_)
        if not c:
            continue
        im = (c.get('image') or {}).get('thumbnail') or (c.get('image') or {}).get('src', '')
        cats += f'<a class="mm-cat" href="category-{s_}.html"><span class="ph"><img src="{im}" alt="" loading="lazy"></span><span><b>{c["name"]}</b><small>{fa(c["count"])} محصول</small></span></a>'
    feat = ''
    for p in by_slugs('deskpad-f-d-l', 'desk-organizer-medium-pack', 'notepad-slim-black'):
        price, reg, rng = pinfo(p)
        pr = f'از {money(rng["min_amount"])}' if rng and rng['min_amount'] != rng['max_amount'] else (f'{old_price(reg)} <b>{money(price)}</b>' if reg > price else f'<b class="regular">{money(price)}</b>')
        feat += (f'<a class="mm-prod" href="product-{p["slug"]}.html"><span class="ph"><img {img_attrs(p["images"][0], "180px")} alt="" loading="lazy"></span>'
                 f'<b>{esc(p["name"])}</b><span class="p">{pr}</span></a>')
    mega = (f'<div class="mega"><div class="mega-inner2">'
            f'<div class="mm-col"><h4>دسته‌بندی‌ها</h4><div class="mm-cats">{cats}</div></div>'
            f'<div class="mm-col"><h4>محبوب‌ترین‌ها</h4><div class="mm-prods">{feat}</div></div>'
            f'<a class="mm-promo" href="yalda.html"><img src="{YALDA_BANNER_URL}" alt="جشنواره یلدا" loading="lazy"><span class="t"><b>🎁 {SALE_NAME}</b>تا ۳۰٪ تخفیف و بسته‌بندی هدیه رایگان</span></a>'
            f'</div><div class="mm-foot"><div class="container"><a href="shop.html">همه محصولات ←</a><a href="shop.html#best">پرفروش‌ترین‌ها</a><a href="bulk-purchase.html">هدایای سازمانی</a><a href="contact.html#faq">راهنمای انتخاب</a></div></div></div>')
    gifts = ('<ul class="drop">'
             '<li><a href="bulk-purchase.html#welcome-kit"><b>پک خوش‌آمدگویی</b><small>نخستین روز همکار تازه، به یاد ماندنی</small></a></li>'
             '<li><a href="bulk-purchase.html#occasions"><b>هدایای مناسبتی</b><small>یلدا، نوروز، روز کارمند و سالگرد سازمان</small></a></li>'
             '<li><a href="bulk-purchase.html#client-gifts"><b>هدیه ماندگار برای مشتریان</b><small>یادگاری از برند شما روی میز مشتریانتان</small></a></li>'
             '<li class="all"><a href="bulk-purchase.html">همه هدایای سازمانی ←</a></li></ul>')
    nav = [('محصولات', 'shop.html', mega, 'shop', 'has-mega'), ('پدهای رومیزی', 'category-desk-pads.html', '', 'desk-pads', ''),
           ('نظم‌دهنده‌ها', 'category-organizers.html', '', 'organizers', ''), ('هدایای سازمانی', 'bulk-purchase.html', gifts, 'bulk', 'has-drop'),
           ('مجله', 'blog.html', '', 'blog', '')]
    items = ''.join(f'<li class="{cls}{" current" if k == active else ""}"><a href="{h}"{" aria-haspopup=true" if m else ""}{" aria-current=page" if k == active else ""}>{t}</a>{m}</li>'
                    for t, h, m, k, cls in nav)
    items += f'<li class="{"current" if active == "yalda" else ""}"><a class="promo-link" href="yalda.html">🎁 {SALE_NAME}</a></li>'
    acc_links = ''.join(f'<li><a href="{h}">{t}</a></li>' for t, h in ACCOUNT_NAV[:-1])
    return f'''
<div class="announce" role="region" aria-label="اطلاعیه"><div class="container">
  <span>🎁 {SALE_NAME}: <a href="yalda.html">تا ۳۰٪ تخفیف روی همه محصولات ←</a></span><span class="sep" aria-hidden="true"></span>
  <span class="countdown" data-countdown="{SALE_ENDS_ISO}">پایان جشنواره …</span>
</div></div>
<header class="hdr site-header">
  <div class="container">
    <button class="icon-btn menu-toggle" data-open="menu" aria-label="منو">{icon('menu')}</button>
    <a class="logo" href="index.html" aria-label="لمومیز، صفحه اصلی"><img src="assets/img/logo.svg" alt="lemomiz" width="116" height="23"></a>
    <nav class="hdr-nav" aria-label="منوی اصلی"><ul>{items}</ul></nav>
    <ul class="hdr-icons">
      <li><button data-open="search" aria-label="جستجو">{icon('search')}</button></li>
      <li class="account-menu"><a class="acc-link" href="my-account.html" aria-label="حساب کاربری">{icon('user')}<span class="auth-dot" data-auth-only="in"></span></a>
        <div class="account-dropdown" data-auth-only="in"><div class="hello">سلام، <b data-user-name>کاربر لمومیز</b></div><ul>{acc_links}<li><a href="my-account.html" data-logout>خروج</a></li></ul></div></li>
      <li><button data-open="cart" aria-label="سبد خرید">{icon('bag')}<span class="cart-count" data-count="0">۰</span></button></li>
    </ul>
  </div>
</header>
{panels()}'''


FOOTER_SHOP = [('🎁 جشنواره یلدا', 'yalda.html'), ('دسک پد نمدی', 'category-desk-pads.html'), ('ماوس پد نمدی', 'category-mousepads.html'), ('زیرلیوانی نمدی', 'category-coaster.html'),
               ('نظم‌دهنده میز کار', 'category-organizers.html'), ('نوت پد فلزی', 'category-notepad.html'), ('استند یادداشت', 'category-paper-stands.html'),
               ('پایه مانیتور', 'category-monitor-stand.html'), ('پک‌های ویژه', 'category-special-pack.html')]


# ---------------------------------------------------------------- product card
def card_sub(p):
    d = dims(p)
    if d:
        return d
    return p['categories'][-1]['name'] if p['categories'] else ''


def card(p, order=0):
    price, reg, rng = pinfo(p)
    url = f'product-{p["slug"]}.html'
    imgs = p['images']
    main_attr = img_attrs(imgs[0]) if imgs else f'src="{UP}2023/01/empty-1.png"'
    alt = f'<img class="alt" {img_attrs(imgs[1])} alt="" loading="lazy">' if len(imgs) > 1 else ''
    pct = discount(p)
    if not p['is_in_stock']:
        badge = '<span class="pc-badge tag dark">ناموجود</span>'
    elif pct:
        badge = f'<span class="pc-badge save-badge">{fa(pct)}٪ تخفیف</span>'
    else:
        badge = ''
    if rng and rng['min_amount'] != rng['max_amount']:
        pr = f'از <b class="regular">{money(rng["min_amount"])}</b>'
    elif reg > price:
        pr = f'{old_price(reg)}<b>{money(price)}</b>'
    else:
        pr = f'<b class="regular">{money(price)}</b>'
    if p['is_in_stock'] and p['type'] == 'simple':
        quick = f'<button class="pc-quick" type="button" data-add="{p["id"]}">+ افزودن سریع</button>'
    elif p['is_in_stock']:
        quick = f'<a class="pc-quick" href="{url}">انتخاب گزینه‌ها</a>'
    else:
        quick = ''
    return (f'<li class="pc{"" if p["is_in_stock"] else " oos"}" data-price="{price}" data-date="{p["id"]}" data-order="{order}" data-stock="{1 if p["is_in_stock"] else 0}">'
            f'<div class="pc-media"><a class="pc-img" href="{url}" tabindex="-1" aria-hidden="true"><img {main_attr} alt="{esc(p["name"])}" loading="lazy" width="680" height="680">{alt}</a>'
            f'{badge}<button class="pc-wish" type="button" data-wish="{p["id"]}" aria-label="افزودن به علاقه‌مندی‌ها">{icon("heart")}</button>{quick}</div>'
            f'<h3 class="pc-title"><a href="{url}">{esc(p["name"])}</a></h3><p class="pc-sub">{card_sub(p)}</p>'
            f'<a class="pc-price" href="{url}" tabindex="-1">{pr}<span class="arr" aria-hidden="true">←</span></a></li>')


def grid(products, cols=4, list_id=''):
    lid = f' id="{list_id}"' if list_id else ''
    cls = '' if cols == 4 else f' cols-{cols}'
    return f'<ul class="pc-grid{cls}"{lid}>' + ''.join(card(p, i) for i, p in enumerate(products)) + '</ul>'


def post_cats(p):
    e = p.get('_embedded', {})
    return [t['name'] for grp in e.get('wp:term', []) for t in grp if t.get('taxonomy') == 'category']


def post_img(p, big=False):
    fm = (p.get('_embedded', {}).get('wp:featuredmedia') or [{}])[0]
    sizes = (fm.get('media_details') or {}).get('sizes') or {}
    pick = (sizes.get('large') if big else None) or sizes.get('medium_large') or sizes.get('large') or {}
    return pick.get('source_url') or fm.get('source_url', '')


def read_time(p):
    words = len(ptxt(p['content']['rendered']).split())
    return max(1, round(words / 200))


def post_card(p, tag='h3', feature=False):
    cats = post_cats(p)
    url = f'post-{p["slug"]}.html'
    cl = 'jcard jfeature' if feature else 'jcard'
    return (f'<article class="{cl}" data-cats="{"|".join(cats)}"><a class="ph" href="{url}" tabindex="-1" aria-hidden="true"><img src="{post_img(p, feature)}" alt="" loading="lazy"></a>'
            f'<div><div class="meta"><span>{"، ".join(cats)}</span><time datetime="{p["date"][:10]}">{jdate(p["date"])}</time><span>{fa(read_time(p))} دقیقه مطالعه</span></div>'
            f'<{tag}><a href="{url}">{p["title"]["rendered"]}</a></{tag}><p>{esc(ptxt(p["excerpt"]["rendered"]))[:260]}</p></div></article>')


def sec_title(title, sub='', tag='h2'):
    return f'<div class="sec-title"><{tag}>{title}</{tag}>{f"<p>{sub}</p>" if sub else ""}</div>'


SAMPLE_QUOTES = [
    ('lemo-P10-01-min-q09a57johfjdcrlxax2iufal4i9ist6o4oic5p09kg.png', 'میز کارم حالا همان‌قدر آرام است که می‌خواستم؛ هر جزئیاتش پیداست که با وسواس ساخته شده.', 'سارا م.', 'معمار'),
    ('lemo-P02-qmz9gv1csxipazwmjjyxlyl2gaantl7a6lhkcmr628.jpg', 'نوت پد فلزی، مهم‌ترین ابزار صبح‌های من شده؛ سنگین، دقیق و واقعا لوکس.', 'رضا ن.', 'مدیر محصول'),
    ('lemo-P01-01-min-q09a2ljthzyp3regjsftx30hpz4tf2tifr9s60vmuo.png', 'از وقتی دسک‌پد لمومیز رو گذاشتم، میز کارم آروم‌تر و مرتب‌تر شده و دیگه دلم نمیاد شلوغش کنم.', 'مریم ک.', 'طراح محصول'),
    ('lemo-P04-01-min-q09a3xhl6jsbjvgtrv5sy8x00mkjbn3tmcjjn4wk1c.png', 'برای تیم ۸ نفره‌مون هدیه گرفتیم. کیفیت دوخت و بسته‌بندی واقعا حرفه‌ای بود.', 'امیرحسین ت.', 'مدیر استودیو'),
    ('lemo-P07-01-min-q09a4lxe48prxqhbt5q3r2qzgn82vrsudpi64bwbjk.png', 'لیست کارهای آنالوگ کمکم کرد صبح‌ها با تمرکز شروع کنم و گوشی رو کنار بذارم.', 'علی ر.', 'برنامه‌نویس'),
    ('lemo-P11-01-min-q09a5raagyae4kt93nlossb9llk8agd17e7j8i6zxs.png', 'بافت نمد توی عکاسی محصول فوق‌العاده‌ست. چند ماهه هر روز ازش استفاده می‌کنم.', 'نگار ف.', 'عکاس'),
]


BRANDS = ['bit', 'celever', 'dg', 'doctor', 'gashtavar', 'goldiran', 'hamrah1', 'herba', 'ilia', 'limo', 'mammut', 'max', 'mofid', 'petro', 'rand', 'snapp', 'vda', 'yazd']


# ---------------------------------------------------------------- home


# ---------------------------------------------------------------- shop + categories
CAT_BANNER = {
    'desk-pads': '2024/01/elt-desk-pad-light-mediumplus-gal2-min.png', 'mousepads': '2024/01/elt-desk-pad-light-mediumplus-gal4-min.png',
    'coaster': '2024/01/elt-desk-pad-light-mediumplus-gal6-min.png', 'special-pack': '2024/01/elt-desk-pad-light-mediumplus-gal3-min.png',
    'notepad': '2024/04/Grovemade-Refillable-Metal-Notepad-01-1200x901-1.jpg', 'paper-stands': '2025/11/analog-paper-stand.webp',
    'monitor-stand': '2023/11/lemomiz-monitor-stand-walnut04.jpg', 'desk-stands': '2023/11/lemomiz-monitor-stand-walnut04.jpg',
}
SHOP_SECTIONS = ['special-pack', 'desk-pads', 'mousepads', 'coaster', 'organizers', 'notepad', 'paper-stands', 'monitor-stand', 'ergonomics', 'bag']


def cat_chips(active=''):
    act = CBYSLUG.get(active)
    if act and (act['parent'] or any(c['parent'] == act['id'] for c in CATS)):
        root = act['parent'] or act['id']
        group = [x for x in CATS if x['id'] == root] + [x for x in CATS if x['parent'] == root]
    else:
        group = [CBYSLUG[s] for s in SHOP_CATS]
    root_id = group[0]['id'] if act and (act['parent'] or any(c['parent'] == act['id'] for c in CATS)) else None
    li = ''.join(f'<li><a class="{"active" if c["slug"] == active else ""}" href="category-{c["slug"]}.html"{" aria-current=page" if c["slug"] == active else ""}>'
                 f'{("همه " + c["name"]) if c["id"] == root_id else c["name"]}</a></li>' for c in group)
    return f'<ul class="chips"><li><a href="shop.html"{" class=active" if not active else ""}>همه محصولات</a></li>{li}</ul>'


def toolbar2(n):
    return f'''<div class="toolbar2"><span id="shop-count">نمایش {fa(n)} محصول</span>
<div class="flex"><label class="toggle"><input type="checkbox" data-instock> فقط کالاهای موجود</label>
<label class="sr-only" for="sort">مرتب‌سازی</label><select id="sort" data-sort><option value="default">مرتب‌سازی پیش‌فرض</option><option value="date">جدیدترین</option><option value="price-asc">ارزان‌ترین</option><option value="price-desc">گران‌ترین</option></select></div></div>'''


def page_shop():
    shown, secs = set(), ''
    for s in SHOP_SECTIONS:
        items = [p for p in in_cat(s) if p['id'] not in shown]
        if not items:
            continue
        shown.update(p['id'] for p in items)
        c = CBYSLUG[s]
        secs += (f'<section><div class="subhead"><h2>{c["name"]}</h2><a href="category-{s}.html">مشاهده همه {c["name"]} ←</a></div>'
                 f'{grid(items, 3 if len(items) % 3 == 0 else 4)}</section>')
    body = f'''<div class="banner"><img src="{UP}2024/12/Lemomiz-Shop.png" alt="فروشگاه لمومیز"></div>
<div class="container">{crumbs([("خانه", "index.html"), ("فروشگاه", None)])}
<header class="phead"><h1>فروشگاه لمومیز</h1><p>هر آنچه یک میز کار ممتاز به آن نیاز دارد: دسک پد و ماوس پد نمدی، زیرلیوانی، نوت پد فلزی، استند یادداشت، پایه مانیتور و نظم‌دهنده‌ها؛ از متریال طبیعی و ماندگار، با دقتی بی‌وقفه.</p></header>
{cat_chips()}{secs}</div>
{quotes_block()}'''
    layout('shop.html', 'فروشگاه اکسسوری میز کار | لمومیز', body, 'shop', 'خرید دسک پد نمدی، ماوس پد، زیرلیوانی، نوت پد فلزی و نظم‌دهنده میز کار از لمومیز.')


def page_category(c):
    items = in_cat(c['slug'])
    trail = [('خانه', 'index.html'), ('فروشگاه', 'shop.html')]
    if c['parent']:
        par = next((x for x in CATS if x['id'] == c['parent']), None)
        if par:
            trail.append((par['name'], f'category-{par["slug"]}.html'))
    trail.append((c['name'], None))
    par = next((x for x in CATS if x['id'] == c['parent']), None) if c['parent'] else None
    par_slug, par_name = (par['slug'], par['name']) if par else ('', '')
    ban = CAT_BANNER.get(c['slug'])
    intro = CAT_INTRO.get(c['slug'], f'محصولات {c["name"]} لمومیز؛ ساده، بادوام و ساخته‌شده برای میز کار شما.')
    extra = cat_extra(c['slug'])
    rel_posts = [p for p in POSTS if 'محصولات' in post_cats(p) or 'چیدمان' in post_cats(p)][:3]
    body = f'''{f'<div class="banner"><img src="{UP}{ban}" alt="{c["name"]} لمومیز"></div>' if ban else ''}
<div class="container">{crumbs(trail)}
{f'<a class="back-link" href="category-{par_slug}.html">{icon("arrow-r")} بازگشت به {par_name}</a>' if par_slug else ''}
<header class="phead"><h1>{c["name"]}</h1><p>{intro}</p></header>
{cat_chips(c["slug"])}{toolbar2(len(items))}
{grid(items, 3, 'shop-products') if items else '<div class="empty-state">محصولی در این دسته پیدا نشد.</div>'}</div>
<div style="height:56px"></div>
{extra.replace('class="section" style="background:var(--c-surface)"', 'class="sec seo-copy"') if extra else ''}
{quotes_block()}
<section class="sec sand"><div class="container">{sec_title('بیشتر بخوانید', 'راهنماها و ایده‌هایی برای انتخاب و چیدمان')}<div class="jgrid">{''.join(post_card(p) for p in rel_posts)}</div></div></section>'''
    ld = jsonld({'@context': 'https://schema.org', '@type': 'CollectionPage', 'name': c['name'], 'description': intro, 'url': canon(f'category-{c["slug"]}.html')})
    layout(f'category-{c["slug"]}.html', f'خرید {c["name"]} | لمومیز', body, 'desk-pads' if c['slug'] == 'desk-pads' else ('organizers' if c['slug'] == 'organizers' else 'shop'), intro[:155], head=ld)


# ---------------------------------------------------------------- journal
def page_blog():
    chips = ''.join(f'<li><button type="button" class="{"active" if i == 0 else ""}" data-cat="{"all" if i == 0 else c}">{c}</button></li>' for i, c in enumerate(BLOG_CATS))
    body = f'''<div class="container">{crumbs([("خانه", "index.html"), ("مجله لمومیز", None)])}
<header class="phead stack"><h1>مجله لمومیز</h1><p>یادداشت‌هایی درباره چیدمان، تمرکز و کیفیت کار؛ از انتخاب دسک پد تا رشد حرفه‌ای.</p></header>
<ul class="chips" data-blog-filter>{chips}</ul>
{post_card(POSTS[0], 'h2', feature=True)}
<div class="jgrid">{''.join(post_card(p, 'h2') for p in POSTS[1:])}</div></div><div style="height:72px"></div>'''
    layout('blog.html', 'مجله لمومیز: ایده‌های چیدمان و میز کار', body, 'blog', 'مقاله‌های لمومیز درباره چیدمان میز کار، دسک پد نمدی، بهره‌وری، دورکاری و رزومه‌نویسی.')


def page_post(i, p):
    cats = post_cats(p)
    fm = post_img(p, True)
    html_, toc = add_ids(clean(p['content']['rendered']))
    newer = POSTS[i - 1] if i > 0 else None
    older = POSTS[i + 1] if i + 1 < len(POSTS) else None
    nav = '<div class="post-nav">'
    nav += f'<a href="post-{older["slug"]}.html"><small>نوشته قبلی</small><div><b>{older["title"]["rendered"]}</b></div></a>' if older else '<span></span>'
    nav += f'<a class="next" href="post-{newer["slug"]}.html"><small>نوشته بعدی</small><div><b>{newer["title"]["rendered"]}</b></div></a>' if newer else '<span></span>'
    nav += '</div>'
    url = canon(f'post-{p["slug"]}.html')
    share = (f'<div class="share">{icon("share")} اشتراک‌گذاری: '
             f'<a href="https://t.me/share/url?url={url}" target="_blank" rel="noopener" aria-label="تلگرام">{icon("telegram")}</a>'
             f'<a href="https://www.linkedin.com/sharing/share-offsite/?url={url}" target="_blank" rel="noopener" aria-label="لینکدین">{icon("linkedin")}</a></div>')
    related = [x for x in POSTS if x['id'] != p['id'] and set(post_cats(x)) & set(cats)][:3] or [x for x in POSTS if x['id'] != p['id']][:3]
    prods = by_slugs('deskpad-f-d-l', 'mouspad-f-d-l', 'coasters-f-d-4', 'desk-organizer-medium-pack')
    title = ptxt(p['title']['rendered'])
    body = f'''<div class="container">{crumbs([("خانه", "index.html"), ("مجله لمومیز", "blog.html"), (title, None)])}</div>
<header class="ahead container"><span class="eyebrow">{"، ".join(cats)}</span><h1>{p["title"]["rendered"]}</h1>
<div class="meta"><span>نویسنده: تیم لمومیز</span><time datetime="{p["date"][:10]}">{jdate(p["date"])}</time><span>{fa(read_time(p))} دقیقه مطالعه</span></div></header>
{f'<div class="acover"><img src="{fm}" alt="{esc(title)}"></div>' if fm else ''}
<div class="abody"><article class="entry">{html_}{share}
<div class="author"><img src="assets/img/favicon.png" alt=""><div><b>تیم لمومیز</b><small>استودیو طراحی محصول لمومیز</small></div></div>{nav}</article>
{toc_html(toc, 'فهرست مطالب')}</div>
<section class="sec sand"><div class="container">{sec_title('برگزیده‌های لمومیز', 'برای میزی آرام، دقیق و درخور ایده‌های شما')}{grid(prods)}</div></section>
<section class="sec"><div class="container">{sec_title('نوشته‌های مرتبط')}<div class="jgrid">{''.join(post_card(x) for x in related)}</div></div></section>'''
    ld = jsonld({'@context': 'https://schema.org', '@type': 'BlogPosting', 'headline': title, 'image': fm, 'datePublished': p['date'],
                 'dateModified': p.get('modified', p['date']), 'author': {'@type': 'Organization', 'name': 'لمومیز'},
                 'publisher': {'@type': 'Organization', 'name': 'لمومیز', 'logo': {'@type': 'ImageObject', 'url': UP + '2023/01/lemomiz-logo.svg'}},
                 'mainEntityOfPage': url, 'inLanguage': 'fa-IR'})
    layout(f'post-{p["slug"]}.html', title, body, 'blog', ptxt(p['excerpt']['rendered'])[:160], head=ld)


# ---------------------------------------------------------------- about / contact / bulk / legal
def page_about():
    c = clean(PAGES['about-us']['content']['rendered'])
    for _ in range(2):
        c = re.sub(r'^.*?</h2>\n', '', c, count=1, flags=re.S)
    c = re.sub(r'^(\s*</a>)+', '', c)
    parts = re.split(r'<h3>(.*?)</h3>', c)
    lead, secs = parts[0], list(zip(parts[1::2], parts[2::2]))
    imgs = [UP + '2025/12/header-big-5-min.png', UP + '2022/07/1401-05-09-00.36.57.jpg', UP + '2024/01/elt-desk-pad-light-mediumplus-gal4-min.png',
            UP + '2024/01/elt-desk-pad-light-mediumplus-gal7-min.png', UP + '2024/01/elt-desk-pad-light-mediumplus-gal2-min.png']
    rows = ''.join(f'<div class="alt"><div class="ph"><img src="{imgs[k % len(imgs)]}" alt="" loading="lazy"></div><div><h2>{t}</h2>{b}</div></div>' for k, (t, b) in enumerate(secs))
    pcards = ''.join(f'<div class="pcard"><div class="t"><h3>{t}</h3><p>{d}</p></div></div>' for t, d in [
        ('کیفیت در سادگی', 'کمتر می‌سازیم، اما بهتر؛ محصولاتی که استفاده از آن‌ها هر روز لذتی تازه است.'),
        ('ساخته‌شده برای ماندن', 'متریالی را برمی‌گزینیم که سال‌ها بماند و تا آخرین روز، همان حس روز نخست را داشته باشد.'),
        ('ساخت ایران، با استاندارد جهانی', 'چوب، نمد و فلز محصولات ما را استادکارانی ایرانی، با دقتی بی‌وقفه می‌سازند.')])
    body = f'''<section class="hero2"><img src="{UP}2025/12/header-big-5-min.png" alt=""><div class="in"><span class="pill">داستان ما</span><h1>لمومیز، استودیو طراحی محصول</h1><p>زیبایی و پرستیژ میز کار، در خدمت ارتقای عملکرد</p></div></section>
<div class="container">{crumbs([("خانه", "index.html"), ("درباره ما", None)])}</div>
<section class="sec" style="padding-top:24px"><div class="container"><div class="bigquote">«این لحظه، یک‌بار اتفاق می‌افتد و ما موظفیم در آن بهترین باشیم.»<small style="display:block;font-size:15px;color:var(--muted);margin-top:10px">ایچی‌گو ایچی‌اِه، قدردانی از تکرارناپذیری لحظه حال</small></div></div></section>
<section class="sec" style="padding-top:0"><div class="container alt-rows">{rows}</div></section>
<section class="sec sand"><div class="container">{sec_title('اصول لمومیز')}<div class="principles">{pcards}</div></div></section>
{logos_strip()}
{story_band()}
<section class="sec"><div class="container center"><h2 style="font-size:30px;font-weight:500">زمین را بهتر از آنچه یافته‌اید، به جا بگذارید.</h2><p style="color:var(--ink-2)">اگر چیزی نظرتان را جلب کرد، افتخار می‌دهیم میز کارتان را با هم بسازیم.</p><a class="btn-red" href="shop.html">مشاهده محصولات ←</a></div></section>'''
    layout('about.html', 'درباره لمومیز: استودیو طراحی و ساخت اکسسوری میز کار', body, 'about', 'لمومیز، استودیو طراحی محصول: از ۱۳۹۹ اکسسوری میز کار را با وسواس بر جزئیات طراحی می‌کند؛ طراحی و ساخت ایران.')


FAQ = [
    ('سفارش من چند روزه ارسال می‌شود؟', 'سفارش‌ها معمولا ظرف ۱ تا ۳ روز کاری آماده و ارسال می‌شوند. کد رهگیری از طریق پیامک برای شما فرستاده می‌شود. (نمونه)'),
    ('امکان مرجوع کردن کالا وجود دارد؟', 'در صورت آسیب‌دیدگی یا مغایرت، تا ۷ روز پس از دریافت می‌توانید درخواست مرجوعی ثبت کنید. جزئیات در صفحه قوانین آمده است. (نمونه)'),
    ('خرید اقساطی چطور انجام می‌شود؟', 'در مرحله پرداخت، ترب‌پی یا اسنپ‌پی را انتخاب کنید تا مبلغ سفارش در ۴ قسط و بدون کارمزد پرداخت شود.'),
    ('برای خرید سازمانی و عمده باید چه کار کنم؟', 'برای سفارش‌های بالای ۵۰ عدد، از صفحه هدایای سازمانی درخواست ثبت کنید یا با پشتیبانی در تلگرام در ارتباط باشید.'),
    ('دسک پد نمدی را چطور تمیز کنم؟', 'برای تمیز کردن روزانه، جاروی شارژی یا غلتک پرزگیر کافی است. از شستشو با آب داغ خودداری کنید.'),
]


def faq_block(items=FAQ, title='سوالات متداول'):
    qs = ''.join(f'<details><summary>{q}</summary><div class="a">{a}</div></details>' for q, a in items)
    ld = jsonld({'@context': 'https://schema.org', '@type': 'FAQPage',
                 'mainEntity': [{'@type': 'Question', 'name': q, 'acceptedAnswer': {'@type': 'Answer', 'text': a}} for q, a in items]})
    return f'<section class="sec" id="faq"><div class="container">{sec_title(title)}<div class="faq">{qs}</div></div></section>', ld


def page_contact():
    faq, ld = faq_block()
    body = f'''<div class="container">{crumbs([("خانه", "index.html"), ("تماس با ما", None)])}
<header class="phead stack"><h1>تماس با لمومیز</h1><p>هر پرسش شما برای ما اهمیت دارد. برای پیگیری سفارش، مشاوره خرید یا همکاری، از راه‌های زیر با ما در ارتباط باشید.</p></header>
<div class="info3">
  <div class="icard"><h2>{icon('mail')} پشتیبانی</h2><p>پیگیری سفارشات:<br><a href="mailto:support@lemomiz.com"><b>support@lemomiz.com</b></a></p><p>مدیریت و همکاری:<br><a href="mailto:info@lemomiz.com"><b>info@lemomiz.com</b></a></p><p><a href="tel:+989373293393"><b>۰۹۳۷۳۲۹۳۳۹۳</b></a></p></div>
  <div class="icard"><h2>{icon('clock')} ساعت کاری و آدرس</h2><p>ساعت کاری ما از ۱۰ صبح تا ۵ عصر است. در حال حاضر امکان مراجعه حضوری نداریم؛ از ایمیل یا ادمین تلگرام <a href="https://t.me/lemomizadmin" target="_blank" rel="noopener">lemomizadmin@</a> استفاده کنید.</p><p>ایران، مشهد، بلوار مجد، مجتمع مجد ۲-S1 (ضامن آهو)، طبقه ۱ واحد ۱۱۴</p></div>
  <div class="icard"><h2>{icon('share')} شبکه‌های اجتماعی</h2><p>ما را دنبال کنید و از آخرین اخبار لمومیز باخبر شوید. اگر سازنده‌ای با استانداردهای ما هستید، برای همکاری پیام بدهید.</p>{social_links()}</div>
</div>
<section class="sec"><div class="panel2" style="max-width:820px;margin:0 auto"><h2 style="font-size:24px;font-weight:500;margin-top:0">پیام بفرستید</h2>
<form class="form-grid" data-demo-form="پیام شما ارسال شد (نمونه)"><div class="field"><label for="c-n">نام <span class="req">*</span></label><input id="c-n" required autocomplete="name"></div>
<div class="field"><label for="c-m">موبایل یا ایمیل <span class="req">*</span></label><input id="c-m" required></div>
<div class="field full"><label for="c-s">موضوع</label><select id="c-s"><option>پیگیری سفارش</option><option>مشاوره خرید</option><option>خرید سازمانی</option><option>همکاری</option><option>سایر</option></select></div>
<div class="field full"><label for="c-t">پیام <span class="req">*</span></label><textarea id="c-t" required></textarea></div>
<div class="full"><button class="atc" style="max-width:220px;min-height:50px">ارسال پیام</button></div></form></div></section></div>
{faq}'''
    layout('contact.html', 'تماس با لمومیز', body, 'contact', 'راه‌های ارتباط با لمومیز: ایمیل پشتیبانی، تلفن، تلگرام و آدرس استودیو در مشهد.', head=ld)


GIFT_PROGRAMMES = [
    ('welcome-kit', 'پک خوش‌آمدگویی', 'نخستین روز کاری، آغاز یک همراهی است. میزی آراسته با دسک پد، زیرلیوانی و نوت پد لمومیز، به همکار تازه می‌گوید که از همین امروز جزئی از تیمی است که به جزئیات اهمیت می‌دهد.',
     ['desk-organizer-small-pack', 'desk-organizer-medium-pack', 'notepad-slim-black']),
    ('occasions', 'هدایای مناسبتی', 'یلدا، نوروز، روز کارمند یا سالگرد سازمان؛ هدیه‌ای که هر روز روی میز دیده می‌شود، قدردانی را ماندگار می‌کند. بسته‌بندی ویژه هر مناسبت و کارت پیام اختصاصی.',
     ['desk-organizer-special-pack', 'deskpad-f-d-l', 'coasters-f-d-4']),
    ('client-gifts', 'هدیه ماندگار برای مشتریان', 'یادگاری از برند شما بر میز مشتریانتان؛ محصولی ممتاز با لوگو یا پیام اختصاصی که هر روز، کیفیت همکاری با شما را یادآوری می‌کند.',
     ['notepad-slim-gold', 'mouspad-f-d-l', 'felt-cable-organizers']),
]


def gift_programmes():
    out = ''
    for i, (anchor, title, text, slugs) in enumerate(GIFT_PROGRAMMES):
        cls = ' sand' if i % 2 == 0 else ''
        out += (f'<section class="sec gift-prog{cls}" id="{anchor}"><div class="container"><div class="gp-head"><div><span class="eyebrow-plain">{fa(i + 1)} از ۳</span><h2>{title}</h2></div>'
                f'<p>{text}</p></div>{grid(by_slugs(*slugs), 3)}<p class="center sec-cta"><a class="btn" href="#bulk-form">درخواست {title} ←</a></p></div></section>')
    return out


def page_bulk():
    c = clean(PAGES['bulk-purchase']['content']['rendered'])
    c = re.sub(r'^<h2>[^<]*</h2>\n', '', c)
    picks = by_slugs('desk-organizer-special-pack', 'desk-organizer-medium-pack', 'desk-organizer-small-pack', 'notepad-slim-black', 'deskpad-f-d-l', 'coasters-f-d-4')
    faq, ld = faq_block(FAQ[2:4] + [('امکان چاپ لوگو روی محصولات هست؟', 'برای سفارش‌های سازمانی، امکان شخصی‌سازی بسته‌بندی و حک یا چاپ لوگو روی برخی محصولات وجود دارد. (نمونه)')], 'سوالات خرید سازمانی')
    body = f'''<section class="hero2 short"><img src="{UP}2024/01/elt-desk-pad-light-mediumplus-gal7-min.png" alt=""><div class="in"><span class="pill">بالای ۵۰ عدد</span>
<h1>هدایای سازمانی و خرید عمده لمومیز</h1><p>هدیه‌ای ماندگار و درخور برای همکاران، مشتریان و تیم شما؛ با قیمت ویژه و امکان شخصی‌سازی.</p>
<a class="btn-red" href="#bulk-form">ثبت درخواست ←</a></div></section>
<div class="container">{crumbs([("خانه", "index.html"), ("هدایای سازمانی", None)])}</div>
{logos_strip()}
<section class="sec"><div class="container">{sec_title('سفارش سازمانی در ۴ قدم')}<ol class="steps4">
<li><b>ثبت درخواست</b><p>تعداد، محصولات و زمان تحویل را در فرم بنویسید.</p></li>
<li><b>مشاوره و پیش‌فاکتور</b><p>کارشناس ما برای انتخاب بهترین ترکیب با شما تماس می‌گیرد.</p></li>
<li><b>شخصی‌سازی</b><p>بسته‌بندی، کارت پیام یا لوگوی برند شما.</p></li>
<li><b>تولید و ارسال</b><p>بسته‌بندی با حوصله و ارسال به هر نقطه از ایران.</p></li></ol></div></section>
{gift_programmes()}
<section class="sec" id="bulk-form"><div class="container"><div class="panel2" style="max-width:820px;margin:0 auto"><h2 style="font-size:24px;font-weight:500;margin-top:0">درخواست خرید سازمانی</h2>
<form class="form-grid" data-demo-form="درخواست شما ثبت شد (نمونه)"><div class="field"><label for="b-c">نام شرکت <span class="req">*</span></label><input id="b-c" required autocomplete="organization"></div>
<div class="field"><label for="b-n">نام و نام خانوادگی <span class="req">*</span></label><input id="b-n" required autocomplete="name"></div>
<div class="field"><label for="b-m">موبایل <span class="req">*</span></label><input id="b-m" type="tel" required></div>
<div class="field"><label for="b-q">تعداد تقریبی <span class="req">*</span></label><select id="b-q" required><option value="">انتخاب کنید</option><option>۵۰ تا ۱۰۰</option><option>۱۰۰ تا ۳۰۰</option><option>بیش از ۳۰۰</option></select></div>
<div class="field full"><label for="b-t">توضیحات</label><textarea id="b-t" placeholder="محصولات مورد نظر، زمان تحویل، نیاز به لوگو و…"></textarea></div>
<div class="full"><button class="atc" style="max-width:240px;min-height:50px">ثبت درخواست</button></div></form></div></div></section>
{faq}
<section class="sec seo-copy"><div class="container"><div class="entry">{c}</div></div></section>'''
    layout('bulk-purchase.html', 'هدایای سازمانی و خرید عمده | لمومیز', body, 'bulk', 'خرید عمده و هدایای سازمانی لمومیز با قیمت ویژه برای سفارش‌های بالای ۵۰ عدد و امکان شخصی‌سازی.', head=ld)


def page_legal(slug, fname, title):
    raw = clean(PAGES[slug]['content']['rendered'])
    if '<h2' not in raw:  # promote the top heading level so the page reads H1 > H2 > H3
        top = next((h for h in ('h3', 'h4', 'h5') if '<' + h in raw), None)
        if top:
            nxt = 'h' + str(int(top[1]) + 1)
            raw = re.sub(r'<(/?)' + nxt + r'\b', r'<\1h3', raw)
            raw = re.sub(r'<(/?)' + top + r'\b', r'<\1h2', raw)
    html_, toc = add_ids(raw)
    body = f'''<div class="container">{crumbs([("خانه", "index.html"), (title, None)])}<header class="phead stack"><h1>{title}</h1></header></div>
<div class="legal">{toc_html(toc) or '<span></span>'}<article class="entry">{html_}</article></div>'''
    layout(fname, f'{title} | لمومیز', body)


# ---------------------------------------------------------------- shop flow
def simple_head(title, sub=''):
    return f'<header class="phead stack"><h1>{title}</h1>{f"<p>{sub}</p>" if sub else ""}</header>'


def page_cart():
    recs = by_slugs('coasters-f-d-4', 'felt-cable-organizers', 'mouspad-f-d-l', 'analog-paper-daily')
    body = f'''<div class="container">{simple_head('سبد خرید')}{steps(0)}<div id="cart-page"></div></div>
<section class="sec">{f'<div class="container">{sec_title("تکمیل‌کننده‌های سفارش شما")}{grid(recs)}</div>'}</section>'''
    layout('cart.html', 'سبد خرید | لمومیز', body)


def page_checkout():
    pays = [('torobpay', 'ترب‌پی، خرید اقساطی', '۴ قسط بدون کارمزد', UP + '2025/10/torobpay.png'),
            ('snapppay', 'اسنپ‌پی، خرید اقساطی', '۴ قسط ماهانه بدون سود', UP + '2025/12/snapp-pay.e0f63c71.svg'),
            ('zarinpal', 'پرداخت امن زرین‌پال', 'پرداخت با کلیه کارت‌های عضو شتاب', 'https://cdn.zarinpal.com/badges/trustLogo/1.png'),
            ('melli', 'درگاه بانک ملی', 'پرداخت مستقیم از درگاه بانک ملی', ''),
            ('nopay', 'نوپی', 'خرید اعتباری', UP + '2025/08/Nopay-Logo-181x250-1.png'),
            ('c2c', 'کارت به کارت', 'پس از ثبت سفارش، رسید را بارگذاری کنید', '')]

    def pay_row(i, k, t, s, img):
        logo = f'<img src="{img}" alt="">' if img else ''
        checked = 'checked' if i == 0 else ''
        return f'<label class="pay-method"><input type="radio" name="pay" value="{k}" {checked}>{logo}<span><b>{t}</b><small>{s}</small></span></label>'
    pay = ''.join(pay_row(i, *row) for i, row in enumerate(pays))
    prov = ''.join(f'<option>{p}</option>' for p in PROVINCES)
    body = f'''<div class="container">{simple_head('پرداخت')}{steps(1)}
<div class="notice info" data-auth-only="out">حساب کاربری دارید؟ <a href="my-account.html"><b>برای ورود کلیک کنید</b></a></div>
<div class="notice" data-auth-only="in">با نام <b data-user-name>کاربر لمومیز</b> وارد شده‌اید؛ اطلاعات صورتحساب از آدرس ذخیره‌شده‌تان پر شد.</div>
<div id="checkout-gift"></div>
<form class="cart-layout" data-demo-form="سفارش (نمونه) ثبت شد">
  <div class="panel2"><h2 style="font-size:20px;margin-top:0">جزئیات صورتحساب</h2><div class="form-grid">
    <div class="field"><label for="fn">نام <span class="req">*</span></label><input id="fn" required autocomplete="given-name" data-prefill="کاربر"></div>
    <div class="field"><label for="ln">نام خانوادگی <span class="req">*</span></label><input id="ln" required autocomplete="family-name" data-prefill="لمومیز"></div>
    <div class="field"><label for="st">استان <span class="req">*</span></label><select id="st" required data-prefill="خراسان رضوی"><option value="">انتخاب استان…</option>{prov}</select></div>
    <div class="field"><label for="ct">شهر <span class="req">*</span></label><input id="ct" required autocomplete="address-level2" data-prefill="مشهد"></div>
    <div class="field full"><label for="ad">آدرس خیابان <span class="req">*</span></label><input id="ad" required placeholder="نام خیابان، کوچه، پلاک و واحد" autocomplete="street-address" data-prefill="آدرس نمونه، بلوار نمونه، پلاک ۱"></div>
    <div class="field"><label for="pc">کد پستی <span class="req">*</span></label><input id="pc" required inputmode="numeric" pattern="[0-9۰-۹]{{10}}" placeholder="۱۰ رقم بدون فاصله" data-prefill="۹۱۰۰۰۰۰۰۰۰"></div>
    <div class="field"><label for="mb">موبایل <span class="req">*</span></label><input id="mb" required type="tel" inputmode="numeric" placeholder="۰۹۱۲۳۴۵۶۷۸۹" autocomplete="tel" data-prefill="۰۹۱۲۰۰۰۰۰۰۰"></div>
    <div class="field full"><label for="em">ایمیل (اختیاری)</label><input id="em" type="email" autocomplete="email"></div>
    <label class="check full" data-auth-only="out"><input type="checkbox"> ایجاد حساب کاربری؟</label>
    <div class="field full"><label for="nt">توضیحات سفارش (اختیاری)</label><textarea id="nt" placeholder="یادداشت‌ها درباره سفارش، برای نمونه زمان مناسب تحویل"></textarea></div>
  </div></div>
  <aside class="totals"><h3>سفارش شما</h3><div id="checkout-summary"></div><div class="pay-methods">{pay}</div>
    <label class="check"><input type="checkbox" required> <span><a href="terms.html">شرایط و قوانین</a> سایت را خوانده‌ام و می‌پذیرم <span class="req">*</span></span></label>
    <button class="btn btn-block" style="margin-top:14px" data-place-order>ثبت سفارش</button></aside>
</form>
<div class="notice" data-demo-result hidden style="margin-top:24px">این نسخه HTML نمونه است؛ در قالب وردپرس این فرم به ووکامرس و درگاه انتخابی وصل می‌شود.</div>
</div><div style="height:72px"></div>'''
    layout('checkout.html', 'پرداخت | لمومیز', body)


def account_page(fname, title, active, inner, guest_note=''):
    """Every My Account endpoint: guests get the login form, logged-in users get nav + content."""
    body = (f'<div class="container">{simple_head(title)}</div>'
            f'<div class="container" style="padding-bottom:72px" data-auth-only="out">{login_forms(guest_note)}</div>'
            f'<div class="container account-layout" style="padding-bottom:72px" data-auth-only="in">{account_nav(active)}<div class="acc-main">{inner}</div></div>')
    layout(fname, f'{title} | لمومیز', body)


CONTACT_CHANNELS = [
    ('telegram', 'تلگرام پشتیبانی', 'lemomizadmin@', 'https://t.me/lemomizadmin', 'پاسخ سریع در ساعات کاری'),
    ('instagram', 'اینستاگرام', 'lemomiz@', 'https://www.instagram.com/lemomiz', 'پیام مستقیم در دایرکت'),
    ('phone', 'تماس تلفنی', '۰۹۳۷۳۲۹۳۳۹۳', 'tel:+989373293393', 'شنبه تا پنجشنبه، ۱۰ تا ۱۷'),
    ('mail', 'ایمیل پشتیبانی', 'support@lemomiz.com', 'mailto:support@lemomiz.com', 'پاسخ تا ۲۴ ساعت کاری'),
    ('telegram', 'کانال تلگرام', 'lemomiz@', 'https://t.me/lemomiz', 'اخبار، جشنواره‌ها و تازه‌ها'),
]


def contact_channels(title='راه‌های ارتباط با پشتیبانی'):
    cards = ''.join(f'<a class="ch-card" href="{u}"{" target=_blank rel=noopener" if u.startswith("http") else ""}><span class="ic">{icon(ic)}</span><span><b>{t}</b><span class="v" dir="ltr">{v}</span><small>{d}</small></span></a>'
                    for ic, t, v, u, d in CONTACT_CHANNELS)
    return f'<section class="sec" style="padding-top:40px"><div class="container">{sec_title(title, "اگر پاسخ خود را نیافتید، از هر راهی که راحت‌ترید با ما در ارتباط باشید.")}<div class="channels">{cards}</div></div></section>'


def page_tracking():
    body = f'''<div class="container">{simple_head('پیگیری سفارش', 'شماره سفارش و ایمیل یا موبایلی که هنگام خرید وارد کرده‌اید را بنویسید.')}
<div class="notice" data-auth-only="in" style="max-width:560px;margin:0 auto 20px">سفارش‌های شما در <a href="my-account.html#orders"><b>حساب کاربری، بخش سفارش‌ها</b></a> هم قابل مشاهده است.</div>
<div class="track-box"><form class="form-grid" data-demo-form="در حال جستجو…"><div class="field full"><label for="oid">شماره سفارش</label><input id="oid" required inputmode="numeric" placeholder="در ایمیل تایید سفارش آمده است"></div>
<div class="field full"><label for="oem">ایمیل یا موبایل صورتحساب</label><input id="oem" required></div><div class="full"><button class="atc" style="min-height:50px">پیگیری</button></div></form>
<div data-demo-result hidden><ul class="timeline"><li class="done"><b>ثبت سفارش</b><div class="muted">سفارش شما دریافت شد</div></li><li class="done"><b>تایید پرداخت</b></li><li><b>آماده‌سازی در کارگاه</b></li><li><b>تحویل به پست</b></li></ul><p class="muted" style="font-size:12px">نمونه؛ در قالب وردپرس، وضعیت واقعی سفارش از ووکامرس خوانده می‌شود.</p></div></div></div>
<div style="height:72px"></div>'''
    body = body.replace('<div style="height:72px"></div>', contact_channels() + '<div style="height:72px"></div>', 1)
    layout('order-tracking.html', 'پیگیری سفارش | لمومیز', body)


def page_wishlist():
    body = f'<div class="container">{simple_head("لیست علاقه‌مندی‌ها", "ابزارهایی که برای میز خود برگزیده‌اید")}<div id="wishlist-page"></div></div><div style="height:72px"></div>'
    layout('wishlist.html', 'لیست علاقه‌مندی‌ها | لمومیز', body)


def page_404():
    best = by_slugs('deskpad-f-d-l', 'desk-organizer-medium-pack', 'mouspad-f-d-l', 'notepad-slim-black')
    body = f'''<div class="container e404"><div class="big">۴۰۴</div><h1>صفحه مورد نظر پیدا نشد</h1><p class="muted">ممکن است آدرس تغییر کرده باشد. از جستجو یا لینک‌های زیر استفاده کنید.</p>
<div class="flex" style="justify-content:center;margin-top:20px;flex-wrap:wrap"><a class="btn-dark" href="index.html">صفحه اصلی</a><a class="btn-line" href="shop.html">فروشگاه</a><button class="btn-line" data-open="search">{icon('search')} جستجو</button></div></div>
<section class="sec sand"><div class="container">{sec_title('پرفروش‌ترین‌ها')}{grid(best)}</div></section>'''
    layout('404.html', 'صفحه پیدا نشد | لمومیز', body)


# ---------------------------------------------------------------- Yalda festival landing page
POMEGRANATE = '''<svg class="pom" viewBox="0 0 220 220" aria-hidden="true">
<defs><radialGradient id="pg" cx="38%" cy="35%" r="70%"><stop offset="0" stop-color="#e0475c"/><stop offset=".55" stop-color="#a3182f"/><stop offset="1" stop-color="#5e0b1b"/></radialGradient>
<radialGradient id="sg" cx="35%" cy="30%" r="70%"><stop offset="0" stop-color="#ff9aa8"/><stop offset=".6" stop-color="#d81f3c"/><stop offset="1" stop-color="#8d0f24"/></radialGradient></defs>
<path d="M92 34h36l-6 16 10-4-4 14H92l-4-14 10 4z" fill="#7d1325"/>
<circle cx="110" cy="122" r="82" fill="url(#pg)"/>
<path d="M58 92c10-24 34-40 52-40" stroke="#ff8b9b" stroke-width="5" stroke-linecap="round" fill="none" opacity=".45"/>
<g fill="url(#sg)">
<ellipse cx="96" cy="128" rx="9" ry="12"/><ellipse cx="118" cy="126" rx="9" ry="12"/><ellipse cx="140" cy="132" rx="9" ry="12"/>
<ellipse cx="106" cy="152" rx="9" ry="12"/><ellipse cx="128" cy="154" rx="9" ry="12"/><ellipse cx="84" cy="152" rx="8" ry="11"/>
<ellipse cx="116" cy="176" rx="8" ry="11"/><ellipse cx="94" cy="176" rx="7" ry="10"/><ellipse cx="138" cy="176" rx="7" ry="10"/></g>
</svg>'''

HAFEZ = [
    ('صبح امید که بُد معتکف پردهٔ غیب', 'گو برون آی که کار شب تار آخر شد',
     'تاریکی‌ها رو به پایان است و روزهای روشن در راه. امسال، سال شروع‌های تازه است؛ اولین قدم را روی کاغذ بنویس.', 'notepad-slim-silver'),
    ('یوسف گم‌گشته بازآید به کنعان غم مخور', 'کلبهٔ احزان شود روزی گلستان غم مخور',
     'آنچه از دست رفته، به شکلی بهتر برمی‌گردد. صبور باش و فضای اطرافت را گرم و آرام نگه دار.', 'deskpad-f-d-l'),
    ('ستاره‌ای بدرخشید و ماه مجلس شد', 'دل رمیدهٔ ما را انیس و مونس شد',
     'کسی تازه به جمع و کارت گرما می‌دهد. شب یلدا وقت قدردانی از همراهان است؛ هدیه‌ای کوچک، اثری بزرگ دارد.', 'coasters-f-d-4'),
    ('دوش وقت سحر از غصه نجاتم دادند', 'واندر آن ظلمت شب آب حیاتم دادند',
     'از دل همین روزهای شلوغ، فرصتی ناب بیرون می‌آید. نشانه‌ها را جدی بگیر و کارهایت را یکی‌یکی تیک بزن.', 'analog-paper-daily'),
    ('شب قدر است و طی شد نامهٔ هجر', 'سلامٌ فیه حتی مطلع الفجر',
     'دوری‌ها تمام می‌شود و شبی پربرکت پیش روست. میز کارت را برای روزهای خوب آماده کن.', 'desk-organizer-medium-pack'),
    ('الا یا ایها الساقی ادر کأساً و ناولها', 'که عشق آسان نمود اول ولی افتاد مشکل‌ها',
     'کاری که با شوق شروع کردی، کمی صبر و نظم می‌خواهد. قدم‌به‌قدم جلو برو تا به مقصد برسی.', 'felt-cable-organizers'),
]

YALDA_FAQ = [
    ('جشنواره یلدای لمومیز تا کی ادامه دارد؟', 'جشنواره تا پایان روز ۳۰ آذر ۱۴۰۵ (شب یلدا) ادامه دارد و تخفیف‌ها روی قیمت محصولات اعمال شده‌اند. (نمونه)'),
    ('اگر سفارش بدهم، پیش از شب یلدا می‌رسد؟', 'سفارش‌هایی که تا ۲۷ آذر ثبت شوند، برای تهران و مراکز استان پیش از شب یلدا ارسال می‌شوند. (نمونه)'),
    ('بسته‌بندی هدیه یلدایی هزینه دارد؟', 'نه؛ در دوره جشنواره، بسته‌بندی هدیه یلدایی و کارت پیام برای همه سفارش‌ها رایگان است. (نمونه)'),
    ('کد تخفیف یلدا با تخفیف محصولات جمع می‌شود؟', 'کد YALDA1405 روی سبدهای ۳ محصول به بالا، ۵٪ تخفیف اضافه می‌دهد. (نمونه)'),
    ('برای هدیه یلدای سازمانی چه کنم؟', 'برای سفارش‌های بالای ۵۰ عدد از صفحه هدایای سازمانی درخواست ثبت کنید تا با قیمت ویژه و بسته‌بندی برند شما آماده شود.'),
]


def yalda_card_grid(products, cols=4):
    return grid(products, cols)


def page_yalda():
    in_stock = [p for p in PRODUCTS if p['is_in_stock'] and p['type'] != 'grouped']
    deals = sorted([p for p in in_stock if discount(p)], key=lambda p: -discount(p))[:8]
    budgets = [('b1', 'زیر ۵۰۰ هزار تومان', lambda v: v < 500000), ('b2', '۵۰۰ هزار تا ۱٫۵ میلیون', lambda v: 500000 <= v <= 1500000),
               ('b3', 'بالای ۱٫۵ میلیون', lambda v: v > 1500000)]
    tabs, panels = '', ''
    for i, (key, label, rule) in enumerate(budgets):
        items = [p for p in in_stock if rule(pinfo(p)[0])][:8]
        tabs += f'<button type="button" class="{"active" if i == 0 else ""}" data-band="{key}" aria-pressed="{str(i == 0).lower()}">{label}</button>'
        panels += f'<div data-band-panel="{key}"{"" if i == 0 else " hidden"}>{grid(items)}</div>'
    packs = []
    for slug, desc in [('desk-organizer-special-pack', 'کامل‌ترین هدیه برای یک میز کار گرم'), ('desk-organizer-medium-pack', 'دسک پد، ماوس پد و زیرلیوانی'),
                       ('desk-organizer-small-pack', 'شروعی دلنشین برای یک میز مرتب')]:
        p = by_slugs(slug)[0]
        price, reg, rng = pinfo(p)
        pr = f'{old_price(reg)}<b>{money(price)}</b>' if reg > price else f'<b class="regular">{money(price)}</b>'
        rib = '<span class="ribbon">هدیه ویژه یلدا</span>' if slug.endswith('special-pack') else ''
        packs.append(f'<div class="feat"><a class="ph" href="product-{slug}.html">{rib}<img {img_attrs(p["images"][0], "(max-width:900px) 90vw, 33vw")} alt="{esc(p["name"])}" loading="lazy"></a>'
                     f'<h3><a href="product-{slug}.html">{esc(p["name"])}</a></h3><p>{desc}</p><a class="pc-price" href="product-{slug}.html">{pr}<span class="arr">←</span></a></div>')
    fal_data = json.dumps([{'a': a, 'b': b, 't': t, 'u': f'product-{s}.html', 'n': by_slugs(s)[0]['name']} for a, b, t, s in HAFEZ], ensure_ascii=False)
    faq, faq_ld = faq_block(YALDA_FAQ, 'سوالات جشنواره یلدا')
    posts = by_post('best-gifts-for-yalda', 'unique-employee-appreciation-gift', 'computer-setup-with-lemomiz')

    body = f'''<section class="y-banner"><a href="bulk-purchase.html#occasions"><img src="{YALDA_BANNER_URL}" alt="هدیه شب یلدا لمومیز" width="1952" height="436"></a></section>
<section class="y-hero y-hero-strip"><div class="y-stars" aria-hidden="true"></div>
<div class="container y-strip-in"><div class="y-copy"><span class="y-eyebrow">۳۰ آذر ۱۴۰۵، بلندترین شب سال</span>
<h1>جشنواره یلدای لمومیز</h1><p>گرم‌ترین هدیه برای بلندترین شب سال؛ تا ۳۰٪ تخفیف، بسته‌بندی یلدایی رایگان و ارسال پیش از یلدا.</p>
<div class="y-ctas"><a class="y-btn" href="#deals">خرید هدیه یلدا ←</a><a class="y-btn ghost" href="#fal">فال حافظ بگیرید</a></div></div>
<div class="y-cd" data-countdown-boxes="{SALE_ENDS_ISO}" aria-label="زمان باقی‌مانده تا پایان جشنواره"><div><b data-cd="d">۰</b><span>روز</span></div><div><b data-cd="h">۰۰</b><span>ساعت</span></div><div><b data-cd="m">۰۰</b><span>دقیقه</span></div><div><b data-cd="s">۰۰</b><span>ثانیه</span></div></div>
</div></section>
<section class="y-perks"><div class="container">
<div>{icon('bag')}<b>بسته‌بندی یلدایی رایگان</b><small>با روبان قرمز و کارت پیام</small></div>
<div>{icon('mail')}<b>کارت پیام دست‌نویس</b><small>متن دلخواهت را در سبد بنویس</small></div>
<div>{mini_icon('truck')}<b>ارسال پیش از یلدا</b><small>برای سفارش‌های تا ۲۷ آذر</small></div>
<div>{CLOVER}<b>۴ قسط بدون کارمزد</b><small>با ترب‌پی و اسنپ‌پی</small></div></div></section>
<div class="container">{crumbs([("خانه", "index.html"), ("جشنواره یلدا", None)])}</div>
<section class="sec"><div class="container y-offer">
<div class="y-coupon"><span class="y-eyebrow dark">کد تخفیف یلدا</span><h2>هرچه بیشتر، گرم‌تر</h2><p>روی سبدهای ۳ محصول به بالا، ۵٪ تخفیف اضافه بگیر.</p>
<button type="button" class="y-code" data-copy="YALDA1405" aria-label="کپی کد تخفیف YALDA1405"><span dir="ltr">YALDA1405</span><small>کپی کد</small></button></div>
<ol class="y-tiers"><li><b>۱ محصول</b><span>تخفیف جشنواره روی قیمت</span></li><li><b>۲ محصول</b><span>+ بسته‌بندی هدیه رایگان</span></li><li class="hot"><b>۳ محصول یا بیشتر</b><span>+ ۵٪ تخفیف اضافه با کد</span></li></ol>
</div><p class="sample-note">کد تخفیف و شرایط این بخش نمونه است.</p></section>
<section class="sec y-deals" id="deals"><div class="container">{sec_title('پیشنهادهای ویژه یلدا', 'بیشترین تخفیف‌های جشنواره؛ تا موجودی تمام نشده')}{grid(deals)}
<p class="center" style="margin-top:32px"><a class="btn-line" href="shop.html">همه محصولات جشنواره ←</a></p></div></section>
<section class="sec y-guide"><div class="container center">{sec_title('راهنمای هدیه یلدا', 'بودجه‌ات را انتخاب کن، بقیه‌اش با ما')}
<div class="tabs2 y-tabs" role="group" aria-label="بودجه هدیه">{tabs}</div><div style="text-align:right">{panels}</div></div></section>
<section class="sec"><div class="container">{sec_title('پک‌های هدیه یلدا', 'آماده، کامل و با قیمت بهتر از خرید تکی')}<div class="feat3">{''.join(packs)}</div></div></section>
<section class="y-fal" id="fal"><div class="y-stars" aria-hidden="true"></div><div class="container"><div class="y-fal-in">
<span class="y-eyebrow">سنت شب یلدا</span><h2>فال حافظ یلدایی</h2><p>نیت کن و دکمه را بزن؛ حافظ برایت یک بیت و ما یک پیشنهاد گرم داریم.</p>
<div class="y-fal-card" data-fal-card hidden aria-live="polite"><blockquote><span data-fal-a></span><span data-fal-b></span><cite class="y-cite">حافظ</cite></blockquote><p data-fal-t></p><a class="y-btn small" data-fal-u href="#">پیشنهاد ما: <span data-fal-n></span> ←</a></div>
<button type="button" class="y-btn" data-fal='{esc(fal_data)}'>نیت کن و فال بگیر</button></div></div></section>
<section class="sec"><div class="container note"><div class="ph"><img src="{UP}2024/01/elt-desk-pad-light-mediumplus-gal6-min.png" alt="بسته‌بندی هدیه لمومیز" loading="lazy"></div>
<div><span class="eyebrow">بسته‌بندی یلدایی</span><h2>هدیه‌ات را ما می‌پیچیم</h2><p>هر سفارش جشنواره در جعبه کرافت با روبان قرمز، شاخه خشک و کارت پیام دست‌نویس بسته‌بندی می‌شود؛ آماده برای گذاشتن کنار انار و هندوانه. (نمونه)</p>
<p>کافی است متن پیامت را در توضیحات سفارش بنویسی تا با خط خوش روی کارت نوشته شود.</p><a class="btn-red" href="#deals">انتخاب هدیه ←</a></div></div></section>
<section class="sec y-corp"><div class="container y-corp-in"><div><h2>هدیه یلدای سازمانی</h2><p>برای همکاران و مشتریانت هدیه‌ای کاربردی و ماندگار بفرست؛ قیمت ویژه بالای ۵۰ عدد، چاپ لوگو و ارسال به همه شهرها.</p></div>
<div class="flex" style="flex-wrap:wrap"><a class="y-btn" href="bulk-purchase.html">ثبت سفارش سازمانی ←</a><a class="y-btn ghost" href="post-best-gifts-for-yalda.html">بهترین هدایای سازمانی یلدا</a></div></div></section>
{faq}
<section class="sec sand"><div class="container">{sec_title('بیشتر بخوانید')}<div class="jgrid">{''.join(post_card(p) for p in posts)}</div></div></section>'''
    ld = jsonld({'@context': 'https://schema.org', '@type': 'ItemList', 'name': 'پیشنهادهای ویژه یلدای لمومیز',
                 'itemListElement': [{'@type': 'ListItem', 'position': i + 1, 'url': canon(f'product-{p["slug"]}.html'), 'name': p['name']} for i, p in enumerate(deals)]})
    layout('yalda.html', 'جشنواره یلدا ۱۴۰۵ لمومیز: تا ۳۰٪ تخفیف هدیه یلدا', body, 'yalda',
           'هدیه شب یلدا از لمومیز: تا ۳۰٪ تخفیف دسک پد نمدی، نوت پد و پک‌های هدیه، بسته‌بندی یلدایی رایگان و ارسال پیش از یلدا.',
           body_class='yalda', head=ld + faq_ld)


def by_post(*slugs):
    bs = {p['slug']: p for p in POSTS}
    return [bs[s] for s in slugs if s in bs]


# ====================================================================== home page and shared blocks (ugmonk layout)

CAT_INTRO = {
    'desk-pads': 'دسک پد و ماوس پد نمدی لمومیز از نمد پشمی، فوم حجیم و آستر مخملی ساخته می‌شوند؛ سطحی آرام و دقیق که میز کار را به فضایی درخور ایده‌های بزرگ بدل می‌کند.',
    'mousepads': 'ماوس پد نمدی لمومیز با سطحی صاف و یکدست، حرکتی روان و بی‌صدا به ماوس می‌دهد؛ جزئیاتی کوچک که تفاوتی بزرگ در ساعت‌های طولانی کار می‌سازد.',
    'coaster': 'زیرلیوانی نمدی لمومیز، همراهی بی‌ادعا و ظریف برای فنجان شما؛ رطوبت را جذب می‌کند و از سطح میز محافظت می‌کند.',
    'organizers': 'نظم‌دهنده‌های لمومیز برای کابل، قلم، موبایل و خرده‌ریزهای روزمره؛ مینیمال، دقیق و ساخته‌شده برای میزی که نظمش امضای صاحبش است.',
    'notepad': 'نوت پد فلزی لمومیز، دفترچه‌ای سنگین و شارژشونده با بدنه آلومینیومی و کاغذ نقطه‌چین ممتاز؛ برای ثبت ایده‌هایی که ارزش ماندن دارند.',
    'paper-stands': 'استند و کاغذ یادداشت آنالوگ لمومیز؛ اولویت‌های روز را بنویسید، تمرکز را حفظ کنید و تیک زدن کارها را به آیینی روزانه بدل کنید.',
    'desk-stands': 'استندها و پایه‌های رومیزی لمومیز، ارتفاع، نظم و هویت میز کار را هم‌زمان ارتقا می‌دهند.',
    'monitor-stand': 'پایه مانیتور چوبی لمومیز، نمایشگر را در ارتفاع درست قرار می‌دهد و به میز کار شکوهی آرام می‌بخشد.',
    'ergonomics': 'تجهیزات ارگونومی لمومیز برای ساعت‌های طولانی کار؛ آسودگی دست و مچ، بدون چشم‌پوشی از زیبایی.',
    'special-pack': 'پک‌های ویژه لمومیز، مجموعه‌ای هماهنگ از دسک پد، ماوس پد، زیرلیوانی و زیرمچی؛ برای تجهیز کامل میز کار در یک انتخاب.',
    'bag': 'کیف‌های لمومیز برای همراه داشتن کاغذ یادداشت آنالوگ؛ تا تمرکز شما در سفر و محل کار همراهتان باشد.',
}

ALL_CATS = ['desk-pads', 'mousepads', 'coaster', 'organizers', 'special-pack', 'notepad', 'paper-stands', 'desk-stands', 'monitor-stand', 'ergonomics', 'bag']

# multi-buy tiers: quantity, tab label, discount for the lead product, discount for the rest (ugmonk: 15 / 36 / 48-47 / 53-51)
TIERS = [(2, '۱۵٪ تخفیف', 0.15, 0.15), (4, 'تا ۳۶٪ تخفیف', 0.36, 0.36), (6, 'تا ۴۸٪ تخفیف', 0.48, 0.47), (10, 'تا ۵۳٪ تخفیف', 0.53, 0.51)]
TIER_PRODUCTS = ['deskpad-f-d-s', 'deskpad-f-d-sm', 'deskpad-f-d-l', 'mouspad-f-d-l', 'coaster-f-d-1']
TIER_TITLES = {'deskpad-f-d-s': 'دسک پد کوچک', 'deskpad-f-d-sm': 'دسک پد متوسط ویژه', 'deskpad-f-d-l': 'دسک پد بزرگ',
               'mouspad-f-d-l': 'ماوس پد بزرگ', 'coaster-f-d-1': 'زیرلیوانی نمدی'}


def thousand(n):
    return int(round(n / 1000.0)) * 1000


def money_plain(n):
    return fa(f'{int(n):,}'.replace(',', '.'))


def tier_card(p, lead):
    reg = pinfo(p)[1]
    data = {}
    for qty, _, d_lead, d_rest in TIERS:
        d = d_lead if lead else d_rest
        now = thousand(reg * qty * (1 - d))
        data[qty] = {'sub': f'{fa(qty)} عدد · هر عدد {money_plain(thousand(now / qty))} تومان', 'now': money(now), 'reg': money_plain(reg * qty),
                     'pct': f'{fa(round(d * 100))}٪ تخفیف'}
    first = data[TIERS[-1][0]]
    url = f'product-{p["slug"]}.html'
    title = TIER_TITLES.get(p['slug'], p['name'])
    return (f'<a class="tier-card" href="{url}" data-tiers=\'{esc(json.dumps(data, ensure_ascii=False))}\'>'
            f'<span class="ph"><img {img_attrs(p["images"][0], "(max-width:600px) 60vw, 16vw")} alt="{esc(p["name"])}" loading="lazy"><span class="save-badge" data-t-pct>{first["pct"]}</span></span>'
            f'<b>{esc(title)}</b><small data-t-sub>{first["sub"]}</small>'
            f'<span class="tier-pill"><del data-t-reg>{first["reg"]}</del><span data-t-now>{first["now"]}</span><span class="arr" aria-hidden="true">←</span></span></a>')


def tier_block():
    bundle = by_slugs('desk-organizer-special-pack')[0]
    breg = pinfo(bundle)[1]
    bnow = thousand(breg * 0.61)
    fixed = (f'<a class="tier-card" href="product-{bundle["slug"]}.html"><span class="ph"><img {img_attrs(bundle["images"][0], "(max-width:600px) 60vw, 16vw")} alt="{esc(bundle["name"])}" loading="lazy">'
             f'<span class="save-badge">۳۹٪ تخفیف</span></span><b>پک ویژه</b><small>همه‌چیز برای یک میز کامل</small>'
             f'<span class="tier-pill"><del>{money_plain(breg)}</del><span>{money(bnow)}</span><span class="arr" aria-hidden="true">←</span></span></a>')
    cards = fixed + ''.join(tier_card(p, i == 0) for i, p in enumerate(by_slugs(*TIER_PRODUCTS)))
    tabs = ''.join(f'<button type="button" class="{"active" if i == len(TIERS) - 1 else ""}" data-tier="{q}" aria-pressed="{str(i == len(TIERS) - 1).lower()}">{fa(q)} عدد<small>{lbl}</small></button>'
                   for i, (q, lbl, _, _) in enumerate(TIERS))
    return f'''<section class="sec forest tiers"><div class="container center">
<span class="save-badge">{SALE_NAME} · تا ۵۳٪ تخفیف خرید چندتایی</span>
<h2 class="tiers-h">یکدست، برای تمام تیم</h2><p class="tiers-sub">هرچه تعداد بیشتر، صرفه بیشتر. تعداد را انتخاب کنید تا قیمت‌های این هفته را ببینید.</p>
<div class="tier-tabs" role="group" aria-label="تعداد سفارش">{tabs}</div>
<div class="tier-row">{cards}</div><p class="tiers-note">قیمت‌های خرید چندتایی نمونه هستند و پس از تعیین سیاست فروش اصلاح می‌شوند.</p></div></section>'''


def cat_grid_all():
    out = ''
    for s in HOME_CATS:
        c = CBYSLUG.get(s)
        if not c:
            continue
        im = c.get('image') or {}
        attrs = img_attrs(im, '(max-width:600px) 30vw, 12vw') if im.get('src') else f'src="{UP}2023/01/empty-1.png"'
        out += f'<a class="cat7" href="category-{s}.html"><span class="ph"><img {attrs} alt="{c["name"]}" loading="lazy"></span><b>{c["name"]}</b><small>{fa(c["count"])} محصول</small></a>'
    return f'<div class="cat-row7">{out}</div>'


def card_row(p, badge=''):
    """ugmonk product card: image, title, subtitle, price row with saving badge."""
    price, reg, rng = pinfo(p)
    url = f'product-{p["slug"]}.html'
    imgs = p['images']
    main = img_attrs(imgs[0], '(max-width:600px) 70vw, 22vw') if imgs else f'src="{UP}2023/01/empty-1.png"'
    alt = f'<img class="alt" {img_attrs(imgs[1], "(max-width:600px) 70vw, 22vw")} alt="" loading="lazy">' if len(imgs) > 1 else ''
    flag = f'<span class="nb {badge}">{"جدید" if badge == "new" else "پرفروش"}</span>' if badge else ''
    if not p['is_in_stock']:
        flag = '<span class="nb out">ناموجود</span>'
    if rng and rng['min_amount'] != rng['max_amount']:
        pp = f'<span class="now regular">از {money(rng["min_amount"])}</span>'
    elif reg > price:
        pp = (f'{old_price(reg)}<span class="now">{money(price)}</span>'
              f'<span class="save-badge">{money_plain(reg - price)} تخفیف</span><span class="pct">({fa(discount(p))}٪)</span>')
    else:
        pp = f'<span class="now regular">{money(price)}</span>'
    return (f'<article class="rc"><a class="ph" href="{url}" tabindex="-1" aria-hidden="true"><img {main} alt="{esc(p["name"])}" loading="lazy">{alt}{flag}</a>'
            f'<h3><a href="{url}">{esc(p["name"])}</a></h3><p class="s">{card_sub(p)}</p><div class="pp">{pp}</div></article>')


def slider(items_html, sid, label=''):
    """ugmonk-style horizontal slider: starts at the content edge, bleeds off the page, progress line below."""
    lis = ''.join(f'<li>{h}</li>' for h in items_html)
    return (f'<div class="slider" data-slider aria-label="{label}"><ul class="sl-track" id="{sid}">{lis}</ul>'
            f'<button class="sl-btn prev" type="button" data-dir="-1" aria-label="قبلی" disabled>{icon("arrow-l")}</button>'
            f'<button class="sl-btn next" type="button" data-dir="1" aria-label="بعدی">{icon("arrow-r")}</button>'
            f'<div class="container"><div class="sl-bar" aria-hidden="true"><span></span></div></div></div>')


def quotes_block(title='محبوب حرفه‌ای‌ها'):
    cards = [f'<figure class="quote"><div class="ph"><img src="{UP}elementor/thumbs/{im}" alt="" loading="lazy"></div><blockquote>«{t}»</blockquote><cite>{n}<small>{r}</small></cite></figure>'
             for im, t, n, r in SAMPLE_QUOTES]
    return (f'<section class="sec"><div class="container"><div class="stars-head">{stars_svg(5)}</div><div class="sec-title sm"><h2>{title}</h2><p>آنچه مشتریان درباره لمومیز می‌گویند (نمونه)</p></div></div>'
            f'{slider(cards, "sl-quotes", "نظرات مشتریان")}</section>')


def story_band(h='h2'):
    return (f'<section class="story"><img src="{UP}2024/01/elt-desk-pad-light-mediumplus-gal1-min.png" alt="" loading="lazy"><div class="in">'
            f'<{h}>استودیو طراحی محصول لمومیز</{h}><p>هر قطعه حاصل ساعت‌ها طراحی، نمونه‌سازی و بازنگری است؛ تا ابزاری بسازیم که سطح کار شما را بالاتر ببرد.</p></div></section>')


def logos_strip():
    imgs = ''.join(f'<img src="{UP}2025/10/{b}.png" alt="{b}" height="44">' for b in BRANDS)
    return f'<section class="logos" aria-label="برندهای همکار"><div class="container"><span>انتخاب برندهای پیشرو:</span><div class="row">{imgs}</div></div></section>'


def page_home():
    hero = f'''<section class="hero2"><img src="{UP}2024/01/elt-desk-pad-light-mediumplus-gal3-min.png" alt="میز کار با دسک پد نمدی لمومیز">
<div class="in"><span class="pill">{SALE_NAME}، فقط {SALE_ENDS}</span>
<h1>اکسسوری لوکس میز کار</h1><p>برای کسانی که کارشان را جدی می‌گیرند.</p>
<a class="btn-red" href="yalda.html">خرید از جشنواره ←</a></div></section>'''

    gifts = []
    for slug, ribbon, name, desc in [('desk-organizer-small-pack', '', 'پک آغاز', 'نخستین قدم برای میزی منظم و آرام'),
                                     ('desk-organizer-medium-pack', 'انتخاب حرفه‌ای‌ها', 'پک حرفه‌ای', 'دسک پد، ماوس پد و زیرلیوانی در هماهنگی کامل'),
                                     ('desk-organizer-special-pack', '', 'پک ویژه', 'کامل‌ترین مجموعه، برای میزی که امضای شماست')]:
        p = by_slugs(slug)[0]
        price, reg, rng = pinfo(p)
        if rng and rng['min_amount'] != rng['max_amount']:
            pr = f'<b class="regular">از {money(rng["min_amount"])}</b>'
        elif reg > price:
            pr = f'{old_price(reg)}<b>{money(price)}</b>'
        else:
            pr = f'<b class="regular">{money(price)}</b>'
        rib = f'<span class="ribbon">{ribbon}</span>' if ribbon else (f'<span class="pc-badge save-badge">{fa(discount(p))}٪ تخفیف</span>' if discount(p) else '')
        gifts.append(f'<div class="feat"><a class="ph" href="product-{slug}.html">{rib}<img {img_attrs(p["images"][0], "(max-width:900px) 90vw, 33vw")} alt="{esc(p["name"])}" loading="lazy"></a>'
                     f'<h3><a href="product-{slug}.html">{name}</a></h3><p>{desc}</p><a class="pc-price" href="product-{slug}.html">{pr}<span class="arr">←</span></a></div>')

    picks = ['desk-organizer-special-pack', 'deskpad-f-d-l', 'desk-organizer-medium-pack', 'mouspad-f-d-l', 'notepad-slim-black', 'deskpad-f-d-xl',
             'coasters-f-d-4', 'felt-cable-organizers', 'wrist-rest-right-hand-d', 'analog-paper-daily', 'deskpad-f-d-sm', 'notepad-slim-gold',
             'analog-travel-case', 'deskpad-f-d-s', 'monitor-stand', 'notepad-refills-pack-slim', 'coasters-f-l-4', 'deskpad-f-l-29-65']
    best = [p for p in by_slugs(*picks) if p['is_in_stock']][:16]  # ugmonk shows 16 best sellers
    newest = sorted([p for p in PRODUCTS if p['type'] != 'grouped'], key=lambda x: -x['id'])[:10]
    newest = sorted(newest, key=lambda x: not x['is_in_stock'])  # in-stock new arrivals first

    body = f'''{hero}
{logos_strip()}
<section class="sec"><div class="container">{sec_title('هدیه‌ای درخور میز کار', 'سه پک کامل، طراحی‌شده برای آغاز سطحی تازه از کار.')}<div class="feat3">{''.join(gifts)}</div></div></section>
{tier_block()}
<section class="sec sand"><div class="container">{sec_title('خرید بر اساس دسته‌بندی')}{cat_grid_all()}</div></section>
<section class="sec"><div class="container">{sec_title('پرفروش‌ترین‌ها', 'محبوب‌ترین ابزارهای لمومیز؛ با دقت طراحی‌شده، با زیبایی ساخته‌شده.')}
<div class="rc-grid">{''.join(card_row(p, 'best' if i < 6 else '') for i, p in enumerate(best))}</div>
<p class="center sec-cta"><a class="btn wide" href="shop.html">مشاهده همه محصولات ←</a></p></div></section>
<section class="hero2 short"><img src="{UP}2024/04/Grovemade-Refillable-Metal-Notepad-02-1200x901-1.jpg" alt="" loading="lazy"><div class="in"><h2>نوت پد فلزی لمومیز</h2><p>سنگین، دقیق و ماندگار؛ برای ایده‌هایی که ارزش ماندن دارند.</p><a class="btn" href="category-notepad.html">مشاهده نوت پدها ←</a></div></section>
{quotes_block()}
{story_band()}
<section class="sec"><div class="container">{sec_title('تازه‌های لمومیز', 'جدیدترین ساخته‌های استودیو')}</div>
{slider([card_row(p, 'new') for p in newest], 'sl-new', 'تازه‌های لمومیز')}
<div class="container"><p class="center sec-cta"><a class="btn wide" href="shop.html">مشاهده همه تازه‌ها ←</a></p></div></section>
<section class="sec sand"><div class="container note"><div class="ph"><img src="{UP}2025/12/header-big-5-min.png" alt="" loading="lazy"></div>
<div><span class="eyebrow-plain">یادداشتی از استودیو لمومیز</span><h2>از ۱۳۹۹، وسواس بر جزئیات</h2>
<p>لمومیز از یک جست‌وجوی ساده آغاز شد: دسک‌پدی هم‌سطح ایده‌هایی که روی آن شکل می‌گیرند. وقتی چنین چیزی را نیافتیم، تصمیم گرفتیم خودمان طراحی‌اش کنیم.</p>
<p>امروز همان دقت را در هر محصول تکرار می‌کنیم؛ از انتخاب نمد و فلز تا آخرین دوخت. باور داریم ابزار درست، کیفیت کار و آرامش ذهن را دگرگون می‌کند.</p>
<p class="sign">تیم طراحی لمومیز<small>استودیو طراحی محصول</small></p><a class="btn-sage" href="about.html">داستان کامل ما ←</a></div></div></section>
<section class="sec stats-sec"><div class="container stats">
  <div>{mini_icon('pin')}<b>طراحی و ساخت ایران</b><p>هر قطعه را استادکارانی ایرانی، با استانداردی جهانی می‌سازند.</p></div>
  <div>{mini_icon('shield')}<b>انتخاب ۱۸ برند پیشرو</b><p>برای هدایای سازمانی و تجهیز تیم‌هایی که کیفیت برایشان مهم است.</p></div>
  <div>{mini_icon('truck')}<b>تحویل در سراسر ایران</b><p>بسته‌بندی ممتاز و ارسالی مطمئن تا میز کار شما.</p></div></div></section>'''
    head = jsonld({'@context': 'https://schema.org', '@graph': [
        {'@type': 'Organization', 'name': 'لمومیز', 'alternateName': 'Lemomiz', 'url': SITE + '/', 'logo': UP + '2023/01/lemomiz-logo.svg',
         'sameAs': [u for _, _, u in SOCIAL], 'contactPoint': {'@type': 'ContactPoint', 'telephone': '+989373293393', 'contactType': 'customer service', 'areaServed': 'IR'}},
        {'@type': 'WebSite', 'name': 'لمومیز', 'url': SITE + '/', 'inLanguage': 'fa-IR',
         'potentialAction': {'@type': 'SearchAction', 'target': SITE + '/?s={search_term_string}&post_type=product', 'query-input': 'required name=search_term_string'}}]})
    layout('index.html', 'اکسسوری لوکس میز کار | لمومیز', body, 'home', 'لمومیز، استودیو طراحی محصول: دسک پد و ماوس پد نمدی، نوت پد فلزی و نظم‌دهنده‌های میز کار؛ طراحی و ساخت ایران.', head=head)


FOOTER_HELP = [('پیگیری سفارش', 'order-tracking.html'), ('ارسال و مرجوعی', 'terms.html'), ('سوالات متداول', 'contact.html#faq'),
               ('حساب کاربری', 'my-account.html'), ('شرایط و قوانین', 'terms.html'), ('حریم خصوصی', 'privacy.html')]
FOOTER_ABOUT = [('داستان لمومیز', 'about.html'), ('مجله لمومیز', 'blog.html'), ('هدایای سازمانی', 'bulk-purchase.html'), ('فهرست صفحات', 'pages.html')]


def footer():
    def col(title, links):
        return f'<nav class="ft-col" aria-label="{title}"><h3>{title}</h3><ul>' + ''.join(f'<li><a href="{h}">{t}</a></li>' for t, h in links) + '</ul></nav>'

    def badge(item):
        href, img, alt = item
        im = f'<img src="{img}" alt="{alt}" referrerpolicy="origin" loading="lazy">'
        return f'<a href="{href}" target="_blank" rel="noopener" referrerpolicy="origin" title="{alt}">{im}</a>' if href else f'<span title="{alt}">{im}</span>'

    trust = ''.join(badge(t) for t in TRUST[:2])
    pay = ''.join(badge(t) for t in TRUST[2:])
    return f'''
<footer class="ft">
  <div class="ft-news"><div class="container">
    <h2>خبرنامه لمومیز</h2>
    <p>دسترسی زودهنگام به محصولات تازه و یادداشت ماهانه «پنج چیزی که این ماه دوستشان داشتیم»</p>
    <p>با ثبت ایمیل یا شماره موبایل، به جمع مشترکان بپیوندید:</p>
    <form data-demo-form="عضویت در خبرنامه ثبت شد (نمونه)"><label class="sr-only" for="ft-m">ایمیل یا شماره موبایل</label><input id="ft-m" required placeholder="ایمیل یا شماره موبایل"><button>عضویت ←</button></form>
  </div></div>
  <div class="container ft-main">
    {col('فروشگاه', FOOTER_SHOP)}
    {col('خدمات مشتریان', FOOTER_HELP)}
    {col('لمومیز', FOOTER_ABOUT)}
    <div class="ft-col"><h3>ارتباط با ما</h3>
      <ul class="ft-contact">
        <li><a href="mailto:support@lemomiz.com">support@lemomiz.com</a></li>
        <li><a href="tel:+989373293393">۰۹۳۷۳۲۹۳۳۹۳</a></li>
        <li>شنبه تا پنجشنبه، ۱۰ تا ۱۷</li>
        <li>بلوار مجد، مجتمع مجد ۲، مشهد، ایران</li>
      </ul>{social_links()}</div>
  </div>
  <div class="container ft-trust">
    <div><h3>نمادهای اعتماد</h3><div class="ft-badges">{trust}</div></div>
    <div><h3>پرداخت امن و اقساطی</h3><div class="ft-badges">{pay}</div></div>
  </div>
  <div class="ft-bottom"><div class="container">
    <span>© ۱۴۰۵ لمومیز، استودیو طراحی محصول</span>
    <ul><li><a href="terms.html">شرایط و قوانین</a></li><li><a href="privacy.html">حریم خصوصی</a></li></ul>
  </div></div>
</footer>'''


def main():
    os.makedirs(os.path.join(OUT, 'assets/js'), exist_ok=True)
    write_catalog()
    page_home()
    page_shop()
    for c in CATS:
        page_category(c)
    for p in PRODUCTS:
        page_product_v2(p)
    page_blog()
    for i, p in enumerate(POSTS):
        page_post(i, p)
    page_about()
    page_contact()
    page_bulk()
    page_legal('terms', 'terms.html', 'شرایط و قوانین استفاده از لمومیز')
    page_legal('privacy_policy', 'privacy.html', 'سیاست حریم خصوصی')
    page_cart()
    page_checkout()
    page_account()
    page_security()
    page_tracking()
    page_wishlist()
    page_404()
    page_yalda()
    page_index_of_pages()
    print(f'{len(WRITTEN)} pages written to {OUT}')


if __name__ == '__main__':
    main()
