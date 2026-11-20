<?php
require_once __DIR__ . '/../../inc/config.php';
header('Location: ' . $basePath . '/pages/products/checkout' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
exit;
