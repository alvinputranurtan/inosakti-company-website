<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/product_pricing.php';

function pricing_assert(bool $condition, string $message): void
{
    if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); }
}

pricing_assert(product_price_round_up(50679) === 50750.0, 'Rp50.679 must round to Rp50.750.');
pricing_assert(product_price_round_up(50000) === 50000.0, 'Exact increments must stay unchanged.');
pricing_assert(product_price_recommend_web(100000) === 120000.0, 'Web recommendation mismatch.');
pricing_assert(product_price_recommend_shopee(120000, 8) === 130500.0, 'Shopee gross-up mismatch.');
pricing_assert(product_price_recommend_shopee(125000, 8) === 136000.0, 'Custom web price must drive Shopee recommendation.');
pricing_assert(product_price_margin_percent(100000, 120000) === 20.0, 'Margin percentage mismatch.');
pricing_assert(product_price_margin_percent(0, 120000) === null, 'Zero purchase price must not produce a margin.');
pricing_assert(product_price_is_below_recommendation(119750, 120000), 'Below-target price must warn.');
pricing_assert(!product_price_is_below_recommendation(120000, 120000), 'Recommended price must not warn.');
pricing_assert(product_pricing_parse_optional_price('100000') === 100000.0, 'Numeric price input mismatch.');
pricing_assert(product_pricing_parse_optional_price('') === null, 'Empty price input must become null.');

$automatic = product_pricing_resolve_prices(100000, null, null, 8);
pricing_assert($automatic['web_price'] === 120000.0 && $automatic['shopee_price'] === 130500.0, 'Automatic prices mismatch.');
$custom = product_pricing_resolve_prices(100000, 125000, 140000, 8);
pricing_assert($custom['web_price'] === 125000.0 && $custom['shopee_price'] === 140000.0, 'Custom prices must be preserved.');

foreach (
    [
        fn() => product_price_round_up(-1),
        fn() => product_price_recommend_web(100000, -1),
        fn() => product_price_recommend_shopee(100000, 100),
        fn() => product_pricing_resolve_prices(null, null, null, 8),
        fn() => product_pricing_parse_optional_price('not-a-price'),
        fn() => product_pricing_parse_optional_price('-1'),
    ] as $invalid
) {
    $threw = false;
    try { $invalid(); } catch (InvalidArgumentException) { $threw = true; }
    pricing_assert($threw, 'Invalid pricing input must be rejected.');
}

echo "Product pricing domain validation passed.\n";
