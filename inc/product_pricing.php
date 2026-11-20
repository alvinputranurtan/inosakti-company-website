<?php
declare(strict_types=1);

const PRODUCT_WEB_MARGIN_PERCENT = 20.0;
const PRODUCT_SHOPEE_SAFE_FEE_PERCENT = 8.0;
const PRODUCT_PRICE_INCREMENT = 250;

function product_pricing_parse_optional_price(mixed $raw): ?float
{
    if ($raw === null || (is_string($raw) && trim($raw) === '')) return null;
    if (!is_numeric($raw)) throw new InvalidArgumentException('Nilai harga tidak valid.');
    $value = (float)$raw;
    if (!is_finite($value) || $value < 0) throw new InvalidArgumentException('Nilai harga tidak valid.');
    return $value;
}

function product_price_round_up(float $value, int $increment = PRODUCT_PRICE_INCREMENT): float
{
    if (!is_finite($value) || $value < 0 || $increment < 1) {
        throw new InvalidArgumentException('Nilai harga tidak valid.');
    }
    return (float) (ceil($value / $increment) * $increment);
}

function product_price_recommend_web(float $purchasePrice, float $marginPercent = PRODUCT_WEB_MARGIN_PERCENT): float
{
    if (!is_finite($purchasePrice) || $purchasePrice < 0 || !is_finite($marginPercent) || $marginPercent < 0) {
        throw new InvalidArgumentException('Harga beli atau margin tidak valid.');
    }
    return product_price_round_up($purchasePrice * (1 + $marginPercent / 100));
}

function product_price_recommend_shopee(float $webPrice, float $feePercent = PRODUCT_SHOPEE_SAFE_FEE_PERCENT): float
{
    if (!is_finite($webPrice) || $webPrice < 0 || !is_finite($feePercent) || $feePercent < 0 || $feePercent >= 100) {
        throw new InvalidArgumentException('Harga web atau prediksi potongan tidak valid.');
    }
    return product_price_round_up($webPrice / (1 - $feePercent / 100));
}

function product_price_margin_percent(float $purchasePrice, float $sellingPrice): ?float
{
    if (!is_finite($purchasePrice) || !is_finite($sellingPrice) || $purchasePrice < 0 || $sellingPrice < 0) {
        throw new InvalidArgumentException('Nilai harga tidak valid.');
    }
    if ($purchasePrice === 0.0) return null;
    return round((($sellingPrice - $purchasePrice) / $purchasePrice) * 100, 4);
}

function product_price_is_below_recommendation(float $actual, float $recommended): bool
{
    if (!is_finite($actual) || !is_finite($recommended) || $actual < 0 || $recommended < 0) {
        throw new InvalidArgumentException('Nilai harga tidak valid.');
    }
    return $actual < $recommended;
}

function product_pricing_resolve_prices(?float $purchase, ?float $web, ?float $shopee, float $fee): array
{
    foreach ([$purchase, $web, $shopee] as $value) {
        if ($value !== null && (!is_finite($value) || $value < 0)) throw new InvalidArgumentException('Nilai harga tidak valid.');
    }
    if (!is_finite($fee) || $fee < 0 || $fee >= 100) throw new InvalidArgumentException('Prediksi potongan tidak valid.');

    $recommendedWeb = $purchase === null ? null : product_price_recommend_web($purchase);
    $selectedWeb = $web ?? $recommendedWeb;
    if ($selectedWeb === null) throw new InvalidArgumentException('Harga web wajib diisi.');
    $recommendedShopee = product_price_recommend_shopee($selectedWeb, $fee);

    return [
        'purchase_price' => $purchase,
        'web_price' => $selectedWeb,
        'shopee_price' => $shopee ?? $recommendedShopee,
        'recommended_web_price' => $recommendedWeb,
        'recommended_shopee_price' => $recommendedShopee,
    ];
}

function product_pricing_safe_fee(mysqli $db): float
{
    $fallback = PRODUCT_SHOPEE_SAFE_FEE_PERCENT;
    $stmt = $db->prepare("SELECT setting_value FROM commerce_settings WHERE setting_key='shopee_safe_fee_percent' LIMIT 1");
    if (!$stmt) return $fallback;
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row || !is_numeric($row['setting_value'])) return $fallback;
    $fee = (float)$row['setting_value'];
    return $fee >= 0 && $fee < 100 ? $fee : $fallback;
}

function product_pricing_update_safe_fee(mysqli $db, float $fee): void
{
    if (!is_finite($fee) || $fee < 0 || $fee >= 100) throw new InvalidArgumentException('Prediksi potongan Shopee tidak valid.');
    $value = rtrim(rtrim(number_format($fee, 4, '.', ''), '0'), '.');
    $key = 'shopee_safe_fee_percent';
    $stmt = $db->prepare('INSERT INTO commerce_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    if (!$stmt) throw new RuntimeException('Pengaturan harga belum tersedia.');
    $stmt->bind_param('ss', $key, $value);
    $stmt->execute();
    $stmt->close();
}

function product_pricing_persist_product_prices(mysqli $db, int $productId, array $prices): void
{
    if ($productId < 1) throw new InvalidArgumentException('Produk tidak valid.');
    $purchase = array_key_exists('purchase_price', $prices) ? $prices['purchase_price'] : null;
    $web = $prices['web_price'] ?? null;
    $shopee = $prices['shopee_price'] ?? null;
    foreach ([$purchase, $web, $shopee] as $value) {
        if ($value !== null && (!is_numeric($value) || (float)$value < 0)) throw new InvalidArgumentException('Nilai harga tidak valid.');
    }
    if ($web === null) throw new InvalidArgumentException('Harga web wajib diisi.');
    $purchaseValue = $purchase === null ? null : (float)$purchase;
    $webValue = (float)$web;
    $shopeeValue = $shopee === null ? null : (float)$shopee;
    $stmt = $db->prepare('UPDATE products SET purchase_price=?,price=?,shopee_price=? WHERE id=?');
    if (!$stmt) throw new RuntimeException('Harga produk belum dapat disimpan.');
    $stmt->bind_param('dddi', $purchaseValue, $webValue, $shopeeValue, $productId);
    $stmt->execute();
    if ($stmt->affected_rows < 0) { $stmt->close(); throw new RuntimeException('Harga produk gagal disimpan.'); }
    $stmt->close();
}
