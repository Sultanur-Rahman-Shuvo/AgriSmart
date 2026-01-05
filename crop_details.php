<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if(!isset($_GET['id'])){ die('Crop not specified'); }
$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT crops.*, crop_categories.category_name, users.name AS farmer_name FROM crops JOIN crop_categories ON crop_categories.id=crops.category_id JOIN users ON users.id=crops.farmer_id WHERE crops.id=?");
$stmt->bind_param('i',$id);
$stmt->execute();
$crop = $stmt->get_result()->fetch_assoc();

if(!$crop){ die('Not found'); }

render_header('Crop Details');
?>

<div class="card">
    <h3><?php echo e($crop['name']); ?></h3>
    <p class="badge">Category: <?php echo e($crop['category_name']); ?></p>
    <p>Farmer: <?php echo e($crop['farmer_name']); ?></p>
    <p><?php echo nl2br(e($crop['description'])); ?></p>
    <p><strong>Price:</strong> $<?php echo number_format($crop['price'],2); ?> | <strong>Available:</strong> <?php echo e($crop['quantity']); ?></p>
    <?php if($crop['photo']): ?>
        <img src="uploads/<?php echo e($crop['photo']); ?>" alt="Crop photo" style="max-width:260px;">
    <?php endif; ?>
</div>

<?php render_footer(); ?>
