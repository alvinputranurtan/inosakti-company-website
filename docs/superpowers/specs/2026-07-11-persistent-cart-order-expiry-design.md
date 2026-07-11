# Persistent Cart and 30-Minute Payment Expiry

## Goal

Make the guest cart durable across browser restarts, allow customers to cancel an unpaid order, automatically expire unpaid orders after 30 minutes, and prevent duplicate pending checkout orders.

## Persistent Cart

The browser stores only a random 64-character guest-cart token in an HTTP-only cookie. Cart lines, quantities, selection state, and notes are stored in MariaDB tables `guest_carts` and `guest_cart_items`. The cookie and cart record last up to 400 days and are refreshed during use. Product prices, availability, images, and stock remain authoritative from `products`.

Existing PHP-session carts migrate into the database the next time they are mutated. Purchased lines are removed only after a successful order transaction; other lines remain in the persistent cart.

## Pending Payment Placement

The global header no longer shows “Cari Pesanan” or “Lanjutkan Pembayaran.” The cart page shows a pending-payment panel above the order summary. With a pending cookie it links directly to the pending payment; without one it offers “Cari pesanan” as a secondary recovery action.

## Thirty-Minute Lifecycle

Order creation records `payment_expires_at = NOW() + 30 minutes`. QRIS proofs gain terminal `cancelled` and `expired` states. An order is automatically expired only while order status is `pending`, payment status is `pending`, and proof status is `awaiting_upload`. Uploading proof before the deadline changes the proof to `submitted` and stops expiry.

Expiration atomically marks the order cancelled, payment failed, proof expired, and restores explicitly reserved stock once. A user-level systemd timer invokes the expiry worker every minute. Checkout, recovery, cart, and QRIS routes also run a lazy expiry sweep so correctness does not depend on the timer alone.

## Customer Cancellation

The QRIS page shows a CSRF-protected cancellation button only while the payment is recoverable. Customer cancellation atomically marks the order cancelled, payment failed, proof cancelled, and restores reserved stock. A cancelled or expired token remains viewable as a terminal status but cannot upload proof or recover through the pending-order form.

## Single Pending Order

Before order creation, checkout expires stale payments and checks for an active awaiting-upload payment using the pending cookie and the submitted checkout email/phone. If one exists, order creation is blocked and the customer receives a link to continue or cancel it. Proof-submitted orders are no longer “belum bayar” and do not block a new checkout.

## Security and Verification

- Cart and pending cookies are HTTP-only, SameSite Lax, Secure on HTTPS, and random-token based.
- Cart mutations and customer cancellation remain POST + CSRF protected.
- Expiry and cancellation use row locks and the stock reservation guard.
- Tests cover cart token parsing, database cart persistence, expiry eligibility, cancellation idempotency, duplicate-order blocking, browser restart cart recovery, countdown behavior, worker execution, and production/tailnet deployment.
