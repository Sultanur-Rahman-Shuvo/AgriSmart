<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('buyer');

$msg = "";

// Handle order status updates
if(isset($_POST['confirm_received'])){
    $order_id = intval($_POST['order_id']);
    $feedback = trim($_POST['feedback'] ?? '');
    
    // Verify buyer owns this order and status is delivered
    $check = $conn->query("SELECT status FROM orders WHERE id=$order_id AND buyer_id=".$_SESSION['user_id']);
    
    if($check && $row = $check->fetch_assoc()){
        if($row['status'] == 'delivered'){
            $stmt = $conn->prepare("UPDATE orders SET status='received', buyer_feedback=?, updated_at=NOW() WHERE id=?");
            $stmt->bind_param('si', $feedback, $order_id);
            if($stmt->execute()){
                $msg = "Order marked as received successfully!";
                
                // Log activity
                $activity = "Confirmed receipt of order #$order_id";
                $log = $conn->prepare("INSERT INTO activity_logs (user_id,user_name,user_role,action,module,description,ip_address) VALUES (?,?,?,?,?,?,?)");
                $log->bind_param('issssss', $_SESSION['user_id'], $_SESSION['name'], $_SESSION['role'], $activity, $module, $desc, $_SERVER['REMOTE_ADDR']);
                $module = "Orders";
                $desc = "Buyer confirmed receipt of order";
                $log->execute();
            }
        }
    }
}

// Get all orders with farmer info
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
        crops.photo AS crop_photo,
        users.name AS farmer_name,
        users.phone AS farmer_phone,
        users.address AS farmer_address
    FROM orders
    JOIN crops ON crops.id = orders.crop_id
    JOIN users ON users.id = crops.farmer_id
    WHERE orders.buyer_id = ".$_SESSION['user_id']."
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
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='shipped' THEN 1 ELSE 0 END) as in_transit,
        SUM(CASE WHEN status='delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN status='received' THEN 1 ELSE 0 END) as completed,
        SUM(total_price) as total_spent
    FROM orders
    WHERE buyer_id = ".$_SESSION['user_id']
)->fetch_assoc();

render_header('Track My Orders', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/buyer/'],
    ['label'=>'Browse Crops','href'=>$basePath.'/dashboard/buyer/browse.php'],
    ['label'=>'Track Orders','href'=>$basePath.'/dashboard/buyer/track_orders.php']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<h2>Order Tracking & Delivery Status</h2>

<div class="grid four" style="margin-bottom:20px;">
    <div class="card stat" style="background:#fff3cd;">
        <span class="value" style="color:#856404;"><?php echo $stats['pending']; ?></span>
        <span>Processing</span>
    </div>
    <div class="card stat" style="background:#d1ecf1;">
        <span class="value" style="color:#0c5460;"><?php echo $stats['in_transit']; ?></span>
        <span>In Transit</span>
    </div>
    <div class="card stat" style="background:#cce5ff;">
        <span class="value" style="color:#004085;"><?php echo $stats['delivered']; ?></span>
        <span>Awaiting Confirmation</span>
    </div>
    <div class="card stat" style="background:#d4edda;">
        <span class="value" style="color:#155724;"><?php echo $stats['completed']; ?></span>
        <span>Completed</span>
    </div>
</div>

<div class="card">
    <div class="flex between" style="margin-bottom:16px;">
        <h3>All My Orders</h3>
        <div>
            <strong>Total Spent: $<?php echo number_format($stats['total_spent'], 2); ?></strong>
        </div>
    </div>
    
    <table class="table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Crop</th>
                <th>Farmer</th>
                <th>Qty</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Tracking</th>
                <th>Ordered</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($order = $orders->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?php echo $order['id']; ?></strong></td>
                <td><?php echo e($order['crop_name']); ?></td>
                <td>
                    <?php echo e($order['farmer_name']); ?>
                    <?php if($order['farmer_phone']): ?>
                        <br><small style="color:#666;"><?php echo e($order['farmer_phone']); ?></small>
                    <?php endif; ?>
                </td>
                <td><?php echo $order['quantity']; ?> units</td>
                <td><strong>$<?php echo number_format($order['total_price'], 2); ?></strong></td>
                <td>
                    <?php
                    $progress_width = [
                        'pending' => '25%',
                        'shipped' => '50%',
                        'delivered' => '75%',
                        'received' => '100%'
                    ];
                    $progress_color = [
                        'pending' => '#ffc107',
                        'shipped' => '#17a2b8',
                        'delivered' => '#007bff',
                        'received' => '#28a745'
                    ];
                    ?>
                    <div style="margin-bottom:4px;">
                        <div style="background:#e9ecef;border-radius:10px;height:8px;width:120px;">
                            <div style="background:<?php echo $progress_color[$order['status']]; ?>;height:8px;width:<?php echo $progress_width[$order['status']]; ?>;border-radius:10px;"></div>
                        </div>
                    </div>
                    <?php
                    $status_icons = [
                        'pending' => 'Processing',
                        'shipped' => 'In Transit',
                        'delivered' => 'Delivered',
                        'received' => 'Received'
                    ];
                    ?>
                    <small><strong><?php echo $status_icons[$order['status']] ?? $order['status']; ?></strong></small>
                </td>
                <td>
                    <?php if($order['tracking_note']): ?>
                        <small style="color:#666;"><?php echo e($order['tracking_note']); ?></small>
                    <?php else: ?>
                        <small style="color:#999;">No tracking info</small>
                    <?php endif; ?>
                </td>
                <td><small><?php echo date('M d, Y', strtotime($order['created_at'])); ?></small></td>
                <td>
                    <?php if($order['status'] == 'delivered'): ?>
                        <button class="btn" onclick="showConfirmModal(<?php echo $order['id']; ?>, '<?php echo e($order['crop_name']); ?>')">
                            Confirm Received
                        </button>
                    <?php elseif($order['status'] == 'received'): ?>
                        <span style="color:#27ae60;font-weight:bold;">Complete</span>
                    <?php else: ?>
                        <span style="color:#666;font-size:13px;">In progress...</span>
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

<!-- Confirm Received Modal -->
<div id="confirmModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:1000;padding:20px;">
    <div style="max-width:500px;margin:100px auto;background:white;padding:24px;border-radius:8px;">
        <h3>Confirm Order Received</h3>
        <form method="POST">
            <input type="hidden" name="order_id" id="confirm_order_id">
            
            <p id="confirmMessage"></p>
            
            <label>Feedback (Optional)</label>
            <textarea name="feedback" rows="3" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;margin-bottom:12px;" placeholder="How was the product quality? Any issues with delivery?"></textarea>
            
            <div style="display:flex;gap:10px;">
                <button type="submit" name="confirm_received" class="btn">Confirm Received</button>
                <button type="button" class="btn secondary" onclick="closeConfirmModal()">Cancel</button>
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
function showConfirmModal(orderId, cropName) {
    document.getElementById('confirm_order_id').value = orderId;
    document.getElementById('confirmMessage').innerHTML = `<strong>Order #${orderId}</strong> - ${cropName}<br>Please confirm that you have received this order in good condition.`;
    document.getElementById('confirmModal').style.display = 'block';
}

function closeConfirmModal() {
    document.getElementById('confirmModal').style.display = 'none';
}

function showOrderDetails(order) {
    const statusTimeline = {
        'pending': ['[✓] Order Placed', '[ ] Shipped', '[ ] Delivered', '[ ] Received'],
        'shipped': ['[✓] Order Placed', '[✓] Shipped', '[ ] Delivered', '[ ] Received'],
        'delivered': ['[✓] Order Placed', '[✓] Shipped', '[✓] Delivered', '[ ] Received'],
        'received': ['[✓] Order Placed', '[✓] Shipped', '[✓] Delivered', '[✓] Received']
    };
    
    const timeline = statusTimeline[order.status] || [];
    const timelineHtml = timeline.map(step => `<div style="padding:4px 0;">${step}</div>`).join('');
    
    const html = `
        <div style="background:#f8f9fa;padding:12px;border-radius:6px;margin-bottom:16px;">
            <h4 style="margin:0 0 8px 0;">Order Timeline</h4>
            ${timelineHtml}
        </div>
        
        <table style="width:100%;border-collapse:collapse;">
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Order ID:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">#${order.id}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Crop:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.crop_name}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Quantity:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.quantity} units</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Unit Price:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">$${parseFloat(order.unit_price).toFixed(2)}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Total Amount:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;"><strong>$${parseFloat(order.total_price).toFixed(2)}</strong></td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Farmer:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.farmer_name}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Farmer Phone:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.farmer_phone || 'N/A'}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Farmer Address:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.farmer_address || 'N/A'}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Order Date:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.created_at}</td></tr>
            ${order.tracking_note ? `<tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Tracking Info:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.tracking_note}</td></tr>` : ''}
            ${order.buyer_feedback ? `<tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Your Feedback:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.buyer_feedback}</td></tr>` : ''}
        </table>
    `;
    document.getElementById('orderDetailsContent').innerHTML = html;
    document.getElementById('detailsModal').style.display = 'block';
}
</script>

<?php render_footer(); ?>
