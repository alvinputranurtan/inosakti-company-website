<?php
declare(strict_types=1);

require_once __DIR__ . '/inventory_agent.php';

function inventory_repository_json(array $value): string
{
    return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function inventory_repository_decode(?string $value): array
{
    if ($value === null || $value === '') {
        return [];
    }

    $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new RuntimeException('Stored inventory action payload is invalid.');
    }
    return $decoded;
}

function inventory_repository_fetch_rows(mysqli_stmt $statement): array
{
    $result = $statement->get_result();
    if ($result === false) {
        throw new RuntimeException('Unable to read inventory query result.');
    }

    return $result->fetch_all(MYSQLI_ASSOC);
}

function inventory_repository_product_columns(): string
{
    return 'id, sku, slug, name, description, full_description, price, stock, is_active';
}

function inventory_repository_find_product(mysqli $db, string $query, bool $lock = false): array
{
    $columns = inventory_repository_product_columns();
    $suffix = $lock ? ' FOR UPDATE' : '';
    $exact = $db->prepare("SELECT {$columns} FROM products WHERE sku=? OR slug=? OR name=?{$suffix}");
    $exact->bind_param('sss', $query, $query, $query);
    $exact->execute();
    $rows = inventory_repository_fetch_rows($exact);
    $exact->close();

    if (count($rows) === 1) {
        return ['status' => 'matched', 'product' => $rows[0]];
    }
    if (count($rows) > 1) {
        return ['status' => 'ambiguous', 'candidates' => inventory_repository_candidates($rows)];
    }

    $like = '%' . $query . '%';
    $fuzzy = $db->prepare("SELECT {$columns} FROM products WHERE sku LIKE ? OR slug LIKE ? OR name LIKE ? ORDER BY name ASC LIMIT 10{$suffix}");
    $fuzzy->bind_param('sss', $like, $like, $like);
    $fuzzy->execute();
    $rows = inventory_repository_fetch_rows($fuzzy);
    $fuzzy->close();

    if (count($rows) === 1) {
        return ['status' => 'matched', 'product' => $rows[0]];
    }
    if (count($rows) > 1) {
        return ['status' => 'ambiguous', 'candidates' => inventory_repository_candidates($rows)];
    }

    return ['status' => 'not_found'];
}

function inventory_repository_candidates(array $products): array
{
    return array_map(
        static fn (array $product): array => [
            'id' => (int) $product['id'],
            'sku' => (string) $product['sku'],
            'slug' => (string) $product['slug'],
            'name' => (string) $product['name'],
            'stock' => (int) $product['stock'],
        ],
        $products
    );
}

function inventory_repository_find_action_by_key(mysqli $db, string $key): ?array
{
    $statement = $db->prepare('SELECT id, status, telegram_owner_id, proposed_payload, result_payload FROM inventory_agent_actions WHERE idempotency_key=? FOR UPDATE');
    $statement->bind_param('s', $key);
    $statement->execute();
    $rows = inventory_repository_fetch_rows($statement);
    $statement->close();
    return $rows[0] ?? null;
}

function inventory_preview(mysqli $db, array $command, string $ownerId, string $key): array
{
    $command = inventory_agent_validate_command($command);
    if (trim($ownerId) === '' || trim($key) === '') {
        throw new InvalidArgumentException('Owner and idempotency key are required.');
    }

    $db->begin_transaction();
    try {
        $existing = inventory_repository_find_action_by_key($db, $key);
        if ($existing !== null) {
            if (!hash_equals((string) $existing['telegram_owner_id'], $ownerId)) {
                throw new RuntimeException('Idempotency key belongs to a different owner.');
            }
            $payload = (string) $existing['status'] === 'applied'
                ? inventory_repository_decode($existing['result_payload'])
                : inventory_repository_decode($existing['proposed_payload']);
            $db->commit();
            return ['status' => (string) $existing['status'], 'action_id' => (int) $existing['id']] + $payload;
        }

        if ($command['kind'] === 'create_product') {
            $proposal = inventory_agent_build_stock_proposal([], $command);
            $proposal['new_product'] = inventory_agent_new_product_fields($command['product_query'], $command['quantity'], $key);
        } else {
            $resolution = inventory_repository_find_product($db, $command['product_query'], true);
            if ($resolution['status'] === 'ambiguous') {
                $db->commit();
                return ['status' => 'ambiguous', 'candidates' => $resolution['candidates']];
            }
            if ($resolution['status'] === 'not_found') {
                $db->commit();
                return ['status' => 'rejected', 'message' => 'No matching product was found.'];
            }
            $proposal = inventory_agent_build_stock_proposal($resolution['product'], $command);
        }

        $requestPayload = inventory_repository_json($command);
        $proposedPayload = inventory_repository_json($proposal);
        $operation = $command['kind'];
        $statement = $db->prepare('INSERT INTO inventory_agent_actions (idempotency_key, status, operation, telegram_owner_id, request_payload, proposed_payload) VALUES (?, \'pending\', ?, ?, ?, ?)');
        $statement->bind_param('sssss', $key, $operation, $ownerId, $requestPayload, $proposedPayload);
        $statement->execute();
        $actionId = (int) $db->insert_id;
        $statement->close();
        $db->commit();

        return ['status' => 'pending', 'action_id' => $actionId] + $proposal;
    } catch (Throwable $exception) {
        $db->rollback();
        throw $exception;
    }
}

function inventory_repository_lock_action(mysqli $db, int $actionId, string $ownerId): ?array
{
    $statement = $db->prepare('SELECT id, status, request_payload, proposed_payload, result_payload FROM inventory_agent_actions WHERE id=? AND telegram_owner_id=? FOR UPDATE');
    $statement->bind_param('is', $actionId, $ownerId);
    $statement->execute();
    $rows = inventory_repository_fetch_rows($statement);
    $statement->close();
    return $rows[0] ?? null;
}

function inventory_repository_insert_mutation(mysqli $db, int $actionId, int $productId, array $proposal): void
{
    $mutationType = (string) $proposal['mutation_type'];
    $quantity = (int) $proposal['quantity'];
    $stockBefore = $proposal['stock_before'] === null ? null : (int) $proposal['stock_before'];
    $stockAfter = (int) $proposal['stock_after'];
    $statement = $db->prepare('INSERT INTO inventory_stock_mutations (action_id, product_id, mutation_type, quantity, stock_before, stock_after) VALUES (?, ?, ?, ?, ?, ?)');
    $statement->bind_param('iisiii', $actionId, $productId, $mutationType, $quantity, $stockBefore, $stockAfter);
    $statement->execute();
    $statement->close();
}

function inventory_repository_mark_applied(mysqli $db, int $actionId, array $result): void
{
    $resultPayload = inventory_repository_json($result);
    $statement = $db->prepare('UPDATE inventory_agent_actions SET status=\'applied\', approved_at=NOW(), applied_at=NOW(), result_payload=? WHERE id=?');
    $statement->bind_param('si', $resultPayload, $actionId);
    $statement->execute();
    $statement->close();
}

function inventory_apply(mysqli $db, int $actionId, string $ownerId): array
{
    if ($actionId <= 0 || trim($ownerId) === '') {
        throw new InvalidArgumentException('Action ID and owner are required.');
    }

    $db->begin_transaction();
    try {
        $action = inventory_repository_lock_action($db, $actionId, $ownerId);
        if ($action === null) {
            throw new RuntimeException('Inventory action was not found.');
        }
        if ($action['status'] === 'applied') {
            $result = inventory_repository_decode($action['result_payload']);
            $db->commit();
            return $result;
        }
        if ($action['status'] !== 'pending') {
            throw new RuntimeException('Only pending inventory actions can be applied.');
        }

        $command = inventory_agent_validate_command(inventory_repository_decode($action['request_payload']));
        $proposal = inventory_repository_decode($action['proposed_payload']);
        if ($command['kind'] === 'create_product') {
            $fields = $proposal['new_product'] ?? null;
            if (!is_array($fields)) {
                throw new RuntimeException('Create-product action is missing its draft fields.');
            }
            $collision = $db->prepare('SELECT id FROM products WHERE sku=? OR slug=? FOR UPDATE');
            $collision->bind_param('ss', $fields['sku'], $fields['slug']);
            $collision->execute();
            $rows = inventory_repository_fetch_rows($collision);
            $collision->close();
            if ($rows !== []) {
                throw new RuntimeException('Generated SKU or slug already exists.');
            }

            $insert = $db->prepare('INSERT INTO products (sku, slug, name, description, full_description, price, stock, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $price = (float) $fields['price'];
            $stock = (int) $fields['stock'];
            $isActive = 0;
            $insert->bind_param('sssssdii', $fields['sku'], $fields['slug'], $fields['name'], $fields['description'], $fields['full_description'], $price, $stock, $isActive);
            $insert->execute();
            $productId = (int) $db->insert_id;
            $insert->close();
            $finalProposal = inventory_agent_build_stock_proposal([], $command);
            $finalProposal['product_id'] = $productId;
        } else {
            $productId = (int) ($proposal['product_id'] ?? 0);
            if ($productId <= 0) {
                throw new RuntimeException('Inventory action is missing its product.');
            }
            $statement = $db->prepare('SELECT ' . inventory_repository_product_columns() . ' FROM products WHERE id=? FOR UPDATE');
            $statement->bind_param('i', $productId);
            $statement->execute();
            $rows = inventory_repository_fetch_rows($statement);
            $statement->close();
            if ($rows === []) {
                throw new RuntimeException('Product no longer exists.');
            }
            $product = $rows[0];
            $finalProposal = inventory_agent_build_stock_proposal($product, $command);
            if ($command['kind'] !== 'enrich_product') {
                $stock = (int) $finalProposal['stock_after'];
                $update = $db->prepare('UPDATE products SET stock=? WHERE id=?');
                $update->bind_param('ii', $stock, $productId);
                $update->execute();
                $update->close();
            }
        }

        if ($finalProposal['mutation_type'] !== null) {
            inventory_repository_insert_mutation($db, $actionId, $productId, $finalProposal);
        }
        $result = [
            'status' => 'applied',
            'action_id' => $actionId,
            'product_id' => $productId,
            'stock_before' => $finalProposal['stock_before'],
            'stock_after' => $finalProposal['stock_after'],
        ];
        inventory_repository_mark_applied($db, $actionId, $result);
        $db->commit();
        return $result;
    } catch (Throwable $exception) {
        $db->rollback();
        throw $exception;
    }
}
