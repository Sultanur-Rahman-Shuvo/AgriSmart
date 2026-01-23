<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$msg = "";

// Handle order status updates
if(isset($_POST['update_status'])){
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['new_status'];
    $tracking_note = trim($_POST['tracking_note'] ?? '');
    
    // Verify farmer owns this crop and validate status transition
    $check = $conn->query("SELECT orders.status, orders.id FROM orders 
                           JOIN crops ON crops.id=orders.crop_id 
                           WHERE orders.id=$order_id AND crops.farmer_id=".$_SESSION['user_id']);
    
    if($check && $row = $check->fetch_assoc()){
        $current_status = $row['status'];
        $valid = false;
        
        // Validate farmer's allowed transitions
        if($current_status == 'pending' && $new_status == 'shipped') $valid = true;
        if($current_status == 'shipped' && $new_status == 'delivered') $valid = true;
        
        if($valid){
            $stmt = $conn->prepare("UPDATE orders SET status=?, tracking_note=?, updated_at=NOW() WHERE id=?");
            $stmt->bind_param('ssi', $new_status, $tracking_note, $order_id);
            if($stmt->execute()){
                $msg = "Order status updated successfully!";
                
                // Log activity
                $activity = "Updated order #$order_id to $new_status";
                $log = $conn->prepare("INSERT INTO activity_logs (user_id,user_name,user_role,action,module,description,ip_address) VALUES (?,?,?,?,?,?,?)");
                $log->bind_param('issssss', $_SESSION['user_id'], $_SESSION['name'], $_SESSION['role'], $activity, "Orders", "Farmer updated order status", $_SERVER['REMOTE_ADDR']);
                $log->execute();
            }
        } else {
            $msg = "Invalid status transition.";
        }
    }
}

// Get all orders with buyer info
$orders = $conn->query("
    SELECT 
        orders.id,
        orders.buyer_id,
        orders.crop_id,
        orders.quantity,
        orders.total_price,
        orders.status,
        orders.tracking_note,
        orders.buyer_feedback,
        orders.created_at,
        orders.updated_at,
        crops.name AS crop_name,
        crops.price AS unit_price,
        users.name AS buyer_name,
        users.phone AS buyer_phone,
        users.address AS buyer_address
    FROM orders
    JOIN crops ON crops.id = orders.crop_id
    JOIN users ON users.id = orders.buyer_id
    WHERE crops.farmer_id = ".$_SESSION['user_id']."
    ORDER BY 
        CASE orders.status
            WHEN 'pending' THEN 1
            WHEN 'shipped' THEN 2
            WHEN 'delivered' THEN 3
            WHEN 'received' THEN 4
        END,
        orders.created_at DESC
");

// Statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN orders.status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN orders.status='shipped' THEN 1 ELSE 0 END) as shipped,
        SUM(CASE WHEN orders.status='delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN orders.status='received' THEN 1 ELSE 0 END) as completed
    FROM orders
    JOIN crops ON crops.id = orders.crop_id
    WHERE crops.farmer_id = ".$_SESSION['user_id']
)->fetch_assoc();

render_header('Order Tracking', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/'],
    ['label'=>'Sales Stats','href'=>$basePath.'/dashboard/farmer/sales.php'],
    ['label'=>'Track Orders','href'=>$basePath.'/dashboard/farmer/track_orders.php']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<h2>Delivery & Shipping Tracker</h2>

<div class="grid four" style="margin-bottom:20px;">
    <div class="card stat">
        <span class="value"><?php echo $stats['total']; ?></span>
        <span>Total Orders</span>
    </div>
    <div class="card stat" style="background:#fff3cd;">
        <span class="value" style="color:#856404;"><?php echo $stats['pending']; ?></span>
        <span>Pending Shipment</span>
    </div>
    <div class="card stat" style="background:#d1ecf1;">
        <span class="value" style="color:#0c5460;"><?php echo $stats['shipped']; ?></span>
        <span>In Transit</span>
    </div>
    <div class="card stat" style="background:#d4edda;">
        <span class="value" style="color:#155724;"><?php echo $stats['completed']; ?></span>
        <span>Completed</span>
    </div>
</div>

<div class="card">
    <h3>All Orders</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Crop</th>
                <th>Buyer</th>
                <th>Contact</th>
                <th>Qty</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Ordered</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($order = $orders->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?php echo $order['id']; ?></strong></td>
                <td><?php echo e($order['crop_name']); ?></td>
                <td><?php echo e($order['buyer_name']); ?></td>
                <td>
                    <?php if($order['buyer_phone']): ?>
                        <small><?php echo e($order['buyer_phone']); ?></small>
                    <?php endif; ?>
                </td>
                <td><?php echo $order['quantity']; ?> units</td>
                <td><strong>$<?php echo number_format($order['total_price'], 2); ?></strong></td>
                <td>
                    <?php
                    $badge_colors = [
                        'pending' => 'background:#fff3cd;color:#856404;',
                        'shipped' => 'background:#d1ecf1;color:#0c5460;',
                        'delivered' => 'background:#cce5ff;color:#004085;',
                        'received' => 'background:#d4edda;color:#155724;'
                    ];
                    $status_labels = [
                        'pending' => 'Awaiting Shipment',
                        'shipped' => 'In Transit',
                        'delivered' => 'Delivered',
                        'received' => 'Completed'
                    ];
                    ?>
                    <span class="badge" style="<?php echo $badge_colors[$order['status']] ?? ''; ?>">
                        <?php echo $status_labels[$order['status']] ?? ucfirst($order['status']); ?>
                    </span>
                </td>
                <td><small><?php echo date('M d, Y', strtotime($order['created_at'])); ?></small></td>
                <td>
                    <?php if($order['status'] == 'pending'): ?>
                        <button class="btn secondary" onclick="showUpdateModal(<?php echo $order['id']; ?>, 'shipped', '<?php echo e($order['crop_name']); ?>')">
                            Mark Shipped
                        </button>
                    <?php elseif($order['status'] == 'shipped'): ?>
                        <button class="btn" onclick="showUpdateModal(<?php echo $order['id']; ?>, 'delivered', '<?php echo e($order['crop_name']); ?>')">
                            Mark Delivered
                        </button>
                    <?php elseif($order['status'] == 'delivered'): ?>
                        <span style="color:#666;font-size:13px;">Awaiting buyer confirmation</span>
                    <?php elseif($order['status'] == 'received'): ?>
                        <span style="color:#27ae60;font-weight:bold;">Order Complete</span>
                    <?php endif; ?>
                    
                    <button class="btn secondary" onclick="showOrderDetails(<?php echo htmlspecialchars(json_encode($order)); ?>)" style="margin-top:4px;">
                        View Details
                    </button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Update Status Modal -->
<div id="updateModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:1000;padding:20px;">
    <div style="max-width:500px;margin:100px auto;background:white;padding:24px;border-radius:8px;">
        <h3 id="modalTitle">Update Order Status</h3>
        <form method="POST">
            <input type="hidden" name="order_id" id="modal_order_id">
            <input type="hidden" name="new_status" id="modal_new_status">
            
            <p id="modalMessage"></p>
            
            <label>Tracking Note (Optional)</label>
            <textarea name="tracking_note" rows="3" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;margin-bottom:12px;" placeholder="Add tracking info, courier name, expected delivery date, etc."></textarea>
            
            <div style="display:flex;gap:10px;">
                <button type="submit" name="update_status" class="btn">Confirm Update</button>
                <button type="button" class="btn secondary" onclick="closeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Order Details Modal -->
<div id="detailsModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:1000;padding:20px;">
    <div style="max-width:600px;margin:50px auto;background:white;padding:24px;border-radius:8px;max-height:80vh;overflow-y:auto;">
        <h3>Order Details</h3>
        <div id="orderDetailsContent"></div>
        <button type="button" class="btn" onclick="document.getElementById('detailsModal').style.display='none'">Close</button>
    </div>
</div>

<script>
function showUpdateModal(orderId, newStatus, cropName) {
    document.getElementById('modal_order_id').value = orderId;
    document.getElementById('modal_new_status').value = newStatus;
    
    const statusLabels = {
        'shipped': 'Mark as Shipped',
        'delivered': 'Mark as Delivered'
    };
    
    document.getElementById('modalTitle').textContent = statusLabels[newStatus];
    document.getElementById('modalMessage').innerHTML = `<strong>Order #${orderId}</strong> - ${cropName}<br>Status will be updated to: <strong>${newStatus.toUpperCase()}</strong>`;
    document.getElementById('updateModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('updateModal').style.display = 'none';
}

function showOrderDetails(order) {
    const html = `
        <table style="width:100%;border-collapse:collapse;">
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Order ID:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">#${order.id}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Crop:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.crop_name}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Quantity:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.quantity} units</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Unit Price:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">$${parseFloat(order.unit_price).toFixed(2)}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Total Amount:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;"><strong>$${parseFloat(order.total_price).toFixed(2)}</strong></td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Status:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.status}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Buyer Name:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.buyer_name}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Buyer Phone:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.buyer_phone || 'N/A'}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Delivery Address:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.buyer_address || 'N/A'}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Order Date:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.created_at}</td></tr>
            ${order.tracking_note ? `<tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Tracking Note:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.tracking_note}</td></tr>` : ''}
        </table>
    `;
    document.getElementById('orderDetailsContent').innerHTML = html;
    document.getElementById('detailsModal').style.display = 'block';
}
</script>

<?php render_footer(); ?>
