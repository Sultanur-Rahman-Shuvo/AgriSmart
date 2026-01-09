<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

$search = $_GET['search'] ?? '';
$filter_expert = $_GET['expert'] ?? '';

// Build WHERE clause
$where = "1=1";
if($search) $where .= " AND (guides.title LIKE '%" . $conn->real_escape_string($search) . "%' OR guides.description LIKE '%" . $conn->real_escape_string($search) . "%')";
if($filter_expert) $where .= " AND guides.expert_id = " . intval($filter_expert);

// Get guides with expert name
$guides = $conn->query("SELECT guides.*, users.name AS expert_name FROM guides JOIN users ON users.id = guides.expert_id WHERE $where ORDER BY guides.created_at DESC");

// Get all experts for filter
$experts = $conn->query("SELECT DISTINCT users.id, users.name FROM guides JOIN users ON users.id = guides.expert_id ORDER BY users.name");

render_header('Expert Guides', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/'],
    ['label'=>'My Issues','href'=>$basePath.'/dashboard/farmer/issues.php'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/farmer/profile.php']
]);
?>

<div class="card" style="margin-bottom:16px;">
    <h3>Browse Expert Guides</h3>
    <p style="color:#5f6b63;margin-bottom:16px;">Learn from expert guides on farming practices, pest management, and more.</p>
    <form method="GET" style="display:grid;grid-template-columns:1fr 1fr auto auto;gap:12px;">
        <input type="text" name="search" placeholder="Search by title or description" value="<?php echo e($search); ?>" style="padding:8px;border:1px solid #d7e3dc;border-radius:4px;">
        
        <select name="expert" style="padding:8px;border:1px solid #d7e3dc;border-radius:4px;">
            <option value="">All Experts</option>
            <?php while($exp = $experts->fetch_assoc()): ?>
                <option value="<?php echo $exp['id']; ?>" <?php echo $filter_expert == $exp['id'] ? 'selected' : ''; ?>><?php echo e($exp['name']); ?></option>
            <?php endwhile; ?>
        </select>
        
        <button type="submit" class="btn">Search</button>
        <a href="guides.php" class="btn secondary">Clear</a>
    </form>
</div>

<div class="card">
    <?php 
    $guides = $conn->query("SELECT guides.*, users.name AS expert_name FROM guides JOIN users ON users.id = guides.expert_id WHERE $where ORDER BY guides.created_at DESC");
    if($guides->num_rows > 0): 
    ?>
    <table class="table">
        <tr>
            <th>Title</th>
            <th>Description</th>
            <th>Expert</th>
            <th>Uploaded</th>
            <th>File</th>
        </tr>
        <?php while($g = $guides->fetch_assoc()): ?>
            <tr>
                <td><strong><?php echo e($g['title']); ?></strong></td>
                <td style="max-width:300px;overflow:auto;"><?php echo e($g['description']); ?></td>
                <td><?php echo e($g['expert_name']); ?></td>
                <td style="font-size:12px;"><?php echo date('M d, Y', strtotime($g['created_at'])); ?></td>
                <td>
                    <?php if($g['file_path']): ?>
                        <a href="<?php echo $basePath; ?>/uploads/<?php echo e($g['file_path']); ?>" target="_blank" class="btn secondary" style="padding:6px 12px;font-size:12px;">Download</a>
                    <?php else: ?>
                        <span style="color:#5f6b63;font-size:12px;">No file</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
        <p style="text-align:center;color:#5f6b63;padding:20px;">No guides available yet. Check back later!</p>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
