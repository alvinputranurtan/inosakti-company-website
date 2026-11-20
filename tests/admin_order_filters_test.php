<?php
declare(strict_types=1);
require_once __DIR__ . '/../admin/inc/order_filters.php';
$filters = admin_order_filters(['q' => ' ORD-1 ', 'status' => 'paid', 'payment' => 'bad', 'proof' => 'submitted', 'date_from' => '2026-07-01', 'date_to' => 'x']);
if ($filters['q'] !== 'ORD-1' || $filters['status'] !== 'paid' || $filters['payment'] !== '' || $filters['proof'] !== 'submitted' || $filters['date_from'] !== '2026-07-01' || $filters['date_to'] !== '') exit(1);
$sql = admin_order_filter_sql($filters);
if (!str_contains($sql['where'], 'o.order_number LIKE ?') || !str_contains($sql['where'], 'o.status=?') || !str_contains($sql['where'], 'q.review_status=?') || $sql['types'] !== 'sssss') exit(1);
echo "Admin order filter validation passed.\n";
