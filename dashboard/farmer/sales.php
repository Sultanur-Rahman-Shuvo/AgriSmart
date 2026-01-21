<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$msg = "";

if(isset($_POST['advance'])){
    $order_id = intval($_POST['order_id']);
    $next = $_POST['next_status'];
    // Verify farmer owns this crop
    $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=? AND crop_id IN (SELECT id FROM crops WHERE farmer_id=?)");
    $stmt->bind_param('sii', $next, $order_id, $_SESSION['user_id']);
    if($stmt->execute()) $msg = "Status updated.";
}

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

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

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
            <th>Action</th>
        </tr>
        <?php while($o = $orders->fetch_assoc()): ?>
        <tr>
            <td><?php echo e($o['crop_name']); ?></td>
            <td><?php echo e($o['quantity']); ?></td>
            <td>$<?php echo number_format($o['total_price'],2); ?></td>
            <td>
                <span class="badge status <?php echo e($o['status']); ?>">
                    <?php 
                        if($o['status'] == 'pending') echo 'Awaiting Shipment';
                        elseif($o['status'] == 'shipped') echo 'In Transit';
                        elseif($o['status'] == 'delivered') echo 'Delivered by You';
                        elseif($o['status'] == 'received') echo 'Buyer Confirmed';
                        else echo ucfirst($o['status']);
                    ?>
                </span>
            </td>
            <td><?php echo e($o['created_at']); ?></td>
            <td>
                <?php if($o['status'] == 'pending'): ?>
                    <form method="POST" class="flex" style="gap:6px;">
                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                        <input type="hidden" name="next_status" value="shipped">
                        <button class="btn secondary" name="advance">Mark Shipped</button>
                    </form>
                <?php elseif($o['status'] == 'shipped'): ?>
                    <form method="POST" class="flex" style="gap:6px;">
                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                        <input type="hidden" name="next_status" value="delivered">
                        <button class="btn" name="advance">Mark Delivered</button>
                    </form>
                <?php elseif($o['status'] == 'received'): ?>
                    <span style="color:#27ae60;font-weight:bold;">✓ Buyer Confirmed</span>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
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