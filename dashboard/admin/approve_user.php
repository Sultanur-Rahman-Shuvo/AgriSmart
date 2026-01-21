<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

$id = intval($_GET['id']);

// Get user details before approval
$user_stmt = $conn->prepare("SELECT name, email, role, nid_number, profile_photo FROM users WHERE id=?");
$user_stmt->bind_param("i", $id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("UPDATE users SET status='approved' WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

$note = $conn->prepare("INSERT INTO notifications (user_id,message,type) VALUES (?,?, 'approval')");
$msg = 'Your account has been approved';
$note->bind_param("is", $id, $msg);
$note->execute();

// Log activity with NID verification
log_activity('User Approved', 'User Management', "Approved user: {$user['name']} ({$user['email']}) - Role: {$user['role']} - NID: {$user['nid_number']} - Photo verified");

header("Location: {$basePath}/dashboard/admin/pending_users.php");
exit();
?>