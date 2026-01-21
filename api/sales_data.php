<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../includes/functions.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

header('Content-Type: application/json');

// Aggregate totals by month for the last 12 months
$sql = "SELECT DATE_FORMAT(created_at,'%Y-%m') ym,
           DATE_FORMAT(created_at,'%b %Y') label,
               SUM(total_price) total
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY ym
        ORDER BY ym";

$result = $conn->query($sql);
$labels = [];
$values = [];

while($row = $result->fetch_assoc()){
    $labels[] = $row['label'];
    $values[] = (float)$row['total'];
}

// Fallback if no orders
if(empty($labels)){
    $labels = [date('M Y')];
    $values = [0];
}

echo json_encode(['labels' => $labels, 'values' => $values]);
