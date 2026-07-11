<?php
declare(strict_types=1);

$base = rtrim((string) getenv('INOSAKTI_TEST_BASE_URL'), '/');
$headers = "Content-Type: application/json\r\nAuthorization: Bearer " . getenv('INOSAKTI_INVENTORY_API_TOKEN') . "\r\nX-Hermes-Owner-Id: " . getenv('INOSAKTI_HERMES_OWNER_TELEGRAM_ID') . "\r\n";
$payload = ['operation' => 'preview', 'idempotency_key' => '11111111-1111-4111-8111-111111111111', 'command' => ['kind' => 'add_stock', 'product_query' => 'ESP32-CAM', 'quantity' => 1, 'enrichment' => 'none']];

$arrayContext = stream_context_create(['http' => ['method' => 'POST', 'header' => $headers, 'content' => json_encode(['preview'], JSON_THROW_ON_ERROR), 'ignore_errors' => true]]);
$arrayBody = json_decode((string) file_get_contents($base . '/api/inventory-agent.php', false, $arrayContext), true, 512, JSON_THROW_ON_ERROR);
assert(isset($http_response_header[0]) && str_contains($http_response_header[0], ' 400 '));
assert(isset($arrayBody['error']));

$ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => $headers, 'content' => json_encode($payload, JSON_THROW_ON_ERROR), 'ignore_errors' => true]]);
$body = json_decode((string) file_get_contents($base . '/api/inventory-agent.php', false, $ctx), true, 512, JSON_THROW_ON_ERROR);
assert(($body['error'] ?? '') !== 'A command object is required.');
assert($body['status'] === 'pending' && $body['action_id'] > 0);

$wrongOwnerHeaders = "Content-Type: application/json\r\nAuthorization: Bearer " . getenv('INOSAKTI_INVENTORY_API_TOKEN') . "\r\nX-Hermes-Owner-Id: wrong-owner\r\n";
$wrongOwnerContext = stream_context_create(['http' => ['method' => 'POST', 'header' => $wrongOwnerHeaders, 'content' => json_encode($payload, JSON_THROW_ON_ERROR), 'ignore_errors' => true]]);
file_get_contents($base . '/api/inventory-agent.php', false, $wrongOwnerContext);
assert(isset($http_response_header[0]) && str_contains($http_response_header[0], ' 403 '));
echo "Inventory API preview passed.\n";
