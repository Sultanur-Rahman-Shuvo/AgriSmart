<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_role('farmer');

$farmer_id = $_SESSION['user_id'];
$farmer_name = $_SESSION['name'];

$html = '<table border="1" cellpadding="4">
    <thead>
        <tr style="background-color:#3f7c4a;color:white;">
            <th><strong>Order ID</strong></th>
            <th><strong>Buyer Name</strong></th>
            <th><strong>Crop Name</strong></th>
            <th><strong>Quantity</strong></th>
            <th><strong>Total Price</strong></th>
            <th><strong>Status</strong></th>
            <th><strong>Date</strong></th>
        </tr>
    </thead>
    <tbody>';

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
    $html .= '<tr>
        <td>' . $row['id'] . '</td>
        <td>' . htmlspecialchars($row['buyer_name']) . '</td>
        <td>' . htmlspecialchars($row['crop_name']) . '</td>
        <td>' . $row['quantity'] . '</td>
        <td>$' . number_format($row['total_price'], 2) . '</td>
        <td>' . ucfirst($row['status']) . '</td>
        <td>' . date('Y-m-d', strtotime($row['created_at'])) . '</td>
    </tr>';
}

$html .= '</tbody></table>';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sales Report - AgriSmart</title>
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
        <h2>My Sales Report</h2>
        <p>Farmer: <?php echo htmlspecialchars($farmer_name); ?></p>
        <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>

    <?php echo $html; ?>

    <div class="footer">
        <p>This is an official sales report from AgriSmart Management System. Print or save as PDF using your browser's print function (Ctrl+P or Cmd+P).</p>
    </div>

    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #3f7c4a; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;">Print or Save as PDF</button>
    </div>
</body>
</html>
