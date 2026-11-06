---
name: Beplus Swatches — Verification Recipes
description: Use when you must prove a front-end or admin behaviour of beplus-advanced-swatches-for-woocommerce actually works — reading the Local site database, bootstrapping WordPress/WooCommerce from PHP, driving a real product page with Chrome headless + CDP, or writing an honest verification report. Also use when you are about to claim something "works" without a test.
---

# Verification recipes

There is **no automated test suite** and **no vision**. Never claim you saw a
screenshot, an image, or a rendered layout. Prove behaviour from data: the
database, the HTML source, the DOM, or computed CSS.

## 1. Site and database

- Site URL: `http://beplus-plugins.local`
- WordPress root: `/Users/macbookpro/Local_Sites/beplus-plugins/app/public`
- The DB is a **Local** MySQL instance reachable only through its unix socket:

```bash
find "$HOME/Library/Application Support/Local/run" -name mysqld.sock
# e.g. .../Local/run/GbQB4tfO_/mysql/mysqld.sock
```

```bash
export SOCK="<socket path>"   # must be exported: the PHP snippet reads it with getenv()
php -d mysqli.default_socket="$SOCK" -r '
$m = new mysqli( "localhost", "root", "root", "local", 0, getenv( "SOCK" ) );
$r = $m->query( "SELECT ID, post_title FROM wp_posts WHERE post_type=\"product\" LIMIT 5" );
while ( $x = $r->fetch_assoc() ) { echo $x["ID"] . " " . $x["post_title"] . "\n"; }
'
```

Prefer a **throwaway PHP script bootstrapped with WordPress** when you need
WooCommerce APIs (`wc_get_product`, `variation->is_in_stock()`, settings
options). This is the only reliable way to see the same values the plugin sees:

```php
<?php
define( 'WP_USE_THEMES', false );
require '/Users/macbookpro/Local_Sites/beplus-plugins/app/public/wp-load.php';

$product = wc_get_product( 1489 );
foreach ( $product->get_children() as $id ) {
    $v = wc_get_product( $id );
    echo $id . ' ' . implode( '/', $v->get_variation_attributes() )
        . ' ' . $v->get_stock_status() . "\n";
}
```

Run it with the socket flag:

```bash
php -d mysqli.default_socket="$SOCK" script.php
```

Delete the throwaway script afterwards. Keep temporary scripts under
`/private/var/folders/zr/g58wv63j6vxgrztj02_gd2000000gn/T/opencode/`
(the approved temp dir), never inside the plugin.

## 2. Static HTML check

Cheapest first probe — confirms what the server rendered (before JS mutates it):

```bash
curl -s -o page.html "http://beplus-plugins.local/product/everyday-court-sneakers/"
grep -o 'bpaswc-swatch-item--[a-z-]*' page.html | sort | uniq -c
grep -o 'data-attribute="[^"]*"' page.html | sort -u
```

If the class is missing **here**, the bug is PHP (`SwatchDataProvider` /
`SwatchRenderer` / `StylingModule`). If it is present here but gone in the
browser, the bug is `assets/js/src/swatches.js`.

## 3. Real browser via Chrome headless + CDP

Use this for anything involving WooCommerce variation events, availability,
gallery changes, or computed CSS. Pattern that works on this machine:

```bash
cd /private/var/folders/zr/g58wv63j6vxgrztj02_gd2000000gn/T/opencode
pkill -f "chrome-profile" 2>/dev/null; sleep 1; rm -rf chrome-profile
"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" \
  --headless=new --remote-debugging-port=9222 \
  --user-data-dir="$PWD/chrome-profile" \
  --no-first-run --no-default-browser-check --disable-gpu about:blank \
  > chrome.log 2>&1 &
sleep 5
node probe.js "http://beplus-plugins.local/product/everyday-court-sneakers/"
```

The Node probe (Node 22 has a global `WebSocket`) must:

1. `GET http://127.0.0.1:9222/json` and pick the `type === 'page'` target.
2. Open its `webSocketDebuggerUrl`, send `Page.enable` / `Runtime.enable`.
3. `Page.navigate`, then **wait ~8 s** — WooCommerce's variation script needs
   a moment, and swatch auto-select runs after DOM ready.
4. `Runtime.evaluate` with `returnByValue: true` to dump state.
5. Click by dispatching a real event, then re-dump:
   `el.dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window}))`.
6. `ws.close()` and kill Chrome afterwards (`pkill -f "chrome-profile"`).

Return plain JSON from the page instead of logging inside it, then format in
Node — easier to diff between steps.

### What to dump

- `document.querySelectorAll('.bpaswc-swatch-group')` → `data-attribute`, and per
  item: `aria-label`, classes (`--disabled`, `--out-of-stock`, `--selected`),
  `aria-disabled`.
- The matching native select: `name="attribute_pa_x"` → `value` and each
  option's `value` + `disabled`. This shows what WooCommerce thinks.
- For styling: `getComputedStyle(el)` → `opacity`, `filter`,
  `pointer-events`, and `getComputedStyle(el, '::before').content`.
- For the block gallery: `.wc-block-product-gallery-large-image` count vs
  `[hidden]` count, `data-image-id` order, and the active thumbnail.

Scrolling caveat: the block gallery uses a scroll container, so read the image
in view at the container centre rather than assuming the first child is shown.

## 4. Changing site data to test a case

Sometimes the only way to reproduce is to flip state. Always **restore it** in
the same session and prove the restore with a read afterwards.

```php
$variation = wc_get_product( 1549 );
$variation->set_stock_status( 'outofstock' ); // or 'instock'
$variation->save();
wc_delete_product_transients( 1489 );
```

The plugin settings option is
`beplus_advanced_swatches_for_woocommerce_settings`; read it through
`get_option()` in a bootstrapped script (never hand-edit serialized meta), and
restore any value you temporarily change. Say in your report that you changed
and restored it.

## 5. Test products in this install

| ID | Slug | Shape |
| --- | --- | --- |
| 1399 | `custom-edition-ps5-controller` | single custom attribute `edition`; White / Green Camo out of stock |
| 1489 | `everyday-court-sneakers` | `pa_material` × `pa_size`; Leather has no 42/43 |
| 1450 | `men-knitted-polo-sweater` | custom `color` × `pa_size`, full 4×4 matrix (good false-positive check) |
| 1419 | `red-everyday-wide-leg-jeans` | **broken site data** — variations reference removed material terms; not a plugin bug |

## 6. Reporting honestly

State: what command/probe ran, what the DOM/DB actually showed (paste the
values), and what was **not** verified. Examples of acceptable statements:

- "Verified with Chrome headless: clicking Leather adds `--disabled` to sizes
  42/43; the native select only offers 40/41."
- "Not verified in a browser; reasoning is from WooCommerce's
  `add-to-cart-variation.js` at line ~540."
- "PHPCS not run — `vendor/` is absent (`composer install` never run)."

Never: "looks correct in the screenshot", "visually verified", or any claim
about an image's content.
