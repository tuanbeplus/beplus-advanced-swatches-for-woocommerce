---
name: Beplus Swatches — WooCommerce Contracts
description: Use before changing anything about variation behaviour in beplus-advanced-swatches-for-woocommerce — swatch clicks, selection sync, availability/dimming, out-of-stock styling, auto-select, clear link, the select swatch type, product-loop swatches, display-only previews (block/shortcode), or the block Product Gallery. Explains the invariants WooCommerce imposes and the bugs that reappear when they are broken.
---

# WooCommerce contracts

WooCommerce's native variation `<select>` and its events are the source of
truth. The plugin is a **view layer** on top of them. Any change that stops
delegating to WooCommerce will break price, image, stock, and add-to-cart.

Reference implementation:
`../../../../woocommerce/assets/js/frontend/add-to-cart-variation.js`
(four levels up from this skill's directory). Read it before changing event
handling.

## 1. The native select contract

- WooCommerce renders one `<select name="attribute_<sanitize_title(attr)>">` per
  variation attribute, inside `.variations_form`.
- A swatch click must **set that select's value and trigger `change`**. Nothing
  else. `syncNativeSelect()` in `assets/js/src/swatches.js` does exactly this.
- Never construct a product URL or navigate on a swatch click (the loop used to
  do this; it was removed — see `docs/DECISIONS.md`).
- The plugin's own enhanced dropdown (`.bpaswc-select`, "select" swatch type)
  **also** carries `name="attribute_*"`. Therefore every native-select lookup
  must exclude `.bpaswc-select` (`findNativeSelect()` already does). Forgetting
  this makes the plugin treat its own control as WooCommerce's.
- The plugin hides WooCommerce's native control via CSS, but the element must
  stay in the DOM — WooCommerce reads/writes it.

## 2. Events you may rely on

| Event | Fired on | Meaning |
| --- | --- | --- |
| `woocommerce_update_variation_values` | `.variations_form` | WooCommerce rebuilt the option lists / disabled flags |
| `check_variations` | `.variations_form` | Availability re-checked after a change |
| `show_variation` | `.variations_form` | A complete variation was matched |
| `reset_data` | `.variations_form` | Form reset — **but also fired for every partial selection** |

`reset_data` is the historical trap: treating it as "clear all selection"
breaks multi-group auto-select (each group's change deselects the previous
group). Always reconcile against the native selects (`syncSelection()`), never
blanket-remove `--selected`.

Handlers are bound on `document` with the `.bpaswc` namespace, so dynamically
injected markup works and `window.bpaswcSwatches.init()` is idempotent.

## 3. Availability: three inputs, in this priority

An option is rendered per group/term on the server, then refined in the browser.
Do not collapse these into one source.

1. **Server snapshot (authoritative, never cleared).**
   `SwatchDataProvider::build_variation_index()` walks every variation and marks
   an option `in_stock` when a variation with that value is
   `is_in_stock() && is_purchasable()`; `get_option_availability()` sets
   `disabled` when the option has no in-stock variation (and the attribute has no
   "any value" in-stock variation). That produces
   `--disabled` + `--out-of-stock` in the markup.
   `captureAvailabilitySnapshot()` stores it once per swatch as
   `data-bpaswc-static-disabled` / `data-bpaswc-static-oos`. **The browser may
   add disabled state but must never remove these.** `--out-of-stock` drives the
   Cross / Dim / Hide styling; it must stay tied to the snapshot, not to
   "combination unavailable".

2. **WooCommerce's dropdown.** On every change WooCommerce *removes* the
   `<option>` nodes that cannot combine with the current selection. A value with
   no `<option>` is therefore unavailable. It does **not** disable options whose
   variation merely has no stock, so this source alone cannot express stock.

3. **The variation payload.** `data-product_variations` (JSON on the form, also
   cached by jQuery `data('product_variations')`) lists every variation with
   `attributes`, `is_in_stock`, `is_purchasable`, `variation_is_active`.
   `resolveOptionAvailability()` matches variations against the *other* groups'
   current values using WooCommerce's rules: other attributes constrain,
   an unselected attribute is ignored, an empty variation value means "any".
   An option with no matching buyable variation is unavailable for this
   combination.

Combination-unavailable → `--disabled` only (**dim**). Genuinely out of stock →
`--out-of-stock` + the configured style. See `docs/DECISIONS.md` D-015/D-016.

Known limitation: the payload is cached per form. If variations are replaced
without a page reload, the cache must be refreshed.

## 4. Out-of-stock styling (`StylingModule::get_css()`)

Setting `out_of_stock_style` ∈ `cross` (default) | `blur` | `hide` | `none`,
plus `out_of_stock_opacity`.

- `cross` — the default dim + strike-through line drawn with `::before`.
- `blur` — **legacy key name, dim only.** `filter: blur()` was explicitly
  removed at the user's request and must not be reintroduced. Emits
  `::before{content:none}` so no cross line appears.
- `hide` — `display:none`.
- `none` — full opacity, no cross line.

The `--out-of-stock` class is only ever applied to server-snapshot out-of-stock
options, so these styles never leak onto merely-unavailable combinations.

## 5. Selection state

- `selectSwatch()` toggles `--selected` + `aria-pressed` inside one group.
- `syncSelection($groups)` derives highlights **from the native selects** and mirrors
  the value onto `.bpaswc-select`. It does *not* skip disabled items: an explicitly
  chosen out-of-stock option must stay highlighted (D-019). Call it after any
  WooCommerce event; it is safe to call repeatedly.
- Unavailable swatches are not interaction-dead (D-019): they stay hoverable/focusable,
  their tooltip shows (`– Out of stock` suffix) and, when the native `<select>` still
  offers the value, a click selects it so WooCommerce reports the stock state.
  Combination-unavailable options (removed from the select) are not selectable: they
  keep `aria-disabled="true"`, say `– Unavailable with this selection` in the tooltip
  (added client-side, referenced by `aria-describedby`) and flash that tooltip when
  clicked. Loop disabled swatches are non-selectable but focusable (`tabindex="0"`).
- The cross-out line is tied to `--out-of-stock` only; `--disabled` alone is dim-only.
  Do not extend the cross to `--disabled` (it would claim a stock problem for a
  combination that simply does not exist — D-016).
- `autoSelectFirst()` picks the first **non-disabled** swatch of each group,
  re-running `syncAvailability()` before each pick so an option invalidated by
  the previous group is skipped, and finishes with `syncSelection()`.
- "Clear" (`.bpaswc-swatch-clear`) sets the select to `''` and clears the
  highlight. It is suppressed in display-only instances.
- Loop swatches select in place; image swap is opt-in
  (`loopImageSwap` / setting `loop_image_swap`). They never navigate.

## 6. Display-only previews (block + shortcode)

`blocks/product-swatches` and `[beplus_product_swatches]` pass
`display_only => true`, which adds `data-bpaswc-display-only="1"` and
`bpaswc-swatches--display-only`. There is no `.variations_form` there, so:

- `isDisplayOnly()` must guard every interaction handler (click, keydown,
  select change, auto-select, clear).
- At init the items lose `role`/`aria-pressed` and get `tabindex="-1"`.
- CSS sets default cursor and `pointer-events: none`.

Do not "fix" a display-only instance by trying to resolve a variation — that is
a deliberate product decision (`docs/DECISIONS.md` D-008).

## 7. Product loop

- Rendered by `Frontend/ProductLoop.php` at a configurable WooCommerce hook.
- No native select exists, so the loop relies on the **server** availability only
  — which is why the server snapshot must remain correct.
- `loop_lazy_load` is forced off outside loop context so the single-product
  swatch image is never lazy-loaded.
- Per-attribute "Display in the product loop" is resolved as **product override →
  taxonomy setting → default true** (`SwatchDataProvider::is_loop_visible()`),
  overridable by the `beplus_advanced_swatches.attribute_loop_visible` filter.

## 8. Block Product Gallery (single product)

`Frontend/SingleProduct::preserve_gallery_images()` hooks `render_block` for
`woocommerce/product-gallery` and merges the product's image list into every
variation's `image_ids` in the Interactivity API config.

Why: WooCommerce builds a variation's gallery as "variation image + parent
gallery **extras**", dropping the parent featured image. The block gallery then
hides any thumbnail whose `data-image-id` is absent, so selecting a later
variation made the featured image disappear.

Rules: merge as `array_merge( product_image_ids, variation_image_ids )` to keep
the original order (featured image first); leave each variation's `image_id`
alone so the large image still swaps. This is a workaround for a missing
WooCommerce filter — see `docs/DECISIONS.md` D-014.

## 9. Checklist before changing variation code

1. Does the change still end in "set the native select + `change`"?
2. Does it keep `--disabled` derivable from both dropdown *and* payload, while
   never clearing the server snapshot?
3. Does it avoid blanket `--selected` removal on `reset_data`?
4. Does it guard `isDisplayOnly()`?
5. Is the composite control still excluded from native-select lookups?
6. Did you verify in a browser (see `bpaswc-verify`), not just by reading code?
