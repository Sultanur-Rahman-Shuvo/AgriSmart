<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

$filter_role = $_GET['role'] ?? '';
$filter_module = $_GET['module'] ?? '';
$search = $_GET['search'] ?? '';
$page = intval($_GET['page'] ?? 1);
$limit = 50;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where = "1=1";
if($filter_role) $where .= " AND user_role = '" . $conn->real_escape_string($filter_role) . "'";
if($filter_module) $where .= " AND module = '" . $conn->real_escape_string($filter_module) . "'";
if($search) $where .= " AND (user_name LIKE '%" . $conn->real_escape_string($search) . "%' OR action LIKE '%" . $conn->real_escape_string($search) . "%' OR description LIKE '%" . $conn->real_escape_string($search) . "%')";

// Get total count
$count_result = $conn->query("SELECT COUNT(*) as total FROM activity_logs WHERE $where");
$total = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Get logs
$logs = $conn->query("SELECT * FROM activity_logs WHERE $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");

// Get unique modules for filter
$modules = $conn->query("SELECT DISTINCT module FROM activity_logs ORDER BY module");

render_header('Activity Logs', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/admin/'],
    ['label'=>'Approvals','href'=>$basePath.'/dashboard/admin/pending_users.php'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/admin/profile.php']
]);
?>

<div class="card" style="margin-bottom:16px;">
    <h3>Activity Monitoring</h3>
    <form method="GET"
        style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px;">
        <input type="text" name="search" placeholder="Search by user, action, or description"
            value="<?php echo e($search); ?>" style="padding:8px;border:1px solid #d7e3dc;border-radius:4px;">

        <select name="role" style="padding:8px;border:1px solid #d7e3dc;border-radius:4px;">
            <option value="">All Roles</option>
            <option value="admin" <?php echo $filter_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
            <option value="farmer" <?php echo $filter_role === 'farmer' ? 'selected' : ''; ?>>Farmer</option>
            <option value="expert" <?php echo $filter_role === 'expert' ? 'selected' : ''; ?>>Expert</option>
            <option value="buyer" <?php echo $filter_role === 'buyer' ? 'selected' : ''; ?>>Buyer</option>
        </select>

        <select name="module" style="padding:8px;border:1px solid #d7e3dc;border-radius:4px;">
            <option value="">All Modules</option>
            <?php while($m = $modules->fetch_assoc()): ?>
            <option value="<?php echo e($m['module']); ?>"
                <?php echo $filter_module === $m['module'] ? 'selected' : ''; ?>><?php echo e(ucfirst($m['module'])); ?>
            </option>
            <?php endwhile; ?>
        </select>

        <button type="submit" class="btn">Filter</button>
        <a href="activity_logs.php" class="btn secondary">Clear Filters</a>
    </form>
</div>

<div class="card">
    <p style="color:#5f6b63;margin:0 0 12px 0;">Total Activities: <strong><?php echo $total; ?></strong></p>
    <table class="table">
        <tr>
            <th>User</th>
            <th>Role</th>
            <th>Action</th>
            <th>Module</th>
            <th>Description</th>
            <th>IP Address</th>
            <th>Timestamp</th>
        </tr>
        <?php while($log = $logs->fetch_assoc()): ?>
        <tr>
            <td><?php echo e($log['user_name']); ?></td>
            <td><span class="badge status approved"><?php echo ucfirst($log['user_role']); ?></span></td>
            <td><strong><?php echo e($log['action']); ?></strong></td>
            <td><?php echo e(ucfirst($log['module'])); ?></td>
            <td style="max-width:250px;overflow:auto;font-size:12px;color:#5f6b63;">
                <?php echo e($log['description']); ?></td>
            <td style="font-size:12px;"><?php echo e($log['ip_address']); ?></td>
            <td style="font-size:12px;"><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <?php if($total == 0): ?>
    <p style="text-align:center;color:#5f6b63;padding:20px;">No activities found.</p>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if($total_pages > 1): ?>
<div style="margin-top:16px;text-align:center;">
    <?php if($page > 1): ?>
    <a href="activity_logs.php?page=<?php echo $page-1; ?>&role=<?php echo urlencode($filter_role); ?>&module=<?php echo urlencode($filter_module); ?>&search=<?php echo urlencode($search); ?>"
        class="btn secondary">Previous</a>
    <?php endif; ?>

    <span style="margin:0 10px;color:#5f6b63;">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>

    <?php if($page < $total_pages): ?>
    <a href="activity_logs.php?page=<?php echo $page+1; ?>&role=<?php echo urlencode($filter_role); ?>&module=<?php echo urlencode($filter_module); ?>&search=<?php echo urlencode($search); ?>"
        class="btn secondary">Next</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php render_footer(); ?>