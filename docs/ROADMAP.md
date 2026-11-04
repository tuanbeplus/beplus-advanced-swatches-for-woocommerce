# Roadmap

Roadmap priorities are derived from the static review recorded in root `AGENTS.md`. They are planning guidance, not release commitments.

## Near term — correctness

1. Fix loop swatch URLs to use WooCommerce's `attribute_<slug>` query parameter so a clicked loop swatch preselects the product variation.
2. Make the **Select Dropdown** swatch type functional in block and shortcode contexts, either by syncing it to a native select or retaining usable native control.
3. Resolve the image URL before applying the `beplus_advanced_swatches.swatch_image` filter.
4. Make invalid non-empty color values fall back to defaults rather than storing `null`.

## Next — resilience and accessibility

1. Add accessible group labels (`role="group"` and `aria-labelledby`) and connect visible tooltips to their controls.
2. Scope front-end asset loading where reliable, while retaining a filter/escape hatch for shortcode and block usage.
3. Remove or implement unused variation AJAX/localized data paths.
4. Improve the term-data query pattern for products with large attribute term sets.

## Engineering hygiene

1. Add browser-based smoke coverage for variable products, multi-attribute selection, auto-select, reset, loop links, and unavailable combinations.
2. Restore Composer dev dependencies in development/CI and run WordPress Coding Standards.
3. Replace deprecated Sass `@import` usage with `@use`.
4. Review release metadata and add lightweight directory `index.php` hardening where desired.

## Completion criteria for a release

- Correctness items targeted for the release are manually tested with WooCommerce.
- Source linting, PHP syntax checks, and production asset build pass.
- Built asset changes are included only when their sources changed.
- Root task log and relevant documentation are updated.
