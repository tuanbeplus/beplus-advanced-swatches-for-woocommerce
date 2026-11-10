---
name: bpaswc-verify
description: Use when you must prove a front-end or admin behaviour of beplus-advanced-swatches-for-woocommerce actually works — reading the Local site database, bootstrapping WordPress/WooCommerce from PHP, driving a real product page with Chrome headless + CDP, or writing an honest verification report. Also use when you are about to claim something "works" without a test.
---

# Verification recipes

No automated tests, **no vision**. Never claim you saw a screenshot, an image or a
layout. Prove behaviour from data: the DB, the HTML source, the DOM, computed CSS.

## 1. Site and database

- URL `http://beplus-plugins.local`, WP root
  `/Users/macbookpro/Local_Sites/beplus-plugins/app/public`.
- The DB is a **Local** MySQL reachable only through its unix socket:

```bash
export SOCK="$(find "$HOME/Library/Application Support/Local/run" -name mysqld.sock | head -1)"
```

Use a **throwaway PHP script bootstrapped with WordPress** whenever WooCommerce APIs
are needed — it sees exactly what the plugin sees. Keep scripts in
`/private/var/folders/zr/g58wv63j6vxgrztj02_gd2000000gn/T/opencode/`, delete after.

```php
<?php
define( 'WP_USE_THEMES', false );
require '/Users/macbookpro/Local_Sites/beplus-plugins/app/public/wp-load.php';
$product = wc_get_product( 1489 );
foreach ( $product->get_children() as $id ) {
    $v = wc_get_product( $id );
    echo $id . ' ' . implode( '/', $v->get_variation_attributes() ) . ' ' . $v->get_stock_status() . "\n";
}
```

Run: `php -d mysqli.default_socket="$SOCK" script.php`.

Settings option: `beplus_advanced_swatches_for_woocommerce_settings` (read via
`get_option()`). The dev watcher is the other half: assets on disk are **dev**
builds until `npm run build`.

## 2. Static HTML first (cheapest triage)

```bash
curl -s -o /tmp/page.html "http://beplus-plugins.local/product/everyday-court-sneakers/"
grep -o 'bpaswc-swatch-item--[a-z-]*' /tmp/page.html | sort | uniq -c
grep -o 'data-attribute="[^"]*"' /tmp/page.html | sort -u
```

Class missing **in the HTML** ⇒ PHP bug (`SwatchDataProvider` / `SwatchRenderer` /
`StylingModule`). Present in HTML but gone in the browser ⇒ `assets/js/src/swatches.js`.

## 3. Chrome headless + CDP

```bash
cd /private/var/folders/zr/g58wv63j6vxgrztj02_gd2000000gn/T/opencode
pkill -f chrome-profile 2>/dev/null; rm -rf chrome-profile
"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" \
  --headless=new --remote-debugging-port=9222 --user-data-dir="$PWD/chrome-profile" \
  --no-first-run --no-default-browser-check --disable-gpu about:blank > chrome.log 2>&1 &
sleep 5 && node probe.js "<url>"
```

Probe must: read `http://127.0.0.1:9222/json`, pick the `type === 'page'` target,
open `webSocketDebuggerUrl`, `Page.enable` + `Runtime.enable`, `Page.navigate`, wait
**~8 s** (variation script + auto-select), then `Runtime.evaluate` with
`returnByValue: true`. Click with
`el.dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window}))`.
Return plain JSON from the page, format in Node, then kill Chrome.

## 4. What to dump

- Per item: `data-value`, classes (`--disabled`, `--out-of-stock`, `--selected`,
  `--hint`), `tabindex`, `aria-disabled`, `aria-label`, `aria-describedby`.
- The matching native select (`select[name="attribute_pa_x"]:not(.bpaswc-select)`):
  `value` + each option's `value`/`disabled` — what WooCommerce thinks.
- Styling: `getComputedStyle(el)` → `opacity`, `cursor`, `pointer-events`, and
  `getComputedStyle(el, '::before').content` (`""` = drawn, `none` = suppressed).
- Tooltip: text, `aria-hidden`, `aria-describedby` target exists.
- Block gallery: `[data-image-id]` order, `[hidden]` counts, image in view at the
  container centre (it scrolls — do not assume the first child).

**Print only the fields you need.** Dumping whole DOM trees is what burns context.
Filter in the page (`map()` to the few properties) or in Node before logging.

## 5. Changing site data

Flip state only when unavoidable, always **restore in the same session** and prove
the restore with a read afterwards.

```php
$variation = wc_get_product( 1549 );
$variation->set_stock_status( 'outofstock' ); // restore to 'instock'
$variation->save();
wc_delete_product_transients( 1489 );
```

## 6. Test products

| ID | Slug | Shape |
| --- | --- | --- |
| 1399 | `custom-edition-ps5-controller` | custom attribute `edition`; White / Green Camo out of stock |
| 1489 | `everyday-court-sneakers` | `pa_material` × `pa_size`; Leather has no 42/43 |
| 1450 | `men-knitted-polo-sweater` | custom `color` × `pa_size`, full 4×4 matrix (false-positive check) |
| 1419 | `red-everyday-wide-leg-jeans` | **broken site data** (removed material terms) — not a plugin bug |

## 7. Reporting honestly

State the command/probe, the actual DOM/DB values, and what was **not** verified.

- Good: "CDP: clicking Leather adds `--disabled` to sizes 42/43; the select offers
  only 40/41."
- Good: "Not verified in a browser; reasoning from `add-to-cart-variation.js`."
- Good: "PHPCS not run — `vendor/` absent."
- Never: "looks correct in the screenshot", "visually verified".
