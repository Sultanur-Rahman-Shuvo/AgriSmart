<?php
session_start();
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/config.php';

// Log logout activity
if(isset($_SESSION['user_id'])){
    log_activity('Logout', 'Authentication', "User logged out", $_SESSION['user_id'], $_SESSION['name'], $_SESSION['role']);
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-42000, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: {$basePath}/login.php");
exit();
?>
