<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_role('buyer');

$buyer_id = $_SESSION['user_id'];

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="my_orders_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

fputcsv($output, ['Order ID', 'Crop Name', 'Farmer Name', 'Quantity', 'Total Price', 'Status', 'Order Date']);

$result = $conn->query("
    SELECT orders.id, crops.name AS crop_name, users.name AS farmer_name,
           orders.quantity, orders.total_price, orders.status, orders.created_at
    FROM orders
    JOIN crops ON crops.id = orders.crop_id
    JOIN users ON users.id = crops.farmer_id
    WHERE orders.buyer_id = $buyer_id
    ORDER BY orders.created_at DESC
");

while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}

fclose($output);
exit();
?>
