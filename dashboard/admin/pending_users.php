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
            <th>Role</th>
            <th>Submitted</th>
            <th>Action</th>
        </tr>

        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo e($row['name']); ?></td>
            <td><?php echo e($row['email']); ?></td>
            <td><?php echo e(ucfirst($row['role'])); ?></td>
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