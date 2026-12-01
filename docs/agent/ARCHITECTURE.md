# DJ's Tackle — architecture (for agents)

## Request flow

```mermaid
flowchart LR
  subgraph site [DJ_site_PHP]
    Pages[index_shop_checkout]
    Config[includes_config.php]
    CatalogSeed[seed_catalog.php]
  end
  subgraph module [Webstar_Shop_module]
    Bootstrap[bootstrap.php]
    SQLite[data_shop.sqlite]
    SquareAPI[Square_Catalog_Payments]
  end
  Pages --> Config
  Config --> Bootstrap
  CatalogSeed --> BinScripts[bin_sync_seed]
  BinScripts --> Bootstrap
  Bootstrap --> SQLite
  Bootstrap --> SquareAPI
  square_webhook[square-webhook.php] --> Bootstrap
```

1. Page includes `includes/config.php` → `paths.php`, `staging-gate.php`, then shop bootstrap.
2. `$shop_config_path` points at `shop-config.php` (or example).
3. `\Webstar\Shop\*` services (Catalog, Cart, Checkout, Accounts, Wishlist) use SQLite + Square APIs.
4. Webhooks hit `square-webhook.php` (payment / inventory / catalog events).

## Repo layout (production — `imcdon/djstackle`)

| Area | Path | Role |
|------|------|------|
| Pages | `index.php`, `shop/`, `product/`, `cart/`, `checkout/`, `gift-cards/`, … | Storefront + marketing |
| Includes | `includes/` | Config, header/footer, staging gate, partials |
| Assets | `assets/` | CSS, JS, brand and product images |
| Seed | `seed/catalog.php` | Structured catalog for local/sandbox seed |
| Bin | `bin/` | Seed, sync, images, smoke, production-ready |
| Shop module | `shared/shop/` | Vendored Webstar Square module + committed `vendor/` |
| Data | `data/` | SQLite + mail.log (gitignored, server/local only) |
| Deploy | `.cpanel.yml`, `.htaccess` | Reclaim/cPanel document root = repo root |

Operational docs: [DEPLOY.md](../../DEPLOY.md). Standalone GitHub also has `CUTOVER.md` (Ecwid → Reclaim).

## Config layers

| Layer | File | Notes |
|-------|------|-------|
| Brand / NAP / nav | `includes/config.php` | Localhost rewrites `$site_url` from host + `paths.php` base |
| Square / mail / admin | `includes/shop-config.php` | From example; never commit |
| URL helpers | `includes/paths.php` | `url()`, `absolute_url()`, subdirectory-aware |
| Staging | `includes/staging-gate.php` | Basic auth on `*.webstarbusinessservices.com` only |
| Staging users | `includes/staging-users.php` | Fallback hashes; monorepo may use `library/portal-clients.php` |

## Catalog and images

- Seed definition: `seed/catalog.php` — one listing per product family; `options` expand to variations; price from `prices` → `price_by` → `price_cents`.
- Jig color photos: `assets/img/products/jigs/` mapped via `color_images` in catalog; apply with `php bin/sync-product-images.php` (also runs at end of `sync-catalog.php`).
- After owner manages items in Square Dashboard, prefer **sync only** — do not re-run destructive seed/`--replace` on a live catalog.

## Checkout

- On-site Web Payments SDK (no Square Payment Link redirect).
- Server: `Checkout::calculate()` / `Checkout::pay()` — Order + tax + shipping service charge + optional coupon Discount + SHIPMENT/PICKUP fulfillment.
- Gift card **purchase**: hosted Square URL in `gift_card_purchase_url`. **Redemption**: on-site checkout field.
- Apple Pay: domain association under `.well-known/` (HTTPS production only).

## Monorepo vs standalone path drift

This workspace may be `webstar/clients/djstackle/` while production is the standalone repo. Paths differ:

| Concern | Monorepo `clients/djstackle/` (XAMPP) | Standalone `imcdon/djstackle` |
|---------|----------------------------------------|-------------------------------|
| Shop bootstrap | `dirname(__DIR__, 2) . '/shared/shop/bootstrap.php'` → `clients/shared/shop/` | `dirname(__DIR__) . '/shared/shop/bootstrap.php'` → `shared/shop/` |
| CSS/JS assets | `url('../shared/shop/assets/…')` | `url('shared/shop/assets/…')` |
| Local URL | `http://localhost/webstar-business-solutions/clients/djstackle/` | Repo root under vhost or `public_html` |
| Staging users | Prefer monorepo `library/portal-clients.php` if present | `includes/staging-users.php` |

**Production edits follow standalone paths.** Treat the monorepo copy as a mirror until synced to GitHub.

## Where to change X

| Goal | Files |
|------|--------|
| Nav, NAP, retailers, fishing-show modal | `includes/config.php`, `includes/partials/` |
| Square / SMTP / shipping cents / admin hash | `includes/shop-config.php` (server/local only) |
| Seed catalog / option matrix | `seed/catalog.php` |
| Marketing page markup | Section `*/index.php` + `assets/css/main.css` |
| Shop behavior / checkout API | `shared/shop/src/*` (standalone) or upstream `clients/shared/shop/src/*` then sync |
| Webhooks | `square-webhook.php` + Square Dashboard notification URL |

Upstream module docs: Webstar `clients/shared/shop/README.md` (see [WEBSTAR-POLICY.md](WEBSTAR-POLICY.md)).
