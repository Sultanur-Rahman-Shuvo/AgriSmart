<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('admin');

$id = intval($_GET['id']);

$stmt = $conn->prepare("UPDATE users SET status='approved' WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

$note = $conn->prepare("INSERT INTO notifications (user_id,message,type) VALUES (?,?, 'approval')");
$msg = 'Your account has been approved';
$note->bind_param("is", $id, $msg);
$note->execute();

header("Location: {$basePath}/dashboard/admin/pending_users.php");
exit();
?>