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

function inventory_api_test_action_timestamps(int $actionId): array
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
    $statement = $db->prepare('SELECT status, approved_at, applied_at, (SELECT COUNT(*) FROM inventory_stock_mutations WHERE action_id=inventory_agent_actions.id) AS mutation_count FROM inventory_agent_actions WHERE id=?');
    $statement->bind_param('i', $actionId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();
    $db->close();
    assert(is_array($row));
    return $row;
}

function inventory_api_test_create_terminal_action(string $key, string $ownerId): int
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
    $operation = 'add_stock';
    $status = 'failed';
    $request = json_encode(['kind' => 'add_stock', 'product_query' => 'ESP32-CAM', 'quantity' => 1, 'enrichment' => 'none'], JSON_THROW_ON_ERROR);
    $proposal = json_encode([], JSON_THROW_ON_ERROR);
    $statement = $db->prepare('INSERT INTO inventory_agent_actions (idempotency_key, status, operation, telegram_owner_id, request_payload, proposed_payload) VALUES (?, ?, ?, ?, ?, ?)');
    $statement->bind_param('ssssss', $key, $status, $operation, $ownerId, $request, $proposal);
    $statement->execute();
    $actionId = (int) $db->insert_id;
    $statement->close();
    $db->close();
    return $actionId;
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
    assert($repeat === $approved);
    assert($actualStock === $stockBefore + 1);

    $replyTimestamps = inventory_api_test_action_timestamps((int) $approved['action_id']);
    assert($replyTimestamps['approved_at'] !== null);
    assert($replyTimestamps['applied_at'] === null);

    $inlinePayload = $payload;
    $inlinePayload['operation'] = 'apply_inline';
    $inlinePayload['idempotency_key'] = inventory_api_test_uuid_v4();
    [$inline] = inventory_api_request($base, $headers, $inlinePayload);
    $inlineTimestamps = inventory_api_test_action_timestamps((int) $inline['action_id']);
    assert($inline['status'] === 'applied');
    assert($inlineTimestamps['approved_at'] !== null);
    assert($inlineTimestamps['applied_at'] !== null);

    $terminalKey = inventory_api_test_uuid_v4();
    $terminalActionId = inventory_api_test_create_terminal_action($terminalKey, (string) getenv('INOSAKTI_HERMES_OWNER_TELEGRAM_ID'));
    $terminalPayload = $payload;
    $terminalPayload['idempotency_key'] = $terminalKey;
    [$terminalReplay, $terminalResponse] = inventory_api_request($base, $headers, $terminalPayload);
    $terminalTimestamps = inventory_api_test_action_timestamps($terminalActionId);
    assert(str_contains($terminalResponse[0], ' 409 '));
    assert(($terminalReplay['error'] ?? '') === 'Inventory action cannot be retried after it was failed.');
    assert($terminalTimestamps['status'] === 'failed');
    assert((int) $terminalTimestamps['mutation_count'] === 0);
    assert($terminalTimestamps['approved_at'] === null && $terminalTimestamps['applied_at'] === null);
}
echo "Inventory API preview passed.\n";
