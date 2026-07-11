# Persistent Pending Payment Recovery

## Goal

Keep every checkout order stored while its QRIS proof is still missing, mark it as not yet valid for processing, and let the customer resume payment after closing the browser or switching to another browser.

## Customer Recovery

Successful checkout stores a persistent, HTTP-only pending-payment cookie containing only the payment ID and random access token. The cookie is valid for the browser maximum of 400 days, while the database record itself has no automatic expiry. A “Lanjutkan pembayaran” entry in the site header opens a recovery route that redirects to the token-protected QRIS page when the cookie is valid.

Customers without the cookie can recover the same pending payment by entering the order number, exact checkout email, and exact checkout phone number. Recovery succeeds only while the order, payment, and QRIS proof are all pending and the proof state is `awaiting_upload`. It never reveals whether only one identity field matched.

The cookie is removed after proof submission or when the payment page discovers that the order was cancelled, rejected, submitted, or approved. Losing the cookie does not delete the order and does not prevent manual recovery.

## Validity and Admin Rules

An order with QRIS proof state `awaiting_upload` is stored and reserves stock, but is explicitly labelled “Belum valid — bukti belum dikirim.” Admin may cancel it, which restores stock once, but may not mark it paid, processing, shipped, or completed.

An order with proof state `submitted` is awaiting review and may only be approved or rejected. Approval makes the payment and order valid (`paid`), while rejection cancels it and restores stock. Rejected or cancelled QRIS orders cannot be revived through the generic status form.

## Security

- The cookie is HTTP-only, SameSite Lax, and Secure on HTTPS requests.
- Public QRIS access still requires the random 64-character token.
- Manual recovery requires three exact customer-known fields and returns a generic error on failure.
- Recovery applies only to `awaiting_upload`; submitted, approved, rejected, and cancelled payments cannot be recovered through the form.
- All cancellation and admin mutations remain POST + CSRF protected.

## Verification

Tests cover cookie credential parsing, pending-only recovery eligibility, admin validity guards, persistent-cookie recovery after removing the PHP session cookie, manual recovery in a fresh browser context, proof submission clearing the pending cookie, and stock restoration during cancellation.
