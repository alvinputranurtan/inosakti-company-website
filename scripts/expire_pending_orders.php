<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';
require_once dirname(__DIR__) . '/inc/commerce_checkout.php';

$db = new mysqli((string)$dbConfig['host'], (string)$dbConfig['user'], (string)$dbConfig['pass'], (string)$dbConfig['name'], (int)$dbConfig['port']);
inosakti_init_db_connection($db);
$expired = checkout_expire_pending_orders($db, 500);
echo json_encode(['expired_orders'=>$expired, 'checked_at'=>date(DATE_ATOM)], JSON_UNESCAPED_SLASHES) . PHP_EOL;
