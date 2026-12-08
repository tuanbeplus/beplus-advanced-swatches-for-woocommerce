---
name: bpaswc-woocommerce-contracts
description: Use before changing anything about variation behaviour in beplus-advanced-swatches-for-woocommerce — swatch clicks, selection sync, availability/dimming, out-of-stock styling, auto-select, clear link, the select swatch type, product-loop swatches, display-only previews (block/shortcode), or the block Product Gallery. Explains the invariants WooCommerce imposes and the bugs that reappear when they are broken.
---

# WooCommerce contracts

WooCommerce's native variation `<select>` and its events are the source of truth.
The plugin is a **view layer** on top of them. Any change that stops delegating to
WooCommerce breaks price, image, stock and add-to-cart. Core reference:
`wp-content/plugins/woocommerce/assets/js/frontend/add-to-cart-variation.js` — read
it before changing event handling.

## 1. Native select contract

- WooCommerce renders one `<select name="attribute_<sanitize_title(attr)>">` per
  variation attribute inside `.variations_form`.
- A swatch click must **set that select's value and trigger `change`**. Nothing
  else (`syncNativeSelect()`).
- Never build a product URL or navigate on a swatch click (the loop used to).
- The plugin's own dropdown (`.bpaswc-select`, "select" swatch type) also carries
  `name="attribute_*"`. **Every native-select lookup must exclude `.bpaswc-select`**
  (`findNativeSelect()`), or the plugin treats its own control as WooCommerce's.
- The native control is hidden by CSS but must stay in the DOM.

## 2. Events

| Event | On | Meaning |
| --- | --- | --- |
| `woocommerce_update_variation_values` | `.variations_form` | option lists / disabled flags rebuilt |
| `check_variations` | `.variations_form` | availability re-checked after a change |
| `show_variation` | `.variations_form` | a complete variation matched |
| `reset_data` | `.variations_form` | reset — **also fired for every partial selection** |

`reset_data` is the historical trap: never blanket-remove `--selected` there (it
wiped earlier auto-selections). Always reconcile from the native selects
(`syncSelection()`).

Handlers are bound on `document` with the `.bpaswc` namespace, so injected markup
works and `window.bpaswcSwatches.init()` is idempotent.

## 3. Availability: three inputs, in priority

Never collapse these into one source.

1. **Server stock snapshot (authoritative floor, never cleared).**
   `SwatchDataProvider::build_variation_index()` marks an option `in_stock` when a
   variation with that value is `is_in_stock() && is_purchasable()`;
   `get_option_availability()` sets `disabled` when no in-stock variation covers the
   option (and there is no "any value" in-stock variation). Renders
   `--disabled` + `--out-of-stock` + `aria-disabled` server-side.
   `captureAvailabilitySnapshot()` stores the **stock** part once per swatch as
   `data-bpaswc-static-oos`. **There is no `data-bpaswc-static-disabled`:**
   selectability is re-derived from the dropdown on every pass (D-024), so the
   snapshot is a floor for the cross-out line only.
2. **WooCommerce's dropdown.** On each change WooCommerce *removes* `<option>` nodes
   that cannot combine, so a missing value is unavailable. It does **not** disable
   options whose variation merely has no stock — this source cannot express stock.
   `syncAvailability()` derives `--disabled` and `aria-disabled` from **this** source
   alone, which keeps the dim look and the announced state in sync.
3. **The variation payload.** `data-product_variations` (also cached by jQuery
   `data('product_variations')`). `resolveOptionAvailability()` matches on the
   *other* groups' current values with WooCommerce's rules: other attributes
   constrain, an unselected attribute is ignored, an empty variation value means
   "any", and the variation must have `is_in_stock`, `is_purchasable`,
   `variation_is_active`. Its only output class is `--out-of-stock` for a resolved
   combination.

Combination-unavailable → `--disabled` only (**dim, no cross**). Genuinely out of
stock → `--out-of-stock` + the configured style. See D-015/D-016/D-019/D-024.

Known limitation: the payload is cached per form; refresh it if variations change
without a reload.

## 4. Out-of-stock styling (`StylingModule::get_css()`)

`out_of_stock_style` ∈ `cross` (default) | `blur` | `hide` | `none`, plus
`out_of_stock_opacity`.

- `cross` — dim + strike-through drawn by `::before` (a gradient inside the item,
  **not** a rotated line, because the item needs `overflow: visible` for tooltips).
- `blur` — **legacy key, dim only.** `filter: blur()` was removed on purpose; the
  rule emits `::before{content:none}`. Never reintroduce the blur.
- `hide` — `display:none` (the swatch disappears; no hover possible by design).
- `none` — full opacity, no cross line.

The strike-through is bound to `--out-of-stock`. `--disabled` alone must stay
dim-only; adding the cross to it claims a stock problem that does not exist.

## 5. Selection and unavailable swatches

- `selectSwatch()` toggles `--selected` + `aria-pressed` inside one group.
- `syncSelection()` derives highlights **from the native selects** and mirrors the
  value onto `.bpaswc-select`. It does **not** skip disabled items: an explicitly
  chosen out-of-stock option must stay highlighted (D-019). Safe to call repeatedly.
- Unavailable swatches are **not inert** (D-019): hoverable, focusable (also in
  loop cards), tooltip shows the reason (`– Out of stock` server-side,
  `– Unavailable with this selection` client-side), and when the native `<select>`
  still offers the value a click selects it so WooCommerce reports the state.
  Combination-unavailable options are not selectable: `aria-disabled="true"`,
  `cursor: help`, tooltip flash on click. Never restore `pointer-events: none`.
- The reason must stay reachable for assistive tech when visible tooltips are off
  (`bpaswc-tooltip--sr`, `aria-label` fallback).
- `autoSelectFirst()` picks the first **non-disabled** swatch per group, re-runs
  `syncAvailability()` before each pick, and finishes with `syncSelection()`.
- "Clear" (`.bpaswc-swatch-clear`) sets the select to `''` and clears the highlight;
  suppressed in display-only instances.
- Loop swatches select in place; image swap is opt-in (`loopImageSwap` /
  `loop_image_swap`). They never navigate.

## 6. Display-only previews (block + shortcode)

`blocks/product-swatches` and `[beplus_product_swatches]` pass
`display_only => true` → `data-bpaswc-display-only="1"` +
`bpaswc-swatches--display-only`. There is no `.variations_form` there, so:

- `isDisplayOnly()` must guard every handler (click, keydown, select change,
  auto-select, clear).
- At init items lose `role`/`aria-pressed` and get `tabindex="-1"`.
- CSS: default cursor, `pointer-events: none`.

Do not "fix" a display-only instance by resolving a variation — deliberate (D-008).

## 7. Product loop

- Rendered by `Frontend/ProductLoop.php` at a configurable WooCommerce hook.
- No native select exists, so only the **server** availability applies — the server
  snapshot must stay correct.
- `loop_lazy_load` is forced off outside loop context so the single-product image is
  never lazy-loaded.
- Per-attribute "Display in the product loop" resolves **product override →
  taxonomy setting → default true** (`is_loop_visible()`), filterable via
  `beplus_advanced_swatches.attribute_loop_visible`.

## 8. Block Product Gallery

`SingleProduct::preserve_gallery_images()` hooks `render_block` for
`woocommerce/product-gallery` and merges the product image list into every
variation's `image_ids`. WooCommerce builds a variation gallery as "variation image
+ parent extras", dropping the featured image, so the block gallery hid it.

Rules: merge as `array_merge( $product_image_ids, $variation_image_ids )` (original
order, featured first); leave each variation's `image_id` alone so the large image
still swaps. Workaround for a missing filter — see D-014.

## 9. Checklist before changing variation code

1. Does it still end in "set the native select + `change`"?
2. Does `--disabled` still come from **both** dropdown and payload, without clearing
   the server snapshot?
3. No blanket `--selected` removal on `reset_data`?
4. `isDisplayOnly()` guarded?
5. `.bpaswc-select` still excluded from native-select lookups?
6. Verified in a browser (`bpaswc-verify`), not inferred from source?
