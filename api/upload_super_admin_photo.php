<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

// Debug: Log session data
error_log("Session user: " . print_r($_SESSION['user'] ?? [], true));

// Check if user is authenticated and is super_admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please login again']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Session user ID fallback check
    $userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0;
    
    if (empty($userId)) {
        echo json_encode(['success' => false, 'message' => 'Logged in user ID not found in session']);
        exit;
    }
    
    // Check if we received JSON input
    if (empty($_POST) && (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false || empty($_FILES))) {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        if ($data) $_POST = $data;
    }
    
    // Handle Blob data from canvas
    if (isset($_POST['photo_data'])) {
        $photoData = $_POST['photo_data'];
        $extension = $_POST['extension'] ?? 'jpg';
        
        // Validate base64 data
        if (empty($photoData)) {
            echo json_encode(['success' => false, 'message' => 'No photo data provided']);
            exit;
        }
        
        // Decode base64
        $imageData = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $photoData));
        
        if ($imageData === false) {
            echo json_encode(['success' => false, 'message' => 'Invalid image data']);
            exit;
        }
        
        // Validate size (2MB max)
        if (strlen($imageData) > 2 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File size must be less than 2MB']);
            exit;
        }
        
        // Create upload directory if it doesn't exist
        $uploadDir = __DIR__ . '/../uploads/super_admin_photos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Generate unique filename
        $fileName = 'super_admin_' . $userId . '_' . time() . '.' . $extension;
        $filePath = $uploadDir . $fileName;
        $relativePath = 'uploads/super_admin_photos/' . $fileName;
        
        // Save file
        if (file_put_contents($filePath, $imageData) === false) {
            echo json_encode(['success' => false, 'message' => 'Failed to save file']);
            exit;
        }
        
    } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        // Handle regular file upload
        $file = $_FILES['photo'];
        
        // Validate file size (2MB max)
        if ($file['size'] > 2 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'File size must be less than 2MB']);
            exit;
        }
        
        // Validate file type
        $fileInfo = pathinfo($file['name']);
        $extension = strtolower($fileInfo['extension']);
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($extension, $allowedExtensions)) {
            echo json_encode(['success' => false, 'message' => 'File must be PNG, JPG, or GIF']);
            exit;
        }
        
        // Create upload directory if it doesn't exist
        $uploadDir = __DIR__ . '/../uploads/super_admin_photos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Generate unique filename
        $fileName = 'super_admin_' . $userId . '_' . time() . '.' . $extension;
        $filePath = $uploadDir . $fileName;
        $relativePath = 'uploads/super_admin_photos/' . $fileName;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to save file']);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No photo uploaded']);
        exit;
    }
    
    // Update user photo in database
    $stmt = $conn->prepare("UPDATE users SET photo_path = ? WHERE id = ? AND role = 'super_admin'");
    $stmt->bind_param("si", $relativePath, $userId);
    
    if ($stmt->execute()) {
        // Update session so photo reflects immediately across the dashboard
        $_SESSION['user']['photo_path'] = $relativePath;
        
        echo json_encode([
            'success' => true,
            'message' => 'Photo uploaded successfully',
            'photo_path' => $relativePath
        ]);
    } else {
        // Delete the uploaded file if database update fails
        @unlink($filePath);
        echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
