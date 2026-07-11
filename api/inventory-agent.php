<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/inventory_repository.php';

function inventory_api_respond(int $status, array $payload): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function inventory_api_error(int $status, string $message): never
{
    inventory_api_respond($status, ['error' => $message]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    inventory_api_error(405, 'Only POST requests are supported.');
}

$contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
if (strtolower(trim(explode(';', $contentType, 2)[0])) !== 'application/json') {
    inventory_api_error(415, 'Content-Type must be application/json.');
}

$expectedToken = (string) inosakti_env_value('INOSAKTI_INVENTORY_API_TOKEN', '');
$authorization = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
if (!preg_match('/^Bearer\\s+(.+)$/i', $authorization, $matches)
    || $expectedToken === ''
    || !hash_equals($expectedToken, trim($matches[1]))) {
    inventory_api_error(401, 'Invalid bearer token.');
}

$expectedOwnerId = (string) inosakti_env_value('INOSAKTI_HERMES_OWNER_TELEGRAM_ID', '');
$ownerId = (string) ($_SERVER['HTTP_X_HERMES_OWNER_ID'] ?? '');
if ($expectedOwnerId === '' || !hash_equals($expectedOwnerId, $ownerId)) {
    inventory_api_error(403, 'Owner is not authorized.');
}

try {
    $request = json_decode((string) file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
    if (!is_object($request)) {
        throw new InvalidArgumentException('Request body must be a JSON object.');
    }
    $request = (array) $request;
} catch (JsonException|InvalidArgumentException $exception) {
    inventory_api_error(400, $exception->getMessage());
}

$operation = trim((string) ($request['operation'] ?? ''));
if (!in_array($operation, ['preview', 'approve', 'apply_inline'], true)) {
    inventory_api_error(422, 'Unsupported operation.');
}

try {
    $db = new mysqli(
        (string) $dbConfig['host'],
        (string) $dbConfig['user'],
        (string) $dbConfig['pass'],
        (string) $dbConfig['name'],
        (int) $dbConfig['port']
    );
    inosakti_init_db_connection($db);

    if ($operation === 'preview') {
        $command = $request['command'] ?? null;
        if (!is_array($command)) {
            throw new InvalidArgumentException('A command object is required.');
        }
        $result = inventory_preview($db, $command, $ownerId, trim((string) ($request['idempotency_key'] ?? '')));
    } elseif ($operation === 'approve') {
        $result = inventory_apply($db, (int) ($request['action_id'] ?? 0), $ownerId);
    } else {
        $command = $request['command'] ?? null;
        if (!is_array($command)) {
            throw new InvalidArgumentException('A command object is required.');
        }
        $preview = inventory_preview($db, $command, $ownerId, trim((string) ($request['idempotency_key'] ?? '')));
        if (($preview['status'] ?? '') !== 'pending') {
            $result = $preview;
        } else {
            $result = inventory_apply($db, (int) $preview['action_id'], $ownerId);
        }
    }

    $db->close();
    inventory_api_respond(200, $result);
} catch (InvalidArgumentException $exception) {
    inventory_api_error(400, $exception->getMessage());
} catch (RuntimeException $exception) {
    inventory_api_error(409, $exception->getMessage());
} catch (Throwable $exception) {
    inventory_api_error(500, 'Unable to process inventory operation.');
}
