# Contributing

## Before you edit

1. Read root `AGENTS.md`, then `docs/AI_CONTEXT.md` and `docs/PROJECT_RULES.md`.
2. Check `git status --short`; do not discard unrelated modifications.
3. Find the source file, not just the compiled output.
4. For behaviour around variations, inspect WooCommerce's current variation form events before changing handlers.

## Local workflow

```bash
npm run dev       # development watcher; creates unminified output
npm run build     # production/minified output; required before release
npm run lint:js
npm run lint:scss
composer install  # needed before Composer/PHPCS linting is available
composer run lint
```

Known environment note: when the local `node_modules/.bin` executable copies are not executable, use the workaround documented in root `AGENTS.md` §1.1.

## Checks

- PHP syntax: run `php -l` on changed PHP files (or all plugin PHP files).
- JavaScript: lint source files.
- SCSS: lint changed SCSS.
- Build: run `npm run build` after any JS/SCSS change that should update committed assets.
- Manual smoke test: use a variable product with at least two attributes; test initial/default state, changing every group, reset, unavailable combinations, and add-to-cart.

## Pull-request/change expectations

- Keep changes narrowly scoped.
- Preserve backwards-compatible filters, actions, template data, and settings unless a migration is included.
- State source and generated files separately in the change summary.
- Add or update the relevant docs and append a completion entry to root `AGENTS.md`.
- Do not commit `node_modules`, `vendor`, or source maps.

## Coding guidance

- PHP supports 7.4: avoid newer language features.
- Follow WordPress security practices: capability checks, nonces for mutations, validate/sanitize input, and escape at output.
- Use constants in `Core\HookManager` for plugin hooks.
- Do not bypass WooCommerce's native selects or variation events without a compatibility reason.
