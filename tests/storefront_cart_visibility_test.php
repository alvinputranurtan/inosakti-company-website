<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/storefront_route.php';
function route_assert(bool $condition, string $message): void { if (!$condition) { fwrite(STDERR,$message."\n"); exit(1); } }
foreach (['/pages/products/shop','/pages/products/shop.php','/pages/products/shop?category=all','/inosakti.com/pages/products/shop.php?sort=newest'] as $uri) route_assert(storefront_should_show_cart($uri), "Cart must show on {$uri}");
foreach (['/','/pages/products/cart','/pages/products/checkout','/pages/products/qris-payment','/pages/blog','/pages/services/software'] as $uri) route_assert(!storefront_should_show_cart($uri), "Cart must not show on {$uri}");
echo "Storefront cart visibility validation passed.\n";
