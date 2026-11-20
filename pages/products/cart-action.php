<?php
declare(strict_types=1);

require_once __DIR__ . '/../../inc/config.php';
require_once __DIR__ . '/../../inc/commerce_cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
$isJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest' || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
if (!cart_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    http_response_code(403);
    if ($isJson) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'message' => 'Token keamanan tidak valid.']); }
    else echo 'Token keamanan tidak valid.';
    exit;
}

$db = new mysqli((string) $dbConfig['host'], (string) $dbConfig['user'], (string) $dbConfig['pass'], (string) $dbConfig['name'], (int) $dbConfig['port']);
inosakti_init_db_connection($db);
$cart = cart_repository_get($db); $action = (string) ($_POST['action'] ?? ''); $productId = (int) ($_POST['product_id'] ?? 0); $message = 'Keranjang diperbarui.';

if ($action === 'add') {
    $stmt = $db->prepare('SELECT id,stock,is_active,price FROM products WHERE id=? LIMIT 1'); $stmt->bind_param('i', $productId); $stmt->execute(); $product = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$product || !(int) $product['is_active'] || (int) $product['stock'] < 1 || (float) $product['price'] <= 0) { http_response_code(422); $message = 'Produk belum dapat dimasukkan ke keranjang.'; }
    else { $qty = min((int) $product['stock'], (int) ($cart[$productId]['qty'] ?? 0) + max(1, (int) ($_POST['qty'] ?? 1))); cart_set_item($cart, $productId, $qty, true, (string) ($cart[$productId]['note'] ?? '')); $message = 'Produk ditambahkan ke keranjang.'; }
} elseif ($action === 'update' && isset($cart[$productId])) {
    cart_set_item($cart, $productId, (int) ($_POST['qty'] ?? 1), (bool) $cart[$productId]['selected'], (string) $cart[$productId]['note']);
} elseif ($action === 'toggle' && isset($cart[$productId])) {
    $cart[$productId]['selected'] = !empty($_POST['selected']);
} elseif ($action === 'toggle_all') {
    $selected = !empty($_POST['selected']); foreach ($cart as &$item) $item['selected'] = $selected; unset($item);
} elseif ($action === 'note' && isset($cart[$productId])) {
    $cart[$productId]['note'] = function_exists('mb_substr') ? mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 500) : substr(trim((string) ($_POST['note'] ?? '')), 0, 500);
} elseif ($action === 'remove') {
    cart_remove_item($cart, $productId); $message = 'Produk dihapus dari keranjang.';
} elseif ($action === 'clear') {
    $cart = []; $message = 'Keranjang dikosongkan.';
} elseif ($action !== 'add') {
    http_response_code(422); $message = 'Aksi keranjang tidak valid.';
}

cart_repository_save($db, $cart); $lines = cart_resolve($db, $cart); $totals = cart_totals($lines);
if ($isJson) { header('Content-Type: application/json'); echo json_encode(array_merge(['ok' => http_response_code() < 400, 'message' => $message], $totals), JSON_UNESCAPED_UNICODE); exit; }
$return = (string) ($_POST['return_to'] ?? ($basePath . '/pages/products/cart'));
if (!str_starts_with($return, '/')) $return = $basePath . '/pages/products/cart';
header('Location: ' . $return); exit;
