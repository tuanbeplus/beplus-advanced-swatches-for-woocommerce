# AI Context

## Purpose

Beplus Advanced Swatches for WooCommerce turns variable-product attribute dropdowns into color, image, button, or select swatches. It supports single-product pages, product loops, a dynamic Product Swatches block, and the `[beplus_product_swatches]` shortcode.

## Start here

1. Read the root [`AGENTS.md`](../AGENTS.md). It is the append-only work log, including environment traps and current review backlog.
2. Read [`PROJECT_RULES.md`](PROJECT_RULES.md) before editing.
3. Use [`ARCHITECTURE.md`](ARCHITECTURE.md) to locate the responsible module.
4. Check [`TODO.md`](TODO.md) before duplicating a known fix.

## Runtime contract

- Requires WordPress 6.5+, PHP 7.4+, and WooCommerce.
- WooCommerce's native variation `<select>` remains the source of truth. Front-end JavaScript mirrors a swatch interaction into that select, then lets WooCommerce resolve availability, variation price, image, and stock.
- Never replace WooCommerce variation matching with custom client-side logic unless the change explicitly requires it.

## Primary entry points

| Concern | Location |
| --- | --- |
| Plugin bootstrap | `beplus-advanced-swatches-for-woocommerce.php` |
| Service registration | `src/Core/Plugin.php` |
| Module hooks/constants | `src/Core/HookManager.php` |
| Settings/defaults/sanitization | `src/Settings/SettingsRegistry.php` |
| Front-end interaction source | `assets/js/src/swatches.js` |
| Swatch data and render pipeline | `src/Swatches/` |
| Single-product integration | `src/Frontend/SingleProduct.php` |
| Loop integration | `src/Frontend/ProductLoop.php` |
| Admin attribute/term/product controls | `src/Admin/` |

## Important current state

- The recent multi-group auto-select fix is in `assets/js/src/swatches.js`; preserve `syncSelection()` when altering variation events.
- The working tree currently contains development-build output from `npm run dev`. Run `npm run build` before release or commit of built assets.
- There is no automated browser suite. Validate variation changes manually against a variable product with multiple attributes.

## Documentation ownership

These files are agent-facing project documentation. Update the relevant document when architecture, policy, decisions, or backlog changes. Add a factual completion entry to root `AGENTS.md` after every task.
