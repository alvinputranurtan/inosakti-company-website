<?php
declare(strict_types=1);

/**
 * Smoke test for the July 2026 stock opname. Run inside the web container so
 * its database connection uses the same environment as the storefront.
 */
$expectedStock = [
    'INV-BUZZER-PASSIVE-3-5V' => 3,
    'INV-BUZZER-ACTIVE-LOW-3V' => 3,
    'INV-RELAY-3V' => 2,
    'INV-RELAY-12V' => 1,
    'INV-LM2596' => 1,
    'INV-SKUN-O-1MM' => 10,
    'INV-SKUN-O-2MM' => 10,
    'INV-SKUN-O-3MM' => 10,
    'INV-SKUN-O-4MM' => 10,
    'INV-SKUN-O-5MM' => 10,
    'INV-SKUN-O-6MM' => 10,
    'INV-ARDUINO-NANO' => 2,
    'INV-OLED-096-WHITE' => 1,
    'INV-ESP-CYD-TFT' => 1,
    'INV-STM32' => 3,
    'INV-WATER-LEVEL-SENSOR' => 3,
    'INV-RAIN-SENSOR' => 3,
    'INV-MICROSERVO-SG90' => 1,
    'INV-ELCO-1000UF-25V' => 15,
    'INV-PUSH-BUTTON-SMALL' => 5,
    'INV-ROTARY-ENCODER-KY' => 2,
    'INV-ESP32-CAM' => 4,
    'INV-ESP32-CAM-PROGRAMMER' => 1,
    'INV-LEVEL-SHIFTER-4CH' => 18,
    'INV-ESP32-DOIT-DEVKITC-V1-USB-C' => 8,
    'INV-ESP-01' => 2,
    'INV-ADS1115' => 3,
    'INV-EDGE-CONNECTOR-5PIN' => 3,
    'INV-EDGE-CONNECTOR-4PIN' => 4,
    'INV-EDGE-CONNECTOR-3PIN' => 9,
    'INV-EDGE-CONNECTOR-2PIN' => 5,
    'INV-TBLOCK-2PIN' => 7,
    'IS-COMP-002' => 1,
    'INV-BOX-X1' => 2,
    'INV-MATRIX-PCB-9X12' => 1,
    'INV-BROCO-UNIVERSAL-PLUG' => 1,
    'INV-JETSON-ORIN-NANO-SUPER' => 3,
    'INV-PH-SENSOR' => 1,
    'INV-ESP-01-DHT11-MODULE' => 2,
    'INV-DS18B20-3M' => 2,
    'INV-DURADUS-JUMBO' => 1,
    'IS-COMP-001' => 1,
];

$db = new mysqli(
    (string) getenv('DB_HOST'),
    (string) getenv('DB_USER'),
    (string) getenv('DB_PASS'),
    (string) getenv('DB_NAME'),
    (int) getenv('DB_PORT'),
);

if ($db->connect_error) {
    fwrite(STDERR, "Database connection failed: {$db->connect_error}\n");
    exit(1);
}

$quotedSkus = implode(',', array_map(fn (string $sku): string => "'" . $db->real_escape_string($sku) . "'", array_keys($expectedStock)));
$result = $db->query("SELECT sku, stock, image_path FROM products WHERE sku IN ({$quotedSkus})");
$actual = [];
while ($row = $result->fetch_assoc()) {
    $actual[$row['sku']] = $row;
}

$reserved = [];
$reservationResult = $db->query("SELECT pr.sku,SUM(oi.qty) qty FROM order_items oi JOIN products pr ON pr.id=oi.product_id JOIN orders o ON o.id=oi.order_id JOIN payments p ON p.order_id=o.id AND p.payment_status='pending' JOIN qris_payment_proofs q ON q.payment_id=p.id AND q.review_status IN ('awaiting_upload','submitted') WHERE o.status='pending' AND o.stock_reserved_at IS NOT NULL AND o.stock_released_at IS NULL AND pr.sku IN ({$quotedSkus}) GROUP BY pr.sku");
while ($row = $reservationResult->fetch_assoc()) {
    $reserved[$row['sku']] = (int)$row['qty'];
}

$errors = [];
foreach ($expectedStock as $sku => $stock) {
    if (!isset($actual[$sku])) {
        $errors[] = "Missing SKU: {$sku}";
        continue;
    }
    $available = (int)$actual[$sku]['stock'];
    $reservedQty = $reserved[$sku] ?? 0;
    if ($available + $reservedQty !== $stock) {
        $errors[] = "Unexpected stock for {$sku}: available {$available}, reserved {$reservedQty}";
    }
    $imagePaths = preg_split('/[|,]/', trim((string)$actual[$sku]['image_path'])) ?: [];
    $imagePaths = array_values(array_filter(array_map('trim', $imagePaths)));
    if (!$imagePaths) {
        $errors[] = "Missing product image for {$sku}";
        continue;
    }
    foreach ($imagePaths as $imagePath) {
        if (!is_file(dirname(__DIR__) . '/' . ltrim($imagePath, '/'))) {
            $errors[] = "Product image file not found for {$sku}: {$imagePath}";
        }
    }
}

if ($errors) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}

echo 'Stock opname validation passed for ' . count($expectedStock) . " products.\n";
