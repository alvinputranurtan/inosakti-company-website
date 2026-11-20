<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/product_pricing.php';

function pricing_admin_assert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$db = new mysqli((string)$dbConfig['host'], (string)$dbConfig['user'], (string)$dbConfig['pass'], (string)$dbConfig['name'], (int)$dbConfig['port']);
inosakti_init_db_connection($db);
$sku = 'QA-PRICE-' . strtoupper(bin2hex(random_bytes(4)));
$slug = strtolower($sku);
$productId = 0;

try {
    $name = 'QA Pricing Product';
    $stmt = $db->prepare("INSERT INTO products(sku,slug,name,description,price,stock,is_active) VALUES(?,?,?,'QA temporary product',50000,0,0)");
    $stmt->bind_param('sss', $sku, $slug, $name); $stmt->execute(); $productId = (int)$db->insert_id; $stmt->close();

    $legacy = $db->query('SELECT price,purchase_price,shopee_price FROM products WHERE id=' . $productId)->fetch_assoc();
    pricing_admin_assert((float)$legacy['price'] === 50000.0 && $legacy['purchase_price'] === null && $legacy['shopee_price'] === null, 'Legacy product pricing must remain untouched.');

    $automatic = product_pricing_resolve_prices(100000, null, null, 8);
    product_pricing_persist_product_prices($db, $productId, $automatic);
    $saved = $db->query('SELECT price,purchase_price,shopee_price FROM products WHERE id=' . $productId)->fetch_assoc();
    pricing_admin_assert((float)$saved['purchase_price'] === 100000.0, 'Purchase price was not stored.');
    pricing_admin_assert((float)$saved['price'] === 120000.0, 'Recommended web price was not stored.');
    pricing_admin_assert((float)$saved['shopee_price'] === 130500.0, 'Recommended Shopee price was not stored.');

    $custom = product_pricing_resolve_prices(100000, 125000, 140000, 8);
    product_pricing_persist_product_prices($db, $productId, $custom);
    $saved = $db->query('SELECT price,purchase_price,shopee_price FROM products WHERE id=' . $productId)->fetch_assoc();
    pricing_admin_assert((float)$saved['price'] === 125000.0 && (float)$saved['shopee_price'] === 140000.0, 'Custom prices were not preserved.');
} catch (Throwable $e) {
    if ($productId > 0) $db->query('DELETE FROM products WHERE id=' . $productId);
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

$db->query('DELETE FROM products WHERE id=' . $productId);
echo "Product pricing admin integration validation passed.\n";
