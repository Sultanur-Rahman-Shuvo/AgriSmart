<?php
require_once __DIR__ . "/includes/config.php";

$msg = "";
$error = false;

// Check if nid_number column exists
$check = $conn->query("SHOW COLUMNS FROM users LIKE 'nid_number'");

if($check->num_rows === 0){
    // Column doesn't exist, add it
    $sql = "ALTER TABLE users ADD COLUMN nid_number VARCHAR(50) NULL AFTER address";
    
    if($conn->query($sql)){
        $msg = "✓ Successfully added nid_number column to users table!";
    } else {
        $msg = "✗ Error: " . $conn->error;
        $error = true;
    }
} else {
    $msg = "✓ nid_number column already exists in users table.";
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Setup - NID Column</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .container { max-width: 500px; margin: 0 auto; }
        .message { padding: 12px; border-radius: 4px; margin: 10px 0; }
        .message.success { background: #d4edda; color: #155724; }
        .message.error { background: #f8d7da; color: #721c24; }
        .btn { display: inline-block; padding: 10px 20px; background: #3f7c4a; color: white; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Database Setup</h2>
        <div class="message <?php echo $error ? 'error' : 'success'; ?>">
            <?php echo $msg; ?>
        </div>
        <p>The NID (National ID) column has been set up. Users must now provide:</p>
        <ul>
            <li>NID Number (5-50 alphanumeric characters)</li>
            <li>Profile Image (JPG, PNG, GIF - max 5MB)</li>
        </ul>
        <p>All registrations require admin approval before users can access the system.</p>
        <a href="register.php" class="btn">Register</a>
        <a href="login.php" class="btn">Login</a>
    </div>
</body>
</html>
