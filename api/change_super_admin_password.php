<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

// Check if user is authenticated and is super_admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user']['id'];
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    
    // Validate passwords
    if (empty($currentPassword)) {
        echo json_encode(['success' => false, 'message' => 'Current password is required']);
        exit;
    }
    
    if (empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'New password is required']);
        exit;
    }
    
    if (strlen($newPassword) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }
    
    // Verify current password
    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ? AND role = 'super_admin'");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if (!password_verify($currentPassword, $row['password_hash'])) {
            echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
            $stmt->close();
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        $stmt->close();
        exit;
    }
    $stmt->close();
    
    // Hash the new password
    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update password in database
    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'super_admin'");
    $stmt->bind_param("si", $passwordHash, $userId);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to change password']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

$conn->close();
?>
