<?php
declare(strict_types=1);

function admin_order_filters(array $input): array
{
    $statuses = ['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled'];
    $payments = ['pending', 'paid', 'failed'];
    $proofs = ['awaiting_upload', 'submitted', 'approved', 'rejected', 'none'];
    $date = static function (mixed $value): string {
        $value = trim((string)$value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    };
    return [
        'q' => trim((string)($input['q'] ?? '')),
        'status' => in_array(($input['status'] ?? ''), $statuses, true) ? (string)$input['status'] : '',
        'payment' => in_array(($input['payment'] ?? ''), $payments, true) ? (string)$input['payment'] : '',
        'proof' => in_array(($input['proof'] ?? ''), $proofs, true) ? (string)$input['proof'] : '',
        'date_from' => $date($input['date_from'] ?? ''),
        'date_to' => $date($input['date_to'] ?? ''),
    ];
}

function admin_order_filter_sql(array $filters): array
{
    $where = ['1=1']; $types = ''; $params = [];
    if ($filters['q'] !== '') { $term = '%' . $filters['q'] . '%'; $where[] = '(o.order_number LIKE ? OR c.full_name LIKE ?)'; $types .= 'ss'; array_push($params, $term, $term); }
    if ($filters['status'] !== '') { $where[] = 'o.status=?'; $types .= 's'; $params[] = $filters['status']; }
    if ($filters['payment'] !== '') { $where[] = 'p.payment_status=?'; $types .= 's'; $params[] = $filters['payment']; }
    if ($filters['proof'] === 'none') { $where[] = 'q.review_status IS NULL'; }
    elseif ($filters['proof'] !== '') { $where[] = 'q.review_status=?'; $types .= 's'; $params[] = $filters['proof']; }
    if ($filters['date_from'] !== '') { $where[] = 'DATE(o.placed_at)>=?'; $types .= 's'; $params[] = $filters['date_from']; }
    if ($filters['date_to'] !== '') { $where[] = 'DATE(o.placed_at)<=?'; $types .= 's'; $params[] = $filters['date_to']; }
    return ['where' => implode(' AND ', $where), 'types' => $types, 'params' => $params];
}
