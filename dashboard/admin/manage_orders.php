<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

$msg = "";

// Handle admin intervention (cancel orders, etc.)
if(isset($_POST['cancel_order'])){
    $order_id = intval($_POST['order_id']);
    $reason = trim($_POST['cancel_reason']);
    
    $stmt = $conn->prepare("UPDATE orders SET status='cancelled', tracking_note=? WHERE id=?");
    $stmt->bind_param('si', $reason, $order_id);
    if($stmt->execute()){
        $msg = "Order cancelled successfully.";
        
        // Log activity
        $activity = "Admin cancelled order #$order_id";
        $log = $conn->prepare("INSERT INTO activity_logs (user_id,user_name,user_role,action,module,description,ip_address) VALUES (?,?,?,?,?,?,?)");
        $log->bind_param('issssss', $_SESSION['user_id'], $_SESSION['name'], $_SESSION['role'], $activity, "Orders", $reason, $_SERVER['REMOTE_ADDR']);
        $log->execute();
    }
}

// Filter
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$where = [];
if($filter != 'all') $where[] = "orders.status = '".mysqli_real_escape_string($conn, $filter)."'";
if($search) {
    $s = mysqli_real_escape_string($conn, $search);
    $where[] = "(crops.name LIKE '%$s%' OR users.name LIKE '%$s%' OR buyers.name LIKE '%$s%' OR orders.id LIKE '%$s%')";
}
$where_clause = $where ? 'WHERE '.implode(' AND ', $where) : '';

// Get all orders with full details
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
        users.name AS farmer_name,
        users.phone AS farmer_phone,
        buyers.name AS buyer_name,
        buyers.phone AS buyer_phone,
        buyers.address AS buyer_address
    FROM orders
    JOIN crops ON crops.id = orders.crop_id
    JOIN users ON users.id = crops.farmer_id
    JOIN users AS buyers ON buyers.id = orders.buyer_id
    $where_clause
    ORDER BY 
        CASE orders.status
            WHEN 'pending' THEN 1
            WHEN 'shipped' THEN 2
            WHEN 'delivered' THEN 3
            WHEN 'received' THEN 4
            WHEN 'cancelled' THEN 5
        END,
        orders.created_at DESC
");

// Statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='shipped' THEN 1 ELSE 0 END) as shipped,
        SUM(CASE WHEN status='delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN status='received' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN status='received' THEN total_price ELSE 0 END) as total_revenue
    FROM orders
")->fetch_assoc();

render_header('Order Management', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/admin/'],
    ['label'=>'Users','href'=>$basePath.'/dashboard/admin/all_users.php'],
    ['label'=>'Orders','href'=>$basePath.'/dashboard/admin/manage_orders.php']
]);
?>

<?php if($msg): ?><div class="message"><?php echo e($msg); ?></div><?php endif; ?>

<h2>Order Tracking & Management System</h2>

<div class="grid five" style="margin-bottom:20px;">
    <div class="card stat">
        <span class="value"><?php echo $stats['total']; ?></span>
        <span>Total Orders</span>
    </div>
    <div class="card stat" style="background:#fff3cd;">
        <span class="value" style="color:#856404;"><?php echo $stats['pending']; ?></span>
        <span>Pending</span>
    </div>
    <div class="card stat" style="background:#d1ecf1;">
        <span class="value" style="color:#0c5460;"><?php echo $stats['shipped']; ?></span>
        <span>In Transit</span>
    </div>
    <div class="card stat" style="background:#d4edda;">
        <span class="value" style="color:#155724;"><?php echo $stats['completed']; ?></span>
        <span>Completed</span>
    </div>
    <div class="card stat" style="background:#e2e3e5;">
        <span class="value" style="color:#383d41;"><?php echo $stats['cancelled']; ?></span>
        <span>Cancelled</span>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <div style="background:#f8f9fa;padding:16px;border-radius:6px;">
        <strong>Total Revenue (Completed Orders): </strong>
        <span style="font-size:24px;color:#28a745;">$<?php echo number_format($stats['total_revenue'], 2); ?></span>
    </div>
</div>

<div class="card">
    <div class="flex between" style="margin-bottom:16px;">
        <h3>All Orders</h3>
        <form method="GET" style="display:flex;gap:10px;">
            <select name="filter" style="padding:6px 12px;border:1px solid #ddd;border-radius:4px;">
                <option value="all" <?php echo $filter=='all'?'selected':''; ?>>All Status</option>
                <option value="pending" <?php echo $filter=='pending'?'selected':''; ?>>Pending</option>
                <option value="shipped" <?php echo $filter=='shipped'?'selected':''; ?>>Shipped</option>
                <option value="delivered" <?php echo $filter=='delivered'?'selected':''; ?>>Delivered</option>
                <option value="received" <?php echo $filter=='received'?'selected':''; ?>>Completed</option>
                <option value="cancelled" <?php echo $filter=='cancelled'?'selected':''; ?>>Cancelled</option>
            </select>
            <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Search orders..." style="padding:6px 12px;border:1px solid #ddd;border-radius:4px;width:200px;">
            <button type="submit" class="btn secondary">Filter</button>
            <?php if($filter!='all' || $search): ?>
                <a href="manage_orders.php" class="btn secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <table class="table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Crop</th>
                <th>Farmer</th>
                <th>Buyer</th>
                <th>Qty</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Created</th>
                <th>Updated</th>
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
                        <br><small><?php echo e($order['farmer_phone']); ?></small>
                    <?php endif; ?>
                </td>
                <td>
                    <?php echo e($order['buyer_name']); ?>
                    <?php if($order['buyer_phone']): ?>
                        <br><small><?php echo e($order['buyer_phone']); ?></small>
                    <?php endif; ?>
                </td>
                <td><?php echo $order['quantity']; ?></td>
                <td><strong>$<?php echo number_format($order['total_price'], 2); ?></strong></td>
                <td>
                    <?php
                    $badge_styles = [
                        'pending' => 'background:#fff3cd;color:#856404;',
                        'shipped' => 'background:#d1ecf1;color:#0c5460;',
                        'delivered' => 'background:#cce5ff;color:#004085;',
                        'received' => 'background:#d4edda;color:#155724;',
                        'cancelled' => 'background:#f8d7da;color:#721c24;'
                    ];
                    $status_labels = [
                        'pending' => 'Pending',
                        'shipped' => 'Shipped',
                        'delivered' => 'Delivered',
                        'received' => 'Completed',
                        'cancelled' => 'Cancelled'
                    ];
                    ?>
                    <span class="badge" style="<?php echo $badge_styles[$order['status']] ?? ''; ?>">
                        <?php echo $status_labels[$order['status']] ?? ucfirst($order['status']); ?>
                    </span>
                </td>
                <td><small><?php echo date('M d, Y', strtotime($order['created_at'])); ?></small></td>
                <td><small><?php echo isset($order['updated_at']) && $order['updated_at'] ? date('M d, Y', strtotime($order['updated_at'])) : 'N/A'; ?></small></td>
                <td>
                    <button class="btn secondary" onclick="showOrderDetails(<?php echo htmlspecialchars(json_encode($order)); ?>)">
                        View Details
                    </button>
                    <?php if($order['status'] != 'cancelled' && $order['status'] != 'received'): ?>
                        <button class="btn" style="background:#dc3545;margin-top:4px;" onclick="showCancelModal(<?php echo $order['id']; ?>, '<?php echo e($order['crop_name']); ?>')">
                            Cancel Order
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Cancel Order Modal -->
<div id="cancelModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:1000;padding:20px;">
    <div style="max-width:500px;margin:100px auto;background:white;padding:24px;border-radius:8px;">
        <h3 style="color:#dc3545;">Cancel Order</h3>
        <form method="POST">
            <input type="hidden" name="order_id" id="cancel_order_id">
            
            <p id="cancelMessage"></p>
            
            <label>Cancellation Reason <span style="color:red;">*</span></label>
            <textarea name="cancel_reason" required rows="3" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;margin-bottom:12px;" placeholder="Explain why this order is being cancelled..."></textarea>
            
            <div style="display:flex;gap:10px;">
                <button type="submit" name="cancel_order" class="btn" style="background:#dc3545;">Confirm Cancellation</button>
                <button type="button" class="btn secondary" onclick="closeCancelModal()">Go Back</button>
            </div>
        </form>
    </div>
</div>

<!-- Order Details Modal -->
<div id="detailsModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:1000;padding:20px;">
    <div style="max-width:700px;margin:50px auto;background:white;padding:24px;border-radius:8px;max-height:80vh;overflow-y:auto;">
        <h3>Complete Order Details</h3>
        <div id="orderDetailsContent"></div>
        <button type="button" class="btn" onclick="document.getElementById('detailsModal').style.display='none'">Close</button>
    </div>
</div>

<script>
function showCancelModal(orderId, cropName) {
    document.getElementById('cancel_order_id').value = orderId;
    document.getElementById('cancelMessage').innerHTML = `<strong>Order #${orderId}</strong> - ${cropName}<br><span style="color:#dc3545;">This action will cancel the order. Please provide a reason.</span>`;
    document.getElementById('cancelModal').style.display = 'block';
}

function closeCancelModal() {
    document.getElementById('cancelModal').style.display = 'none';
}

function showOrderDetails(order) {
    const statusTimeline = {
        'pending': ['[✓] Order Placed', '[ ] Shipped', '[ ] Delivered', '[ ] Received'],
        'shipped': ['[✓] Order Placed', '[✓] Shipped', '[ ] Delivered', '[ ] Received'],
        'delivered': ['[✓] Order Placed', '[✓] Shipped', '[✓] Delivered', '[ ] Received'],
        'received': ['[✓] Order Placed', '[✓] Shipped', '[✓] Delivered', '[✓] Received'],
        'cancelled': ['[✓] Order Placed', '[✗] Cancelled']
    };
    
    const timeline = statusTimeline[order.status] || [];
    const timelineHtml = timeline.map(step => `<div style="padding:4px 0;">${step}</div>`).join('');
    
    const html = `
        <div style="background:#f8f9fa;padding:12px;border-radius:6px;margin-bottom:16px;">
            <h4 style="margin:0 0 8px 0;">Order Timeline</h4>
            ${timelineHtml}
        </div>
        
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
            <div style="background:#e7f3ff;padding:12px;border-radius:6px;">
                <h4 style="margin:0 0 8px 0;">Farmer Details</h4>
                <div><strong>Name:</strong> ${order.farmer_name}</div>
                <div><strong>Phone:</strong> ${order.farmer_phone || 'N/A'}</div>
            </div>
            <div style="background:#fff3e0;padding:12px;border-radius:6px;">
                <h4 style="margin:0 0 8px 0;">Buyer Details</h4>
                <div><strong>Name:</strong> ${order.buyer_name}</div>
                <div><strong>Phone:</strong> ${order.buyer_phone || 'N/A'}</div>
                <div><strong>Address:</strong> ${order.buyer_address || 'N/A'}</div>
            </div>
        </div>
        
        <table style="width:100%;border-collapse:collapse;">
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Order ID:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">#${order.id}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Crop:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.crop_name}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Quantity:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.quantity} units</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Unit Price:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">$${parseFloat(order.unit_price).toFixed(2)}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Total Amount:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;"><strong style="font-size:18px;color:#28a745;">$${parseFloat(order.total_price).toFixed(2)}</strong></td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Status:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.status}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Order Created:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.created_at}</td></tr>
            <tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Last Updated:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.updated_at || 'N/A'}</td></tr>
            ${order.tracking_note ? `<tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Tracking Info:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.tracking_note}</td></tr>` : ''}
            ${order.buyer_feedback ? `<tr><td style="padding:8px;border-bottom:1px solid #eee;"><strong>Buyer Feedback:</strong></td><td style="padding:8px;border-bottom:1px solid #eee;">${order.buyer_feedback}</td></tr>` : ''}
        </table>
    `;
    document.getElementById('orderDetailsContent').innerHTML = html;
    document.getElementById('detailsModal').style.display = 'block';
}
</script>

<?php render_footer(); ?>
