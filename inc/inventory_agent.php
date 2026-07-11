<?php
declare(strict_types=1);

function inventory_agent_validate_command(array $command): array
{
    $allowedKinds = ['set_stock', 'add_stock', 'create_product', 'enrich_product'];
    $allowedEnrichment = ['none', 'price', 'image', 'all', 'empty'];

    $kind = trim((string) ($command['kind'] ?? ''));
    if (!in_array($kind, $allowedKinds, true)) {
        throw new InvalidArgumentException('Unsupported inventory command kind.');
    }

    $productQuery = trim((string) ($command['product_query'] ?? ''));
    if ($productQuery === '') {
        throw new InvalidArgumentException('A product query is required.');
    }

    $enrichment = trim((string) ($command['enrichment'] ?? 'none'));
    if (!in_array($enrichment, $allowedEnrichment, true)) {
        throw new InvalidArgumentException('Unsupported enrichment mode.');
    }

    $validated = [
        'kind' => $kind,
        'product_query' => $productQuery,
        'enrichment' => $enrichment,
    ];

    if (array_key_exists('enrichment_data', $command)) {
        if (!is_array($command['enrichment_data']) || array_is_list($command['enrichment_data'])) {
            throw new InvalidArgumentException('Enrichment data must be an object.');
        }
        $validated['enrichment_data'] = $command['enrichment_data'];
    }

    if ($kind === 'enrich_product') {
        return $validated;
    }

    if (!array_key_exists('quantity', $command) || !is_int($command['quantity'])) {
        throw new InvalidArgumentException('An integer quantity is required.');
    }
    if ($command['quantity'] < 0) {
        throw new InvalidArgumentException('Quantity cannot be negative.');
    }

    $validated['quantity'] = $command['quantity'];
    return $validated;
}

function inventory_agent_enrichment_fields(string $mode): array
{
    return match ($mode) {
        'none' => [],
        'price' => ['price'],
        'image' => ['image_path'],
        'all', 'empty' => ['price', 'image_path', 'full_description'],
        default => throw new InvalidArgumentException('Unsupported enrichment mode.'),
    };
}

function inventory_agent_sale_price(int $average): int
{
    if ($average <= 0) {
        throw new InvalidArgumentException('Average price must be positive.');
    }

    return (int) (round(($average * 1.20) / 100) * 100);
}

function inventory_agent_slug(string $name): string
{
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', trim($name));
    if ($ascii === false) {
        $ascii = trim($name);
    }
    $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($ascii));
    return trim((string) $slug, '-');
}

function inventory_agent_sku(string $name, string $suffix): string
{
    $namePart = strtoupper(inventory_agent_slug($name));
    $suffixPart = strtoupper((string) preg_replace('/[^A-Z0-9]+/i', '-', trim($suffix)));
    $suffixPart = trim($suffixPart, '-');
    if (strlen($suffixPart) > 36) {
        $suffixPart = strtoupper(substr(hash('sha256', $suffixPart), 0, 36));
    }

    $maxNameLength = 100 - strlen('INV--') - strlen($suffixPart);
    $namePart = substr(trim($namePart, '-'), 0, max(0, $maxNameLength));

    return 'INV-' . $namePart . '-' . $suffixPart;
}

function inventory_agent_new_product_fields(string $name, int $stock, string $suffix): array
{
    $name = trim($name);
    if ($name === '') {
        throw new InvalidArgumentException('A product name is required.');
    }
    if (strlen($name) > 255) {
        throw new InvalidArgumentException('Product names cannot exceed 255 characters.');
    }
    if ($stock < 0) {
        throw new InvalidArgumentException('Stock cannot be negative.');
    }

    $slug = inventory_agent_slug($name);
    if ($slug === '') {
        throw new InvalidArgumentException('Product names must produce a valid slug.');
    }
    if (strlen($slug) > 191) {
        throw new InvalidArgumentException('Product slugs cannot exceed 191 characters.');
    }

    return [
        'sku' => inventory_agent_sku($name, $suffix),
        'slug' => $slug,
        'name' => $name,
        'description' => '',
        'full_description' => '',
        'price' => 0.0,
        'stock' => $stock,
        'is_active' => 0,
    ];
}

function inventory_agent_price_from_sources(array $sources): int
{
    if ($sources === []) {
        throw new InvalidArgumentException('At least one price source is required.');
    }

    $prices = [];
    foreach ($sources as $source) {
        if (!is_array($source) || !array_key_exists('price', $source) || !is_int($source['price']) || $source['price'] <= 0) {
            throw new InvalidArgumentException('Each price source must provide a positive integer price.');
        }
        $prices[] = $source['price'];
    }

    return (int) round(array_sum($prices) / count($prices));
}

function inventory_agent_build_stock_proposal(array $product, array $command): array
{
    $kind = trim((string) ($command['kind'] ?? ''));
    if (!in_array($kind, ['set_stock', 'add_stock', 'create_product', 'enrich_product'], true)) {
        throw new InvalidArgumentException('Unsupported inventory command kind.');
    }

    $enrichment = trim((string) ($command['enrichment'] ?? 'none'));
    if (!in_array($enrichment, ['none', 'price', 'image', 'all', 'empty'], true)) {
        throw new InvalidArgumentException('Unsupported enrichment mode.');
    }

    $stockBefore = $kind === 'create_product' ? null : (int) ($product['stock'] ?? 0);
    if ($kind === 'enrich_product') {
        $stockAfter = $stockBefore;
        $quantity = null;
    } else {
        if (!array_key_exists('quantity', $command) || !is_int($command['quantity'])) {
            throw new InvalidArgumentException('An integer quantity is required.');
        }
        $quantity = $command['quantity'];
        $stockAfter = match ($kind) {
            'set_stock', 'create_product' => $quantity,
            'add_stock' => (int) $stockBefore + $quantity,
        };
    }

    if ($stockAfter < 0) {
        throw new InvalidArgumentException('Stock cannot become negative.');
    }

    return [
        'product_id' => isset($product['id']) ? (int) $product['id'] : null,
        'mutation_type' => match ($kind) {
            'set_stock' => 'set',
            'add_stock' => 'add',
            'create_product' => 'create',
            'enrich_product' => null,
        },
        'quantity' => $quantity,
        'stock_before' => $stockBefore,
        'stock_after' => $stockAfter,
        'enrichment' => $enrichment,
    ];
}
