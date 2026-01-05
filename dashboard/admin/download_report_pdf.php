<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_role('admin');

$type = $_GET['type'] ?? 'users';
$title = '';
$html = '';

if ($type === 'users') {
    $title = 'Users Report';
    $html = '<table border="1" cellpadding="5">
        <thead>
            <tr style="background-color:#3f7c4a;color:white;">
                <th><strong>ID</strong></th>
                <th><strong>Name</strong></th>
                <th><strong>Email</strong></th>
                <th><strong>Role</strong></th>
                <th><strong>Phone</strong></th>
                <th><strong>Status</strong></th>
                <th><strong>Created</strong></th>
            </tr>
        </thead>
        <tbody>';
    
    $result = $conn->query("SELECT id, name, email, role, phone, status, created_at FROM users ORDER BY created_at DESC");
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>
            <td>' . $row['id'] . '</td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>' . htmlspecialchars($row['email']) . '</td>
            <td>' . ucfirst($row['role']) . '</td>
            <td>' . $row['phone'] . '</td>
            <td>' . ucfirst($row['status']) . '</td>
            <td>' . date('Y-m-d', strtotime($row['created_at'])) . '</td>
        </tr>';
    }
    $html .= '</tbody></table>';
    
} elseif ($type === 'orders') {
    $title = 'Orders Report';
    $html = '<table border="1" cellpadding="4">
        <thead>
            <tr style="background-color:#3f7c4a;color:white;">
                <th><strong>Order ID</strong></th>
                <th><strong>Buyer</strong></th>
                <th><strong>Crop</strong></th>
                <th><strong>Qty</strong></th>
                <th><strong>Total Price</strong></th>
                <th><strong>Status</strong></th>
                <th><strong>Date</strong></th>
            </tr>
        </thead>
        <tbody>';
    
    $result = $conn->query("
        SELECT orders.id, users.name, crops.name AS crop_name, 
               orders.quantity, orders.total_price, orders.status, orders.created_at
        FROM orders
        JOIN users ON users.id = orders.buyer_id
        JOIN crops ON crops.id = orders.crop_id
        ORDER BY orders.created_at DESC
    ");
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>
            <td>' . $row['id'] . '</td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>' . htmlspecialchars($row['crop_name']) . '</td>
            <td>' . $row['quantity'] . '</td>
            <td>$' . number_format($row['total_price'], 2) . '</td>
            <td>' . ucfirst($row['status']) . '</td>
            <td>' . date('Y-m-d', strtotime($row['created_at'])) . '</td>
        </tr>';
    }
    $html .= '</tbody></table>';
    
} elseif ($type === 'crops') {
    $title = 'Crops Report';
    $html = '<table border="1" cellpadding="4">
        <thead>
            <tr style="background-color:#3f7c4a;color:white;">
                <th><strong>Crop ID</strong></th>
                <th><strong>Farmer</strong></th>
                <th><strong>Crop Name</strong></th>
                <th><strong>Category</strong></th>
                <th><strong>Price</strong></th>
                <th><strong>Qty</strong></th>
                <th><strong>Status</strong></th>
            </tr>
        </thead>
        <tbody>';
    
    $result = $conn->query("
        SELECT crops.id, users.name, crops.name AS crop_name, crop_categories.category_name,
               crops.price, crops.quantity, crops.status
        FROM crops
        JOIN users ON users.id = crops.farmer_id
        JOIN crop_categories ON crop_categories.id = crops.category_id
        ORDER BY crops.created_at DESC
    ");
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>
            <td>' . $row['id'] . '</td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>' . htmlspecialchars($row['crop_name']) . '</td>
            <td>' . htmlspecialchars($row['category_name']) . '</td>
            <td>$' . number_format($row['price'], 2) . '</td>
            <td>' . $row['quantity'] . '</td>
            <td>' . ucfirst($row['status']) . '</td>
        </tr>';
    }
    $html .= '</tbody></table>';
    
} elseif ($type === 'sales') {
    $title = 'Sales Summary Report';
    $html = '<table border="1" cellpadding="5">
        <thead>
            <tr style="background-color:#3f7c4a;color:white;">
                <th><strong>Month</strong></th>
                <th><strong>Total Orders</strong></th>
                <th><strong>Total Revenue</strong></th>
            </tr>
        </thead>
        <tbody>';
    
    $result = $conn->query("
        SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, 
               COUNT(*) AS total_orders,
               SUM(total_price) AS total_revenue
        FROM orders
        GROUP BY month
        ORDER BY month DESC
    ");
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>
            <td>' . $row['month'] . '</td>
            <td>' . $row['total_orders'] . '</td>
            <td>$' . number_format($row['total_revenue'], 2) . '</td>
        </tr>';
    }
    $html .= '</tbody></table>';
}
?>
<!DOCTYPE html>
<html>

<head>
    <title><?php echo $title; ?> - AgriSmart</title>
    <style>
    body {
        font-family: "Segoe UI", Tahoma, sans-serif;
        margin: 20px;
        color: #1f1f1f;
    }

    .header {
        text-align: center;
        margin-bottom: 30px;
        border-bottom: 2px solid #3f7c4a;
        padding-bottom: 15px;
    }

    .header h1 {
        margin: 0 0 5px 0;
        color: #1f3b2c;
    }

    .header p {
        margin: 5px 0;
        color: #5f6b63;
        font-size: 13px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    th {
        background-color: #3f7c4a;
        color: white;
        padding: 10px;
        text-align: left;
        font-weight: bold;
    }

    td {
        padding: 8px 10px;
        border: 1px solid #d7e3dc;
    }

    tr:nth-child(even) {
        background-color: #f5f9f7;
    }

    .footer {
        margin-top: 30px;
        text-align: center;
        font-size: 11px;
        color: #5f6b63;
        border-top: 1px solid #d7e3dc;
        padding-top: 15px;
    }

    @media print {
        body {
            margin: 0;
        }

        .no-print {
            display: none;
        }
    }
    </style>
</head>

<body>
    <div class="header">
        <h1>AgriSmart Management System</h1>
        <h2><?php echo $title; ?></h2>
        <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>

    <?php echo $html; ?>

    <div class="footer">
        <p>This is an official report from AgriSmart Management System. Print or save as PDF using your browser's print
            function (Ctrl+P or Cmd+P).</p>
    </div>

    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()"
            style="padding: 10px 20px; background: #3f7c4a; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;">Print
            or Save as PDF</button>
    </div>
</body>

</html>