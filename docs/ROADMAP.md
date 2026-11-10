# Roadmap

Planning guidance only — not release commitments. **Nothing here is an open bug**
from the 2026-11-04 review: every H/M/L item is closed (see `AGENTS.md` §4).
Add new items only after confirming them against the code.

## Where the project stands (2026-11-06)

Shipped and verified:

- Single-product swatches (color / image / button / select), auto-select, clear link,
  native-select sync, out-of-stock styling, cross-attribute availability dimming.
- Product-loop swatches with click-to-swap thumbnails.
- Block + shortcode **display-only** previews.
- Block Product Gallery keeps every product image visible in the original order.
- Per-attribute and per-product configuration, AJAX save/refresh in the admin.
- Accessibility: labelled groups, term-name `aria-label`, informative vs decorative tooltips.

Architecture and invariant decisions live in `DECISIONS.md` (D-001–D-016). Read them
before planning anything that touches those areas.

## Next candidates (in rough priority order)

1. **Automated coverage.** There is no test suite. Highest-value additions:
   PHPUnit for `SwatchDataProvider` (type/shape/size resolution, availability,
   loop visibility) and a small Playwright/CDP smoke test for a variable product
   (select → price/image/stock update, reset, auto-select, cross-attribute dimming).
   Today this is verified manually with the `bpaswc-verify` skill.
2. **PHPCS in CI.** `vendor/` is absent, so WordPress Coding Standards never run.
   `composer install` + a CI job would catch escaping/i18n regressions.
3. **Display-only embeds become interactive** (optional). The block/shortcode are
   intentionally display-only: without a `.variations_form` a click cannot resolve a
   variation. Making them interactive means rendering a real variations form or a
   dedicated REST endpoint — a real feature, not a bug fix. Decide explicitly first.
4. **Loop swatch image resolution.** A card image changes to the clicked option's
   variation image when that option has one; a full selected-combination bootstrap of
   the variation image is still option-level only.
5. **Builder/custom-template asset detection.** `AssetLoader` cannot see swatches
   rendered by page builders or custom PHP; those sites must use the
   `beplus_advanced_swatches_for_woocommerce_load_frontend_assets` filter. A
   detection hook for common builders would remove the manual step.
6. **i18n/release polish.** Regenerate `languages/`, confirm `.distignore`, run the
   full production build and a final smoke pass before a WordPress.org release.

## Explicitly rejected — do not implement

- **`index.php` silence stubs** — declined by the user (D-011). Do not re-add.
- **`filter: blur()` on out-of-stock swatches** — removed on purpose (D-015); the
  `blur` setting key is now "dim only".
- **Hover-swap on loop swatches** — replaced by click-to-swap (D-006).
- **Loop swatch click navigation** — loop clicks must not build a URL; do not
  "restore" H1.

## Release checklist

- [ ] Behaviour changed in the release is verified (DB/HTML/DOM), not assumed.
- [ ] `php -l` on changed PHP; ESLint/Stylelint on changed sources.
- [ ] `npm run build` (production) run once, committed assets minified.
- [ ] `docs/TASK_LOG.md` entry appended, `AGENTS.md` §3 summary line added; `docs/*` and skills reconciled with the change.
