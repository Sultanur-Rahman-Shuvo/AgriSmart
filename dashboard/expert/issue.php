<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('expert');

if(!isset($_GET['id'])) die('Issue not specified');
$id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT issues.*, users.name AS farmer_name, crops.name AS crop_name FROM issues JOIN users ON users.id=issues.farmer_id LEFT JOIN crops ON crops.id=issues.crop_id WHERE issues.id=?");
$stmt->bind_param('i',$id);
$stmt->execute();
$issue = $stmt->get_result()->fetch_assoc();
if(!$issue) die('Issue not found');

// solutions list
$solStmt = $conn->prepare("SELECT solutions.*, users.name AS expert_name FROM solutions JOIN users ON users.id=solutions.expert_id WHERE issue_id=? ORDER BY solutions.created_at DESC");
$solStmt->bind_param('i', $id);
$solStmt->execute();
$sol = $solStmt->get_result();

// handle solution submit
$msg = "";
if(isset($_POST['submit_solution'])){
    $solution = $_POST['solution_text'];
    $ins = $conn->prepare("INSERT INTO solutions (issue_id,expert_id,solution_text) VALUES (?,?,?)");
    $ins->bind_param('iis', $id, $_SESSION['user_id'], $solution);
    if($ins->execute()){
        $upd = $conn->prepare("UPDATE issues SET status='answered' WHERE id=?");
        $upd->bind_param('i', $id);
        $upd->execute();
        $msg = "Solution posted.";
    } else {
        $msg = "Failed to post solution.";
    }
}

if(isset($_POST['close_issue'])){
    $upd = $conn->prepare("UPDATE issues SET status='closed' WHERE id=?");
    $upd->bind_param('i', $id);
    if($upd->execute()){
        $msg = "Issue closed.";
        $issue['status'] = 'closed';
    }
}

render_header('Issue Details', [
    ['label'=>'Back to Issues','href'=>$basePath.'/dashboard/expert/']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<div class="card">
    <h3><?php echo e($issue['title']); ?></h3>
    <p>Farmer: <?php echo e($issue['farmer_name']); ?> | Crop: <?php echo e($issue['crop_name'] ?: 'N/A'); ?></p>
    <p>Status: <span class="badge status <?php echo e($issue['status']); ?>"><?php echo e($issue['status']); ?></span>
    </p>
    <p><?php echo nl2br(e($issue['description'])); ?></p>
    <?php if($issue['photo']): ?>
    <img src="<?php echo $basePath; ?>/uploads/<?php echo e($issue['photo']); ?>" style="max-width:240px;">
    <?php endif; ?>
    <div style="margin-top:16px;">
        <a class="btn secondary"
            href="<?php echo $basePath; ?>/dashboard/expert/farmer_details.php?id=<?php echo $issue['farmer_id']; ?>">View
            Farmer Details</a>
    </div>
</div>

<div class="card" style="margin-top:14px;">
    <h4>Provide Solution</h4>
    <form method="POST">
        <textarea name="solution_text" placeholder="Write your guidance" required></textarea>
        <button class="btn" name="submit_solution">Submit Solution</button>
    </form>
    <?php if($issue['status'] !== 'closed'): ?>
    <form method="POST" style="margin-top:10px;">
        <button class="btn secondary" name="close_issue">Mark as Closed</button>
    </form>
    <?php endif; ?>
</div>

<div class="card" style="margin-top:14px;">
    <h4>Existing Solutions</h4>
    <?php while($s = $sol->fetch_assoc()): ?>
    <p><strong><?php echo e($s['expert_name']); ?></strong> (<?php echo e($s['created_at']); ?>)</p>
    <p><?php echo nl2br(e($s['solution_text'])); ?></p>
    <hr>
    <?php endwhile; ?>
</div>

<?php render_footer(); ?>