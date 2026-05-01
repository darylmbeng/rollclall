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
    $action = $_POST['action'] ?? '';

    if ($action === 'list') {
        // List all codes
        $stmt = $conn->prepare("
            SELECT id, code, is_used, used_by, used_at, created_at 
            FROM super_admin_codes 
            ORDER BY created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $codes = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Get user names for used codes
        foreach ($codes as &$code) {
            if ($code['used_by']) {
                $userStmt = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
                $userStmt->bind_param("i", $code['used_by']);
                $userStmt->execute();
                $userResult = $userStmt->get_result();
                $user = $userResult->fetch_assoc();
                $code['used_by_name'] = $user ? $user['first_name'] . ' ' . $user['last_name'] : 'Unknown';
                $code['used_by_email'] = $user ? $user['email'] : '';
                $userStmt->close();
            }
        }

        echo json_encode([
            'success' => true,
            'codes' => $codes
        ]);

    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
