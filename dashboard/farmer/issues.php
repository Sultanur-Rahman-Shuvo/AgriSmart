<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$issues = $conn->query("SELECT issues.*, crops.name AS crop_name FROM issues LEFT JOIN crops ON crops.id=issues.crop_id WHERE issues.farmer_id=".$_SESSION['user_id']." ORDER BY issues.created_at DESC");

render_header('My Issues', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/'],
    ['label'=>'Report Issue','href'=>$basePath.'/dashboard/farmer/raise_issue.php']
]);
?>

<div class="card">
<table class="table">
    <tr><th>Title</th><th>Crop</th><th>Status</th><th>Photo</th><th>Date</th><th>Solutions</th></tr>
    <?php while($i = $issues->fetch_assoc()): ?>
        <?php
            $sol = $conn->prepare("SELECT solution_text, created_at FROM solutions WHERE issue_id=? ORDER BY created_at DESC");
            $sol->bind_param('i', $i['id']);
            $sol->execute();
            $solutions = $sol->get_result();
        ?>
        <tr>
            <td><?php echo e($i['title']); ?></td>
            <td><?php echo e($i['crop_name']); ?></td>
            <td><span class="badge status <?php echo e($i['status']); ?>"><?php echo e($i['status']); ?></span></td>
            <td><?php if($i['photo']): ?><img src="../../uploads/<?php echo e($i['photo']); ?>" width="70"><?php endif; ?></td>
            <td><?php echo e($i['created_at']); ?></td>
            <td>
                <?php if($solutions->num_rows === 0): ?>No solutions yet<?php else: ?>
                    <?php while($s = $solutions->fetch_assoc()): ?>
                        <div style="margin-bottom:6px;"><strong><?php echo e($s['created_at']); ?></strong><br><?php echo nl2br(e($s['solution_text'])); ?></div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
</table>
</div>

<?php render_footer(); ?>
