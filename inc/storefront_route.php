<?php
declare(strict_types=1);

function storefront_normalize_path(string $uri): string
{
    $path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/');
    $path = '/' . ltrim(str_replace('\\','/',$path), '/');
    $path = preg_replace('#/+#','/',$path) ?: '/';
    $marker = strpos($path, '/pages/');
    if ($marker !== false) $path = substr($path, $marker);
    $path = preg_replace('/\.php$/i','',$path) ?: $path;
    return $path === '/' ? '/' : rtrim($path,'/');
}

function storefront_should_show_cart(string $uri): bool
{
    return storefront_normalize_path($uri) === '/pages/products/shop';
}
