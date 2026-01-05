<?php
session_start();
require_once __DIR__ . '/functions.php';

if(!isset($_SESSION['user_id'])){
    header("Location: {$basePath}/login.php");
    exit();
}

// role guard function (accepts string or array)
function require_role($role){
    global $basePath;
    $roles = is_array($role) ? $role : [$role];
    if(!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles, true)){
        header("Location: {$basePath}/index.php");
        exit();
    }
}
?>