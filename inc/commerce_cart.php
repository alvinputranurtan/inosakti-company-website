<?php
declare(strict_types=1);

const PERSISTENT_CART_COOKIE = 'inos_cart_token';
const PERSISTENT_CART_DAYS = 400;

function cart_persistent_token_decode(?string $token): ?string
{
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) ? $token : null;
}

function cart_persistent_is_secure_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function cart_persistent_remember_token(string $token): void
{
    $token = cart_persistent_token_decode($token) ?? throw new InvalidArgumentException('Token keranjang tidak valid.');
    setcookie(PERSISTENT_CART_COOKIE, $token, [
        'expires' => time() + PERSISTENT_CART_DAYS * 86400,
        'path' => '/',
        'secure' => cart_persistent_is_secure_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[PERSISTENT_CART_COOKIE] = $token;
}

function cart_persistent_forget_token(): void
{
    setcookie(PERSISTENT_CART_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => cart_persistent_is_secure_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[PERSISTENT_CART_COOKIE]);
}

function cart_normalize(array $cart): array
{
    $normalized = [];
    foreach ($cart as $productId => $item) {
        $productId = filter_var($productId, FILTER_VALIDATE_INT);
        if (!$productId || $productId < 1 || !is_array($item)) {
            continue;
        }
        $note = trim((string) ($item['note'] ?? ''));
        $normalized[$productId] = [
            'qty' => max(1, min(99, (int) ($item['qty'] ?? 1))),
            'selected' => (bool) ($item['selected'] ?? true),
            'note' => function_exists('mb_substr') ? mb_substr($note, 0, 500) : substr($note, 0, 500),
        ];
    }
    ksort($normalized, SORT_NUMERIC);
    return $normalized;
}

function cart_set_item(array &$cart, int $productId, int $qty, bool $selected = true, string $note = ''): void
{
    if ($productId < 1) return;
    $cart[$productId] = [
        'qty' => max(1, min(99, $qty)),
        'selected' => $selected,
        'note' => function_exists('mb_substr') ? mb_substr(trim($note), 0, 500) : substr(trim($note), 0, 500),
    ];
    $cart = cart_normalize($cart);
}

function cart_remove_item(array &$cart, int $productId): void
{
    unset($cart[$productId]);
}

function cart_selected_ids(array $cart): array
{
    $ids = [];
    foreach (cart_normalize($cart) as $id => $item) {
        if ($item['selected']) $ids[] = $id;
    }
    return $ids;
}

function cart_totals(array $resolvedLines): array
{
    $totals = ['cart_count' => 0, 'selected_count' => 0, 'selected_lines' => 0, 'subtotal' => 0];
    foreach ($resolvedLines as $line) {
        $qty = max(0, (int) ($line['qty'] ?? 0));
        $totals['cart_count'] += $qty;
        if (!empty($line['selected']) && !empty($line['available'])) {
            $totals['selected_count'] += $qty;
            $totals['selected_lines']++;
            $totals['subtotal'] += (int) round((float) ($line['price'] ?? 0) * $qty);
        }
    }
    return $totals;
}

function cart_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
    if (empty($_SESSION['cart_csrf'])) $_SESSION['cart_csrf'] = bin2hex(random_bytes(32));
    return (string) $_SESSION['cart_csrf'];
}

function cart_verify_csrf(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
    $expected = (string) ($_SESSION['cart_csrf'] ?? '');
    return $token !== null && $expected !== '' && hash_equals($expected, $token);
}

function cart_session_get(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
    return cart_normalize(is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : []);
}

function cart_session_save(array $cart): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
    $_SESSION['cart'] = cart_normalize($cart);
}

function cart_repository_get(mysqli $db): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
    $sessionCart = cart_normalize(is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : []);
    $token = cart_persistent_token_decode(is_string($_COOKIE[PERSISTENT_CART_COOKIE] ?? null) ? $_COOKIE[PERSISTENT_CART_COOKIE] : null);
    if ($token === null) return $sessionCart;
    $stmt = $db->prepare('SELECT id FROM guest_carts WHERE cart_token=? AND expires_at>NOW() LIMIT 1');
    $stmt->bind_param('s', $token); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row) {
        cart_persistent_forget_token();
        return $sessionCart;
    }
    $cartId = (int)$row['id'];
    $stmt = $db->prepare('UPDATE guest_carts SET expires_at=DATE_ADD(NOW(),INTERVAL 400 DAY) WHERE id=?');
    $stmt->bind_param('i', $cartId); $stmt->execute(); $stmt->close();
    $stmt = $db->prepare('SELECT product_id,qty,is_selected,note FROM guest_cart_items WHERE cart_id=? ORDER BY product_id');
    $stmt->bind_param('i', $cartId); $stmt->execute(); $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
    $cart = [];
    foreach ($items as $item) $cart[(int)$item['product_id']] = ['qty'=>(int)$item['qty'], 'selected'=>(bool)$item['is_selected'], 'note'=>(string)$item['note']];
    $cart = cart_normalize($cart);
    if (!$cart && $sessionCart) {
        cart_repository_save($db, $sessionCart);
        return $sessionCart;
    }
    $_SESSION['cart'] = $cart;
    return $cart;
}

function cart_repository_save(mysqli $db, array $cart): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
    $cart = cart_normalize($cart);
    $token = cart_persistent_token_decode(is_string($_COOKIE[PERSISTENT_CART_COOKIE] ?? null) ? $_COOKIE[PERSISTENT_CART_COOKIE] : null);
    if ($token === null) {
        $token = bin2hex(random_bytes(32));
        cart_persistent_remember_token($token);
    }
    $db->begin_transaction();
    try {
        $stmt = $db->prepare('INSERT INTO guest_carts(cart_token,expires_at) VALUES(?,DATE_ADD(NOW(),INTERVAL 400 DAY)) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at)');
        $stmt->bind_param('s', $token); $stmt->execute(); $stmt->close();
        $stmt = $db->prepare('SELECT id FROM guest_carts WHERE cart_token=? FOR UPDATE');
        $stmt->bind_param('s', $token); $stmt->execute(); $cartId = (int)$stmt->get_result()->fetch_assoc()['id']; $stmt->close();
        $stmt = $db->prepare('DELETE FROM guest_cart_items WHERE cart_id=?');
        $stmt->bind_param('i', $cartId); $stmt->execute(); $stmt->close();
        foreach ($cart as $productId => $item) {
            $qty = (int)$item['qty']; $selected = $item['selected'] ? 1 : 0; $note = (string)$item['note'];
            $stmt = $db->prepare('INSERT INTO guest_cart_items(cart_id,product_id,qty,is_selected,note) VALUES(?,?,?,?,?)');
            $stmt->bind_param('iiiis', $cartId, $productId, $qty, $selected, $note); $stmt->execute(); $stmt->close();
        }
        $db->commit();
        $_SESSION['cart'] = $cart;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function cart_resolve(mysqli $db, array $cart): array
{
    $cart = cart_normalize($cart);
    if (!$cart) return [];
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $db->prepare("SELECT id, sku, slug, name, price, stock, is_active, COALESCE(image_path, '') image_path FROM products WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $rows = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $product) $rows[(int) $product['id']] = $product;
    $stmt->close();
    $lines = [];
    foreach ($cart as $id => $item) {
        if (!isset($rows[$id])) continue;
        $product = $rows[$id];
        $stock = max(0, (int) $product['stock']);
        $qty = min($item['qty'], max(1, $stock));
        $image = trim(explode('|', (string) $product['image_path'])[0] ?? '');
        $lines[] = array_merge($item, $product, [
            'product_id' => $id,
            'qty' => $qty,
            'price' => (float) $product['price'],
            'available' => (bool) $product['is_active'] && $stock > 0 && (float) $product['price'] > 0,
            'image' => $image,
        ]);
    }
    return $lines;
}
