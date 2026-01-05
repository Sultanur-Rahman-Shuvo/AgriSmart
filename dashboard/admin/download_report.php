<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_role('admin');

$type = $_GET['type'] ?? 'users';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

if ($type === 'users') {
    // Users Report
    fputcsv($output, ['ID', 'Name', 'Email', 'Role', 'Phone', 'Status', 'Created At']);
    $result = $conn->query("SELECT id, name, email, role, phone, status, created_at FROM users ORDER BY created_at DESC");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
} elseif ($type === 'orders') {
    // Orders Report
    fputcsv($output, ['Order ID', 'Buyer Name', 'Buyer Email', 'Crop Name', 'Quantity', 'Total Price', 'Status', 'Order Date']);
    $result = $conn->query("
        SELECT orders.id, users.name, users.email, crops.name AS crop_name, 
               orders.quantity, orders.total_price, orders.status, orders.created_at
        FROM orders
        JOIN users ON users.id = orders.buyer_id
        JOIN crops ON crops.id = orders.crop_id
        ORDER BY orders.created_at DESC
    ");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
} elseif ($type === 'crops') {
    // Crops Report
    fputcsv($output, ['Crop ID', 'Farmer Name', 'Crop Name', 'Category', 'Price', 'Quantity', 'Status', 'Created At']);
    $result = $conn->query("
        SELECT crops.id, users.name, crops.name AS crop_name, crop_categories.category_name,
               crops.price, crops.quantity, crops.status, crops.created_at
        FROM crops
        JOIN users ON users.id = crops.farmer_id
        JOIN crop_categories ON crop_categories.id = crops.category_id
        ORDER BY crops.created_at DESC
    ");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
} elseif ($type === 'sales') {
    // Sales Summary Report
    fputcsv($output, ['Month', 'Total Orders', 'Total Revenue']);
    $result = $conn->query("
        SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, 
               COUNT(*) AS total_orders,
               SUM(total_price) AS total_revenue
        FROM orders
        GROUP BY month
        ORDER BY month DESC
    ");
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
}

fclose($output);
exit();
?>
