<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/commerce_checkout.php';

function checkout_assert(bool $condition, string $message): void
{
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}

checkout_assert(checkout_shipping_cost('jne_regular') === 15000, 'JNE cost mismatch.');
checkout_assert(checkout_shipping_cost('sicepat_halu') === 12000, 'SiCepat cost mismatch.');
checkout_assert(checkout_shipping_cost('jnt_ez') === 14000, 'J&T cost mismatch.');

$totals = checkout_calculate_totals([
    ['qty' => 2, 'price' => 85000],
    ['qty' => 1, 'price' => 15000],
], 'jne_regular', 724);
checkout_assert($totals === [
    'subtotal' => 185000,
    'shipping_cost' => 15000,
    'base_total' => 200000,
    'unique_code' => 724,
    'nominal_due' => 200724,
], 'Checkout totals mismatch.');

$threw = false;
try { checkout_shipping_cost('unknown'); } catch (InvalidArgumentException) { $threw = true; }
checkout_assert($threw, 'Unknown courier must be rejected.');

checkout_assert(checkout_normalize_recovery_input(' ino-20260711-abc123 ', ' USER@Example.COM ', ' +62 859-4714-6899 ') === [
    'order_number' => 'INO-20260711-ABC123',
    'email' => 'user@example.com',
    'phone' => '+62 859-4714-6899',
], 'Recovery identity normalization mismatch.');

checkout_assert(checkout_order_status_allowed('awaiting_upload', 'pending', 'cancelled'), 'Awaiting proof must be cancellable.');
checkout_assert(!checkout_order_status_allowed('awaiting_upload', 'pending', 'paid'), 'Awaiting proof must not be payable by status override.');
checkout_assert(!checkout_order_status_allowed('submitted', 'pending', 'processing'), 'Submitted proof must await review.');
checkout_assert(checkout_order_status_allowed('approved', 'paid', 'processing'), 'Approved order must be processable.');
checkout_assert(!checkout_order_status_allowed('approved', 'cancelled', 'paid'), 'Cancelled order must not be revived.');
checkout_assert(!checkout_order_status_allowed('rejected', 'cancelled', 'paid'), 'Rejected order must remain terminal.');

checkout_assert(checkout_stock_can_release(['stock_reserved_at'=>'2026-07-11 10:00:00','stock_released_at'=>null]), 'Reserved stock must be releasable once.');
checkout_assert(!checkout_stock_can_release(['stock_reserved_at'=>null,'stock_released_at'=>null]), 'Legacy non-reserved stock must not be released.');
checkout_assert(!checkout_stock_can_release(['stock_reserved_at'=>'2026-07-11 10:00:00','stock_released_at'=>'2026-07-11 11:00:00']), 'Released stock must not be released twice.');

$now = new DateTimeImmutable('2026-07-11 12:00:00');
checkout_assert(checkout_payment_deadline($now)->format('Y-m-d H:i:s') === '2026-07-11 12:30:00', 'Payment deadline must be exactly 30 minutes.');
checkout_assert(checkout_payment_blocks_new_order(['order_status'=>'pending','payment_status'=>'pending','review_status'=>'awaiting_upload','payment_expires_at'=>'2026-07-11 12:30:00'], $now), 'Active awaiting payment must block checkout.');
checkout_assert(!checkout_payment_blocks_new_order(['order_status'=>'pending','payment_status'=>'pending','review_status'=>'awaiting_upload','payment_expires_at'=>'2026-07-11 11:59:59'], $now), 'Expired payment must not block checkout.');
checkout_assert(!checkout_payment_blocks_new_order(['order_status'=>'pending','payment_status'=>'pending','review_status'=>'submitted','payment_expires_at'=>'2026-07-11 12:30:00'], $now), 'Submitted proof must not block checkout.');
checkout_assert(checkout_pending_transition_allowed(['order_status'=>'pending','payment_status'=>'pending','review_status'=>'awaiting_upload']), 'Awaiting payment must allow cancel/expiry transition.');
checkout_assert(!checkout_pending_transition_allowed(['order_status'=>'pending','payment_status'=>'pending','review_status'=>'submitted']), 'Submitted proof must not allow expiry transition.');
checkout_assert(checkout_provider_reference('INO-20260711-ABC123', 724) === 'INO-20260711-ABC123-724', 'Payment provider reference must remain unique when a three-digit code is reused.');

echo "Checkout domain validation passed.\n";
