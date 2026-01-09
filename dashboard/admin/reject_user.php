<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

// Validate id parameter
if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
	header("Location: {$basePath}/dashboard/admin/pending_users.php?error=missing_id");
	exit();
}
$id = intval($_GET['id']);

// Ensure user exists before proceeding
$user_stmt = $conn->prepare("SELECT name, email, role FROM users WHERE id=?");
$user_stmt->bind_param("i", $id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
if(!$user){
	header("Location: {$basePath}/dashboard/admin/pending_users.php?error=user_not_found");
	exit();
}

// Transaction: update status + insert notification
$conn->begin_transaction();
$ok = true;

$stmt = $conn->prepare("UPDATE users SET status='rejected' WHERE id=?");
$stmt->bind_param("i", $id);
$ok = $ok && $stmt->execute();

$note = $conn->prepare("INSERT INTO notifications (user_id,message,type) VALUES (?,?, 'approval')");
$msg = 'Your account has been rejected';
$note->bind_param("is", $id, $msg);
$ok = $ok && $note->execute();

if($ok){
	$conn->commit();
	// Log activity
	log_activity('User Rejected', 'User Management', "Rejected user: {$user['name']} ({$user['email']}) - Role: {$user['role']}");
	header("Location: {$basePath}/dashboard/admin/pending_users.php?status=rejected");
	exit();
} else {
	$conn->rollback();
	header("Location: {$basePath}/dashboard/admin/pending_users.php?error=db_error");
	exit();
}
?>