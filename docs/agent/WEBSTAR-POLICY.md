# Webstar policy delegation

DJ's Tackle is a **standalone product**. Coding agents still follow Webstar-administered development and security policy from the **local Webstar Business Services monorepo** (sibling of this client folder when working under XAMPP).

Do **not** copy those docs into this repo. Link and read them in place.

## Who owns what

| Concern | Owner |
|---------|--------|
| Live site code + cPanel deploy | This product → https://github.com/imcdon/djstackle |
| Security checklist, secret hygiene, staging-auth rules | Webstar monorepo `clients/SECURITY-CHECKLIST.md` |
| Shared Square shop **upstream** module | Webstar `clients/shared/shop/` — vendor a copy into standalone `shared/shop/` when syncing |
| Square API reference notes | Webstar `docs/SQUARE-PHP-REFERENCE.md` |
| Cursor client-deploy rule | Webstar `.cursor/rules/client-deploy-security.mdc` |

**Commit/push for the live site = `imcdon/djstackle`**, not `imcdon/webstar`, unless you are only refreshing the monorepo mirror under `clients/djstackle/`.

## When the user says commit and push

Ian’s default for this product: **commit and push means `imcdon/djstackle`**, not the Webstar monorepo.

1. **Confirm the git remote** — `git remote -v` must show `github.com/imcdon/djstackle` (or equivalent). If `origin` is `imcdon/webstar`, you are in the wrong repo for a default commit/push.
2. **Prefer a standalone clone** — e.g. local `djstackle/` with repo root at the PHP site root (`includes/`, not `clients/djstackle/`). Copy or port edits from the monorepo mirror into that tree, then commit there.
3. **Stage only DJ’s Tackle work** — do not bundle unrelated Webstar monorepo changes.
4. **Security** — same as [Before every push](#before-every-push); never commit `shop-config.php`, `data/`, or secrets.
5. **Push** — `git push origin main` (or the branch Ian is using) on **`imcdon/djstackle`**.

Only push to **`imcdon/webstar`** when Ian explicitly asks to update the monorepo mirror under `clients/djstackle/`.

## Paths from this folder

When this tree lives at `webstar-business-solutions/clients/djstackle/`, Webstar root is three levels up from `docs/agent/`:

| Doc | Relative from `docs/agent/` |
|-----|-----------------------------|
| Security checklist | [../../../SECURITY-CHECKLIST.md](../../../SECURITY-CHECKLIST.md) |
| Shared shop README (upstream) | [../../../shared/shop/README.md](../../../shared/shop/README.md) |
| Square PHP reference | [../../../../docs/SQUARE-PHP-REFERENCE.md](../../../../docs/SQUARE-PHP-REFERENCE.md) |
| Clients overview | [../../../README.md](../../../README.md) |

If you opened a clone of **only** `imcdon/djstackle` (no monorepo parent), open the same files from your local Webstar checkout instead of these relatives.

## Before every push

1. Run the Webstar client [SECURITY-CHECKLIST.md](../../../SECURITY-CHECKLIST.md) mentality.
2. Refuse to commit real tokens, SMTP app passwords, or `data/shop.sqlite`.
3. Prefer `shop-config.example.php` + gitignored `shop-config.php`.

## Shared shop sync

Upstream source of truth for module code: Webstar `clients/shared/shop/`.

Standalone production vendors that tree at repo-root `shared/shop/` (including committed `vendor/` for cPanel). After upstream fixes, copy/sync into `imcdon/djstackle` and adjust asset/bootstrap paths for standalone layout (see [ARCHITECTURE.md](ARCHITECTURE.md)).
