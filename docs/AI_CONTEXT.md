# AI Context

## Purpose

Beplus Advanced Swatches for WooCommerce turns variable-product attribute dropdowns into color, multi-color, image, button, or select swatches. It supports single-product pages, product loops, a dynamic Product Swatches block, and the `[beplus_product_swatches]` shortcode.

## Start here

1. Read the root [`AGENTS.md`](../AGENTS.md) (rules, environment traps, current state). The full append-only history is in [`TASK_LOG.md`](TASK_LOG.md) — read it only when you need the background of a specific change.
2. Read [`PROJECT_RULES.md`](PROJECT_RULES.md) before editing.
3. Use [`ARCHITECTURE.md`](ARCHITECTURE.md) to locate the responsible module.
4. Check [`TODO.md`](TODO.md) before duplicating a known fix.

## Project skills

Reusable, task-scoped instructions live in `.agents/skills/<id>/SKILL.md` —
the open **Agent Skills** standard, read natively by Cursor, Warp and others.
OpenCode sees the same files through the symlink
`.opencode/skills → ../.agents/skills`. There is exactly one copy; edit
`.agents/skills/`, never a duplicate.

The skill id is the directory name. Load one with the `skill` tool (OpenCode)
or `/skill-name` (Cursor/Warp):

| Skill id | Load it when |
| --- | --- |
| `bpaswc-workflow` | Starting any task, and before building, committing, or reporting back. Encodes the mandatory workflow in `AGENTS.md`. |
| `bpaswc-architecture` | You need to find where code lives, or decide which file a new feature belongs in. |
| `bpaswc-assets-build` | You touch JS/SCSS, need the lint commands, are unsure whether compiled assets must be regenerated, or are preparing a release. |
| `bpaswc-verify` | You must prove behaviour: Local DB socket queries, `wp-load.php` bootstrap scripts, Chrome headless/CDP probes, honest reporting. |
| `bpaswc-woocommerce-contracts` | You change variation interaction, availability/dimming, out-of-stock styling, select type, loop swatches, display-only previews, or the block gallery. |

`AGENTS.md` is also read natively by Cursor and Warp (root and subdirectories),
so the cross-tool baseline needs no extra rule files. `AGENTS.md` remains
authoritative — if a skill and `AGENTS.md` disagree, `AGENTS.md` wins and the
skill should be fixed.

## Build timing (single rule)

`npm run dev` is the normal path while developing and should stay running.
`npm run build` is a release step and is run **only when the user asks**, right
before a commit or release — see `.agents/skills/bpaswc-assets-build`.
`AGENTS.md` §1.2/§1.3 is the source of truth for this rule.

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
| Read-only Swatch Overview screen (WooCommerce → Swatch Overview) | `src/Admin/SwatchOverview.php` |

## Important current state

_Updated 2026-11-06._

- **No audited issues are open.** The 2026-11-04 review (H1–H2, M1–M7, L1–L11) is fully
  closed; see `AGENTS.md` §4 for the index and `TASK_LOG.md` for evidence. The later
  work (block gallery, out-of-stock availability, cross-attribute dimming) is governed
  by `DECISIONS.md` D-014/D-015/D-016 — read those before touching variation behaviour.
- `syncSelection()`, `syncAvailability()`, `captureAvailabilitySnapshot()` and
  `resolveOptionAvailability()` in `assets/js/src/swatches.js` are load-bearing:
  preserve all four when altering variation events. Details in the
  `bpaswc-woocommerce-contracts` skill.
- The block and shortcode are **display-only** previews by design (D-008); the loop
  swaps thumbnails **on click** and never navigates (D-006).
- The working tree is frequently dirty with the user's own edits — never revert them.
  Compiled assets may be development builds from the watcher; run `npm run build`
  only when the user asks (see "Build timing").
- No automated test suite exists. Behaviour claims must be verified with the
  `bpaswc-verify` skill (DB query, `curl` HTML triage, Chrome/CDP DOM/CSS dump) —
  never from source reading alone, and never by claiming to have seen an image.

## Documentation ownership

These files are agent-facing project documentation. Update the relevant document when architecture, policy, decisions, or backlog changes. Append a factual completion entry to `TASK_LOG.md` after every task (and add one line to the rolling summary in `AGENTS.md` §3).
