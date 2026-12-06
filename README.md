# Back In Stock Notifications

**Version:** 4.1.0  
**Platform:** Zen Cart 2.1.0 through 3.0.0 · PHP 8.3+  
**Architecture:** Encapsulated plugin (`zc_plugins`), observer-based  
**Current package:** `zc_plugins/BackInStockNotifications/v4.1.0/`

If a product is out of stock, customers can subscribe to receive an e-mail when it is available again. Staff manage subscriptions and send (or schedule) restock notifications from admin. Customers can cancel from My Account or via unsubscribe links in e-mail.

Full HTML documentation: [`v4.1.0/readme.html`](zc_plugins/BackInStockNotifications/v4.1.0/readme.html)  
Changelog: [`v4.1.0/changelog.txt`](zc_plugins/BackInStockNotifications/v4.1.0/changelog.txt)

---

## Highlights (4.1.0)

- Encapsulated under `zc_plugins` - **no core or template edits required** for Alpine, ZCA Bootstrap, or Responsive Classic
- Sold-out notify link via `NOTIFY_ZEN_SOLD_OUT_IMAGE` (appends after Bootstrap’s sold-out button)
- Subscribe form injected after the active product template (`NOTIFY_MAIN_TEMPLATE_VARS_END_*`) - no product-info template swap
- Live confirm-e-mail check (Notify Me stays disabled until e-mails match)
- Optional Google reCAPTCHA via torvista’s plugin (`NOTIFY_BISN_SUBSCRIBE_CAPTCHA_CHECK`)
- **Throttled cron** (`bisn_cron.php`) for automatic restock e-mails on shared hosts
- **Install / upgrade only via Plugin Manager -> `ScriptedInstaller`** - no in-page / runtime installer

For My Account unsubscribe options, set **Configuration -> Customer Details -> Customer Product Notifications Status** to `1`.

---

## Installation / Upgrade

Schema, configuration, admin pages, `bisn_cron.php`, and e-mail templates are managed **only** by Plugin Manager.

1. Backup the database and any customized files under `email/`.
2. Place the plugin so this exists:  
   `zc_plugins/BackInStockNotifications/v4.1.0/manifest.php`
3. Admin -> **Modules -> Plugin Manager** (or **Plugins -> Plugin Manager**).
4. **Install** (new) or **Upgrade** (from an earlier version). The installer will:
   - Create/upgrade the subscriptions table (including `languages_id`)
   - Install/refresh configuration keys (including cron throttling) and admin menu entries
   - Copy `bisn_cron.php` to the catalog root
   - Copy e-mail templates into `email/` (skips customized copies)
   - Purge leftover unencapsulated drop-in files when found
5. Enable the plugin if needed.
6. Configure under **Configuration -> Back In Stock Notifications**.
7. Manage lists / send mail from **Catalog -> Ceon Back In Stock Notifications**.

Do **not** rely on visiting the admin BISN page or `&check-config=1` to install or upgrade. Those runtime installers were removed in 4.1.0.

Uninstall via Plugin Manager removes configuration, admin pages, matching e-mail templates, `bisn_cron.php`, and **drops the subscriptions table**. Export any lists you need first.

---

## Admin options

| Setting | Default | Purpose |
| --- | --- | --- |
| Enable/Disable Back In Stock Notifications | `1` | Master switch |
| Back in Stock requires login | `0` | Guests vs logged-in only |
| Send Copy of Subscription E-mails To | store e-mail | Optional copies of subscribe acknowledgements |
| Send test … E-mails To | store e-mail | Preview / test destination |
| Enable Automatic Cron Sending | `0` | Master switch for `bisn_cron.php` |
| Cron Security Key | auto-generated | Required as `?key=` / CLI `key=` |
| Cron: Max E-mails Per Run | `25` | Cap per cron hit |
| Cron: Max E-mails Per Hour | `100` | Rolling 60-minute cap (match host SMTP quota) |
| Cron: Minimum Seconds Between Runs | `300` | Skip if last run was too recent |
| Cron: Delay Between E-mails (ms) | `100` | Pause between messages to reduce bursts |

When cron is enabled, **Catalog -> Ceon Back In Stock Notifications** shows ready-to-copy wget and CLI examples.

---

## Automatic cron sending

- HTTP: `/bisn_cron.php?key=YOUR_KEY`
- CLI: `php /path/to/store/bisn_cron.php key=YOUR_KEY`
- State file: `logs/bisn_cron_state.json`
- Each successful send deletes those subscription rows immediately so the next hit resumes without duplicates
- Manual Option 4 sending in admin still works independently

**Shared-host tip:** if the host allows ~100 e-mails/hour, try Max Per Hour `80`, Max Per Run `20`, cron every 15 minutes, minimum interval `300`.

---

## Template / stock notes

- Works with Alpine, ZCA Bootstrap, Responsive Classic, and similar templates without edits
- Override results/forms by copying plugin `tpl_*.php` files into the active template’s `templates` folder
- **Show Sold Out Image** controls product-info sold-out vs ATC UI; **Allow Checkout** is cart/checkout only
- Product ATC should still go through `zen_get_buy_now_button()` so sold-out / BISN behaviour stays consistent with core

---

## Uninstall note (legacy README correction)

Earlier packaging notes said uninstall would not remove BISN database tables. **As of the encapsulated ScriptedInstaller, uninstall drops the subscriptions table.** Export data before uninstalling.

---

## Background / credits

- Original Ceon Back In Stock Notifications (Conor Kerr)
- Major Zen Cart updates by Torvista (multi-language, attributes, ongoing maintenance)
- Encapsulated Zen Cart 2.x packaging by OldNGrey (BMH), based on BISN 3.5 / Torvista 3.2.2
- Additional storefront / Alpine-safe observers, cron throttling, and Plugin Manager–only upgrades by ZenExpert

Upstream: https://github.com/OldNGreyBMR/back_in_stock_notifications  
Forum plugin ID: 773

The old Ceon XHTML placeholder template engine for the storefront subscribe form has been retired in favour of standard Zen Cart PHP templates (`zen_draw_form` / `zen_image_submit`). Field names, anchors, reCAPTCHA hooks, and language constants are preserved.

---

## Changelog

See [`v4.1.0/changelog.txt`](zc_plugins/BackInStockNotifications/v4.1.0/changelog.txt) for the full history.

### v4.1.0 (summary)

- Remove runtime / in-page installer (`CeonBISNInstallOrUpgrade`) and admin auto-schema/config upgrades
- Admin page registration only via `ScriptedInstaller`
- Cron automation with shared-host throttling
- Live confirm-e-mail check; Alpine-safe form injection; Bootstrap-safe sold-out link append

### Earlier encapsulated releases

- **4.0.1** - cron + docs + Alpine-safe form path  
- **4.0.0** - first encapsulated `zc_plugins` package  

### Pre-encapsulation (abbrev.)

- **3.5** (BMH, 2026-08-20) - non-encapsulated; lang-format language files; Zen Cart 2.2.2  
- **3.2.2** (Torvista / BMH) - multi-language, model in admin/emails, PHP 8.0 readiness, observer auto-loading, core `functions_general` dependency removed  

---

## License

GPL (see installer / upstream package).
