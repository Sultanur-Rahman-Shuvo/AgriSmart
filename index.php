<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// public crops list
$crops = $conn->query("SELECT crops.id, crops.name, crops.description, crops.price, crops.photo, crop_categories.category_name FROM crops JOIN crop_categories ON crop_categories.id=crops.category_id ORDER BY crops.created_at DESC LIMIT 6");

render_header('AgriSmart Home');
?>

<div class="hero">
    <h1>Smart Farming Management</h1>
    <p>Role-based dashboards for Admin, Farmers, Experts, and Buyers with approval workflows, crop tracking, and sales
        reporting.</p>
    <div class="flex" style="gap:12px;">
        <a class="btn" href="<?php echo $basePath; ?>/login.php">Login</a>
        <a class="btn secondary" href="<?php echo $basePath; ?>/register.php">Create Account</a>
    </div>
</div>

<div class="grid two" style="margin-top:20px;">
    <div class="card stat">
        <span class="value">4</span>
        <span>Roles: Admin, Farmer, Expert, Buyer</span>
    </div>
    <div class="card stat">
        <span class="value">Uploads</span>
        <span>Keep field photos, logs, and issues with images.</span>
    </div>
</div>

<div style="margin-top:24px;" class="card">
    <h3>Featured Crops</h3>
    <div class="grid two">
        <?php while($row = $crops->fetch_assoc()): ?>
        <div class="card" style="border:1px solid var(--border);">
            <h4><?php echo e($row['name']); ?></h4>
            <p class="badge">Category: <?php echo e($row['category_name']); ?></p>
            <p><?php echo e(substr($row['description'],0,90)); ?>...</p>
            <p><strong>$<?php echo number_format($row['price'],2); ?></strong></p>
            <a class="btn secondary" href="<?php echo $basePath; ?>/crop_details.php?id=<?php echo $row['id']; ?>">View
                Details</a>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<?php render_footer(); ?>