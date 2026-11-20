<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/commerce_checkout.php';

$db = new mysqli((string)$dbConfig['host'], (string)$dbConfig['user'], (string)$dbConfig['pass'], (string)$dbConfig['name'], (int)$dbConfig['port']);
inosakti_init_db_connection($db);

$email = 'qa-pending-guard@inosakti.test';
$phone = '+6281111119878';
$orderId = 0;
$paymentId = 0;
$accessToken = '';

$cleanup = static function () use ($db, $email): void {
    $stmt = $db->prepare('SELECT o.id FROM orders o JOIN customers c ON c.id=o.customer_id WHERE c.email=?');
    $stmt->bind_param('s', $email); $stmt->execute(); $ids = array_map(static fn(array $row): int => (int)$row['id'], $stmt->get_result()->fetch_all(MYSQLI_ASSOC)); $stmt->close();
    foreach ($ids as $id) checkout_release_stock($db, $id);
    $stmt = $db->prepare('DELETE a FROM customer_addresses a JOIN orders o ON o.id=a.order_id JOIN customers c ON c.id=o.customer_id WHERE c.email=?');
    $stmt->bind_param('s', $email); $stmt->execute(); $stmt->close();
    $stmt = $db->prepare('DELETE o FROM orders o JOIN customers c ON c.id=o.customer_id WHERE c.email=?');
    $stmt->bind_param('s', $email); $stmt->execute(); $stmt->close();
    $stmt = $db->prepare('DELETE FROM customers WHERE email=?');
    $stmt->bind_param('s', $email); $stmt->execute(); $stmt->close();
};

$cleanup();
$product = $db->query('SELECT id,stock FROM products WHERE is_active=1 AND price>0 AND stock>=2 ORDER BY stock DESC,id LIMIT 1')->fetch_assoc();
if (!$product) {
    fwrite(STDERR, "No product stock is available for the pending-order guard test.\n");
    exit(1);
}
$baselineStock = (int)$product['stock'];

try {
    $customer = ['full_name'=>'QA Pending Guard','email'=>$email,'phone'=>$phone];
    $address = ['address_line'=>'Alamat QA otomatis','city'=>'Bandung','province'=>'Jawa Barat','postal_code'=>'40123'];
    $lines = [['product_id'=>(int)$product['id'],'qty'=>1,'note'=>'guard test']];
    $first = checkout_create_order($db, $customer, $address, $lines, 'jne_regular', bin2hex(random_bytes(32)));
    $orderId = (int)$first['order_id']; $paymentId = (int)$first['payment_id']; $accessToken = (string)$first['access_token'];

    $blocked = false;
    try {
        checkout_create_order($db, $customer, $address, $lines, 'jne_regular', bin2hex(random_bytes(32)));
    } catch (RuntimeException $e) {
        $blocked = str_contains($e->getMessage(), 'pesanan sebelumnya');
    }
    $stockAfterBlockedAttempt = (int)$db->query('SELECT stock FROM products WHERE id=' . (int)$product['id'])->fetch_assoc()['stock'];
    if (!$blocked || $stockAfterBlockedAttempt !== $baselineStock - 1) throw new RuntimeException('A second unpaid order was not blocked atomically.');
    if (!checkout_cancel_pending_payment($db, $paymentId, $accessToken, 'cancelled', 'QA cleanup.')) throw new RuntimeException('QA order could not be cancelled.');
    $restoredStock = (int)$db->query('SELECT stock FROM products WHERE id=' . (int)$product['id'])->fetch_assoc()['stock'];
    if ($restoredStock !== $baselineStock) throw new RuntimeException('QA order stock was not restored exactly once.');

    $submitted = checkout_create_order($db, $customer, $address, $lines, 'jne_regular', bin2hex(random_bytes(32)));
    $submittedOrderId = (int)$submitted['order_id']; $submittedPaymentId = (int)$submitted['payment_id']; $submittedToken = (string)$submitted['access_token'];
    $stmt = $db->prepare("UPDATE qris_payment_proofs SET review_status='submitted',sender_bank='QA Bank',sender_name='QA Sender' WHERE payment_id=?");
    $stmt->bind_param('i', $submittedPaymentId); $stmt->execute(); $stmt->close();
    $stmt = $db->prepare('UPDATE orders SET payment_expires_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE id=?');
    $stmt->bind_param('i', $submittedOrderId); $stmt->execute(); $stmt->close();
    checkout_expire_pending_orders($db);
    $stmt = $db->prepare('SELECT o.status,p.payment_status,q.review_status FROM orders o JOIN payments p ON p.order_id=o.id JOIN qris_payment_proofs q ON q.payment_id=p.id WHERE o.id=?');
    $stmt->bind_param('i', $submittedOrderId); $stmt->execute(); $submittedState = $stmt->get_result()->fetch_assoc(); $stmt->close();
    $submittedStock = (int)$db->query('SELECT stock FROM products WHERE id=' . (int)$product['id'])->fetch_assoc()['stock'];
    if (!$submittedState || $submittedState['status'] !== 'pending' || $submittedState['payment_status'] !== 'pending' || $submittedState['review_status'] !== 'submitted' || $submittedStock !== $baselineStock - 1) {
        throw new RuntimeException('A submitted payment was incorrectly expired.');
    }
    $stmt = $db->prepare("UPDATE qris_payment_proofs SET review_status='awaiting_upload' WHERE payment_id=?");
    $stmt->bind_param('i', $submittedPaymentId); $stmt->execute(); $stmt->close();
    if (!checkout_cancel_pending_payment($db, $submittedPaymentId, $submittedToken, 'cancelled', 'QA cleanup.')) throw new RuntimeException('Submitted-payment QA cleanup failed.');
    $restoredAgain = (int)$db->query('SELECT stock FROM products WHERE id=' . (int)$product['id'])->fetch_assoc()['stock'];
    if ($restoredAgain !== $baselineStock) throw new RuntimeException('Submitted-payment QA stock was not restored.');
} catch (Throwable $e) {
    $cleanup();
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

$cleanup();
echo "Pending order transaction guard validation passed.\n";
