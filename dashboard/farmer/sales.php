<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

// monthly revenue from buyer orders of farmer crops
$q = $conn->query("SELECT DATE_FORMAT(orders.created_at,'%b') m, SUM(orders.total_price) total FROM orders JOIN crops ON crops.id=orders.crop_id WHERE crops.farmer_id=".$_SESSION['user_id']." GROUP BY m ORDER BY MIN(orders.created_at)");
$months = [];
$totals = [];
while($row = $q->fetch_assoc()){
    $months[] = $row['m'];
    $totals[] = (float)$row['total'];
}

$orders = $conn->query("SELECT orders.*, crops.name AS crop_name FROM orders JOIN crops ON crops.id=orders.crop_id WHERE crops.farmer_id=".$_SESSION['user_id']." ORDER BY orders.created_at DESC");

render_header('Sales Stats', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/'],
    ['label'=>'Orders','href'=>$basePath.'/dashboard/farmer/sales.php']
]);
?>

<div class="flex between" style="margin-bottom:16px;">
    <h3>My Sales Report</h3>
    <a class="btn" href="download_sales_pdf.php">Download Sales Report</a>
</div>

<div class="card">
    <h3>Monthly Revenue</h3>
    <canvas id="farmerRevenue" width="900" height="260"></canvas>
</div>

<div class="card" style="margin-top:14px;">
    <h3>Recent Orders</h3>
    <table class="table">
        <tr>
            <th>Crop</th>
            <th>Qty</th>
            <th>Total</th>
            <th>Status</th>
            <th>Date</th>
        </tr>
        <?php while($o = $orders->fetch_assoc()): ?>
        <tr>
            <td><?php echo e($o['crop_name']); ?></td>
            <td><?php echo e($o['quantity']); ?></td>
            <td>$<?php echo number_format($o['total_price'],2); ?></td>
            <td><span class="badge status <?php echo e($o['status']); ?>"><?php echo e($o['status']); ?></span></td>
            <td><?php echo e($o['created_at']); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<script>
renderBarChart('farmerRevenue', {
    labels: <?php echo json_encode($months ?: ['Jan']); ?>,
    values: <?php echo json_encode($totals ?: [0]); ?>
});
</script>

<?php render_footer(); ?>