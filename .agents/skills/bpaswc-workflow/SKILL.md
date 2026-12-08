---
name: Beplus Swatches — Working Rules
description: Use when starting any task in the beplus-advanced-swatches-for-woocommerce plugin (fix, feature, review, refactor) and before building, committing or reporting back. Enforces the repository's mandatory workflow from AGENTS.md — read it first, never build/commit/push unless asked, keep the dev watcher running, add the one-line summary to AGENTS.md §3 (the only task history), and keep the docs in sync.
---

# Working rules

The repository root `AGENTS.md` is authoritative. Read it first in every
session. If anything below (or in `docs/*`) disagrees with it, `AGENTS.md` wins.

## 1. Before editing

1. Read `AGENTS.md` — especially §0 (how to use it), §1 (environment and
   tooling traps) and §5 (conventions and repo layout).
2. Run `git status --short`. The tree is frequently dirty with the user's own
   edits. **Never revert, reformat, or delete work you did not create.** If a
   file you must change already carries unrelated modifications, keep them.
3. Locate the **source** file, never the compiled output:
   `assets/js/src/`, `admin/js/src/`, `assets/scss/`, `admin/scss/`.
4. For anything involving variation behaviour, read WooCommerce's
   `woocommerce/assets/js/frontend/add-to-cart-variation.js` before changing
   event handling. The domain rules are in the `bpaswc-woocommerce-contracts`
   skill.

## 2. Hard rules

| Action | Rule |
| --- | --- |
| `npm run build` | Only when the user explicitly asks (release/commit time). During development the watcher (`npm run dev`) is the normal path. |
| `git commit` / `git push` | Only when the user explicitly asks. Leave changes in the working tree for review. |
| Hand-editing compiled files | Never. `assets/js/swatches.js`, `assets/css/swatches.css`, `admin/js/settings.js`, `admin/css/admin.css` and every `*.asset.php` are generated. |
| Reverting unrelated changes | Never. |
| Claiming visual verification | Never claim to have seen a screenshot or image (see the `bpaswc-verify` skill). |

Keep `npm run dev` (webpack watch) running while you work. If it is not
running, start it in the background — it has no natural end — instead of
running one-off builds. Remember it writes **development** output
(unminified + `*.map`), so a production `npm run build` is still required
before anything is committed or released.

## 3. Finishing a task

1. Run the relevant checks (see `bpaswc-verify`): `php -l` on changed PHP,
   ESLint and Stylelint on changed JS/SCSS.
2. Add a **new line at the top** of the rolling summary in `AGENTS.md` §3 using
   the format in §2, and drop the oldest line when the section gets too long.
   That summary is the only task history — there is no separate log file. State
   what changed, why, how it was verified, and the follow-ups. Say explicitly
   whether compiled assets changed and in which mode (dev watch vs production
   build).
3. Update the docs whose subject changed:
   - `docs/TODO.md` — resolved and newly discovered issues.
   - `docs/DECISIONS.md` — durable behaviour decisions, next `D-0NN` number.
   - `docs/ARCHITECTURE.md` — flows, structure or module responsibilities.
4. Report honestly: what was verified, how, and what was **not** verified
   (for example "no browser test run", "PHPCS unavailable without `vendor/`").
5. Reply in the user's language; this team works in Vietnamese.

## 4. Scope discipline

- Keep changes narrowly scoped to the request.
- Preserve public hooks (names live in `src/Core/HookManager.php`), template
  overrides, settings keys and filter signatures unless the user asks for a
  migration. When a key must change, add a migration note to
  `docs/DECISIONS.md`.
- Do not add `node_modules/`, `vendor/` or `*.map` to git.

## 5. Useful entry points

- Rules, environment traps and current state: `AGENTS.md`.
- Task history: the rolling summary in `AGENTS.md` §3 (no separate log file).

## Context discipline

Tool output is permanent: it is re-sent on every later turn. Keep it small.

- Never print a whole file, HTML page, JSON dump or `git diff`. Print assertions,
  counts (`grep -c`) or a filtered projection (`jq`, `python`).
- Read only the line range you need (`offset`/`limit`), not a whole large file.
- Load at most one or two skills per task, and prefer a new session per task.
- Architecture and request flows: `docs/ARCHITECTURE.md`.
- Rules and constraints: `docs/PROJECT_RULES.md`, `docs/CONTRIBUTING.md`.
- Build/lint commands: the `bpaswc-assets-build` skill.
- Verification recipes (DB, Chrome/CDP): the `bpaswc-verify` skill.
