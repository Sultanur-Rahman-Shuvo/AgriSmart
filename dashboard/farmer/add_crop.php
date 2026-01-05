<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$msg = "";

$fields = $conn->query("SELECT * FROM fields WHERE farmer_id=".$_SESSION['user_id']);
$cats = $conn->query("SELECT * FROM crop_categories");

if(isset($_POST['save'])){

    $name = $_POST['name'];
    $field_id = $_POST['field_id'] ?: null;
    $category_id = $_POST['category_id'];
    $description = $_POST['description'];
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);

    $photo = null;
    if(isset($_FILES['photo']['name']) && $_FILES['photo']['name']!=""){
        $photo = time()."_".$_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], "../../uploads/".$photo);
    }

    $stmt = $conn->prepare("INSERT INTO crops (farmer_id,field_id,category_id,name,description,price,quantity,photo) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->bind_param("iiissdis", $_SESSION['user_id'],$field_id,$category_id,$name,$description,$price,$quantity,$photo);

    if($stmt->execute()){
        $msg = "Crop added successfully.";
    } else {
        $msg = "Error adding crop.";
    }
}

render_header('Add Crop', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<div class="card">
<form method="POST" enctype="multipart/form-data">

    <label>Crop Name</label>
    <input type="text" name="name" placeholder="Crop Name" required>

    <label>Field</label>
    <select name="field_id">
        <option value="">Select Field (optional)</option>
        <?php while($f = $fields->fetch_assoc()): ?>
        <option value="<?php echo $f['id']; ?>"><?php echo e($f['name']); ?></option>
        <?php endwhile; ?>
    </select>

    <label>Category</label>
    <select name="category_id" required>
        <option value="">Select Category</option>
        <?php while($c = $cats->fetch_assoc()): ?>
        <option value="<?php echo $c['id']; ?>"><?php echo e($c['category_name']); ?></option>
        <?php endwhile; ?>
    </select>

    <label>Description</label>
    <textarea name="description" placeholder="Crop description"></textarea>

    <div class="grid two">
        <div>
            <label>Price</label>
            <input type="number" step="0.01" name="price" required>
        </div>
        <div>
            <label>Quantity</label>
            <input type="number" name="quantity" required>
        </div>
    </div>

    <label>Photo</label>
    <input type="file" name="photo" accept="image/*">

    <button name="save">Save Crop</button>

</form>
</div>

<?php render_footer(); ?>