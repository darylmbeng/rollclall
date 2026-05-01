<?php
/**
 * api/msg_action.php
 * ─────────────────────────────────────────────────────────────
 * Handles editing and deleting messages.
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$me     = (int)$_SESSION['user_id'];
$action = $_POST['action']  ?? '';
$msg_id = (int)($_POST['msg_id'] ?? 0);

if ($msg_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid message ID.']);
    exit;
}

// ── Check if message exists and belongs to me ─────────────────
$res = $conn->query("SELECT sender_id, msg_type FROM messages WHERE id = $msg_id LIMIT 1");
$msg = $res ? $res->fetch_assoc() : null;

if (!$msg) {
    echo json_encode(['success' => false, 'error' => 'Message not found.']);
    exit;
}

if ((int)$msg['sender_id'] !== $me) {
    echo json_encode(['success' => false, 'error' => 'Permission denied. Only the sender can modify messages.']);
    exit;
}

// ── Perform Action ──────────────────────────────────────────
if ($action === 'delete') {
    // Soft delete
    $upd = $conn->prepare("UPDATE messages SET is_deleted = 1 WHERE id = ?");
    $upd->bind_param('i', $msg_id);
    if ($upd->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Deletion failed.']);
    }

} elseif ($action === 'edit') {
    $new_text = trim($_POST['message'] ?? '');
    
    if ($msg['msg_type'] !== 'text') {
        echo json_encode(['success' => false, 'error' => 'Only text messages can be edited.']);
        exit;
    }

    if ($new_text === '') {
        echo json_encode(['success' => false, 'error' => 'Message content cannot be empty.']);
        exit;
    }

    $upd = $conn->prepare("UPDATE messages SET message = ?, is_edited = 1 WHERE id = ?");
    $upd->bind_param('si', $new_text, $msg_id);
    if ($upd->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Edit failed.']);
    }

} else {
    echo json_encode(['success' => false, 'error' => 'Unknown action.']);
}
