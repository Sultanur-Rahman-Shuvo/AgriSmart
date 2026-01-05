<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('expert');

$msg = "";

if(isset($_POST['upload'])){
    $title = $_POST['title'];
    $description = $_POST['description'];
    $file_path = null;
    if(!empty($_FILES['file']['name'])){
        $file_path = time()."_".$_FILES['file']['name'];
        move_uploaded_file($_FILES['file']['tmp_name'], "../../uploads/".$file_path);
    }
    $stmt = $conn->prepare("INSERT INTO guides (expert_id,title,description,file_path) VALUES (?,?,?,?)");
    $stmt->bind_param('isss', $_SESSION['user_id'],$title,$description,$file_path);
    $msg = $stmt->execute() ? "Guide uploaded." : "Upload failed.";
}

$guides = $conn->query("SELECT * FROM guides WHERE expert_id=".$_SESSION['user_id']." ORDER BY created_at DESC");

render_header('Expert Guides', [
    ['label'=>'Issues','href'=>$basePath.'/dashboard/expert/'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/expert/profile.php']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<div class="card">
    <h3>Upload Guide</h3>
    <form method="POST" enctype="multipart/form-data">
        <label>Title</label>
        <input type="text" name="title" required>
        <label>Description</label>
        <textarea name="description"></textarea>
        <label>File (pdf/doc/image)</label>
        <input type="file" name="file">
        <button class="btn" name="upload">Upload</button>
    </form>
</div>

<div class="card" style="margin-top:14px;">
    <h3>Your Guides</h3>
    <table class="table">
        <tr><th>Title</th><th>Description</th><th>Date</th><th>File</th></tr>
        <?php while($g = $guides->fetch_assoc()): ?>
            <tr>
                <td><?php echo e($g['title']); ?></td>
                <td><?php echo e($g['description']); ?></td>
                <td><?php echo e($g['created_at']); ?></td>
                <td><?php if($g['file_path']): ?><a href="<?php echo $basePath; ?>/uploads/<?php echo e($g['file_path']); ?>" target="_blank">View</a><?php endif; ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

<?php render_footer(); ?>
