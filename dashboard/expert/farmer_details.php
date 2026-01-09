<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('expert');

if(!isset($_GET['id'])) die('Farmer not specified');
$farmer_id = intval($_GET['id']);

// Get farmer details
$stmt = $conn->prepare("SELECT * FROM users WHERE id=? AND role='farmer'");
$stmt->bind_param('i', $farmer_id);
$stmt->execute();
$farmer = $stmt->get_result()->fetch_assoc();

if(!$farmer) die('Farmer not found');

// Get farmer's fields
$fields = $conn->query("SELECT * FROM fields WHERE farmer_id=$farmer_id ORDER BY created_at DESC");

// Get farmer's crops
$crops = $conn->query("SELECT * FROM crops WHERE farmer_id=$farmer_id ORDER BY created_at DESC");

// Get farmer's issues
$issues = $conn->query("SELECT * FROM issues WHERE farmer_id=$farmer_id ORDER BY created_at DESC");

render_header('Farmer Details', [
    ['label'=>'Back to Issues','href'=>$basePath.'/dashboard/expert/']
]);
?>

<div class="card">
    <div class="flex between" style="align-items: center;">
        <div>
            <h3><?php echo e($farmer['name']); ?></h3>
            <p><strong>Email:</strong> <?php echo e($farmer['email']); ?></p>
            <p><strong>Phone:</strong> <?php echo e($farmer['phone'] ?: 'N/A'); ?></p>
            <p><strong>Address:</strong> <?php echo e($farmer['address'] ?: 'N/A'); ?></p>
            <p><strong>Status:</strong> <span class="badge status <?php echo e($farmer['status']); ?>"><?php echo e(ucfirst($farmer['status'])); ?></span></p>
            <p><strong>Joined:</strong> <?php echo date('M d, Y', strtotime($farmer['created_at'])); ?></p>
        </div>
        <?php if($farmer['profile_photo']): ?>
            <img src="<?php echo $basePath; ?>/uploads/<?php echo e($farmer['profile_photo']); ?>" style="width:120px; height:120px; border-radius:8px; object-fit:cover;">
        <?php endif; ?>
    </div>
</div>

<div class="grid two" style="margin-top:18px;">
    <div class="card stat">
        <span class="value"><?php echo $fields->num_rows; ?></span>
        <span>Fields</span>
    </div>
    <div class="card stat">
        <span class="value"><?php echo $crops->num_rows; ?></span>
        <span>Crops</span>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <h4>Fields</h4>
    <?php if($fields->num_rows > 0): ?>
        <table class="table">
            <tr>
                <th>Field Name</th>
                <th>Location</th>
                <th>Area</th>
                <th>Created</th>
            </tr>
            <?php $fields = $conn->query("SELECT * FROM fields WHERE farmer_id=$farmer_id ORDER BY created_at DESC"); ?>
            <?php while($f = $fields->fetch_assoc()): ?>
            <tr>
                <td><?php echo e($f['name']); ?></td>
                <td><?php echo e($f['location']); ?></td>
                <td><?php echo e($f['area']); ?></td>
                <td><?php echo date('M d, Y', strtotime($f['created_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p style="color:#5f6b63;">No fields registered yet.</p>
    <?php endif; ?>
</div>

<div class="card" style="margin-top:18px;">
    <h4>Crops</h4>
    <?php if($crops->num_rows > 0): ?>
        <table class="table">
            <tr>
                <th>Crop Name</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
            <?php $crops = $conn->query("SELECT * FROM crops WHERE farmer_id=$farmer_id ORDER BY created_at DESC"); ?>
            <?php while($c = $crops->fetch_assoc()): ?>
            <tr>
                <td><?php echo e($c['name']); ?></td>
                <td>$<?php echo number_format($c['price'], 2); ?></td>
                <td><?php echo $c['quantity']; ?></td>
                <td><span class="badge status <?php echo e($c['status']); ?>"><?php echo e(ucfirst($c['status'])); ?></span></td>
                <td><?php echo date('M d, Y', strtotime($c['created_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p style="color:#5f6b63;">No crops listed yet.</p>
    <?php endif; ?>
</div>

<div class="card" style="margin-top:18px;">
    <h4>Issues Reported</h4>
    <?php if($issues->num_rows > 0): ?>
        <table class="table">
            <tr>
                <th>Issue Title</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
            <?php $issues = $conn->query("SELECT * FROM issues WHERE farmer_id=$farmer_id ORDER BY created_at DESC"); ?>
            <?php while($i = $issues->fetch_assoc()): ?>
            <tr>
                <td>
                    <a href="<?php echo $basePath; ?>/dashboard/expert/issue.php?id=<?php echo $i['id']; ?>" style="color:#3f7c4a;">
                        <?php echo e($i['title']); ?>
                    </a>
                </td>
                <td><span class="badge status <?php echo e($i['status']); ?>"><?php echo e(ucfirst($i['status'])); ?></span></td>
                <td><?php echo date('M d, Y', strtotime($i['created_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p style="color:#5f6b63;">No issues reported yet.</p>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
