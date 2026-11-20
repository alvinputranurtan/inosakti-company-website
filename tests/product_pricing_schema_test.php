<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/product_pricing.php';

function pricing_schema_assert(bool $condition, string $message): void
{
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}

$db = new mysqli((string)$dbConfig['host'], (string)$dbConfig['user'], (string)$dbConfig['pass'], (string)$dbConfig['name'], (int)$dbConfig['port']);
inosakti_init_db_connection($db);

$columns = $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME IN ('purchase_price','shopee_price')")->fetch_all(MYSQLI_ASSOC);
pricing_schema_assert(count($columns) === 2, 'Pricing columns are missing.');

$table = $db->query("SELECT COUNT(*) total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='commerce_settings'")->fetch_assoc();
pricing_schema_assert((int)$table['total'] === 1, 'Commerce settings table is missing.');
$setting = $db->query("SELECT setting_value FROM commerce_settings WHERE setting_key='shopee_safe_fee_percent'")->fetch_assoc();
pricing_schema_assert($setting && (float)$setting['setting_value'] === 8.0, 'Safe Shopee fee default must be 8%.');
pricing_schema_assert(product_pricing_safe_fee($db) === 8.0, 'Safe Shopee fee repository mismatch.');
try {
    product_pricing_update_safe_fee($db, 7.5);
    pricing_schema_assert(product_pricing_safe_fee($db) === 7.5, 'Safe Shopee fee update mismatch.');
} finally {
    product_pricing_update_safe_fee($db, 8.0);
}

$migration = $db->query("SELECT COUNT(*) total FROM schema_migrations WHERE migration='031_product_purchase_shopee_pricing.sql'")->fetch_assoc();
pricing_schema_assert((int)$migration['total'] === 1, 'Pricing migration is not registered.');

echo "Product pricing schema validation passed.\n";
