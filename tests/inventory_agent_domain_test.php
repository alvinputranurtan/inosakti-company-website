<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/inventory_agent.php';
require_once __DIR__ . '/../inc/inventory_image.php';
require_once __DIR__ . '/../inc/inventory_repository.php';

function inventory_agent_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}

function inventory_agent_assert_rejected(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (InvalidArgumentException) {
        return;
    }
    inventory_agent_assert(false, $message);
}

$command = inventory_agent_validate_command(['kind' => 'set_stock', 'product_query' => 'ESP32 DOIT', 'quantity' => 4, 'enrichment' => 'none']);
assert($command['quantity'] === 4);
assert(inventory_agent_slug('Resistor 10KΩ 0.5 Watt') === 'resistor-10k-0-5-watt');
assert(str_starts_with(inventory_agent_sku('Resistor 10K', 'ABC123'), 'INV-RESISTOR-10K-'));
assert(inventory_agent_price_from_sources([['price' => 10000], ['price' => 14000]]) === 12000);
assert(inventory_agent_enrichment_fields('all') === ['price', 'image_path', 'full_description']);
assert(inventory_agent_enrichment_fields('price') === ['price']);
assert(inventory_agent_enrichment_fields('image') === ['image_path']);
assert(inventory_agent_enrichment_fields('empty') === ['price', 'image_path', 'full_description']);
inventory_agent_assert_rejected(
    fn () => inventory_agent_validate_image_metadata('text/plain', 100),
    'Non-image responses must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_repository_source_url(['url' => 'https://example.com/listing']),
    'Only approved Indonesian marketplace sources must be accepted.'
);
inventory_agent_assert_rejected(
    fn () => inventory_image_assert_public_host('images.tokopedia.com', static fn (string $host): array => ['127.0.0.1']),
    'Marketplace hosts resolving to private addresses must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_image_assert_public_host('images.tokopedia.com', static fn (string $host): array => ['2001:db8::1']),
    'Documentation IPv6 addresses must be rejected before an image request.'
);
inventory_agent_assert_rejected(
    fn () => inventory_image_assert_public_host('images.tokopedia.com', static fn (string $host): array => ['fec0::1']),
    'Deprecated site-local IPv6 addresses must be rejected before an image request.'
);
inventory_agent_assert_rejected(
    fn () => inventory_image_validate_dimensions(10001, 1),
    'Images wider than the safe dimension cap must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_image_validate_dimensions(5000, 5000),
    'Images exceeding the safe pixel cap must be rejected.'
);
$firstOutputName = inventory_image_output_filename('ESP32 DOIT');
$secondOutputName = inventory_image_output_filename('ESP32 DOIT');
inventory_agent_assert($firstOutputName !== $secondOutputName, 'Generated image output names must be collision resistant.');
$descriptionProduct = ['full_description' => ''];
inventory_agent_assert_rejected(
    fn () => inventory_repository_enrichment_preview($descriptionProduct, [
        'enrichment' => 'all',
        'enrichment_data' => ['description' => 'Official ESP32 development board.'],
    ]),
    'Description updates must include a source record.'
);
$descriptionPreview = inventory_repository_enrichment_preview($descriptionProduct, [
    'enrichment' => 'all',
    'enrichment_data' => [
        'description' => 'Official ESP32 development board.',
        'description_source_url' => 'https://www.tokopedia.com/example/esp32-doit',
    ],
]);
inventory_agent_assert(count($descriptionPreview['sources']) === 1, 'Description updates must retain their provenance source.');
$proposal = inventory_agent_build_stock_proposal(['id' => 7, 'stock' => 8], ['kind' => 'add_stock', 'quantity' => 5, 'enrichment' => 'none']);
assert($proposal['stock_before'] === 8 && $proposal['stock_after'] === 13);

$enrichment = inventory_agent_validate_command(['kind' => 'enrich_product', 'product_query' => 'ESP32 DOIT', 'enrichment' => 'price']);
inventory_agent_assert(!array_key_exists('quantity', $enrichment), 'Enrichment commands must not require a quantity.');
inventory_agent_assert_rejected(
    fn () => inventory_agent_validate_command(['kind' => 'delete_product', 'product_query' => 'ESP32 DOIT', 'enrichment' => 'none']),
    'Unknown command kinds must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_agent_validate_command(['kind' => 'set_stock', 'product_query' => ' ', 'quantity' => 1, 'enrichment' => 'none']),
    'Empty product queries must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_agent_validate_command(['kind' => 'add_stock', 'product_query' => 'ESP32 DOIT', 'quantity' => -1, 'enrichment' => 'none']),
    'Negative quantities must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_agent_validate_command(['kind' => 'set_stock', 'product_query' => 'ESP32 DOIT', 'quantity' => 1, 'enrichment' => 'unknown']),
    'Unknown enrichment modes must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_agent_price_from_sources([['price' => 0]]),
    'Invalid source prices must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_agent_build_stock_proposal(['id' => 7, 'stock' => 2], ['kind' => 'add_stock', 'quantity' => -3, 'enrichment' => 'none']),
    'Negative stock proposals must be rejected.'
);
$createProposal = inventory_agent_build_stock_proposal([], ['kind' => 'create_product', 'quantity' => 3, 'enrichment' => 'none']);
inventory_agent_assert($createProposal['mutation_type'] === 'create', 'Create proposals must use the create mutation type.');
$draft = inventory_agent_new_product_fields('Resistor 10K', 100, 'XYZ123');
assert($draft['stock'] === 100 && $draft['price'] === 0.0 && $draft['is_active'] === 0);
assert($draft['description'] === '' && $draft['full_description'] === '');
$longNameDraft = inventory_agent_new_product_fields(str_repeat('Precision Resistor ', 10), 1, '12345678-1234-1234-1234-123456789abc');
inventory_agent_assert(strlen($longNameDraft['sku']) <= 100, 'Generated SKUs must fit products.sku VARCHAR(100).');
inventory_agent_assert(str_ends_with($longNameDraft['sku'], '12345678-1234-1234-1234-123456789ABC'), 'Generated SKUs must retain the collision-resistant suffix.');
inventory_agent_assert_rejected(
    fn () => inventory_agent_new_product_fields(str_repeat('A', 256), 1, 'ABC123'),
    'Product names exceeding products.name VARCHAR(255) must be rejected.'
);
inventory_agent_assert_rejected(
    fn () => inventory_agent_new_product_fields(str_repeat('a', 192), 1, 'ABC123'),
    'Product names whose generated slug exceeds products.slug VARCHAR(191) must be rejected.'
);
echo "Inventory agent domain validation passed.\n";
