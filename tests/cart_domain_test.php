<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/commerce_cart.php';

function cart_test_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}

$cart = cart_normalize([
    'bad' => ['qty' => 4],
    2 => ['qty' => 0, 'selected' => true, 'note' => '  test  '],
    3 => ['qty' => 120, 'selected' => false, 'note' => str_repeat('x', 600)],
]);

cart_test_assert(array_keys($cart) === [2, 3], 'Invalid product IDs must be removed.');
cart_test_assert($cart[2]['qty'] === 1 && $cart[3]['qty'] === 99, 'Quantity must clamp to 1..99.');
cart_test_assert($cart[2]['note'] === 'test' && strlen($cart[3]['note']) === 500, 'Notes must trim and clamp.');
cart_test_assert(cart_selected_ids($cart) === [2], 'Only selected product IDs must be returned.');

cart_set_item($cart, 4, 2, true, 'new');
cart_remove_item($cart, 3);
cart_test_assert(isset($cart[4]) && !isset($cart[3]), 'Set/remove item must mutate the cart.');

$totals = cart_totals([
    ['qty' => 2, 'price' => 85000, 'selected' => true, 'available' => true],
    ['qty' => 4, 'price' => 5000, 'selected' => false, 'available' => true],
    ['qty' => 1, 'price' => 1000, 'selected' => true, 'available' => false],
]);
cart_test_assert($totals === ['cart_count' => 7, 'selected_count' => 2, 'selected_lines' => 1, 'subtotal' => 170000], 'Cart totals are incorrect.');

echo "Cart domain validation passed.\n";
