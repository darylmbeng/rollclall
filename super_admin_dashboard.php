<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Force no caching of the dashboard HTML
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'super_admin') {
    header('Location: auth.php');
    exit();
}

// Include the view
include 'views/super-admin-dashboard.php';
?>
