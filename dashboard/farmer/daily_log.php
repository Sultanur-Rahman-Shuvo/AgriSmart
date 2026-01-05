<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$msg = "";

$crops = $conn->query("SELECT * FROM crops WHERE farmer_id=".$_SESSION['user_id']);

if(isset($_POST['save'])){

    $crop_id = $_POST['crop_id'];
    $note = $_POST['note'];
    $condition = $_POST['condition'];
    $log_date = $_POST['log_date'];

    $photo = null;
    if(!empty($_FILES['photo']['name'])){
        $photo = time()."_".$_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'],"../../uploads/".$photo);
    }

    $stmt = $conn->prepare("INSERT INTO daily_logs (farmer_id,crop_id,note,`condition`,photo,log_date) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("iissss", $_SESSION['user_id'],$crop_id,$note,$condition,$photo,$log_date);

    if($stmt->execute()){
        $msg = "Daily log submitted.";
    } else {
        $msg = "Error submitting log.";
    }
}

render_header('Add Daily Observation', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<div class="card">
<form method="POST" enctype="multipart/form-data">

    <label>Crop</label>
    <select name="crop_id" required>
        <option value="">Select Crop</option>
        <?php while($r = $crops->fetch_assoc()): ?>
        <option value="<?php echo $r['id']; ?>"><?php echo e($r['name']); ?></option>
        <?php endwhile; ?>
    </select>

    <label>Observation</label>
    <textarea name="note" placeholder="Observation details" required></textarea>

    <label>Condition</label>
    <select name="condition" required>
        <option value="healthy">Healthy</option>
        <option value="pest attack">Pest Attack</option>
        <option value="disease suspected">Disease Suspected</option>
        <option value="needs water">Needs Water</option>
    </select>

    <label>Log Date</label>
    <input type="date" name="log_date" value="<?php echo date('Y-m-d'); ?>" required>

    <label>Photo</label>
    <input type="file" name="photo">

    <button name="save">Submit</button>

</form>
</div>

<?php render_footer(); ?>