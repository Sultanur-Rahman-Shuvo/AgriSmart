<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

// counts
$pending = $conn->query("SELECT COUNT(*) AS c FROM users WHERE status='pending'")->fetch_assoc()['c'];
$farmers = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='farmer'")->fetch_assoc()['c'];
$experts = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='expert'")->fetch_assoc()['c'];
$buyers = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='buyer'")->fetch_assoc()['c'];
$orders = $conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'];

// monthly sales
$salesQ = $conn->query("SELECT DATE_FORMAT(created_at,'%b') m, SUM(total_price) total FROM orders GROUP BY m ORDER BY MIN(created_at)");
$months = [];
$totals = [];
while($row = $salesQ->fetch_assoc()){
    $months[] = $row['m'];
    $totals[] = (float)$row['total'];
}

render_header('Admin Dashboard', [
    ['label'=>'All Users','href'=>$basePath.'/dashboard/admin/all_users.php'],
    ['label'=>'Approvals','href'=>$basePath.'/dashboard/admin/pending_users.php'],
    ['label'=>'Order Tracking','href'=>$basePath.'/dashboard/admin/manage_orders.php'],
    ['label'=>'Guides','href'=>$basePath.'/dashboard/admin/guides.php'],
    ['label'=>'Reports','href'=>'#report'],
    ['label'=>'Activity Logs','href'=>$basePath.'/dashboard/admin/activity_logs.php'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/admin/profile.php']
]);
?>

<div class="flex between" style="margin-bottom:14px;">
    <p>Welcome, <?php echo e($_SESSION['name']); ?></p>
    <div class="badge status pending">Pending approvals: <?php echo $pending; ?></div>
</div>

<div class="grid two">
    <div class="card stat"><span class="value"><?php echo $farmers; ?></span><span>Farmers</span></div>
    <div class="card stat"><span class="value"><?php echo $experts; ?></span><span>Experts</span></div>
    <div class="card stat"><span class="value"><?php echo $buyers; ?></span><span>Buyers</span></div>
    <div class="card stat"><span class="value"><?php echo $orders; ?></span><span>Orders</span></div>
</div>

<div id="report" class="card" style="margin-top:18px;">
    <div class="flex between">
        <h3>Sales by Month</h3>
        <div style="display:flex;gap:8px;align-items:center;">
            <a class="btn secondary" href="pending_users.php">Review Approvals</a>
            <button id="refreshChart" type="button" class="btn secondary">Refresh Chart</button>
        </div>
    </div>
    <canvas id="salesChart" width="900" height="280"></canvas>
</div>

<div class="card" style="margin-top:18px;">
    <h3>Download Reports</h3>
    <div class="nav-links" style="gap:10px;flex-wrap:wrap;">
        <a class="btn" href="download_report_pdf.php?type=users">Users Report</a>
        <a class="btn" href="download_report_pdf.php?type=orders">Orders Report</a>
        <a class="btn" href="download_report_pdf.php?type=crops">Crops Report</a>
        <a class="btn" href="download_report_pdf.php?type=sales">Sales Summary</a>
    </div>
</div>

<script>
// Fetch latest sales data and render chart; allows manual refresh
window.addEventListener('load', function() {
    var basePath = '<?php echo $basePath; ?>';

    function updateChart() {
        fetch(basePath + '/api/sales_data.php')
            .then(function(r) {
                return r.json();
            })
            .then(function(d) {
                renderBarChart('salesChart', {
                    labels: d.labels,
                    values: d.values
                });
            })
            .catch(function() {
                /* ignore */
            });
    }

    updateChart();
    var btn = document.getElementById('refreshChart');
    if (btn) {
        btn.addEventListener('click', updateChart);
    }

    // Optional: auto-refresh every 15s to reflect new orders
    setInterval(updateChart, 15000);
});
</script>

<?php render_footer(); ?>