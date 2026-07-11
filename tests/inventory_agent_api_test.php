<?php
declare(strict_types=1);

$base = rtrim((string) getenv('INOSAKTI_TEST_BASE_URL'), '/');
$headers = "Content-Type: application/json\r\nAuthorization: Bearer " . getenv('INOSAKTI_INVENTORY_API_TOKEN') . "\r\nX-Hermes-Owner-Id: " . getenv('INOSAKTI_HERMES_OWNER_TELEGRAM_ID') . "\r\n";

function inventory_api_request(string $base, string $headers, array $payload): array
{
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => $headers,
        'content' => json_encode($payload, JSON_THROW_ON_ERROR),
        'ignore_errors' => true,
    ]]);
    $body = json_decode((string) file_get_contents($base . '/api/inventory-agent.php', false, $context), true, 512, JSON_THROW_ON_ERROR);
    return [$body, $http_response_header];
}

function inventory_api_test_uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function inventory_api_test_product_stock(int $productId): int
{
    require __DIR__ . '/../inc/config.php';
    $db = new mysqli(
        (string) $dbConfig['host'],
        (string) $dbConfig['user'],
        (string) $dbConfig['pass'],
        (string) $dbConfig['name'],
        (int) $dbConfig['port']
    );
    inosakti_init_db_connection($db);
    $statement = $db->prepare('SELECT stock FROM products WHERE id=?');
    $statement->bind_param('i', $productId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();
    $db->close();
    assert(is_array($row));
    return (int) $row['stock'];
}

$payload = ['operation' => 'preview', 'idempotency_key' => inventory_api_test_uuid_v4(), 'command' => ['kind' => 'add_stock', 'product_query' => 'ESP32-CAM', 'quantity' => 1, 'enrichment' => 'none']];

$arrayContext = stream_context_create(['http' => ['method' => 'POST', 'header' => $headers, 'content' => json_encode(['preview'], JSON_THROW_ON_ERROR), 'ignore_errors' => true]]);
$arrayBody = json_decode((string) file_get_contents($base . '/api/inventory-agent.php', false, $arrayContext), true, 512, JSON_THROW_ON_ERROR);
assert(isset($http_response_header[0]) && str_contains($http_response_header[0], ' 400 '));
assert(isset($arrayBody['error']));

$invalidKeyPayload = $payload;
$invalidKeyPayload['idempotency_key'] = 'not-a-uuid-v4';
[$invalidKeyBody, $invalidKeyResponse] = inventory_api_request($base, $headers, $invalidKeyPayload);
assert(str_contains($invalidKeyResponse[0], ' 400 '));
assert(($invalidKeyBody['error'] ?? '') === 'idempotency_key must be UUID v4');

[$body] = inventory_api_request($base, $headers, $payload);
assert(($body['error'] ?? '') !== 'A command object is required.');
assert($body['status'] === 'pending' && $body['action_id'] > 0);

$wrongOwnerHeaders = "Content-Type: application/json\r\nAuthorization: Bearer " . getenv('INOSAKTI_INVENTORY_API_TOKEN') . "\r\nX-Hermes-Owner-Id: wrong-owner\r\n";
$wrongOwnerContext = stream_context_create(['http' => ['method' => 'POST', 'header' => $wrongOwnerHeaders, 'content' => json_encode($payload, JSON_THROW_ON_ERROR), 'ignore_errors' => true]]);
file_get_contents($base . '/api/inventory-agent.php', false, $wrongOwnerContext);
assert(isset($http_response_header[0]) && str_contains($http_response_header[0], ' 403 '));

if (getenv('INOSAKTI_TEST_ALLOW_INVENTORY_MUTATION') === '1') {
    $approvalPayload = ['operation' => 'approve', 'action_id' => $body['action_id']];
    [$approved] = inventory_api_request($base, $headers, $approvalPayload);
    [$repeat] = inventory_api_request($base, $headers, $approvalPayload);
    $stockBefore = (int) $approved['stock_before'];
    $actualStock = inventory_api_test_product_stock((int) $approved['product_id']);

    assert($approved['status'] === 'applied');
    assert($repeat['stock_after'] === $approved['stock_after']);
    assert($actualStock === $stockBefore + 1);
}
echo "Inventory API preview passed.\n";
