<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/commerce_cart.php';

$token = str_repeat('b', 64);
if (cart_persistent_token_decode($token) !== $token) {
    fwrite(STDERR, "Persistent cart token was rejected.\n");
    exit(1);
}
foreach ([null, '', 'short', str_repeat('z', 64)] as $invalid) {
    if (cart_persistent_token_decode($invalid) !== null) {
        fwrite(STDERR, "Invalid persistent cart token was accepted.\n");
        exit(1);
    }
}

$db = new mysqli((string)$dbConfig['host'], (string)$dbConfig['user'], (string)$dbConfig['pass'], (string)$dbConfig['name'], (int)$dbConfig['port']);
inosakti_init_db_connection($db);
$_COOKIE['inos_cart_token'] = $token;
$cart = [1 => ['qty'=>2, 'selected'=>true, 'note'=>'persist me']];
cart_repository_save($db, $cart);
unset($_SESSION['cart']);
$loaded = cart_repository_get($db);
if ($loaded !== cart_normalize($cart)) {
    fwrite(STDERR, "Persistent cart did not round-trip through the database.\n");
    exit(1);
}
$stmt = $db->prepare('DELETE FROM guest_carts WHERE cart_token=?');
$stmt->bind_param('s', $token); $stmt->execute(); $stmt->close();
unset($_COOKIE['inos_cart_token'], $_SESSION['cart']);

echo "Persistent cart domain validation passed.\n";
