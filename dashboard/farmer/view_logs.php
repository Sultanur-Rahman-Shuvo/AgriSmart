<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$logs = $conn->query("SELECT daily_logs.*, crops.name AS crop_name 
FROM daily_logs 
JOIN crops ON crops.id=daily_logs.crop_id
WHERE daily_logs.farmer_id=".$_SESSION['user_id']."
ORDER BY daily_logs.log_date DESC");

render_header('Daily Log History', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/']
]);
?>

<div class="card">
<table class="table">
    <tr>
        <th>Crop</th>
        <th>Condition</th>
        <th>Note</th>
        <th>Photo</th>
        <th>Date</th>
    </tr>

    <?php while($l = $logs->fetch_assoc()): ?>
    <tr>
        <td><?php echo e($l['crop_name']); ?></td>
        <td><?php echo e($l['condition']); ?></td>
        <td><?php echo e($l['note']); ?></td>
        <td>
            <?php if($l['photo']): ?>
            <img src="../../uploads/<?php echo e($l['photo']); ?>" width="80">
            <?php endif; ?>
        </td>
        <td><?php echo e($l['log_date']); ?></td>
    </tr>
    <?php endwhile; ?>

</table>
</div>

<?php render_footer(); ?>