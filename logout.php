<?php
session_start();
require_once __DIR__ . '/includes/functions.php';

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
