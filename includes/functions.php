<?php
$basePath = "/Agriculture%20&%20Smart%20Farming%20Management%20System";
$renderMinimalLayout = false;

function e($str){
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function log_activity($action, $module, $description = null, $user_id = null, $user_name = null, $user_role = null){
    global $conn;
    
    if(!$user_id && isset($_SESSION['user_id'])){
        $user_id = $_SESSION['user_id'];
    }
    if(!$user_name && isset($_SESSION['name'])){
        $user_name = $_SESSION['name'];
    }
    if(!$user_role && isset($_SESSION['role'])){
        $user_role = $_SESSION['role'];
    }
    
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, user_name, user_role, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    // 7 parameters: i (user_id) + 6 strings
    $stmt->bind_param('issssss', $user_id, $user_name, $user_role, $action, $module, $description, $ip_address);
    $stmt->execute();
    $stmt->close();
}

function redirect_by_role($role){
    global $basePath;
    if($role === 'admin') header("Location: {$basePath}/dashboard/admin/");
    elseif($role === 'farmer') header("Location: {$basePath}/dashboard/farmer/");
    elseif($role === 'expert') header("Location: {$basePath}/dashboard/expert/");
    elseif($role === 'buyer') header("Location: {$basePath}/dashboard/buyer/");
    else header("Location: {$basePath}/index.php");
    exit();
}

function render_header($title, $navLinks = [], $includeChrome = true){
    global $basePath, $renderMinimalLayout;
    if(session_status() === PHP_SESSION_NONE){ session_start(); }
    
    $isLoggedIn = isset($_SESSION['role']);
    $renderMinimalLayout = !$includeChrome;
    ?>
<!DOCTYPE html>
<html>

<head>
    <title><?php echo e($title); ?> - AgriSmart</title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>/css/style.css">
    <script src="<?php echo $basePath; ?>/js/main.js" defer></script>
</head>

<body>
    <?php if($renderMinimalLayout): ?>
    <div class="container" style="max-width:1100px;margin:24px auto;">
        <?php if($title): ?><h2><?php echo e($title); ?></h2><?php endif; ?>
        <?php elseif($isLoggedIn): ?>
        <!-- Sidebar Layout for Logged In Users -->
        <div class="layout-wrapper">
            <aside class="sidebar">
                <div class="sidebar-header">
                    <a href="<?php echo $basePath; ?>/dashboard/<?php echo $_SESSION['role']; ?>/" class="sidebar-brand">
                        AgriSmart
                    </a>
                </div>

                <div class="sidebar-user">
                    <div class="user-name"><?php echo e($_SESSION['name']); ?></div>
                    <div class="user-role"><?php echo e(ucfirst($_SESSION['role'])); ?></div>
                </div>

                <nav class="sidebar-nav">
                    <?php foreach($navLinks as $link): ?>
                    <a href="<?php echo $link['href']; ?>"><?php echo e($link['label']); ?></a>
                    <?php endforeach; ?>
                </nav>

                <div class="sidebar-footer">
                    <a href="<?php echo $basePath; ?>/logout.php">Logout</a>
                </div>
            </aside>

            <div class="main-content">
                <div class="top-bar">
                    <h2><?php echo e($title); ?></h2>
                </div>
                <div class="container">
                    <?php else: ?>
                    <!-- Top Header for Public Pages -->
                    <div class="header">
                        <div class="brand">
                            <a style="color:white;text-decoration:none;" href="<?php echo $basePath; ?>">AgriSmart</a>
                        </div>
                        <div class="nav-links">
                            <a style="color:white;" href="<?php echo $basePath; ?>/login.php">Login</a>
                            <a style="color:white;" href="<?php echo $basePath; ?>/register.php">Register</a>
                        </div>
                    </div>
                    <div class="container" style="max-width:1100px;margin:24px auto;">
                        <?php if($title): ?><h2><?php echo e($title); ?></h2><?php endif; ?>
                        <?php endif; ?>
                        <?php
}

function render_footer(){
    global $renderMinimalLayout;

    if($renderMinimalLayout){
        ?>
    </div>
</body>

</html>
<?php
        return;
    }

    if(isset($_SESSION['role'])){
        ?>
                </div>
            </div>
        </div>
        <?php } else { ?>
    </div>
    <?php } ?>
</body>

</html>
<?php
}
?>