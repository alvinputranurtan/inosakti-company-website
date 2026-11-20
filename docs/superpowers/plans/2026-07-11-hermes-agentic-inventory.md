# Hermes Agentic Inventory Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let the owner’s Telegram DM with Hermes safely draft, approve, and apply natural-language stock and catalog changes to Inosakti products.

**Architecture:** A PHP JSON API owns lookup, action persistence, transactional writes, and auditing. A user-local Hermes skill parses Telegram text, optionally researches Indonesian marketplace data, and calls that API with a scoped bearer token.

**Tech Stack:** PHP 8.3, mysqli/MariaDB 11.4, Apache, Docker, PHP GD, Python 3 standard library, Hermes skill.

## Global Constraints

- Never expose MySQL credentials or generic SQL to Hermes.
- Accept action creation/approval only for `INOSAKTI_HERMES_OWNER_TELEGRAM_ID`.
- Require UUID v4 idempotency keys and audit every write.
- Plain commands create a pending action; inline `disetujui` applies only a validated, unambiguous command.
- New non-enriched products are inactive drafts with price zero.
- Use Indonesian marketplace sources only and retain source URLs/facts.
- Save generated images under `assets/uploads/products/agent/`; validate type/size and composite `assets/img/frame.png`.
- Never activate a product implicitly.

---

## File Structure

- `database/028_inventory_agent.sql`: agent action, stock mutation, and enrichment-source tables.
- `inc/inventory_agent.php`: pure validation, slug/SKU, price, and description helpers.
- `inc/inventory_repository.php`: locked transactional preview/apply implementation.
- `inc/inventory_image.php`: remote image validation and framed WebP output.
- `api/inventory-agent.php`: bearer-authenticated JSON dispatcher.
- `tests/inventory_agent_domain_test.php`: pure PHP unit-style tests.
- `tests/inventory_agent_api_test.php`: local-container API integration test.
- `Dockerfile`, `docker/entrypoint.sh`: GD and persistent generated-image directory.
- `~/.hermes/skills/productivity/inosakti-inventory/SKILL.md`: owner-only workflow.
- `~/.hermes/skills/productivity/inosakti-inventory/scripts/inventory_bridge.py`: API bridge/parser.
- `README.private.md`: environment/deployment instructions without secrets.

## API Contract

`POST /api/inventory-agent.php` requires `Content-Type: application/json`, `Authorization: Bearer <token>`, and `X-Hermes-Owner-Id: <telegram-id>`.

```json
{
  "operation": "preview|approve|apply_inline",
  "idempotency_key": "uuid-v4",
  "action_id": 42,
  "command": {
    "kind": "set_stock|add_stock|create_product|enrich_product",
    "product_query": "ESP32 DOIT",
    "quantity": 5,
    "enrichment": "none|all|price|image|empty",
    "enrichment_data": {
      "price_sources": [{"url": "https://…", "price": 45000, "variant": "ESP32 DOIT DevKit V1"}],
      "image_source_url": "https://…",
      "description": "…"
    }
  }
}
```

`preview` returns a pending action with the exact proposed before/after values. `approve` applies one pending action. `apply_inline` stores and applies a validated action in one transaction. Reusing an idempotency key returns the stored action/result and never mutates stock again.

### Task 1: Create schema and pure inventory domain

**Files:**
- Create: `database/028_inventory_agent.sql`
- Create: `inc/inventory_agent.php`
- Create: `tests/inventory_agent_domain_test.php`

**Interfaces:**
- Produces `inventory_agent_validate_command(array $command): array`.
- Produces `inventory_agent_build_stock_proposal(array $product, array $command): array`.
- Produces `inventory_agent_slug(string $name): string`, `inventory_agent_sku(string $name, string $suffix): string`, and `inventory_agent_price_from_sources(array $sources): int`.

- [ ] **Step 1: Write the failing domain test**

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/inventory_agent.php';

$command = inventory_agent_validate_command(['kind' => 'set_stock', 'product_query' => 'ESP32 DOIT', 'quantity' => 4, 'enrichment' => 'none']);
assert($command['quantity'] === 4);
assert(inventory_agent_slug('Resistor 10KΩ 0.5 Watt') === 'resistor-10k-0-5-watt');
assert(str_starts_with(inventory_agent_sku('Resistor 10K', 'ABC123'), 'INV-RESISTOR-10K-'));
assert(inventory_agent_price_from_sources([['price' => 10000], ['price' => 14000]]) === 12000);
$proposal = inventory_agent_build_stock_proposal(['id' => 7, 'stock' => 8], ['kind' => 'add_stock', 'quantity' => 5, 'enrichment' => 'none']);
assert($proposal['stock_before'] === 8 && $proposal['stock_after'] === 13);
echo "Inventory agent domain validation passed.\n";
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php tests/inventory_agent_domain_test.php`

Expected: fatal error because `inc/inventory_agent.php` does not exist.

- [ ] **Step 3: Add migration and minimal implementation**

Create these tables, all InnoDB/utf8mb4, and insert `028_inventory_agent.sql` into `schema_migrations`:

```sql
CREATE TABLE inventory_agent_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idempotency_key CHAR(36) NOT NULL UNIQUE,
  status ENUM('pending','applied','failed','rejected') NOT NULL DEFAULT 'pending',
  operation VARCHAR(32) NOT NULL,
  telegram_owner_id VARCHAR(32) NOT NULL,
  original_message TEXT NULL,
  request_payload JSON NOT NULL,
  proposed_payload JSON NOT NULL,
  result_payload JSON NULL,
  approved_at DATETIME NULL,
  applied_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_inventory_agent_actions_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory_stock_mutations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  mutation_type ENUM('set','add','create') NOT NULL,
  quantity INT NOT NULL,
  stock_before INT NULL,
  stock_after INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (action_id) REFERENCES inventory_agent_actions(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventory_enrichment_sources (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  source_type ENUM('price','image','description') NOT NULL,
  source_url TEXT NOT NULL,
  facts JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (action_id) REFERENCES inventory_agent_actions(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Validate only the four command kinds and five enrichment modes. Reject empty queries, negative quantities, invalid source prices, and any proposal with `stock_after < 0`. `quantity` is required for `set_stock`, `add_stock`, and `create_product`, but omitted for `enrich_product`. Price helper returns `round(array_sum($prices) / count($prices))`.

- [ ] **Step 4: Run checks**

Run: `php tests/inventory_agent_domain_test.php && docker compose exec -T database mariadb -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" < database/028_inventory_agent.sql`

Expected: test prints `Inventory agent domain validation passed.`; MariaDB exits 0.

- [ ] **Step 5: Commit**

```bash
git add database/028_inventory_agent.sql inc/inventory_agent.php tests/inventory_agent_domain_test.php
git commit -m "feat: add inventory agent schema and domain"
```

### Task 2: Add transactional repository operations

**Files:**
- Create: `inc/inventory_repository.php`
- Modify: `inc/inventory_agent.php`
- Modify: `tests/inventory_agent_domain_test.php`

**Interfaces:**
- Produces `inventory_preview(mysqli $db, array $command, string $ownerId, string $key): array`.
- Produces `inventory_apply(mysqli $db, int $actionId, string $ownerId): array`.

- [ ] **Step 1: Extend test for new product defaults**

```php
$draft = inventory_agent_new_product_fields('Resistor 10K', 100, 'XYZ123');
assert($draft['stock'] === 100 && $draft['price'] === 0.0 && $draft['is_active'] === 0);
assert($draft['description'] === '' && $draft['full_description'] === '');
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php tests/inventory_agent_domain_test.php`

Expected: undefined `inventory_agent_new_product_fields`.

- [ ] **Step 3: Implement locked preview/apply**

Use `$db->begin_transaction()`, action/product `SELECT ... FOR UPDATE`, `commit()`, and `rollback()`. On preview, resolve products by exact SKU/slug/name first; return `ambiguous` with candidates rather than choose among multiple fuzzy matches. Persist a pending action once per key. On apply:
1. return stored result if action is `applied`;
2. reject statuses other than `pending`;
3. lock the product, recompute/validate final stock, update product;
4. insert `inventory_stock_mutations`;
5. mark action `applied` with its JSON result before commit.

For `create_product`, check SKU/slug collision while the transaction is open and insert the inactive zero-price fields from the helper. Do not activate any draft.

- [ ] **Step 4: Run tests**

Run: `php tests/inventory_agent_domain_test.php`

Expected: all assertions pass.

- [ ] **Step 5: Commit**

```bash
git add inc/inventory_agent.php inc/inventory_repository.php tests/inventory_agent_domain_test.php
git commit -m "feat: add transactional inventory actions"
```

### Task 3: Build the authenticated PHP API

**Files:**
- Create: `api/inventory-agent.php`
- Create: `tests/inventory_agent_api_test.php`
- Modify: `README.private.md`

**Interfaces:**
- Consumes `INOSAKTI_INVENTORY_API_TOKEN` and `INOSAKTI_HERMES_OWNER_TELEGRAM_ID` through `inosakti_env_value`.
- Handles `preview`, `approve`, and `apply_inline`.

- [ ] **Step 1: Write a failing API preview test**

```php
<?php
declare(strict_types=1);
$base = rtrim((string) getenv('INOSAKTI_TEST_BASE_URL'), '/');
$headers = "Content-Type: application/json\r\nAuthorization: Bearer " . getenv('INOSAKTI_INVENTORY_API_TOKEN') . "\r\nX-Hermes-Owner-Id: " . getenv('INOSAKTI_HERMES_OWNER_TELEGRAM_ID') . "\r\n";
$payload = ['operation' => 'preview', 'idempotency_key' => '11111111-1111-4111-8111-111111111111', 'command' => ['kind' => 'add_stock', 'product_query' => 'ESP32-CAM', 'quantity' => 1, 'enrichment' => 'none']];
$ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => $headers, 'content' => json_encode($payload, JSON_THROW_ON_ERROR), 'ignore_errors' => true]]);
$body = json_decode((string) file_get_contents($base . '/api/inventory-agent.php', false, $ctx), true, 512, JSON_THROW_ON_ERROR);
assert($body['status'] === 'pending' && $body['action_id'] > 0);
echo "Inventory API preview passed.\n";
```

- [ ] **Step 2: Run test to verify it fails**

Run: `INOSAKTI_TEST_BASE_URL=http://127.0.0.1:3088 php tests/inventory_agent_api_test.php`

Expected: endpoint-not-found or JSON failure.

- [ ] **Step 3: Implement HTTP/auth dispatcher**

Reject non-POST with 405, non-JSON with 415, invalid bearer token with 401, wrong owner header with 403, malformed body with 400, and unsupported operation with 422. Compare token and owner with `hash_equals`; owner comes only from the header, never JSON. All output must use:

```php
function inventory_api_respond(int $status, array $payload): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
```

Initialize `mysqli` from the existing `$dbConfig` and call `inosakti_init_db_connection($db)`. Document variable names and a `openssl rand -hex 32` token-generation command in private docs, without a real value.

- [ ] **Step 4: Run API checks**

Run: `php tests/inventory_agent_api_test.php`

Expected: preview passes. Add a wrong-owner request and assert it returns HTTP 403.

- [ ] **Step 5: Commit**

```bash
git add api/inventory-agent.php tests/inventory_agent_api_test.php README.private.md
git commit -m "feat: add owner-scoped inventory API"
```

### Task 4: Add enrichment, source auditing, and framed images

**Files:**
- Create: `inc/inventory_image.php`
- Modify: `inc/inventory_agent.php`
- Modify: `inc/inventory_repository.php`
- Modify: `api/inventory-agent.php`
- Modify: `Dockerfile`
- Modify: `docker/entrypoint.sh`
- Modify: `tests/inventory_agent_domain_test.php`

**Interfaces:**
- Produces `inventory_agent_enrichment_fields(string $mode): array`.
- Produces `inventory_image_download_and_frame(string $url, string $slug): string`.

- [ ] **Step 1: Add failing enrichment tests**

```php
assert(inventory_agent_enrichment_fields('all') === ['price', 'image_path', 'full_description']);
assert(inventory_agent_enrichment_fields('price') === ['price']);
assert(inventory_agent_enrichment_fields('image') === ['image_path']);
assert(inventory_agent_enrichment_fields('empty') === ['price', 'image_path', 'full_description']);
try { inventory_agent_validate_image_metadata('text/plain', 100); exit(1); } catch (InvalidArgumentException) {}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php tests/inventory_agent_domain_test.php`

Expected: undefined enrichment helper.

- [ ] **Step 3: Implement precise enrichment rules**

Add GD using:

```dockerfile
RUN apt-get update && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install mysqli gd \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers expires
```

Image code accepts HTTPS only, uses cURL with 15-second timeout, no redirects, 5 MiB cap, and validates JPEG/PNG/WebP using `getimagesizefromstring`. Resize/crop the image to the frame canvas, alpha-composite `assets/img/frame.png`, then save `assets/uploads/products/agent/<slug>-<timestamp>.webp` mode 0640. Entry point must create/chown this directory.

Repository code stores every selected price/image/description source in `inventory_enrichment_sources`. Calculate average eligible price and sale price as `round(($average * 1.20) / 100) * 100`. `all` replaces price/image/full description; `price` and `image` touch one field; `empty` touches only zero/empty values. Never update `is_active`.

- [ ] **Step 4: Run tests/build**

Run: `php tests/inventory_agent_domain_test.php && docker compose build web && docker compose up -d web && docker compose exec -T web php -m | grep -x gd`

Expected: domain test passes and command prints `gd`.

- [ ] **Step 5: Commit**

```bash
git add inc/inventory_agent.php inc/inventory_image.php inc/inventory_repository.php api/inventory-agent.php Dockerfile docker/entrypoint.sh tests/inventory_agent_domain_test.php
git commit -m "feat: add inventory enrichment and framed images"
```

### Task 5: Complete approval/idempotency API tests

**Files:**
- Modify: `tests/inventory_agent_api_test.php`
- Modify: `inc/inventory_repository.php`
- Modify: `api/inventory-agent.php`

**Interfaces:**
- `approve` returns `{status:"applied", action_id, product_id, stock_before, stock_after}`.
- Repeated approval returns the stored result.

- [ ] **Step 1: Add a failing apply-once test**

After preview, call `approve` twice with the action ID, then assert:

```php
assert($approved['status'] === 'applied');
assert($repeat['stock_after'] === $approved['stock_after']);
assert($actualStock === $stockBefore + 1);
```

- [ ] **Step 2: Run test to verify failure**

Run: `php tests/inventory_agent_api_test.php`

Expected: approval is unwired or stock is incremented twice.

- [ ] **Step 3: Enforce transitions**

Require UUID-v4-shaped idempotency keys with:

```php
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $key)) {
    throw new InvalidArgumentException('idempotency_key must be UUID v4');
}
```

Lock action rows. Return persisted `result_payload` for `applied`; return 409 for `failed` or `rejected`. Persist `approved_at` for reply approval and both `approved_at`/ `applied_at` for inline approval.

- [ ] **Step 4: Run test twice**

Run: `php tests/inventory_agent_api_test.php && php tests/inventory_agent_api_test.php`

Expected: both pass; each action produces exactly one mutation.

- [ ] **Step 5: Commit**

```bash
git add tests/inventory_agent_api_test.php inc/inventory_repository.php api/inventory-agent.php
git commit -m "test: enforce inventory action idempotency"
```

### Task 6: Add the Hermes Telegram bridge

**Files:**
- Create: `~/.hermes/skills/productivity/inosakti-inventory/SKILL.md`
- Create: `~/.hermes/skills/productivity/inosakti-inventory/scripts/inventory_bridge.py`
- Create: `~/.hermes/skills/productivity/inosakti-inventory/tests/test_inventory_bridge.py`
- Modify: `~/.hermes/.env`

**Interfaces:**
- Runs `python3 scripts/inventory_bridge.py preview|approve|inline --json '<payload>'`.
- Uses `INOSAKTI_INVENTORY_API_URL`, `INOSAKTI_INVENTORY_API_TOKEN`, `INOSAKTI_OWNER_TELEGRAM_ID`.

- [ ] **Step 1: Write failing parser tests**

```python
from inventory_bridge import parse_inventory_text

assert parse_inventory_text('esp32 doit tinggal 4pcs')['command'] == {'kind': 'set_stock', 'product_query': 'esp32 doit', 'quantity': 4, 'enrichment': 'none'}
assert parse_inventory_text('i2c level shifter tambah 5pcs disetujui')['approved_inline'] is True
assert parse_inventory_text('tambah item: resistor 10kohm 0.5watt 100pcs')['command']['kind'] == 'create_product'
assert parse_inventory_text('lengkapi gambar ESP32-CAM')['command']['enrichment'] == 'image'
```

- [ ] **Step 2: Run test to verify failure**

Run: `python3 ~/.hermes/skills/productivity/inosakti-inventory/tests/test_inventory_bridge.py`

Expected: import error because bridge does not exist.

- [ ] **Step 3: Implement bridge and workflow**

Use only `urllib.request`, `uuid`, `json`, and `os`. Reject callers whose Telegram sender ID is not exactly `INOSAKTI_OWNER_TELEGRAM_ID`; generate `uuid.uuid4()`; send:

```python
headers = {
    'Authorization': f'Bearer {os.environ["INOSAKTI_INVENTORY_API_TOKEN"]}',
    'X-Hermes-Owner-Id': os.environ['INOSAKTI_OWNER_TELEGRAM_ID'],
    'Content-Type': 'application/json',
}
```

The skill must require preview before normal writes, bind reply `setuju` to the displayed action ID, refuse ambiguous product choices, and show before/after fields plus marketplace source URLs before approval. For `lengkapi`, it must research Indonesian listings only, exclude unmatched variants/counts, construct the approved seven-section description, and send resulting field/source summary. Store sample configuration values only in `~/.hermes/.env`; never commit that file or print its token.

- [ ] **Step 4: Run parser and dry-preview tests**

Run: `python3 ~/.hermes/skills/productivity/inosakti-inventory/tests/test_inventory_bridge.py`

Expected: parser tests pass. Then issue a preview only and verify product stock is unchanged.

- [ ] **Step 5: Commit policy**

Do not commit files under `~/.hermes`. If later promoted into the Hermes source repository, copy the reviewed skill/tests to its `skills/productivity/inosakti-inventory/` path and commit separately.

### Task 7: Verify deployment and real owner flows

**Files:**
- Modify: `README.private.md`
- Modify: `docs/superpowers/specs/2026-07-11-hermes-agentic-inventory-design.md` only if implementation differs materially.

**Interfaces:**
- Uses Tasks 1–6 against the web container and owner Telegram DM.

- [ ] **Step 1: Add private deployment checklist**

Document: database backup; environment values; migration; web rebuild; Hermes variables; test commands; and the rule that production deploy is a separate explicit approval.

- [ ] **Step 2: Run all pre-deployment verification**

```bash
php tests/inventory_agent_domain_test.php
php tests/inventory_agent_api_test.php
python3 ~/.hermes/skills/productivity/inosakti-inventory/tests/test_inventory_bridge.py
docker compose exec -T web php -m | grep -x gd
```

Expected: every command exits 0 and GD is listed.

- [ ] **Step 3: Manually verify owner scenarios**

```text
ESP32 DOIT tinggal 4pcs
setuju
level shifter I2C tambah 5pcs disetujui
tambah item: resistor 10kohm 0.5watt 100pcs
lengkapi harga ESP32-CAM
lengkapi data kosong ESP32-CAM
```

Expected: first is pending then applied; second applies once inline; third is an inactive zero-price draft; fourth changes only price; fifth preserves populated fields. Inspect action, mutation, and source records after each operation.

- [ ] **Step 4: Commit documentation**

```bash
git add README.private.md docs/superpowers/specs/2026-07-11-hermes-agentic-inventory-design.md
git commit -m "docs: add inventory agent deployment verification"
```

## Plan Self-Review

- Spec coverage: Tasks 1–2 implement product/audit persistence and atomic stock updates; Task 3 implements owner/token authorization; Task 4 implements marketplace-derived price/image/description fields; Task 5 proves approval idempotency; Task 6 implements owner-only Telegram behavior; Task 7 validates the agreed examples.
- Placeholder scan: each task has exact paths, interfaces, commands, assertions, and explicit validation behavior.
- Type consistency: every component uses the API contract names `operation`, `idempotency_key`, `action_id`, `kind`, `product_query`, `quantity`, and `enrichment`.
