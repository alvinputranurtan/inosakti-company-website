# Persistent Pending Payment Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Preserve unpaid checkout access across browser restarts and fresh browsers while preventing unverified orders from being processed as valid.

**Architecture:** A focused pending-payment helper owns cookie encoding, parsing, persistence, and clearing. Checkout writes the cookie, the recovery page resolves either the cookie or three customer-known fields, and the QRIS page clears the cookie after the proof leaves `awaiting_upload`. Admin actions enforce proof-state validity before any order progression.

**Tech Stack:** PHP 8.3, mysqli, MariaDB 11.4, PHP cookies/sessions, Tailwind CSS, Playwright Chromium.

## Global Constraints

- Database orders have no automatic expiry.
- Recovery is allowed only for pending QRIS proofs in `awaiting_upload`.
- Manual recovery requires exact order number, email, and phone.
- Cookie is HTTP-only, SameSite Lax, Secure on HTTPS, and lasts 400 days.
- Preserve unrelated dirty-worktree changes.

---

### Task 1: Pending-payment domain helper

**Files:**
- Create: `inc/commerce_pending_payment.php`
- Create: `tests/pending_payment_domain_test.php`

**Interfaces:**
- Produces: `pending_payment_encode(int,string): string`, `pending_payment_decode(?string): ?array`, `pending_payment_remember(int,string): void`, `pending_payment_forget(): void`, `pending_payment_current(): ?array`, and `pending_payment_is_recoverable(array): bool`.

- [x] Write assertions that valid credentials round-trip and malformed payment IDs/tokens are rejected.
- [x] Run the test and confirm failure because the helper is absent.
- [x] Implement strict parsing plus 400-day secure cookie persistence.
- [x] Rerun and expect `Pending payment domain validation passed.`

### Task 2: Recovery lookup and page

**Files:**
- Modify: `inc/commerce_checkout.php`
- Create: `pages/products/order-payment.php`
- Modify: `inc/header.php`

**Interfaces:**
- Produces: `checkout_find_pending_payment(mysqli,string,string,string): ?array` returning payment ID, token, and order number only for pending/awaiting-upload records.

- [x] Add lookup validation to `tests/checkout_domain_test.php` for normalized recovery inputs.
- [x] Implement a cookie-first recovery route and a CSRF-protected manual form with generic failure copy.
- [x] Add “Lanjutkan pembayaran” to desktop/mobile navigation when a pending cookie exists and “Cari pesanan” otherwise.
- [x] Lint and browser-check empty, cookie, success, and invalid recovery states.

### Task 3: Checkout and QRIS lifecycle

**Files:**
- Modify: `pages/products/checkout.php`
- Modify: `pages/products/qris-payment.php`

**Interfaces:**
- Consumes: pending-payment helper.
- Produces: persistent cookie after checkout and automatic cookie removal after submitted/approved/rejected/cancelled state.

- [x] Remember payment credentials before checkout redirects.
- [x] Permit uploads only from `awaiting_upload`, clear the cookie immediately after successful submission, and show “belum valid” until then.
- [x] Add a durable recovery hint containing the order number and recovery-page link.
- [x] Verify upload submission clears the pending cookie while the token URL remains viewable.

### Task 4: Admin validity enforcement

**Files:**
- Modify: `admin/orders.php`
- Modify: `inc/commerce_checkout.php`
- Create: `database/029_order_stock_reservation_guard.sql`

**Interfaces:**
- Consumes: QRIS proof state.
- Produces: awaiting-upload cancellation only, submitted approve/reject only, approved normal fulfillment statuses, and terminal rejected/cancelled display.

- [x] Guard generic status updates server-side against non-approved QRIS orders except cancellation.
- [x] Label awaiting-upload orders “Belum valid — bukti belum dikirim” and offer only cancel.
- [x] Keep submitted approve/reject controls and show normal status controls only after approval.
- [x] Add `stock_reserved_at` and restore stock only for orders that explicitly reserved it.
- [x] Verify cancellation restores stock once and repeated cancellation cannot restore it twice.

### Task 5: Cross-browser E2E and deploy

**Files:**
- Verify all files above.

**Interfaces:**
- Produces: production and tailnet deployment evidence.

- [x] Run PHP lint, all domain tests, and scoped `git diff --check`.
- [x] Create a QA checkout, remove PHP session state, and recover using the persistent cookie.
- [x] Recover the same order from a completely fresh browser using order number, email, and phone.
- [x] Submit proof, confirm the cookie is removed, cancel/clean QA records, and verify stock restoration.
- [x] Deploy to the web container and verify public plus tailnet endpoints without leaving QA data.
