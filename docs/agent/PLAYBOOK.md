# Playbook — DJ's Tackle

Use after [CORE.md](CORE.md) and [ARCHITECTURE.md](ARCHITECTURE.md). Deep ops: [DEPLOY.md](../../DEPLOY.md). Policies: [WEBSTAR-POLICY.md](WEBSTAR-POLICY.md).

## Pre-edit

1. Confirm whether you are editing the **monorepo mirror** or preparing a sync to **`imcdon/djstackle`** (standalone paths).
2. Do not commit `includes/shop-config.php` or `data/`.
3. Prefer Grep/Glob over bulk-reading `shared/shop/vendor/`.

## Task router

| If you are… | Then read / run | Avoid |
|-------------|-----------------|-------|
| Local demo (no Square) | Copy example → `shop-config.php` with `REPLACE_ME` token; `php bin/seed-local.php` | Seeding production Square |
| Square catalog sync | `php bin/sync-catalog.php`; seed via `shared/shop/bin/seed-sandbox.php --replace` **only** when catalog empty | `--replace` on a live managed catalog |
| Price changes | `seed/catalog.php` → `php bin/export-products-csv.php` → `seed/products-square-import.csv` → Square import → **Admin → Sync from Square** | re-seed/`--replace` on live catalog |
| Jig color images | `seed/catalog.php` + `assets/img/products/jigs/` → `php bin/sync-product-images.php` | Random image renames without catalog map |
| Ecwid / CDN image import | `bin/import-product-images.php`, then `bin/upload-product-images-to-square.php`, then sync | Committing huge dumps outside `seed/images/` without need |
| Pre-flight / cutover checks | `php bin/production-ready-check.php`, `php bin/check-square-config.php`, sandbox `php bin/e2e-smoke.php` | Hardcoding secrets into docs |
| Marketing / About / Dealerships | `includes/config.php`, target `*/index.php`, `includes/partials/` | Shop vendor tree |
| Checkout / payments bug | `checkout/*`, `shared/shop/src/Checkout.php`, Webstar `docs/SQUARE-PHP-REFERENCE.md` | Full Square SDK vendor browse |
| Staging Basic Auth | `includes/staging-gate.php`, `includes/staging-users.php` | Turning gate off on Webstar hosts |
| Abandoned cart cron | `bin/abandoned-carts.php` + server cron (hourly) | Changing schedule without deploy note |

Path note: in the **monorepo** mirror, seed-sandbox lives at `../shared/shop/bin/seed-sandbox.php` and bootstrap uses `clients/shared/shop/`. In **standalone**, use `shared/shop/...` at repo root.

## Post-edit

- [ ] No secrets staged (`shop-config.php`, `.env`, SQLite dumps)
- [ ] Staging gate still off on `djstackle.com` / localhost; still on for Webstar staging hosts
- [ ] If shop module changed upstream, plan sync into standalone `shared/shop/`
- [ ] Smoke the local URL under the correct base path

## Token discipline

- One product family or one script per focused session when editing `seed/catalog.php`.
- Windows PowerShell: chain with `;` not `&&`.
- Git: commit only when the user asks. **“Commit and push” = `imcdon/djstackle`** (see [WEBSTAR-POLICY.md — When the user says commit and push](WEBSTAR-POLICY.md#when-the-user-says-commit-and-push)), not `imcdon/webstar`, unless he asks to refresh the mirror.
