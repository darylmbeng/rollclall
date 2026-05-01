<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'clear_all') {
        // Admin clears all notifications, regular users clear only their own
        if ($user_role === 'admin') {
            $conn->query("DELETE FROM notifications");
            echo json_encode(['success' => true, 'message' => 'All notifications cleared']);
        } else {
            $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'All your notifications cleared']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to clear notifications']);
            }
            $stmt->close();
        }
    } else {
        // Delete single notification
        $notifId = $_GET['id'] ?? 0;
        
        if ($notifId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
            exit;
        }
        
        // Admin can delete any notification, regular users can only delete their own
        if ($user_role === 'admin') {
            $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ?");
            $stmt->bind_param("i", $notifId);
        } else {
            $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $notifId, $user_id);
        }
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Notification deleted']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Notification not found or access denied']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete notification']);
        }
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
