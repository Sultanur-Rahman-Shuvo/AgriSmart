<?php
$basePath = "/Agriculture%20&%20Smart%20Farming%20Management%20System";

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

function render_header($title, $navLinks = []){
    global $basePath;
    if(session_status() === PHP_SESSION_NONE){ session_start(); }
    ?>
<!DOCTYPE html>
<html>

<head>
    <title><?php echo e($title); ?></title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>/css/style.css">
    <script src="<?php echo $basePath; ?>/js/main.js" defer></script>
</head>

<body>
    <div class="header">
        <div class="brand"><a style="color:white;text-decoration:none;" href="<?php echo $basePath; ?>">AgriSmart</a>
        </div>
        <div class="nav-links">
            <?php foreach($navLinks as $link): ?>
            <a style="color:white;" href="<?php echo $link['href']; ?>"><?php echo e($link['label']); ?></a>
            <?php endforeach; ?>
            <?php if(isset($_SESSION['role'])): ?>
            <span class="badge status approved"><?php echo e(ucfirst($_SESSION['role'])); ?></span>
            <a style="color:white;" href="<?php echo $basePath; ?>/logout.php">Logout</a>
            <?php else: ?>
            <a style="color:white;" href="<?php echo $basePath; ?>/login.php">Login</a>
            <a style="color:white;" href="<?php echo $basePath; ?>/register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="container">
        <?php if($title): ?><h2><?php echo e($title); ?></h2><?php endif; ?>
        <?php
}

function render_footer(){
    ?>
    </div>
</body>

</html>
<?php
}
?>