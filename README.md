# Inosakti Website

Website company profile and product pages built with native PHP (no framework), designed to run on XAMPP for local development and cPanel hosting for production.

## Public Scope

This repository is for source code and non-sensitive assets only.

- Do not commit credentials, API keys, or server access details.
- Keep private operations notes in `README.private.md` (ignored by Git).
- Keep environment values in `.env` and never commit real secrets.

## Tech Stack

- PHP
- Apache (`.htaccess` rewrite rules)
- MySQL/MariaDB

## Project Structure

- `index.php`: homepage entry point
- `inc/config.php`: environment loader, DB config, base path logic
- `inc/header.php`, `inc/footer.php`: shared layout components
- `admin/`: admin panel (login, dashboard, posts, courses, orders, users)
- `pages/`: website pages (services, products, company, blog, learning)
- `assets/`: static files (images, icons, etc.)

## Admin Panel

Access:

- `/admin/login` for sign in
- `/admin/` for dashboard after login

Current admin modules:

- Dashboard KPI (`posts`, `courses`, `orders`, `users`, `employees`, `enrollments`)
- Blog post status management
- Course status management
- Product catalog management (`admin/products`)
- Order status management
- User active/inactive management

Login requirements:

- `users` table must contain at least one active user
- `password_hash` must be generated using PHP `password_hash()`

Commerce catalog notes:

- `pages/products/shop.php` now renders products from database (`products`) instead of hardcoded cards.
- Run migration `database/010_catalog_products_cms.sql` to add:
  - `product_categories` table
  - `products.category_id`
  - `products.image_path`
  - initial seed data for shop products

## Environment Configuration

Required environment keys:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=your_database
DB_USER=your_username
DB_PASS=your_password
```

Environment file lookup order in `inc/config.php`:

1. Production: `/home/<cpanel_user>/environment/.env`
2. Local fallback: `<project_root>/.env`

## Local Development (XAMPP)

1. Place project in `htdocs` (example: `C:\Program Data\XAMPP\htdocs\inosakti.com`).
2. Create local `.env` in project root.
3. Start Apache and MySQL from XAMPP.
4. Open:
   - `http://localhost/inosakti.com` (subfolder mode), or
   - your virtual host URL if configured.

## Production Deployment (cPanel)

1. Put app in `public_html` (or domain document root).
2. Put `.env` outside web root, for example:
   - `/home/<cpanel_user>/environment/.env`
3. Set `.env` permission to `600` or `640`.
4. Keep `.htaccess` active to preserve rewrite/security rules.

## Tailnet Access

The Docker web port stays bound to `127.0.0.1` so it is not exposed directly to the LAN. Publish it securely to authenticated tailnet devices with Tailscale Serve:

```bash
tailscale serve --bg --https=10000 http://127.0.0.1:3088
```

The site is then available at `https://<tailscale-hostname>:10000/`. Existing Tailscale Serve listeners on other ports remain unchanged.

## Product Pricing Recommendations

Apply `database/031_product_purchase_shopee_pricing.sql` before using the pricing fields in `admin/products`.

The admin product form uses these recommendations:

```text
web price    = round up to Rp250 (purchase price × 1.20)
Shopee price = round up to Rp250 (web price ÷ (1 − safe Shopee fee))
```

The safe Shopee fee defaults to 8% and can be changed globally from product management. Web and Shopee prices remain editable; values below their recommendations show warnings. Existing `products.price` remains the public storefront price, while purchase and Shopee prices stay internal.

## Unpaid Order Expiry Worker

Pending QRIS orders expire after 30 minutes. Install the user-level timer (no root required) with:

```bash
mkdir -p ~/.config/systemd/user
cp docker/systemd/inosakti-order-expiry.* ~/.config/systemd/user/
systemctl --user daemon-reload
systemctl --user enable --now inosakti-order-expiry.timer
```

Check its state and latest execution with:

```bash
systemctl --user status inosakti-order-expiry.timer
journalctl --user -u inosakti-order-expiry.service -n 20 --no-pager
```

On hosts where the timer is installed system-wide, use the same commands without
`--user`.

## Admin Panel Phase 1 UI

The Phase 1 admin surfaces share a server-rendered UI layer in `admin/inc/ui.php`
and the responsive shell in `admin/inc/layout.php`. Dashboard, products, orders,
blog posts, and users use the InoSakti logo palette (navy, electric blue, cyan,
and neutral silver), Indonesian status labels, responsive cards/tables, visible
filters, accessible focus states, and confirmation prompts for destructive
actions.

When extending the admin panel:

- use `admin_ui_page_header()` for page identity and the primary action;
- use the shared `admin-card`, `admin-field`, and `admin-button-*` classes;
- normalize URL filters in a small testable helper and bind all values through
  prepared statements;
- provide a mobile layout without horizontal page overflow;
- add `data-confirm` to destructive forms while keeping the server-side guard;
- keep business rules in PHP; JavaScript only improves interaction and display.

The storefront cart shortcut is intentionally rendered only on the shop route.
Product uploads are merged into the selected gallery during the same save, so a
new image does not require a second repository-selection action.

## Account and LMS Phase 2 UI

Phase 2 extends the same InoSakti visual system to `login.php`, `portal.php`,
course administration, media repositories, publication readiness, and learner
course pages. The account flow remains backed by the existing server-side
password, OTP, rate-limit, and role rules; JavaScript only improves staged form
visibility, focus, cooldown feedback, and submission state.

Course administration conventions:

- filters use `admin/inc/courses/filters.php` and prepared parameters;
- the five editor steps are defined by `admin/inc/courses/ui.php`;
- completeness/publication readiness uses one shared calculation;
- video and presentation repository filenames pass through
  `admin/inc/courses/media.php`;
- “use media” attaches a reference, while “delete physical file” is explicitly
  destructive and requires confirmation;
- course mutations remain in `admin/inc/courses/partials/actions/` and retain
  CSRF, ownership, and role checks;
- learner status/progress language comes from `inc/learning_ui.php`.

Legacy LMS asset paths beginning with `/inosakti.com/assets/` are normalized at
render time by `learning_asset_url()`. Existing database paths therefore do not
need a destructive rewrite.

Run the Phase 2 domain checks inside the web container:

```bash
for test in account_ui_domain_test auth_flow_ui_test otp_security_regression_test \
  portal_dashboard_domain_test course_ui_domain_test course_filters_test \
  course_completeness_test course_editor_step_test course_structure_actions_test \
  course_media_domain_test learning_ui_domain_test course_publication_readiness_test
do
  docker exec -w /var/www/html inosakti-cloud-web php "tests/${test}.php"
done
```

## Security Notes

- Never upload `.env` to public repositories.
- Rotate credentials if secrets are accidentally exposed.
- Review `.gitignore` periodically to keep new sensitive files out of Git.

## Maintenance

- Update this public README when architecture, run steps, or deployment flow changes.
- Keep private procedures and credentials in `README.private.md` only.
