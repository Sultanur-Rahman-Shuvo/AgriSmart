<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('buyer');

$msg = "";

if(isset($_POST['buy'])){
    $crop_id = intval($_POST['crop_id']);
    $qty = intval($_POST['quantity']);
    $c = $conn->prepare("SELECT price, quantity FROM crops WHERE id=?");
    $c->bind_param('i',$crop_id);
    $c->execute();
    $cData = $c->get_result()->fetch_assoc();
    if($cData && $qty>0 && $qty <= $cData['quantity']){
        $total = $qty * $cData['price'];
        $ins = $conn->prepare("INSERT INTO orders (buyer_id,crop_id,quantity,total_price,status) VALUES (?,?,?,?, 'pending')");
        $ins->bind_param('iiid', $_SESSION['user_id'],$crop_id,$qty,$total);
        if($ins->execute()){
            // reduce available stock
            $newQty = $cData['quantity'] - $qty;
            $status = $newQty <= 0 ? 'sold' : 'available';
            $upd = $conn->prepare("UPDATE crops SET quantity=?, status=? WHERE id=?");
            $upd->bind_param('isi', $newQty, $status, $crop_id);
            $upd->execute();
            $msg = "Order placed.";
        }
    } else {
        $msg = "Invalid quantity.";
    }
}

$crops = $conn->query("SELECT crops.*, users.name AS farmer_name, crop_categories.category_name FROM crops JOIN users ON users.id=crops.farmer_id JOIN crop_categories ON crop_categories.id=crops.category_id WHERE crops.status='available' AND crops.quantity>0");

render_header('Browse Crops', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/buyer/'],
    ['label'=>'Orders','href'=>$basePath.'/dashboard/buyer/orders.php']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<div class="grid two">
    <?php while($crop = $crops->fetch_assoc()): ?>
    <div class="card">
        <h3><?php echo e($crop['name']); ?></h3>
        <p class="badge">Category: <?php echo e($crop['category_name']); ?></p>
        <p>Farmer: <?php echo e($crop['farmer_name']); ?></p>
        <p><?php echo nl2br(e($crop['description'])); ?></p>
        <p><strong>Price:</strong> $<?php echo number_format($crop['price'],2); ?> | Qty:
            <?php echo e($crop['quantity']); ?></p>
        <form method="POST">
            <input type="hidden" name="crop_id" value="<?php echo $crop['id']; ?>">
            <label>Quantity</label>
            <input type="number" name="quantity" min="1" max="<?php echo $crop['quantity']; ?>" required>
            <button class="btn" name="buy">Buy (simulate)</button>
        </form>
    </div>
    <?php endwhile; ?>
</div>

<?php render_footer(); ?>