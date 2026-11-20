<?php
declare(strict_types=1);

require_once __DIR__ . '/commerce_qris.php';

function checkout_couriers(): array
{
    return [
        'jne_regular' => ['name' => 'JNE Regular', 'service' => 'Regular (2–3 hari)', 'cost' => 15000],
        'sicepat_halu' => ['name' => 'SiCepat', 'service' => 'Halu (3–4 hari)', 'cost' => 12000],
        'jnt_ez' => ['name' => 'J&T Express', 'service' => 'EZ (2–3 hari)', 'cost' => 14000],
    ];
}

function checkout_shipping_cost(string $code): int
{
    $couriers = checkout_couriers();
    if (!isset($couriers[$code])) throw new InvalidArgumentException('Kurir tidak valid.');
    return $couriers[$code]['cost'];
}

function checkout_calculate_totals(array $lines, string $courierCode, int $uniqueCode): array
{
    $subtotal = 0;
    foreach ($lines as $line) $subtotal += (int) round((float) ($line['price'] ?? 0) * max(0, (int) ($line['qty'] ?? 0)));
    $shipping = checkout_shipping_cost($courierCode);
    $base = $subtotal + $shipping;
    return ['subtotal' => $subtotal, 'shipping_cost' => $shipping, 'base_total' => $base, 'unique_code' => $uniqueCode, 'nominal_due' => qris_total_with_unique_code($base, $uniqueCode)];
}

function checkout_payment_deadline(?DateTimeImmutable $now = null): DateTimeImmutable
{
    return ($now ?? new DateTimeImmutable('now'))->modify('+30 minutes');
}

function checkout_provider_reference(string $orderNumber, int $uniqueCode): string
{
    if ($orderNumber === '' || !qris_is_valid_unique_code($uniqueCode)) throw new InvalidArgumentException('Referensi pembayaran tidak valid.');
    return $orderNumber . '-' . $uniqueCode;
}

function checkout_pending_transition_allowed(array $payment): bool
{
    return ($payment['order_status'] ?? '') === 'pending'
        && ($payment['payment_status'] ?? '') === 'pending'
        && ($payment['review_status'] ?? '') === 'awaiting_upload';
}

function checkout_payment_blocks_new_order(array $payment, ?DateTimeImmutable $now = null): bool
{
    if (!checkout_pending_transition_allowed($payment) || empty($payment['payment_expires_at'])) return false;
    try { $expiresAt = new DateTimeImmutable((string)$payment['payment_expires_at']); }
    catch (Throwable) { return false; }
    return $expiresAt > ($now ?? new DateTimeImmutable('now'));
}

function checkout_normalize_recovery_input(string $orderNumber, string $email, string $phone): array
{
    return [
        'order_number' => strtoupper(trim($orderNumber)),
        'email' => strtolower(trim($email)),
        'phone' => trim($phone),
    ];
}

function checkout_find_pending_payment(mysqli $db, string $orderNumber, string $email, string $phone): ?array
{
    $identity = checkout_normalize_recovery_input($orderNumber, $email, $phone);
    if ($identity['order_number'] === '' || !filter_var($identity['email'], FILTER_VALIDATE_EMAIL) || $identity['phone'] === '') return null;
    $stmt = $db->prepare("SELECT p.id payment_id,q.access_token,o.order_number,o.status order_status,p.payment_status,q.review_status,o.payment_expires_at FROM orders o JOIN customers c ON c.id=o.customer_id JOIN payments p ON p.order_id=o.id AND p.payment_method='qris' JOIN qris_payment_proofs q ON q.payment_id=p.id WHERE o.order_number=? AND LOWER(c.email)=? AND c.phone=? AND o.status='pending' AND p.payment_status='pending' AND q.review_status='awaiting_upload' AND o.payment_expires_at>NOW() LIMIT 1");
    $stmt->bind_param('sss', $identity['order_number'], $identity['email'], $identity['phone']); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    return $row ?: null;
}

function checkout_find_pending_payment_by_token(mysqli $db, int $paymentId, string $accessToken): ?array
{
    if ($paymentId < 1 || !preg_match('/^[a-f0-9]{64}$/', $accessToken)) return null;
    $stmt = $db->prepare("SELECT p.id payment_id,q.access_token,o.order_number,o.status order_status,p.payment_status,q.review_status,o.payment_expires_at FROM payments p JOIN orders o ON o.id=p.order_id JOIN qris_payment_proofs q ON q.payment_id=p.id WHERE p.id=? AND q.access_token=? AND o.status='pending' AND p.payment_status='pending' AND q.review_status='awaiting_upload' AND o.payment_expires_at>NOW() LIMIT 1");
    $stmt->bind_param('is', $paymentId, $accessToken); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    return $row ?: null;
}

function checkout_find_blocking_payment(mysqli $db, string $email, string $phone): ?array
{
    $email = strtolower(trim($email)); $phone = trim($phone);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') return null;
    $stmt = $db->prepare("SELECT p.id payment_id,q.access_token,o.order_number,o.status order_status,p.payment_status,q.review_status,o.payment_expires_at FROM orders o JOIN customers c ON c.id=o.customer_id JOIN payments p ON p.order_id=o.id AND p.payment_method='qris' JOIN qris_payment_proofs q ON q.payment_id=p.id WHERE LOWER(c.email)=? AND c.phone=? AND o.status='pending' AND p.payment_status='pending' AND q.review_status='awaiting_upload' AND o.payment_expires_at>NOW() ORDER BY o.placed_at DESC LIMIT 1");
    $stmt->bind_param('ss', $email, $phone); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    return $row ?: null;
}

function checkout_order_status_allowed(string $reviewStatus, string $currentStatus, string $targetStatus): bool
{
    if (in_array($currentStatus, ['cancelled', 'completed'], true)) return false;
    if ($reviewStatus === 'awaiting_upload') return $currentStatus === 'pending' && $targetStatus === 'cancelled';
    if ($reviewStatus === 'submitted') return false;
    if ($reviewStatus === 'rejected') return false;
    if ($reviewStatus === 'approved') return in_array($targetStatus, ['paid', 'processing', 'shipped', 'completed', 'cancelled'], true);
    return in_array($targetStatus, ['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled'], true);
}

function checkout_stock_can_release(array $order): bool
{
    return !empty($order['stock_reserved_at']) && ($order['stock_released_at'] ?? null) === null;
}

function checkout_existing_result(mysqli $db, string $token): ?array
{
    $stmt = $db->prepare('SELECT o.id order_id,o.order_number,p.id payment_id,q.access_token,q.nominal_due FROM orders o JOIN payments p ON p.order_id=o.id JOIN qris_payment_proofs q ON q.payment_id=p.id WHERE o.checkout_token=? LIMIT 1');
    $stmt->bind_param('s', $token); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    return $row ?: null;
}

function checkout_create_order(mysqli $db, array $customer, array $address, array $lines, string $courierCode, string $idempotencyToken): array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $idempotencyToken)) throw new InvalidArgumentException('Token checkout tidak valid.');
    if (!$lines) throw new InvalidArgumentException('Tidak ada produk yang dipilih.');
    if ($existing = checkout_existing_result($db, $idempotencyToken)) return $existing;
    $requiredCustomer = ['full_name', 'email', 'phone'];
    $requiredAddress = ['address_line', 'city', 'province', 'postal_code'];
    foreach ($requiredCustomer as $key) if (trim((string) ($customer[$key] ?? '')) === '') throw new InvalidArgumentException('Data pelanggan belum lengkap.');
    if (!filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Email tidak valid.');
    foreach ($requiredAddress as $key) if (trim((string) ($address[$key] ?? '')) === '') throw new InvalidArgumentException('Alamat pengiriman belum lengkap.');
    $courier = checkout_couriers()[$courierCode] ?? throw new InvalidArgumentException('Kurir tidak valid.');

    $db->begin_transaction();
    try {
        usort($lines, fn(array $a, array $b): int => (int) $a['product_id'] <=> (int) $b['product_id']);
        $locked = [];
        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0); $qty = max(1, (int) ($line['qty'] ?? 1));
            $stmt = $db->prepare('SELECT id,name,price,stock,is_active FROM products WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $productId); $stmt->execute(); $product = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$product || !(int) $product['is_active'] || (float) $product['price'] <= 0 || (int) $product['stock'] < $qty) throw new RuntimeException('Stok atau harga produk berubah. Muat ulang keranjang.');
            $locked[] = ['product_id' => $productId, 'name' => $product['name'], 'price' => (float) $product['price'], 'qty' => $qty, 'note' => trim((string) ($line['note'] ?? ''))];
        }
        $code = qris_find_available_code($db); $totals = checkout_calculate_totals($locked, $courierCode, $code);
        $name = trim($customer['full_name']); $email = trim($customer['email']); $phone = trim($customer['phone']);
        $stmt = $db->prepare('INSERT INTO customers(full_name,email,phone) VALUES(?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),full_name=VALUES(full_name),phone=VALUES(phone)');
        $stmt->bind_param('sss', $name, $email, $phone); $stmt->execute(); $customerId = $db->insert_id; $stmt->close();
        $stmt = $db->prepare("SELECT o.id FROM orders o JOIN payments p ON p.order_id=o.id AND p.payment_method='qris' JOIN qris_payment_proofs q ON q.payment_id=p.id WHERE o.customer_id=? AND o.status='pending' AND p.payment_status='pending' AND q.review_status='awaiting_upload' AND o.payment_expires_at>NOW() LIMIT 1 FOR UPDATE");
        $stmt->bind_param('i', $customerId); $stmt->execute(); $blockingOrder = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if ($blockingOrder) throw new RuntimeException('Selesaikan atau batalkan pesanan sebelumnya sebelum membuat pesanan baru.');
        $orderNumber = 'INO-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); $zero = 0.0;
        $subtotal = (float) $totals['subtotal']; $shipping = (float) $totals['shipping_cost']; $grand = (float) $totals['base_total'];
        $stmt = $db->prepare('INSERT INTO orders(customer_id,order_number,checkout_token,status,subtotal,shipping_cost,discount_amount,grand_total,stock_reserved_at,payment_expires_at) VALUES(?,?,?,"pending",?,?,?,?,NOW(),DATE_ADD(NOW(),INTERVAL 30 MINUTE))');
        $stmt->bind_param('issdddd', $customerId, $orderNumber, $idempotencyToken, $subtotal, $shipping, $zero, $grand); $stmt->execute(); $orderId = $db->insert_id; $stmt->close();
        $label = 'Alamat checkout'; $addressLine = trim($address['address_line']); $city = trim($address['city']); $province = trim($address['province']); $postal = trim($address['postal_code']);
        $stmt = $db->prepare('INSERT INTO customer_addresses(customer_id,order_id,label,recipient_name,phone,address_line,city,province,postal_code,is_default) VALUES(?,?,?,?,?,?,?,?,?,0)');
        $stmt->bind_param('iisssssss', $customerId, $orderId, $label, $name, $phone, $addressLine, $city, $province, $postal); $stmt->execute(); $stmt->close();
        foreach ($locked as $line) {
            $lineTotal = $line['price'] * $line['qty']; $itemName = $line['name']; $productId = $line['product_id']; $qty = $line['qty']; $price = $line['price'];
            $stmt = $db->prepare('INSERT INTO order_items(order_id,product_id,product_name,qty,unit_price,line_total) VALUES(?,?,?,?,?,?)');
            $stmt->bind_param('iisidd', $orderId, $productId, $itemName, $qty, $price, $lineTotal); $stmt->execute(); $stmt->close();
            $stmt = $db->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?'); $stmt->bind_param('iii', $qty, $productId, $qty); $stmt->execute(); if ($stmt->affected_rows !== 1) throw new RuntimeException('Stok berubah saat checkout.'); $stmt->close();
        }
        $courierName = $courier['name']; $service = $courier['service'];
        $stmt = $db->prepare('INSERT INTO shipments(order_id,courier,service,shipment_status) VALUES(?,?,?,"pending")'); $stmt->bind_param('iss', $orderId, $courierName, $service); $stmt->execute(); $stmt->close();
        $amount = (float) $totals['nominal_due']; $reference = checkout_provider_reference($orderNumber, $code);
        $stmt = $db->prepare('INSERT INTO payments(order_id,payment_method,payment_status,amount,provider_reference) VALUES(?,"qris","pending",?,?)'); $stmt->bind_param('ids', $orderId, $amount, $reference); $stmt->execute(); $paymentId = $db->insert_id; $stmt->close();
        $accessToken = qris_generate_access_token();
        $stmt = $db->prepare('INSERT INTO qris_payment_proofs(payment_id,unique_code,nominal_due,access_token) VALUES(?,?,?,?)'); $stmt->bind_param('iids', $paymentId, $code, $amount, $accessToken); $stmt->execute(); $stmt->close();
        $db->commit();
        return ['order_id' => $orderId, 'order_number' => $orderNumber, 'payment_id' => $paymentId, 'access_token' => $accessToken, 'nominal_due' => $amount];
    } catch (Throwable $e) { $db->rollback(); throw $e; }
}

function checkout_cancel_pending_payment(mysqli $db, int $paymentId, ?string $accessToken, string $terminalProofStatus, string $note): bool
{
    if ($paymentId < 1 || !in_array($terminalProofStatus, ['cancelled', 'expired'], true)) return false;
    if ($accessToken !== null && !preg_match('/^[a-f0-9]{64}$/', $accessToken)) return false;
    $db->begin_transaction();
    try {
        $stmt = $db->prepare("SELECT p.order_id,p.payment_status,q.access_token,q.review_status,o.status order_status FROM payments p JOIN qris_payment_proofs q ON q.payment_id=p.id JOIN orders o ON o.id=p.order_id WHERE p.id=? FOR UPDATE");
        $stmt->bind_param('i', $paymentId); $stmt->execute(); $payment = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$payment || ($accessToken !== null && !hash_equals((string)$payment['access_token'], $accessToken)) || !checkout_pending_transition_allowed($payment)) {
            $db->rollback();
            return false;
        }
        $orderId = (int)$payment['order_id'];
        $stmt = $db->prepare('UPDATE qris_payment_proofs SET review_status=?,review_note=? WHERE payment_id=?');
        $stmt->bind_param('ssi', $terminalProofStatus, $note, $paymentId); $stmt->execute(); $stmt->close();
        $stmt = $db->prepare("UPDATE payments SET payment_status='failed' WHERE id=? AND payment_status='pending'");
        $stmt->bind_param('i', $paymentId); $stmt->execute(); $stmt->close();
        $stmt = $db->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND status='pending'");
        $stmt->bind_param('i', $orderId); $stmt->execute(); $stmt->close();
        checkout_release_stock($db, $orderId, false);
        $db->commit();
        return true;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function checkout_expire_pending_orders(mysqli $db, int $limit = 100): int
{
    $limit = max(1, min(500, $limit));
    $result = $db->query("SELECT p.id FROM orders o JOIN payments p ON p.order_id=o.id AND p.payment_method='qris' JOIN qris_payment_proofs q ON q.payment_id=p.id WHERE o.status='pending' AND p.payment_status='pending' AND q.review_status='awaiting_upload' AND o.payment_expires_at IS NOT NULL AND o.payment_expires_at<=NOW() ORDER BY o.payment_expires_at ASC LIMIT {$limit}");
    $ids = $result ? array_map(static fn(array $row): int => (int)$row['id'], $result->fetch_all(MYSQLI_ASSOC)) : [];
    $expired = 0;
    foreach ($ids as $id) if (checkout_cancel_pending_payment($db, $id, null, 'expired', 'Batas pembayaran 30 menit telah berakhir.')) $expired++;
    return $expired;
}

function checkout_release_stock(mysqli $db, int $orderId, bool $manageTransaction = true): bool
{
    if ($manageTransaction) $db->begin_transaction();
    try {
        $stmt = $db->prepare('SELECT stock_reserved_at,stock_released_at FROM orders WHERE id=? FOR UPDATE'); $stmt->bind_param('i', $orderId); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$row || !checkout_stock_can_release($row)) {
            if ($manageTransaction) $db->rollback();
            return false;
        }
        $stmt = $db->prepare('SELECT product_id,qty FROM order_items WHERE order_id=?'); $stmt->bind_param('i', $orderId); $stmt->execute(); $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
        foreach ($items as $item) { $stmt = $db->prepare('UPDATE products SET stock=stock+? WHERE id=?'); $stmt->bind_param('ii', $item['qty'], $item['product_id']); $stmt->execute(); $stmt->close(); }
        $stmt = $db->prepare('UPDATE orders SET stock_released_at=NOW() WHERE id=? AND stock_released_at IS NULL'); $stmt->bind_param('i', $orderId); $stmt->execute(); $changed = $stmt->affected_rows === 1; $stmt->close();
        if ($manageTransaction) $db->commit();
        return $changed;
    } catch (Throwable $e) {
        if ($manageTransaction) $db->rollback();
        throw $e;
    }
}
