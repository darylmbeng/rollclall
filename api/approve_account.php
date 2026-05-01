<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$userId = $_POST['user_id'] ?? 0;
$action = $_POST['action'] ?? ''; // 'approve' or 'reject'
$rejectionReason = $_POST['rejection_reason'] ?? '';

if (!$userId || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$conn->begin_transaction();

try {
    if ($action === 'approve') {
        // Approve user
        $stmt = $conn->prepare("
            UPDATE users 
            SET status = 'active', 
                approved_by = ?, 
                approved_at = NOW() 
            WHERE id = ?
        ");
        $stmt->bind_param("ii", $_SESSION['user']['id'], $userId);
        $stmt->execute();
        $stmt->close();
        
        // Approve associated school
        $stmt = $conn->prepare("
            UPDATE schools 
            SET status = 'active' 
            WHERE id = (SELECT school_id FROM users WHERE id = ?)
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();
        
        $message = 'Account approved successfully';
    } else {
        // Reject user
        $stmt = $conn->prepare("
            UPDATE users 
            SET status = 'rejected', 
                rejection_reason = ?,
                approved_by = ?, 
                approved_at = NOW() 
            WHERE id = ?
        ");
        $stmt->bind_param("sii", $rejectionReason, $_SESSION['user']['id'], $userId);
        $stmt->execute();
        $stmt->close();
        
        // Reject associated school
        $stmt = $conn->prepare("
            UPDATE schools 
            SET status = 'rejected' 
            WHERE id = (SELECT school_id FROM users WHERE id = ?)
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();
        
        $message = 'Account rejected';
    }
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => $message]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
