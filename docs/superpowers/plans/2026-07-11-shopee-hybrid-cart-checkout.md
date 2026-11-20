# Shopee Hybrid Cart Checkout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a functional guest cart, unified checkout, QRIS proof flow, and admin approval/rejection flow inspired by Shopee while preserving InoSakti's current PHP, MariaDB, and visual system.

**Architecture:** The PHP session stores only cart intent (`product_id`, quantity, selected state, note); shared services reconcile it against current database products. Checkout creates all commerce records and reserves stock in one transaction. The UI uses server-rendered PHP with small fetch-enhanced POST actions and graceful redirects.

**Tech Stack:** PHP 8.3, mysqli, MariaDB 11.4, PHP sessions, Tailwind CSS 3.4, vanilla JavaScript, Playwright Chromium.

## Global Constraints

- Guest checkout; no customer account requirement.
- QRIS static image remains `assets/img/qris.png`.
- Couriers remain JNE Regular Rp15,000, SiCepat Halu Rp12,000, and J&T EZ Rp14,000.
- Prices and stock are always authoritative from `products`.
- All mutations use POST and CSRF validation.
- Proof uploads allow JPG, PNG, and WebP up to 5 MB.
- Preserve unrelated dirty-worktree changes.

---

### Task 1: Cart Domain and Unit Tests

**Files:**
- Create: `inc/commerce_cart.php`
- Create: `tests/cart_domain_test.php`

**Interfaces:**
- Produces: `cart_normalize(array $cart): array`, `cart_set_item(array &$cart, int $productId, int $qty, bool $selected, string $note): void`, `cart_remove_item(array &$cart, int $productId): void`, `cart_selected_ids(array $cart): array`, `cart_totals(array $resolvedLines): array`, `cart_csrf_token(): string`, `cart_verify_csrf(?string $token): bool`.

- [ ] Write tests asserting invalid IDs disappear, quantities clamp to 1–99, notes trim to 500 characters, selected IDs contain only selected lines, and totals return selected quantity/subtotal.
- [ ] Run `docker exec inosakti-cloud-web php /var/www/html/tests/cart_domain_test.php`; expect failure because `inc/commerce_cart.php` is absent.
- [ ] Implement the pure cart functions and session CSRF helpers.
- [ ] Copy test and helper into the web container and rerun; expect `Cart domain validation passed.`

### Task 2: Checkout Schema and Transaction Service

**Files:**
- Create: `database/028_guest_cart_checkout.sql`
- Create: `inc/commerce_checkout.php`
- Create: `tests/checkout_domain_test.php`

**Interfaces:**
- Consumes: normalized selected cart lines and existing QRIS helpers.
- Produces: `checkout_couriers(): array`, `checkout_shipping_cost(string $code): int`, `checkout_calculate_totals(array $lines, string $courierCode, int $uniqueCode): array`, `checkout_create_order(mysqli $db, array $customer, array $address, array $lines, string $courierCode, string $idempotencyToken): array`, and `checkout_release_stock(mysqli $db, int $orderId): bool`.

- [ ] Write tests asserting courier costs and `subtotal + shipping + unique_code` calculations.
- [ ] Run the test; expect failure because checkout functions are absent.
- [ ] Add `orders.checkout_token CHAR(64) UNIQUE`, `orders.stock_released_at DATETIME NULL`, and `customer_addresses.order_id BIGINT UNSIGNED NULL` through an idempotent migration.
- [ ] Implement transaction creation using `SELECT ... FOR UPDATE`, database price validation, stock decrement, customer/address/order/item/shipment/payment/proof inserts, and idempotency-token reuse.
- [ ] Implement stock restoration guarded by `stock_released_at IS NULL`.
- [ ] Apply the migration to the active database and run the domain tests; expect pass.

### Task 3: Cart Mutation Endpoint and Header Badge

**Files:**
- Create: `pages/products/cart-action.php`
- Modify: `inc/header.php`
- Modify: `pages/products/shop.php`

**Interfaces:**
- Consumes: cart functions and product IDs from the shop.
- Produces: JSON `{ok, message, cart_count, selected_count, subtotal}` for fetch requests, with redirect fallback for normal forms.

- [ ] Add an endpoint test that POSTs without CSRF and expects HTTP 403.
- [ ] Implement actions `add`, `update`, `toggle`, `toggle_all`, `note`, `remove`, and `clear`, accepting only POST.
- [ ] Replace the shop QRIS shortcut with “add to cart” and “buy now” actions; show a compact confirmation toast.
- [ ] Add a header cart icon and session quantity badge linking to `/pages/products/cart`.
- [ ] Verify adding from the shop changes the header badge and persists after reload.

### Task 4: Responsive Shopee-Style Cart Page

**Files:**
- Replace: `pages/products/cart.php`
- Modify: `resources/css/tailwind.css`
- Rebuild: `assets/css/tailwind.css`

**Interfaces:**
- Consumes: reconciled session cart and cart mutation endpoint.
- Produces: selected product IDs in session for checkout.

- [ ] Add a browser assertion for empty cart copy and another for populated cart product rows.
- [ ] Implement desktop product-table rows, mobile compact rows, selection controls, quantity controls, delete, notes, price/stock reconciliation warnings, and sticky summary/bottom bar.
- [ ] Implement fetch enhancement with optimistic button disabling and authoritative JSON refresh.
- [ ] Rebuild CSS using `node node_modules/tailwindcss/lib/cli.js -i resources/css/tailwind.css -o assets/css/tailwind.css --minify`.
- [ ] Verify keyboard controls, mobile overflow, sticky summary, and checkout-disabled state when nothing is selected.

### Task 5: Unified Checkout and Order Creation

**Files:**
- Create: `pages/products/checkout.php`
- Replace: `pages/products/shipping.php`
- Replace: `pages/products/payment.php`

**Interfaces:**
- Consumes: selected reconciled cart lines and checkout service.
- Produces: redirect to `/pages/products/qris-payment?payment=<id>&token=<token>`.

- [ ] Write an integration test for missing customer fields and expect validation errors without order creation.
- [ ] Implement guest/contact/address form, product summary, inherited notes, courier selection, QRIS selection, totals, CSRF, and idempotency token.
- [ ] On success call `checkout_create_order`, clear only purchased cart lines, store guest data for convenience, and redirect to QRIS.
- [ ] Make legacy shipping/payment routes preserve query strings and redirect to checkout.
- [ ] Verify price/stock changes produce clear errors and retain safe form values.

### Task 6: Multi-Item QRIS Status and Admin Review

**Files:**
- Modify: `pages/products/qris-payment.php`
- Modify: `admin/orders.php`

**Interfaces:**
- Consumes: created order/payment/proof records.
- Produces: proof status changes and transactional approval/rejection.

- [ ] Add a test asserting public lookup requires the payment token and uploaded MIME/size validation rejects invalid files.
- [ ] Remove single-product order creation from the QRIS page; render all order items, base total, unique code, exact due amount, sender data, proof preview, and current review state.
- [ ] Add admin detail rows for ordered items, shipping/address, sender details, nominal due, and proof.
- [ ] Implement approve transaction (`proof=approved`, `payment=paid`, `order=paid`) and reject transaction (`proof=rejected`, `payment=failed`, `order=cancelled`, guarded stock restoration).
- [ ] Verify repeated approval/rejection cannot double-decrement or double-restore stock.

### Task 7: End-to-End and Responsive Verification

**Files:**
- Test: `tests/cart_domain_test.php`
- Test: `tests/checkout_domain_test.php`
- Verify: shop, cart, checkout, QRIS, admin orders.

**Interfaces:**
- Consumes all tasks.
- Produces fresh verification evidence.

- [ ] Run all PHP test scripts and PHP lint for every changed PHP file.
- [ ] Run `git diff --check` limited to changed files and distinguish pre-existing line-ending warnings.
- [ ] Use Playwright Chromium at 1440×900 and 390×844 to exercise shop → add → cart quantity/select → checkout validation → order → QRIS proof form.
- [ ] Verify console health, page identity, non-blank UI, no framework overlay, responsive layout, and a real interaction state change.
- [ ] Inspect the accepted visual-companion mockup and latest desktop/mobile screenshots with `view_image`, record the fidelity ledger, and fix material mismatches.
- [ ] Verify the same core flow against `https://inosakti.com` after production synchronization.
