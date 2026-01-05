<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_role('farmer');

$farmer_id = $_SESSION['user_id'];

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="my_sales_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

fputcsv($output, ['Order ID', 'Buyer Name', 'Crop Name', 'Quantity', 'Total Price', 'Status', 'Order Date']);

$result = $conn->query("
    SELECT orders.id, users.name AS buyer_name, crops.name AS crop_name,
           orders.quantity, orders.total_price, orders.status, orders.created_at
    FROM orders
    JOIN crops ON crops.id = orders.crop_id
    JOIN users ON users.id = orders.buyer_id
    WHERE crops.farmer_id = $farmer_id
    ORDER BY orders.created_at DESC
");

while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}

fclose($output);
exit();
?>
