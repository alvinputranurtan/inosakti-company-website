<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/commerce_pending_payment.php';

$token = str_repeat('a', 64);
$encoded = pending_payment_encode(17, $token);
$decoded = pending_payment_decode($encoded);
if ($encoded !== '17.' . $token || $decoded !== ['payment_id' => 17, 'access_token' => $token]) {
    fwrite(STDERR, "Pending payment credentials did not round-trip.\n");
    exit(1);
}

foreach ([null, '', '0.' . $token, '17.short', 'abc.' . $token, '17.' . str_repeat('z', 64)] as $invalid) {
    if (pending_payment_decode($invalid) !== null) {
        fwrite(STDERR, "Malformed pending payment credentials were accepted.\n");
        exit(1);
    }
}

if (!pending_payment_is_recoverable(['order_status'=>'pending','payment_status'=>'pending','review_status'=>'awaiting_upload'])
    || pending_payment_is_recoverable(['order_status'=>'paid','payment_status'=>'paid','review_status'=>'approved'])
    || pending_payment_is_recoverable(['order_status'=>'pending','payment_status'=>'pending','review_status'=>'submitted'])) {
    fwrite(STDERR, "Pending payment recoverability validation failed.\n");
    exit(1);
}

echo "Pending payment domain validation passed.\n";
