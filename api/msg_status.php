<?php
/**
 * api/msg_status.php — Lightweight endpoint for unread counts
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$me = (int)$_SESSION['user_id'];

// Detect if is_read exists (migration safety)
$has_read = false;
$cr = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages' AND COLUMN_NAME = 'is_read'");
if ($cr && $cr->num_rows > 0) {
    $has_read = true;
}

$unread_total = 0;
if ($has_read) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param('i', $me);
        $stmt->execute();
        $stmt->bind_result($unread_total);
        $stmt->fetch();
        $stmt->close();
    }
} else {
    // Fallback: if is_read doesn't exist, we don't have unread status tracking yet
    $unread_total = 0;
}

echo json_encode([
    'unread_total' => (int)$unread_total
]);
