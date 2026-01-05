<?php
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/functions.php";

$msg = "";
$error = false;

if(isset($_POST['register'])){

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $stmt = $conn->prepare("INSERT INTO users (name,email,password,role,phone,address,status) VALUES (?,?,?,?,?,?,'pending')");
    $stmt->bind_param("ssssss", $name, $email, $password, $role, $phone, $address);

    if($stmt->execute()){
        $msg = "Registration successful! Wait for admin approval.";
    } else{
        $msg = "Registration failed or email already exists.";
        $error = true;
    }

    $stmt->close();
}

render_header('Register');
?>

<div class="card" style="max-width:520px;margin:0 auto;">
    <h3>Create Account</h3>
    <?php if($msg): ?><div class="message <?php echo $error ? 'error' : ''; ?>"><?php echo e($msg); ?></div><?php endif; ?>
    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="name" placeholder="Full Name" required>

        <label>Email</label>
        <input type="email" name="email" placeholder="Email" required>

        <label>Phone</label>
        <input type="text" name="phone" placeholder="Phone (optional)">

        <label>Address</label>
        <input type="text" name="address" placeholder="Address (optional)">

        <label>Password</label>
        <input type="password" name="password" placeholder="Password" required>

        <label>Role</label>
        <select name="role" required>
            <option value="farmer">Farmer</option>
            <option value="buyer">Buyer</option>
            <option value="expert">Expert</option>
        </select>

        <button type="submit" name="register">Register</button>
    </form>
    <p>Already registered? <a href="login.php">Login</a></p>
</div>

<?php render_footer(); ?>
