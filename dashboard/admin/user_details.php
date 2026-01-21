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

// Get role-specific data
$role_data = [];
if($user['role'] === 'farmer'){
    $fields = $conn->query("SELECT COUNT(*) c FROM fields WHERE farmer_id=$id")->fetch_assoc()['c'];
    $crops = $conn->query("SELECT COUNT(*) c FROM crops WHERE farmer_id=$id")->fetch_assoc()['c'];
    $issues = $conn->query("SELECT COUNT(*) c FROM issues WHERE farmer_id=$id")->fetch_assoc()['c'];
    $role_data = ['fields' => $fields, 'crops' => $crops, 'issues' => $issues];
} elseif($user['role'] === 'buyer'){
    $orders = $conn->query("SELECT COUNT(*) c FROM orders WHERE buyer_id=$id")->fetch_assoc()['c'];
    $total_spent = $conn->query("SELECT SUM(total_price) total FROM orders WHERE buyer_id=$id")->fetch_assoc()['total'];
    $role_data = ['orders' => $orders, 'total_spent' => $total_spent ?? 0];
} elseif($user['role'] === 'expert'){
    $guides = $conn->query("SELECT COUNT(*) c FROM guides WHERE expert_id=$id")->fetch_assoc()['c'];
    $solutions = $conn->query("SELECT COUNT(*) c FROM solutions WHERE expert_id=$id")->fetch_assoc()['c'];
    $role_data = ['guides' => $guides, 'solutions' => $solutions];
}

// Get user's activity logs
$activities = $conn->query("SELECT * FROM activity_logs WHERE user_id=$id ORDER BY created_at DESC LIMIT 10");

render_header('User Details', [
    ['label'=>'All Users','href'=>$basePath.'/dashboard/admin/all_users.php'],
    ['label'=>'Approvals','href'=>$basePath.'/dashboard/admin/pending_users.php'],
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/admin/']
]);
?>

<div class="grid two" style="margin-bottom:18px;">
    <div class="card profile-box">
        <div style="text-align:center;margin-bottom:16px;">
            <?php if($user['profile_photo']): ?>
                <img src="<?php echo $basePath; ?>/uploads/<?php echo e($user['profile_photo']); ?>" alt="profile" style="width:120px;height:120px;border-radius:8px;object-fit:cover;">
            <?php else: ?>
                <div style="width:120px;height:120px;border-radius:8px;background:#e8f4ef;display:flex;align-items:center;justify-content:center;color:#5f6b63;">No photo</div>
            <?php endif; ?>
        </div>
        <h3><?php echo e($user['name']); ?></h3>
        <p><strong>Email:</strong> <?php echo e($user['email']); ?></p>
        <p><strong>Phone:</strong> <?php echo e($user['phone'] ?: 'N/A'); ?></p>
        <p><strong>Address:</strong> <?php echo e($user['address'] ?: 'N/A'); ?></p>
        <p><strong>NID Number:</strong> <code><?php echo e($user['nid_number'] ?: 'N/A'); ?></code></p>
    </div>

    <div class="card">
        <h4>Account Status</h4>
        <p><strong>Role:</strong> <span class="badge status approved"><?php echo ucfirst($user['role']); ?></span></p>
        <p><strong>Status:</strong> <span class="badge status <?php echo e($user['status']); ?>"><?php echo ucfirst($user['status']); ?></span></p>
        <p><strong>Joined:</strong> <?php echo date('M d, Y H:i', strtotime($user['created_at'])); ?></p>
        <p><strong>User ID:</strong> <?php echo $user['id']; ?></p>
        
        <?php if($user['role'] == 'expert'): ?>
            <hr style="margin:16px 0;border:none;border-top:1px solid #e0e0e0;">
            <h4>Expert Credentials</h4>
            <p><strong>Degree:</strong> <?php echo e($user['degree'] ?: 'Not provided'); ?></p>
            <?php if($user['certificate_file']): ?>
                <p><strong>Certificate:</strong> 
                    <a href="<?php echo $basePath; ?>/uploads/<?php echo e($user['certificate_file']); ?>" 
                       target="_blank" 
                       class="btn" 
                       style="display:inline-block;padding:6px 12px;font-size:14px;margin-top:4px;">
                        📄 View Certificate
                    </a>
                </p>
            <?php else: ?>
                <p><strong>Certificate:</strong> <span style="color:#999;">Not uploaded</span></p>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if($user['status'] == 'pending'): ?>
            <div style="margin-top:16px;display:flex;gap:10px;">
                <a class="btn" href="approve_user.php?id=<?php echo $user['id']; ?>">Approve</a>
                <a class="btn secondary" href="reject_user.php?id=<?php echo $user['id']; ?>">Reject</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if(!empty($role_data)): ?>
<div class="card" style="margin-bottom:18px;">
    <h4><?php echo ucfirst($user['role']); ?> Statistics</h4>
    <div class="grid three">
        <?php if($user['role'] === 'farmer'): ?>
            <div style="padding:12px;background:#f5f9f7;border-radius:4px;text-align:center;">
                <p style="margin:0;font-size:24px;font-weight:bold;color:#3f7c4a;"><?php echo $role_data['fields']; ?></p>
                <p style="margin:5px 0 0 0;font-size:12px;color:#5f6b63;">Fields</p>
            </div>
            <div style="padding:12px;background:#f5f9f7;border-radius:4px;text-align:center;">
                <p style="margin:0;font-size:24px;font-weight:bold;color:#3f7c4a;"><?php echo $role_data['crops']; ?></p>
                <p style="margin:5px 0 0 0;font-size:12px;color:#5f6b63;">Crops</p>
            </div>
            <div style="padding:12px;background:#f5f9f7;border-radius:4px;text-align:center;">
                <p style="margin:0;font-size:24px;font-weight:bold;color:#3f7c4a;"><?php echo $role_data['issues']; ?></p>
                <p style="margin:5px 0 0 0;font-size:12px;color:#5f6b63;">Issues</p>
            </div>
        <?php elseif($user['role'] === 'buyer'): ?>
            <div style="padding:12px;background:#f5f9f7;border-radius:4px;text-align:center;">
                <p style="margin:0;font-size:24px;font-weight:bold;color:#3f7c4a;"><?php echo $role_data['orders']; ?></p>
                <p style="margin:5px 0 0 0;font-size:12px;color:#5f6b63;">Total Orders</p>
            </div>
            <div style="padding:12px;background:#f5f9f7;border-radius:4px;text-align:center;">
                <p style="margin:0;font-size:24px;font-weight:bold;color:#3f7c4a;">$<?php echo number_format($role_data['total_spent'], 2); ?></p>
                <p style="margin:5px 0 0 0;font-size:12px;color:#5f6b63;">Total Spent</p>
            </div>
        <?php elseif($user['role'] === 'expert'): ?>
            <div style="padding:12px;background:#f5f9f7;border-radius:4px;text-align:center;">
                <p style="margin:0;font-size:24px;font-weight:bold;color:#3f7c4a;"><?php echo $role_data['guides']; ?></p>
                <p style="margin:5px 0 0 0;font-size:12px;color:#5f6b63;">Guides</p>
            </div>
            <div style="padding:12px;background:#f5f9f7;border-radius:4px;text-align:center;">
                <p style="margin:0;font-size:24px;font-weight:bold;color:#3f7c4a;"><?php echo $role_data['solutions']; ?></p>
                <p style="margin:5px 0 0 0;font-size:12px;color:#5f6b63;">Solutions</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h4>Recent Activity</h4>
    <?php if($activities->num_rows > 0): ?>
        <table class="table">
            <tr>
                <th>Action</th>
                <th>Module</th>
                <th>Description</th>
                <th>Timestamp</th>
            </tr>
            <?php while($log = $activities->fetch_assoc()): ?>
            <tr>
                <td><strong><?php echo e($log['action']); ?></strong></td>
                <td><?php echo e($log['module']); ?></td>
                <td style="max-width:300px;font-size:12px;color:#5f6b63;overflow:auto;"><?php echo e($log['description']); ?></td>
                <td style="font-size:12px;white-space:nowrap;"><?php echo date('M d, Y H:i', strtotime($log['created_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p style="color:#5f6b63;">No activity recorded yet.</p>
    <?php endif; ?>
</div>

<p style="margin-top:16px;"><a href="all_users.php">← Back to All Users</a></p>

<?php render_footer(); ?>