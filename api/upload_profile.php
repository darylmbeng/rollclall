<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['user_id'] ?? null;
    
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'User ID is required']);
        exit;
    }
    
    if (!isset($_FILES['photo'])) {
        echo json_encode(['success' => false, 'message' => 'No photo uploaded']);
        exit;
    }
    
    $file = $_FILES['photo'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    
    if (!in_array($file['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF and WebP are allowed']);
        exit;
    }
    
    if ($file['size'] > 5000000) { // 5MB max
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB']);
        exit;
    }
    
    // Create uploads directory if not exists
    $uploadDir = '../uploads/photos';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'user_' . $userId . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Update user record
        $photoPath = 'uploads/photos/' . $filename;
        $stmt = $conn->prepare("UPDATE users SET photo_path = ? WHERE id = ?");
        $stmt->bind_param("si", $photoPath, $userId);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Profile photo updated successfully',
                'photo_path' => $photoPath
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating profile']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Error uploading file']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
