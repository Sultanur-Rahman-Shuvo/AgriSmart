<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('buyer');

$ordersCount = $conn->query("SELECT COUNT(*) c FROM orders WHERE buyer_id=".$_SESSION['user_id'])->fetch_assoc()['c'];
$pending = $conn->query("SELECT COUNT(*) c FROM orders WHERE buyer_id=".$_SESSION['user_id']." AND status='pending'")->fetch_assoc()['c'];
$delivered = $conn->query("SELECT COUNT(*) c FROM orders WHERE buyer_id=".$_SESSION['user_id']." AND status='delivered'")->fetch_assoc()['c'];

// monthly spend for chart
$chartQ = $conn->query("SELECT DATE_FORMAT(created_at,'%b') m, SUM(total_price) total FROM orders WHERE buyer_id=".$_SESSION['user_id']." GROUP BY m ORDER BY MIN(created_at)");
$months = [];
$totals = [];
while($r = $chartQ->fetch_assoc()){
    $months[] = $r['m'];
    $totals[] = (float)$r['total'];
}

render_header('Buyer Dashboard', [
    ['label'=>'Browse Crops','href'=>$basePath.'/dashboard/buyer/browse.php'],
    ['label'=>'Track Orders','href'=>$basePath.'/dashboard/buyer/track_orders.php'],
    ['label'=>'My Orders','href'=>$basePath.'/dashboard/buyer/orders.php'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/buyer/profile.php']
]);
?>

<p>Welcome, <?php echo e($_SESSION['name']); ?></p>

<div class="grid three">
    <div class="card stat"><span class="value"><?php echo $ordersCount; ?></span><span>Total Orders</span></div>
    <div class="card stat"><span class="value"><?php echo $pending; ?></span><span>Pending</span></div>
    <div class="card stat"><span class="value"><?php echo $delivered; ?></span><span>Delivered</span></div>
</div>

<div class="card" style="margin-top:18px;">
    <h3>Monthly Spend</h3>
    <canvas id="buyerSpend" width="900" height="260"></canvas>
</div>

<div class="card" style="margin-top:18px;">
    <h3>Next Steps</h3>
    <div class="nav-links" style="gap:10px;flex-wrap:wrap;">
        <a class="btn" href="browse.php">Browse Crops</a>
        <a class="btn secondary" href="orders.php">View Orders</a>
    </div>
</div>

<script>
    renderBarChart('buyerSpend', {
        labels: <?php echo json_encode($months ?: ['Jan']); ?>,
        values: <?php echo json_encode($totals ?: [0]); ?>
    });
</script>

<?php render_footer(); ?>
