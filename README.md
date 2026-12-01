# Lemomiz theme

Static HTML rebuild of [lemomiz.com](https://lemomiz.com) in a warm, ugmonk-style design. It is the visual prototype of the WordPress/WooCommerce theme in `wp-theme/`.

## Structure

```
build/
  build.py        generator: reads build/data and writes every page into html/
  data/           product, category, post and page data exported from the live site
html/
  *.html          generated pages (home, shop, categories, products, blog, posts, info pages, cart, checkout, account, Yalda festival)
  assets/css/     base.css (tokens, base) + theme.css (warm theme, all page layouts)
  assets/js/      lemomiz.js (cart, search, menus, login preview), pdp.js (product page), catalog.js (generated)
  assets/fonts/   IRANYekanX
wp-theme/
  lemomiz/        WordPress parent theme (all settings in Customizer > Lemomiz settings)
  lemomiz-child/  child theme to activate; own changes go here and survive parent updates
  dist/           lemomiz.zip and lemomiz-child.zip, ready to upload
```

See `wp-theme/README.md` for install and update steps.

## Build

```bash
python3 -I build/build.py
```

## Preview

```bash
python3 -m http.server 8765 --directory html
```

Then open http://localhost:8765. The badge at the bottom of each page switches between guest and logged-in views.

## Notes

- Images load from lemomiz.com.
- Reviews, testimonials, promotions and some info texts are placeholders, marked "نمونه" on the page.
- IRANYekanX is a commercial font licensed to Lemomiz. Keep this repository private, or remove `html/assets/fonts` before making it public.
