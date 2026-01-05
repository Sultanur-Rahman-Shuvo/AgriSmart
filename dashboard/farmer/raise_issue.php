<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$msg="";

$crops = $conn->query("SELECT id,name FROM crops WHERE farmer_id=".$_SESSION['user_id']);

if(isset($_POST['send'])){

    $title = $_POST['title'];
    $description = $_POST['description'];
    $crop_id = $_POST['crop_id'] ?: null;

    $photo = null;
    if($_FILES['photo']['name']!=""){
        $photo=time()."_".$_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'],"../../uploads/".$photo);
    }

    $stmt = $conn->prepare("INSERT INTO issues (farmer_id,crop_id,title,description,photo,status) VALUES (?,?,?,?,?, 'open')");
    $stmt->bind_param("iisss", $_SESSION['user_id'],$crop_id,$title,$description,$photo);

    if($stmt->execute()){
        $msg="Issue sent to experts.";
    } else {
        $msg="Failed.";
    }
}

render_header('Report Issue', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<div class="card">
<form method="POST" enctype="multipart/form-data">

    <label>Related Crop (optional)</label>
    <select name="crop_id">
        <option value="">Select Crop</option>
        <?php while($c = $crops->fetch_assoc()): ?>
        <option value="<?php echo $c['id']; ?>"><?php echo e($c['name']); ?></option>
        <?php endwhile; ?>
    </select>

    <label>Issue Title</label>
    <input type="text" name="title" placeholder="Issue Title" required>

    <label>Description</label>
    <textarea name="description" placeholder="Describe your problem" required></textarea>

    <label>Photo</label>
    <input type="file" name="photo">

    <button name="send">Submit Issue</button>

</form>
</div>

<?php render_footer(); ?>