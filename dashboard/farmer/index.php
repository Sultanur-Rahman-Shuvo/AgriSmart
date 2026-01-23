<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$fields = $conn->query("SELECT COUNT(*) c FROM fields WHERE farmer_id=".$_SESSION['user_id'])->fetch_assoc()['c'];
$crops = $conn->query("SELECT COUNT(*) c FROM crops WHERE farmer_id=".$_SESSION['user_id'])->fetch_assoc()['c'];
$logs = $conn->query("SELECT COUNT(*) c FROM daily_logs WHERE farmer_id=".$_SESSION['user_id'])->fetch_assoc()['c'];

render_header('Farmer Dashboard', [
    ['label'=>'Add Field','href'=>$basePath.'/dashboard/farmer/add_field.php'],
    ['label'=>'Add Crop','href'=>$basePath.'/dashboard/farmer/add_crop.php'],
    ['label'=>'Daily Log','href'=>$basePath.'/dashboard/farmer/daily_log.php'],
    ['label'=>'Track Orders','href'=>$basePath.'/dashboard/farmer/track_orders.php'],
    ['label'=>'Sales Stats','href'=>$basePath.'/dashboard/farmer/sales.php'],
    ['label'=>'Chat','href'=>$basePath.'/dashboard/farmer/chat.php'],
    ['label'=>'Guides','href'=>$basePath.'/dashboard/farmer/guides.php'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/farmer/profile.php']
]);
?>

<p>Welcome, <?php echo e($_SESSION['name']); ?></p>

<div class="grid three">
    <div class="card stat"><span class="value"><?php echo $fields; ?></span><span>Fields</span></div>
    <div class="card stat"><span class="value"><?php echo $crops; ?></span><span>Crops</span></div>
    <div class="card stat"><span class="value"><?php echo $logs; ?></span><span>Daily Logs</span></div>
</div>

<div class="grid two" style="margin-top:18px;">
    <div class="card">
        <h3>Quick Actions</h3>
        <div class="nav-links" style="gap:8px;flex-wrap:wrap;">
            <a class="btn" href="add_field.php">Add Field</a>
            <a class="btn" href="add_crop.php">Add Crop</a>
            <a class="btn" href="daily_log.php">Daily Log</a>
            <a class="btn secondary" href="view_logs.php">View Logs</a>
            <a class="btn secondary" href="raise_issue.php">Send Issue</a>
            <a class="btn secondary" href="issues.php">My Issues</a>
            <a class="btn secondary" href="sales.php">Sales Stats</a>
        </div>
    </div>
    <div class="card">
        <h3>Support</h3>
        <p>Log issues with photos and experts will respond in their dashboard.</p>
    </div>
</div>

<?php render_footer(); ?>