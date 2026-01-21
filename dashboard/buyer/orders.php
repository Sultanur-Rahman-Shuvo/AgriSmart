<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('buyer');

$msg = "";

if(isset($_POST['advance'])){
    $order_id = intval($_POST['order_id']);
    $next = $_POST['next_status'];
    $curr_status = $_POST['curr_status'];
    
    // Validate status transitions for buyer - only mark received
    $valid = false;
    if($curr_status == 'delivered' && $next == 'received') $valid = true;
    
    if($valid){
        $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=? AND buyer_id=?");
        $stmt->bind_param('sii', $next, $order_id, $_SESSION['user_id']);
        if($stmt->execute()) $msg = "Status updated.";
    }
}

$orders = $conn->query("SELECT orders.*, crops.name AS crop_name FROM orders JOIN crops ON crops.id=orders.crop_id WHERE orders.buyer_id=".$_SESSION['user_id']." ORDER BY orders.created_at DESC");

render_header('My Orders', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/buyer/'],
    ['label'=>'Browse','href'=>$basePath.'/dashboard/buyer/browse.php']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<div class="flex between" style="margin-bottom:16px;">
    <h3>My Orders</h3>
    <a class="btn" href="download_orders_pdf.php">Download Orders Report</a>
</div>

<div class="card">
<table class="table">
    <tr><th>Crop</th><th>Quantity</th><th>Total</th><th>Status</th><th>Placed</th><th>Action</th></tr>
    <?php while($o = $orders->fetch_assoc()): ?>
        <tr>
            <td><?php echo e($o['crop_name']); ?></td>
            <td><?php echo e($o['quantity']); ?></td>
            <td>$<?php echo number_format($o['total_price'],2); ?></td>
            <td><span class="badge status <?php echo e($o['status']); ?>"><?php echo e($o['status']); ?></span></td>
            <td><?php echo e($o['created_at']); ?></td>
            <td>
                <?php if($o['status'] == 'delivered'): ?>
                    <form method="POST" class="flex" style="gap:6px;">
                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                        <input type="hidden" name="curr_status" value="delivered">
                        <input type="hidden" name="next_status" value="received">
                        <button class="btn" name="advance">Confirm Received</button>
                    </form>
                <?php elseif($o['status'] == 'received'): ?>
                    <span style="color:#27ae60;font-weight:bold;">✓ Completed</span>
                <?php else: ?>
                    <span style="color:#999;">Awaiting shipment</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
</table>
</div>

<?php render_footer(); ?>
