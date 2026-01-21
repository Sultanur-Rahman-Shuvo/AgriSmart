<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

$result = $conn->query("SELECT * FROM users WHERE status='pending'");

render_header('Pending Approvals', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/admin/']
]);
?>

<div class="card">
    <table class="table">
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>NID</th>
            <th>Photo</th>
            <th>Role</th>
            <th>Degree</th>
            <th>Certificate</th>
            <th>Submitted</th>
            <th>Action</th>
        </tr>

        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo e($row['name']); ?></td>
            <td><?php echo e($row['email']); ?></td>
            <td><code><?php echo e($row['nid_number'] ?? 'N/A'); ?></code></td>
            <td>
                <?php if($row['profile_photo']): ?>
                    <a href="<?php echo $basePath; ?>/uploads/<?php echo e($row['profile_photo']); ?>" target="_blank" class="btn secondary" style="padding:6px 12px;font-size:12px;">View</a>
                <?php else: ?>
                    <span style="color:#5f6b63;font-size:12px;">No image</span>
                <?php endif; ?>
            </td>
            <td>
                <span class="badge status <?php echo $row['role'] === 'expert' ? 'pending' : 'approved'; ?>">
                    <?php echo e(ucfirst($row['role'])); ?>
                </span>
            </td>
            <td>
                <?php if($row['role'] === 'expert'): ?>
                    <span style="font-size:11px;"><?php echo e($row['degree'] ?? 'N/A'); ?></span>
                <?php else: ?>
                    <span style="color:#5f6b63;font-size:12px;">—</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if($row['role'] === 'expert' && $row['certificate_file']): ?>
                    <a href="<?php echo $basePath; ?>/uploads/<?php echo e($row['certificate_file']); ?>" target="_blank" class="btn secondary" style="padding:6px 12px;font-size:12px;">View Cert</a>
                <?php else: ?>
                    <span style="color:#5f6b63;font-size:12px;">—</span>
                <?php endif; ?>
            </td>
            <td><?php echo e($row['created_at']); ?></td>
            <td>
                <a class="btn secondary" href="user_details.php?id=<?php echo $row['id']; ?>">View Details</a>
            </td>
        </tr>
        <?php endwhile; ?>

    </table>
</div>

<p style="margin-top:12px;"><a href="index.php">← Back to Dashboard</a></p>

<?php render_footer(); ?>