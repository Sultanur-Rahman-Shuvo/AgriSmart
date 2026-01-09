<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

$filter_role = $_GET['role'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = intval($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where = "1=1";
if($filter_role) $where .= " AND role = '" . $conn->real_escape_string($filter_role) . "'";
if($filter_status) $where .= " AND status = '" . $conn->real_escape_string($filter_status) . "'";
if($search) $where .= " AND (name LIKE '%" . $conn->real_escape_string($search) . "%' OR email LIKE '%" . $conn->real_escape_string($search) . "%')";

// Get total count
$count_result = $conn->query("SELECT COUNT(*) as total FROM users WHERE $where");
$total = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get users
$users = $conn->query("SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");

render_header('All Users', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/admin/'],
    ['label'=>'Approvals','href'=>$basePath.'/dashboard/admin/pending_users.php'],
    ['label'=>'Activity Logs','href'=>$basePath.'/dashboard/admin/activity_logs.php'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/admin/profile.php']
]);
?>

<div class="card" style="margin-bottom:16px;">
    <h3>User Management</h3>
    <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px;">
        <input type="text" name="search" placeholder="Search by name or email" value="<?php echo e($search); ?>" style="padding:8px;border:1px solid #d7e3dc;border-radius:4px;">
        
        <select name="role" style="padding:8px;border:1px solid #d7e3dc;border-radius:4px;">
            <option value="">All Roles</option>
            <option value="admin" <?php echo $filter_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
            <option value="farmer" <?php echo $filter_role === 'farmer' ? 'selected' : ''; ?>>Farmer</option>
            <option value="expert" <?php echo $filter_role === 'expert' ? 'selected' : ''; ?>>Expert</option>
            <option value="buyer" <?php echo $filter_role === 'buyer' ? 'selected' : ''; ?>>Buyer</option>
        </select>
        
        <select name="status" style="padding:8px;border:1px solid #d7e3dc;border-radius:4px;">
            <option value="">All Statuses</option>
            <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approved</option>
            <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
        </select>
        
        <button type="submit" class="btn">Search</button>
        <a href="all_users.php" class="btn secondary">Clear</a>
    </form>
</div>

<div class="card">
    <p style="color:#5f6b63;margin:0 0 12px 0;">Total Users: <strong><?php echo $total; ?></strong></p>
    <table class="table">
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Action</th>
        </tr>
        <?php while($user = $users->fetch_assoc()): ?>
        <tr>
            <td><?php echo e($user['name']); ?></td>
            <td style="font-size:12px;"><?php echo e($user['email']); ?></td>
            <td><span class="badge status approved"><?php echo ucfirst($user['role']); ?></span></td>
            <td><?php echo e($user['phone'] ?: 'N/A'); ?></td>
            <td><span class="badge status <?php echo e($user['status']); ?>"><?php echo ucfirst($user['status']); ?></span></td>
            <td style="font-size:12px;"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
            <td><a class="btn secondary" href="user_details.php?id=<?php echo $user['id']; ?>" style="padding:6px 12px;font-size:12px;">View Details</a></td>
        </tr>
        <?php endwhile; ?>
    </table>
    
    <?php if($total == 0): ?>
        <p style="text-align:center;color:#5f6b63;padding:20px;">No users found.</p>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if($total_pages > 1): ?>
<div style="margin-top:16px;text-align:center;">
    <?php if($page > 1): ?>
        <a href="all_users.php?page=<?php echo $page-1; ?>&role=<?php echo urlencode($filter_role); ?>&status=<?php echo urlencode($filter_status); ?>&search=<?php echo urlencode($search); ?>" class="btn secondary">Previous</a>
    <?php endif; ?>
    
    <span style="margin:0 10px;color:#5f6b63;">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
    
    <?php if($page < $total_pages): ?>
        <a href="all_users.php?page=<?php echo $page+1; ?>&role=<?php echo urlencode($filter_role); ?>&status=<?php echo urlencode($filter_status); ?>&search=<?php echo urlencode($search); ?>" class="btn secondary">Next</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php render_footer(); ?>
