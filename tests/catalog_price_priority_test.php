<?php
declare(strict_types=1);

foreach (['newest', 'price_low'] as $sort) {
    $prices = [];
    $totalPages = 1;
    for ($page = 1; $page <= $totalPages; $page++) {
        $url = 'http://127.0.0.1/pages/products/shop?category=all&sort=' . rawurlencode($sort) . '&page=' . $page;
        $html = file_get_contents($url);
        if (!is_string($html) || $html === '') {
            fwrite(STDERR, "Catalog page could not be loaded for {$sort}, page {$page}.\n");
            exit(1);
        }
        if ($page === 1 && preg_match('/data-total-pages="(\d+)"/', $html, $paginationMatch)) {
            $totalPages = max(1, (int)$paginationMatch[1]);
        }
        preg_match_all('/data-price="([^"]+)"/', $html, $matches);
        array_push($prices, ...$matches[1]);
    }

    $seenUnpriced = false;
    $hasPriced = false;
    $hasUnpriced = false;
    $invalidOrder = false;
    foreach ($prices as $price) {
        if ($price === 'Hubungi kami') {
            $seenUnpriced = true;
            $hasUnpriced = true;
            continue;
        }
        if (str_starts_with($price, 'Rp')) {
            $hasPriced = true;
            if ($seenUnpriced) $invalidOrder = true;
        }
    }
    if (!$hasPriced || !$hasUnpriced || $invalidOrder) {
        fwrite(STDERR, "Priced products are not prioritized for {$sort}.\n");
        exit(1);
    }
}

echo "Catalog price priority validation passed.\n";
