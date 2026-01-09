<?php
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/functions.php";
session_start();

if(isset($_SESSION['user_id'])){
    redirect_by_role($_SESSION['role']);
}

$msg = "";
$error = false;

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id,name,password,role,status FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $stmt->store_result();

    if($stmt->num_rows == 1){

        $stmt->bind_result($id,$name,$hashed,$role,$status);
        $stmt->fetch();

        if($status === "pending"){
            $msg = "Account awaiting admin approval.";
            $error = true;
        }
        elseif($status === "rejected"){
            $msg = "Account rejected by admin.";
            $error = true;
        }
        elseif(password_verify($password,$hashed)){

            $_SESSION['user_id'] = $id;
            $_SESSION['name'] = $name;
            $_SESSION['role'] = $role;

            // Log activity
            log_activity('Login', 'Authentication', "User {$name} ({$role}) logged in", $id, $name, $role);

            redirect_by_role($role);
        }
        else{
            $msg = "Invalid password.";
            $error = true;
            // Log failed login attempt
            log_activity('Failed Login', 'Authentication', "Failed login attempt for email: {$email}");
        }
    } else{
        $msg = "Account not found.";
        $error = true;
    }
}

render_header('Login');
?>

<div class="card" style="max-width:480px;margin:0 auto;">
    <h3>Login</h3>

    <!-- University Project Demo Credentials -->
    <div class="message"
        style="background:#e8f4ef;border:1px solid var(--leaf-green);color:var(--text);margin-bottom:16px;">
        <strong>Demo Credentials (University Project)</strong><br>
        <small>
            <strong>Admin:</strong> admin@agrismart.com / <strong>admin</strong><br>
            <strong>Farmer:</strong> farmer@agrismart.com / <strong>123</strong><br>
            <strong>Expert:</strong> expert@agrismart.com / <strong>123</strong><br>
            <strong>Buyer:</strong> buyer@agrismart.com / <strong>123</strong>
        </small>
    </div>

    <?php if($msg): ?><div class="message <?php echo $error ? 'error' : ''; ?>"><?php echo e($msg); ?></div>
    <?php endif; ?>
    <form method="POST">
        <label>Email</label>
        <input type="email" name="email" placeholder="Email" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Password" required>

        <button type="submit" name="login">Login</button>
    </form>
    <p>New user? <a href="register.php">Register here</a></p>
</div>

<?php render_footer(); ?>