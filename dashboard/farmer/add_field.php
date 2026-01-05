<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$msg = "";

if(isset($_POST['save'])){

    $name = $_POST['name'];
    $location = $_POST['location'];
    $area = $_POST['area'];

    $photo = null;
    if(isset($_FILES['photo']['name']) && $_FILES['photo']['name']!=""){
        $photo = time()."_".basename($_FILES["photo"]["name"]);
        $target = "../../uploads/".$photo;
        move_uploaded_file($_FILES["photo"]["tmp_name"], $target);
    }

    $stmt = $conn->prepare("INSERT INTO fields (farmer_id,name,location,area,photo) VALUES (?,?,?,?,?)");
    $stmt->bind_param("issss", $_SESSION['user_id'],$name,$location,$area,$photo);

    if($stmt->execute()){
        $msg = "Field added successfully.";
    } else {
        $msg = "Error adding field.";
    }
}

render_header('Add Field', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<div class="card">
<form method="POST" enctype="multipart/form-data">
    <label>Field Name</label>
    <input type="text" name="name" placeholder="Field Name" required>

    <label>Location</label>
    <input type="text" name="location" placeholder="Location" required>

    <label>Area</label>
    <input type="text" name="area" placeholder="e.g., 2 acres">

    <label>Photo</label>
    <input type="file" name="photo" accept="image/*">

    <button name="save">Save Field</button>
</form>
</div>

<?php render_footer(); ?>