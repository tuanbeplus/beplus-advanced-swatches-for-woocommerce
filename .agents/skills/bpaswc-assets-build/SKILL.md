---
name: Beplus Swatches — Assets, Build & Lint
description: Use whenever you touch JavaScript or SCSS in beplus-advanced-swatches-for-woocommerce, need the lint commands, are unsure whether compiled files must be regenerated, or are preparing a release/commit. Covers the source→compiled map, the dev watcher vs production build, asset manifests, the broken node_modules/.bin workaround, and release packaging.
---

# Assets, build and lint

Compiled assets **are committed** with the plugin, so the working tree normally
contains both sources and generated output.

## Source → compiled map

| Source (edit this) | Compiled (never edit) |
| --- | --- |
| `assets/js/src/swatches.js` | `assets/js/swatches.js` + `assets/js/swatches.asset.php` |
| `assets/scss/swatches.scss` (+ partials) | `assets/css/swatches.css` |
| `admin/js/src/settings.js` | `admin/js/settings.js` + `admin/js/settings.asset.php` |
| `admin/scss/admin.scss` | `admin/css/admin.css` |

Entries are defined in `webpack.config.js`
(`assets/js/swatches`, `assets/css/swatches`, `admin/js/settings`,
`admin/css/admin`). `*.asset.php` dependency manifests are produced by
`@wordpress/dependency-extraction-webpack-plugin`; `.map` files are dev-only and
git-ignored.

## Two modes — pick deliberately

| Command | Output | When |
| --- | --- | --- |
| `npm run dev` | **development**: unminified + `*.map`, big diffs | Keep this running while developing. Never commit its output as-is. |
| `npm run build` | **production**: minified, no maps, new asset version | Only before a commit/release, and only when the user asks. |

Rules that follow from this:

- Do **not** run `npm run build` after every edit. The watcher regenerates the
  compiled files; running a build mid-task just churns the tree.
- Do **not** commit while the tree still holds dev builds. If a commit is
  requested, run `npm run build` first and confirm the compiled files are
  minified (single long line, no source comments).
- Compiled output changes even for comment-only SCSS edits (comments are
  stripped, formatting can shift) — mention it in the report and log.

## Lint commands

The normal scripts are:

```bash
npm run lint:js      # eslint assets/js/src + admin/js/src
npm run lint:scss    # stylelint assets/scss + admin/scss
```

### Known trap: `node_modules/.bin/*` is broken on this machine

The `.bin` entries may be **copied files without the execute bit**, so the npm
scripts fail with `Permission denied` (exit 126). Two workarounds:

```bash
# 1) fix permissions once (filesystem-only, not tracked by git)
chmod +x node_modules/.bin/webpack node_modules/webpack/bin/webpack.js node_modules/.bin/eslint

# 2) or call the tools directly
node node_modules/eslint/bin/eslint.js "assets/js/src/**/*.js" "admin/js/src/**/*.js"
node node_modules/stylelint/bin/stylelint.mjs "assets/scss/**/*.scss" "admin/scss/**/*.scss"
```

`node_modules/.bin/eslint` may also fail with `Cannot find module
'../package.json'`; in that case always use the `node node_modules/...` form.

## PHP checks

- `php -l <file>` for every changed PHP file (fast, catches syntax errors).
- `composer run lint` (PHPCS/WPCS) is **unavailable** until `composer install`
  creates `vendor/`. Say so instead of pretending it ran.
- `phpcs.xml` is the configuration when PHPCS is available.

## SCSS conventions

- Partials use `@use` (not the deprecated `@import`); shared tokens live in
  `_variables.scss` and mixins in `_mixins.scss`:
  `@use 'variables' as *;` / `@use 'mixins' as *;`.
- Theme values reach CSS as custom properties emitted by
  `Styling/StylingModule.php` (`--bpaswc-*`), so settings can change without a
  rebuild. Add a new custom property there rather than hard-coding a value.
- Sass `outputStyle` is `compressed` even in dev; dev builds differ mainly by
  source maps and by webpack's non-minified JS.

## WordPress asset wiring

`Core/AssetLoader.php` enqueues the compiled handles and localizes the data:

- Front end: `window.bpaswcData` (settings flags such as `autoSelectFirst`,
  `loopEnabled`, `loopImageSwap`, `showClear`).
- Admin: `window.bpaswcAdmin` (REST URL/nonce and the i18n strings for the
  product Swatches tab).

If you add a JS flag, add it to the matching localize array **and** to the
skill/report so future agents can find it. Enqueue version is the
`*.asset.php` hash, so a rebuilt file busts caches automatically.

## Release packaging

`.distignore` defines what ships: `assets/scss`, `assets/js/src`,
`admin/scss`, `admin/js/src`, `node_modules`, config files and `*.map` are
excluded, while the compiled CSS/JS and `*.asset.php` ship. Do not add
`index.php` silence stubs — that was explicitly declined (see
`docs/DECISIONS.md` D-011).

## Checklist before handing work back

1. `git status --short` — only expected files changed (sources, compiled
   assets, docs, `AGENTS.md`).
2. Lint the files you touched; run `php -l` on changed PHP.
3. Confirm whether compiled assets currently hold **dev** or **production**
   output, and state it.
4. Record the build state in the `AGENTS.md` §3 summary line.
