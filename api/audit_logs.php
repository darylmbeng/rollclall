<?php
session_start();
require_once '../config/database.php';
require_once '../includes/audit_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$limit = $_GET['limit'] ?? 50;
$logs = getAuditLogs($conn, $limit);

echo json_encode(['success' => true, 'logs' => $logs]);
$conn->close();
?>
