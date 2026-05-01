<?php
// Simulate super admin session
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'super_admin';

header('Content-Type: application/json');
require_once 'config/database.php';

$action = $_GET['action'] ?? '';

if ($action === 'pending_admins') {
    $stmt = $conn->prepare("SELECT * FROM pending_school_admin_requests ORDER BY created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    $requests = [];
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
    $stmt->close();
    echo json_encode(['success' => true, 'admins' => $requests]);
}
?>
