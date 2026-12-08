# Contributing

**How** to work in this repo. The constraints themselves live in
[`PROJECT_RULES.md`](PROJECT_RULES.md); session rules and the append-only log live in
root [`AGENTS.md`](../AGENTS.md). Do not duplicate them here.

## Before you edit

1. Read root `AGENTS.md`, then [`AI_CONTEXT.md`](AI_CONTEXT.md) and
   [`PROJECT_RULES.md`](PROJECT_RULES.md).
2. Run `git status --short`; keep unrelated modifications.
3. Locate the **source** file, not the compiled output.
4. For variation behaviour, read WooCommerce's
   `woocommerce/assets/js/frontend/add-to-cart-variation.js` first; the invariants are
   in the `bpaswc-woocommerce-contracts` skill.

## Local workflow

```bash
npm run dev       # development watcher (keep running); unminified output + maps
npm run build     # production/minified output — only when the user asks
npm run lint:js
npm run lint:scss
php -l path/to/file.php
composer install   # only needed to make PHPCS/WPCS available
composer run lint  # fails today: vendor/ is not installed
```

Known environment traps (broken `node_modules/.bin` bits, absent `vendor/`, the
watcher's effect on committed assets) are documented in `AGENTS.md` §1; use the
commands there if the npm scripts fail.

## Checks before reporting

- `php -l` on every changed PHP file.
- ESLint on changed JS sources; Stylelint on changed SCSS.
- **No** `npm run build` unless the user asked for a commit/release — note in your
  report whether the compiled assets are development or production output.
- Behaviour claims: verify with the `bpaswc-verify` skill (DB / `curl` HTML / Chrome
  + CDP DOM & computed CSS). "It should work" is not a verification.
- Manual smoke test: a variable product with at least two attributes — default state,
  change each group, reset, unavailable combinations, add-to-cart.

## Change expectations

- Keep changes narrowly scoped; preserve public filters, actions, template data and
  settings unless a migration is included.
- List source and generated files separately in the summary.
- Update `docs/` and the relevant skill, then add a one-line summary to `AGENTS.md`
  §3 (the rolling summary is the only task history — there is no separate log file).
