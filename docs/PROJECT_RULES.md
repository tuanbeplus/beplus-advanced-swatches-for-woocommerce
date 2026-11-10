# Project Rules

Normative constraints for this repository. **Workflow and commands** live in
[`CONTRIBUTING.md`](CONTRIBUTING.md); session rules, environment traps and the
rules live in root [`AGENTS.md`](../AGENTS.md); the append-only task log lives in [`TASK_LOG.md`](TASK_LOG.md).

## Source of truth

- Root `AGENTS.md` is authoritative. Its §3 rolling summary may drop the oldest
  **summary** line; the archived entries in `TASK_LOG.md` are append-only —
  never rewrite or remove a past task entry.
- If `AGENTS.md`, a `docs/*` file and a skill disagree, `AGENTS.md` wins; fix the
  loser in the same change.
- Never revert, reformat, or delete work in a dirty tree unless explicitly asked.

## Source and build

- **Never hand-edit compiled output**: `assets/js/swatches.js`, `assets/css/swatches.css`,
  `admin/js/settings.js`, `admin/css/admin.css`, `*.asset.php`.
- Edit the matching source under `assets/js/src/`, `admin/js/src/`, `assets/scss/`,
  `admin/scss/`.
- `npm run dev` (watcher) is the development path; `npm run build` (production) is a
  release step run **only when the user asks**. See `AGENTS.md` §0/§1.3.
- Do not commit `node_modules`, `vendor`, or source maps.

## Compatibility

- PHP **7.4+**, WordPress **6.5+**, WooCommerce required.
- WooCommerce's native variation `<select>` and its events remain authoritative; the
  plugin is a view layer (D-001).
- Guard WooCommerce APIs defensively where code may load before WooCommerce.
- Keep hook names centralized in `src/Core/HookManager.php`.
- Preserve theme template overrides under
  `your-theme/beplus-advanced-swatches-for-woocommerce/`.

## Security and quality

- Check capability **and** nonce on every admin / REST mutation path.
- Sanitize on input, escape on output (HTML, URL, attribute, JS contexts).
- State limitations honestly — no test or tool unavailable is a report, not a guess.

## Explicitly rejected — do not "fix" these

| Do not | Why |
| --- | --- |
| Add `index.php` silence stubs | Declined by the user (D-011). |
| Reintroduce `filter: blur()` on out-of-stock swatches | Removed on purpose (D-015); `blur` key is dim-only. |
| Make loop swatch clicks navigate / build a URL | Removed 2026-11-03 (D-006); in-place swap only. |
| Load front-end assets unconditionally | Scoped by `AssetLoader` (D-012); use the filter escape hatch instead. |
| Read the dead top-level `type`/`shape`/`override` meta keys | Removed product-wide override (Group 2). |
