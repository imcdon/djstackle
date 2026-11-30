# Cutover runbook (manual — Ecwid + Reclaim)

Repo: https://github.com/imcdon/djstackle  
Complete these in order after the code is on Reclaim.

## 1. Reclaim cPanel

- [ ] Add domain `djstackle.com` (+ `www`); docroot = `$HOME/public_html`
- [ ] Git Version Control → clone `https://github.com/imcdon/djstackle.git` → **Deploy** (needs `.cpanel.yml` on `main`)
- [ ] If Deploy errors: Update from Remote, ensure no local uncommitted changes on the clone, Deploy again
- [ ] Copy `includes/shop-config.example.php` → `includes/shop-config.php` under **public_html** (server only; not overwritten by deploy)
- [ ] Fill Square production + SMTP (`djstackle20@gmail.com` App Password)
- [ ] Change `admin_password_hash`
- [ ] Set `site_url` = `https://djstackle.com`
- [ ] Note Reclaim nameservers **or** A-record IP
- [ ] After DNS: enable AutoSSL

## 2. Ecwid DNS (keep registrar)

- [ ] Open Ecwid domain DNS for `djstackle.com`
- [ ] Either set **Reclaim nameservers**, or set **A** (apex) + **www** to Reclaim IP
- [ ] Remove old Ecwid storefront host records
- [ ] Do not change MX unless moving email
- [ ] Verify propagation (apex + www → Reclaim)
- [ ] Disconnect Ecwid storefront from this domain

## 3. Live smoke

- [ ] Square webhooks → `https://djstackle.com/square-webhook.php`
- [ ] Apple Pay association file under `.well-known/`
- [ ] `php bin/sync-catalog.php` then confirm jig images
- [ ] Cron: hourly `bin/abandoned-carts.php`
- [ ] Contact form → inbox
- [ ] Small live card order → email + Dashboard → refund
- [ ] `php bin/production-ready-check.php`

Full detail: [DEPLOY.md](DEPLOY.md)
