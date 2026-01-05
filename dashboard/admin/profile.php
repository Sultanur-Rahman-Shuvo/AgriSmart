<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

render_header('Admin Profile', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/admin/'],
    ['label'=>'Approvals','href'=>$basePath.'/dashboard/admin/pending_users.php']
]);
?>

<div class="card profile-box">
    <div>
        <?php if($user['profile_photo']): ?>
            <img src="<?php echo $basePath; ?>/uploads/<?php echo e($user['profile_photo']); ?>" alt="profile">
        <?php else: ?>
            <div class="badge">No photo</div>
        <?php endif; ?>
    </div>
    <div>
        <h3><?php echo e($user['name']); ?></h3>
        <p>Email: <?php echo e($user['email']); ?></p>
        <p>Phone: <?php echo e($user['phone']); ?></p>
        <p>Address: <?php echo e($user['address']); ?></p>
        <p>Status: <span class="badge status <?php echo e($user['status']); ?>"><?php echo e($user['status']); ?></span></p>
    </div>
</div>

<?php render_footer(); ?>
