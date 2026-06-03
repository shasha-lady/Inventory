<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { http_response_code(403); exit(); }

header('Content-Type: application/json');

$date = $_GET['date'] ?? '';

if ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    /* Specific date — get the LATEST count per product on that date */
    $stmt = $conn->prepare("
        SELECT cc.product_id, cc.quantity, cc.created_at, p.name
        FROM closing_counts cc
        JOIN products p ON cc.product_id = p.id
        WHERE cc.id IN (
            SELECT MAX(id)
            FROM closing_counts
            WHERE DATE(created_at) = :date
            GROUP BY product_id
        )
        ORDER BY p.name
    ");
    $stmt->execute([':date' => $date]);
    $rows       = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $date_label = count($rows) > 0
        ? date('F d, Y — h:i A', strtotime($rows[0]['created_at']))
        : date('F d, Y', strtotime($date)) . ' — No data';
} else {
    /* Latest count overall */
    $stmt = $conn->query("
        SELECT cc.product_id, cc.quantity, cc.created_at, p.name
        FROM closing_counts cc
        JOIN products p ON cc.product_id = p.id
        WHERE cc.id IN (
            SELECT MAX(id) FROM closing_counts GROUP BY product_id
        )
        ORDER BY p.name
    ");
    $rows       = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $date_label = count($rows) > 0
        ? date('F d, Y — h:i A', strtotime($rows[0]['created_at']))
        : 'No previous data found';
}

$items = [];
foreach ($rows as $r) {
    $items[] = [
        'name'     => htmlspecialchars($r['name']),
        'quantity' => (int)$r['quantity'],
    ];
}

echo json_encode([
    'date_label'  => $date_label,
    'item_count'  => count($items),
    'total_units' => array_sum(array_column($items, 'quantity')),
    'items'       => $items,
]);