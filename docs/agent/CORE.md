# DJ's Tackle — CORE (for agents)

Invariants. Prefer this file over marketing copy elsewhere.

## Identity

| Item | Value |
|------|--------|
| Legal / brand | DJ's Tackle LLC — family-owned fishing tackle |
| Focus | Home of the Chip-Free Jig; plastics, River Ready boxes, stinger hooks, bottom bouncers, Arctic Spinners |
| City | Sterling Heights, MI |
| Live site | https://djstackle.com |
| Production repo | https://github.com/imcdon/djstackle |
| Phone | (810) 627-9974 |
| Email | djstackle20@gmail.com |
| Pickup | By appointment — Sterling Heights, MI |

## Stack

- PHP 8.1+, Apache (`.htaccess`), clean directory URLs
- Square Catalog + inventory + **on-site Web Payments SDK** checkout (card, Apple Pay, Google Pay, Cash App Pay, gift cards)
- Local SQLite cache: `data/shop.sqlite` (gitignored)
- Site extras: reviews, wishlist, magic-link accounts, abandoned-cart cron

**Square Dashboard is the system of record** for payments, receipts, packing, shipping labels, and pickup. This site syncs catalog/stock, runs checkout, and sends order emails (via SMTP when configured).

## Config

| File | Role |
|------|------|
| `includes/config.php` | Brand, NAP, nav, retail stores, site URL overrides on localhost |
| `includes/shop-config.php` | Square tokens, location, webhooks, SMTP, admin hash — **gitignored** |
| `includes/shop-config.example.php` | Placeholders only; copy to `shop-config.php` |

Demo mode: if `square_token` is `REPLACE_ME` (or `demo_mode` is true), checkout creates a local demo payment (no Square charge). Coupon `DEMO10` = 10% off in demo.

## Never commit

- `includes/shop-config.php` (real Square / SMTP / admin secrets)
- `data/` (SQLite, mail.log)
- `.env`, `.env.*`, `*.local.php`
- Plaintext staging or production passwords in markdown or PHP comments (hashes only in registries)

See Webstar [clients/SECURITY-CHECKLIST.md](../../../SECURITY-CHECKLIST.md) via [WEBSTAR-POLICY.md](WEBSTAR-POLICY.md).

## Constraints

- Production git target: **`imcdon/djstackle`**. When Ian says **commit and push**, use that repo only — see [AGENTS.md](../../AGENTS.md#commit-and-push-owner-default). Do not push live-site changes only to the Webstar monorepo unless refreshing the mirror.
- Do not weaken staging HTTP Basic for Webstar hosts; gate stays **off** on `djstackle.com` and localhost.
- Do not bulk-read shop `vendor/` trees.
- Coupons: Square Dashboard Discount **name** = buyer code (case-insensitive).
