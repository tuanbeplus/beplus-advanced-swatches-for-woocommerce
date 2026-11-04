# Project Rules

## Required reading and logging

- Read root `AGENTS.md` before modifying the repository.
- Treat `AGENTS.md` as append-only: do not rewrite or remove previous task entries.
- After completing work, append a concise task entry with goal, changed paths, verification, and follow-ups.
- Keep these `docs/` files current when their subject changes.

## Source and build rules

- Never hand-edit generated JS, CSS, or `*.asset.php` files.
- Edit the matching JS/SCSS source, then run `npm run build` for release-quality output.
- `npm run dev` is a watcher and writes development/unminified output; it is not a release build.
- Do not add `node_modules`, `vendor`, or `*.map` files to git.

## Compatibility rules

- Maintain PHP 7.4 compatibility and WordPress 6.5+ support.
- Require WooCommerce APIs defensively: check functions/classes where code may load before WooCommerce.
- Preserve native WooCommerce variation selects and variation event flow.
- Keep public hook names centralized in `src/Core/HookManager.php`.
- Preserve theme template overrides under `beplus-advanced-swatches-for-woocommerce/`.

## Security and quality rules

- Check capability and nonce for admin/REST mutation paths.
- Sanitize input on receipt and escape output in HTML, URLs, attributes, and JavaScript contexts.
- Do not use raw request data without WordPress/WooCommerce sanitization.
- Do not reset, revert, or delete other work in a dirty tree unless explicitly asked.

## Change completion rules

- Run relevant lint/syntax checks.
- Run `npm run build` if changing front-end/admin JS or SCSS that ships.
- State limitations honestly (for example, no browser test or unavailable PHPCS).
- Update `docs/TODO.md` when resolving or discovering a tracked issue.
