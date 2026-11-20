# Persistent Cart and Order Expiry Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Persist guest carts in MariaDB, enforce one unpaid order, support customer cancellation, and expire unpaid QRIS orders automatically after 30 minutes.

**Architecture:** A database-backed cart repository uses a random persistent cookie token. Checkout and QRIS lifecycle helpers own duplicate blocking, deadlines, customer cancellation, expiration, payment/proof terminal states, and idempotent stock restoration. A user-level systemd timer runs a PHP expiry worker every minute, supplemented by lazy sweeps on commerce routes.

**Tech Stack:** PHP 8.3, mysqli, MariaDB 11.4, PHP cookies/sessions, systemd user timer, Tailwind CSS, Playwright Chromium.

## Global Constraints

- Cart content persists for 400 days and product data remains database-authoritative.
- Only one `awaiting_upload` order is allowed per pending token or checkout email/phone.
- Payment deadline is exactly 30 minutes from order placement.
- Submitted proofs do not expire.
- Cancellation/expiry restores only explicitly reserved stock and only once.
- Preserve unrelated dirty-worktree changes.

---

### Task 1: Schema and cart repository

**Files:**
- Create: `database/030_persistent_cart_payment_expiry.sql`
- Modify: `inc/commerce_cart.php`
- Create: `tests/persistent_cart_domain_test.php`

**Interfaces:**
- Produces: `cart_persistent_token_decode(?string): ?string`, `cart_repository_get(mysqli): array`, and `cart_repository_save(mysqli,array): void`.

- [x] Write failing token parsing and persistent-cart database behavior tests.
- [x] Add guest cart tables, 400-day expiry, order payment deadline, and QRIS cancelled/expired states.
- [x] Implement cookie token creation plus transactional cart-line loading/saving.
- [x] Apply migration and verify cart round-trip without PHP session state.

### Task 2: Checkout deadline and duplicate blocking

**Files:**
- Modify: `inc/commerce_checkout.php`
- Modify: `pages/products/checkout.php`
- Modify: `tests/checkout_domain_test.php`

**Interfaces:**
- Produces: `checkout_deadline_from_now()`, `checkout_find_blocking_payment(...)`, and order inserts with `payment_expires_at`.

- [x] Write failing tests for 30-minute deadline and blocking-state rules.
- [x] Expire stale payments before checkout and block a new order by pending token or normalized email/phone.
- [x] Keep cart lines intact when blocked and remove purchased lines from the persistent cart only after successful order creation.
- [x] Verify a second pending checkout cannot create another order.

### Task 3: Customer cancellation and expiration

**Files:**
- Modify: `inc/commerce_checkout.php`
- Modify: `pages/products/qris-payment.php`
- Create: `scripts/expire_pending_orders.php`

**Interfaces:**
- Produces: `checkout_cancel_pending_payment(...)`, `checkout_expire_pending_orders(mysqli,int): int`, and terminal proof states.

- [x] Write failing eligibility tests for awaiting, submitted, expired, and cancelled states.
- [x] Implement row-locked cancellation/expiry updates and one-time stock restoration.
- [x] Add QRIS countdown plus CSRF customer cancellation.
- [x] Verify submitted proof survives expiry and awaiting proof expires at the deadline.

### Task 4: Cart placement and persistent UI

**Files:**
- Modify: `inc/header.php`
- Modify: `pages/products/cart-action.php`
- Modify: `pages/products/cart.php`

**Interfaces:**
- Consumes: persistent cart and pending-payment helpers.
- Produces: cart-local continue/cancel messaging and database-backed header count.

- [x] Remove payment recovery links from desktop/mobile header.
- [x] Read/save cart through the database repository on header, cart, mutation, and checkout routes.
- [x] Add the pending payment panel to cart with continue and recovery actions.
- [x] Verify cart survives closing the PHP session and reopening the browser.

### Task 5: Worker deployment

**Files:**
- Create: `docker/systemd/inosakti-order-expiry.service`
- Create: `docker/systemd/inosakti-order-expiry.timer`
- Modify: `README.md`

**Interfaces:**
- Consumes: `scripts/expire_pending_orders.php` inside `inosakti-cloud-web`.
- Produces: a persistent user timer that runs every minute.

- [x] Install the service/timer into `~/.config/systemd/user`.
- [x] Enable and start the timer, then verify a successful worker journal entry.
- [x] Document timer status and recovery commands.

### Task 6: E2E, cleanup, and deploy

**Files:**
- Verify all files above.

**Interfaces:**
- Produces: local, production, tailnet, and database evidence.

- [x] Run all PHP tests/lints and scoped diff checks.
- [x] Verify persistent cart after removing PHP session cookie.
- [x] Verify duplicate checkout blocking, customer cancellation, countdown, and automatic worker expiry.
- [x] Verify proof submission prevents expiry.
- [x] Remove QA data, confirm stock baselines, and smoke-test production/tailnet.
