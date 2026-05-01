<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $photoPath = $_POST['photo_path'] ?? '';
    
    if (!empty($photoPath)) {
        $_SESSION['user']['photo_path'] = $photoPath;
        echo json_encode(['success' => true, 'message' => 'Photo updated in session']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid photo path']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
