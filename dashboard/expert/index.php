<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('expert');

$issues = $conn->query("SELECT issues.id, issues.title, issues.status, issues.created_at, users.name AS farmer_name FROM issues JOIN users ON users.id=issues.farmer_id WHERE issues.status IN ('open','answered') ORDER BY issues.created_at DESC");

render_header('Expert Dashboard', [
    ['label'=>'Issues','href'=>$basePath.'/dashboard/expert/'],
    ['label'=>'Chat','href'=>$basePath.'/dashboard/expert/chat.php'],
    ['label'=>'Guides','href'=>$basePath.'/dashboard/expert/guides.php'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/expert/profile.php']
]);
?>

<p>Welcome, <?php echo e($_SESSION['name']); ?>. Review issues below and provide solutions.</p>

<div class="card">
<table class="table">
    <tr>
        <th>Title</th>
        <th>Farmer</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php while($i = $issues->fetch_assoc()): ?>
    <tr>
        <td><?php echo e($i['title']); ?></td>
        <td><?php echo e($i['farmer_name']); ?></td>
        <td><span class="badge status <?php echo e($i['status']); ?>"><?php echo e($i['status']); ?></span></td>
        <td><a class="btn secondary" href="issue.php?id=<?php echo $i['id']; ?>">View Details</a></td>
    </tr>
    <?php endwhile; ?>
</table>
</div>

<?php render_footer(); ?>
