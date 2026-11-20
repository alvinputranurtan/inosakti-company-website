<?php
declare(strict_types=1);

$root = rtrim((string) (getenv('PROJECT_ROOT') ?: dirname(__DIR__)), '/');
$layout = (string) file_get_contents($root . '/admin/inc/layout.php');
$products = (string) file_get_contents($root . '/admin/products.php');
$serviceWorker = (string) file_get_contents($root . '/sw.js');

function layout_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}

layout_assert(
    str_contains($layout, "tailwind.css?v=' . rawurlencode((string) filemtime"),
    'Admin stylesheet must use a file-version query to bypass stale service-worker caches.'
);
layout_assert(
    !str_contains($layout, 'rounded-lg bg-white object-contain p-1'),
    'Admin logo must not force a white tile behind the InoSakti artwork.'
);
layout_assert(
    str_contains($products, 'id="productFormCard" class="admin-card hidden'),
    'The entire product editor card must be hidden until the add/edit action is selected.'
);
layout_assert(
    str_contains($serviceWorker, 'inosakti-v5'),
    'The service-worker cache version must change with the admin stylesheet fix.'
);

echo "Admin layout regression validation passed.\n";
