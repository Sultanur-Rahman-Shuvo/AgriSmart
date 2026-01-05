<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

if(!isset($_GET['id'])){
    die("User not specified.");
}

$id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if(!$user){
    die("User not found.");
}

render_header('User Details', [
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
        <p><?php echo e($user['email']); ?></p>
        <p>Role: <?php echo e(ucfirst($user['role'])); ?></p>
        <p>Status: <span class="badge status <?php echo e($user['status']); ?>"><?php echo e($user['status']); ?></span></p>
        <p>Phone: <?php echo e($user['phone']); ?> | Address: <?php echo e($user['address']); ?></p>
    </div>
</div>

<?php if($user['status'] == 'pending'): ?>
<div class="flex" style="margin-top:14px;">
    <a class="btn" href="approve_user.php?id=<?php echo $user['id']; ?>">Approve</a>
    <a class="btn danger" href="reject_user.php?id=<?php echo $user['id']; ?>">Reject</a>
</div>
<?php else: ?>
    <p class="message">This account is already processed.</p>
<?php endif; ?>

<p style="margin-top:12px;"><a href="pending_users.php">← Back</a></p>

<?php render_footer(); ?>